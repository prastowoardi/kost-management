<?php

namespace App\Http\Controllers;

use App\Helpers\LogHelper;
use App\Models\Complaint;
use App\Models\Finance;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use App\Services\DashboardAnalyticsService;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public const DUE_TENANTS_CACHE_KEY = 'dashboard.due_tenants';

    public function __construct(
        private WhatsAppService $whatsapp,
        private DashboardAnalyticsService $analytics,
    ) {}

    public function index(Request $request)
    {
        $totalRooms = Room::count();
        $occupiedRooms = Room::where('status', 'occupied')->count();
        $activeTenants = Tenant::where('status', 'active')->count();

        $paymentsThisMonth = Finance::income()
            ->whereIn('category', ['Pembayaran Sewa', 'Deposit'])
            ->whereYear('transaction_date', Carbon::now()->year)
            ->whereMonth('transaction_date', Carbon::now()->month)
            ->sum('amount');

        // Query berat (semua tenant aktif + payments) di-cache 5 menit agar
        // dashboard tidak menghitung ulang setiap kali dibuka.
        // Cache di-reset otomatis oleh model event Payment (saved/deleted).
        $dueData = Cache::remember(self::DUE_TENANTS_CACHE_KEY, now()->addMinutes(5), function () {
            $dueTenants = Tenant::with(['room', 'payments'])
                ->where('status', 'active')
                ->get()
                ->filter(function ($tenant) {
                    // Perhitungan jatuh tempo terpusat di accessor model Tenant
                    $dueDate = $tenant->calculated_due_date;

                    if (! $dueDate || ! $tenant->room) {
                        return false;
                    }

                    $periodKey = $dueDate->format('Y-m');
                    $paidForPeriod = (int) $tenant->payments
                        ->where('status', 'paid')
                        ->filter(fn ($payment) => Carbon::parse($payment->period_month)->format('Y-m') === $periodKey)
                        ->sum('amount');

                    $roomPrice = (int) $tenant->room->price;
                    $remaining = max(0, $roomPrice - $paidForPeriod);

                    // Simpan nilai terhitung supaya view bisa menampilkan sisa
                    // tagihan untuk penghuni yang baru membayar sebagian.
                    $tenant->setAttribute('paid_for_period', $paidForPeriod);
                    $tenant->setAttribute('remaining_amount', $remaining);

                    // Tanpa batas bawah: tenant telat berapa hari pun tetap
                    // tampil (sortBy days_left menaruh paling telat di atas).
                    return $remaining > 0 && $tenant->days_left <= 7;
                })
                ->sortBy('days_left')
                ->values();

            return [
                'list' => $dueTenants,
                'count' => $dueTenants->count(),
            ];
        });

        $duePayments = $dueData['list'];
        $pendingPayments = $dueData['count'];

        $overduePayments = Payment::where('status', 'overdue')->count();
        $openComplaints = Complaint::where('status', 'open')->count();

        $recentPayments = Finance::income()
            ->whereIn('category', ['Pembayaran Sewa', 'Deposit'])
            ->orderBy('transaction_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        $recentComplaints = Complaint::with(['tenant', 'room'])->latest()->take(5)->get();

        // Grafik dashboard (tren pendapatan, ageing tunggakan, okupansi).
        // Resolusi 3/6/12 bulan diambil dari query string dan di-cache terpisah.
        $analyticsMonths = $this->analytics->normalizeMonths((int) $request->query('months', 6));
        $analytics = $this->analytics->snapshot($analyticsMonths);

        return view('dashboard', compact(
            'totalRooms',
            'occupiedRooms',
            'activeTenants',
            'paymentsThisMonth',
            'pendingPayments',
            'overduePayments',
            'openComplaints',
            'duePayments',
            'recentPayments',
            'recentComplaints',
            'analytics'
        ));
    }

    public function sendReminder(Request $request)
    {
        try {
            $tenant = Tenant::with('room')->findOrFail($request->tenant_id);
            $daysLeft = (int) $request->days_left;
            $roomNumber = $tenant->room?->room_number ?? '-';
            $message = $this->whatsapp->getReminderMessage(
                $tenant->name,
                $roomNumber,
                $request->due_date,
                (float) ($tenant->room?->price ?? 0),
                $daysLeft
            );

            $success = $this->whatsapp->sendMessage($tenant->phone, $message, 20);

            if ($success) {
                LogHelper::log(
                    'SEND_REMINDER',
                    "Mengirim reminder tagihan ke {$tenant->name} (Kamar {$roomNumber})"
                );

                return response()->json(['status' => 'success', 'message' => 'Pesan penagihan berhasil terkirim!']);
            }

            LogHelper::logError('SEND_REMINDER_FAILED', "Gagal kirim reminder ke {$tenant->name}");

            return response()->json(['status' => 'error', 'message' => 'Gagal terhubung ke WhatsApp Gateway.'], 500);

        } catch (\Exception $e) {
            LogHelper::logError('SEND_REMINDER_FAILED', 'Gagal kirim reminder tagihan', $e);

            return response()->json(['status' => 'error', 'message' => 'Gagal mengirim reminder'], 500);
        }
    }
}
