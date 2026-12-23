<?php

namespace App\Http\Controllers\Api\Admin;

use App\Helpers\LogHelper;
use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use App\Services\TenantRegistrationService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Throwable;

class AdminTenantController extends Controller
{
    public function __construct(
        private TenantRegistrationService $registration,
        private WhatsAppService $whatsapp,
    ) {}

    public function index()
    {
        return \App\Models\Tenant::with([
            'user',
            'room',
            'payments' => function ($q) {
                $q->whereNull('deleted_at')
                    ->where('status', 'paid')
                    ->select('id', 'tenant_id', 'period_month', 'status', 'total', 'amount');
            },
            'complaints:id,tenant_id,status',
        ])
        ->withCount([
            'payments' => fn ($q) => $q->whereNull('deleted_at')->where('status', 'paid'),
            'complaints',
        ])
        ->orderBy('created_at', 'desc')
        ->get();
    }

    public function activeTenants()
    {
        $tenants = \App\Models\Tenant::with(['user', 'room'])
            ->with(['payments' => function ($q) {
                $q->whereNull('deleted_at')
                    ->where('status', 'paid')
                    ->select('id', 'tenant_id', 'period_month', 'status', 'total', 'amount');
            }])
            ->where('status', 'active')
            ->get()
            ->map(function (\App\Models\Tenant $tenant) {
                $roomPrice = (float) ($tenant->room->price ?? 0);

                // Kelompokkan total pokok ('amount') yang sudah dibayar per bulan
                $paidByMonth = $tenant->payments
                    ->filter(fn ($p) => ! empty($p->period_month))
                    ->groupBy(fn ($p) => \Carbon\Carbon::parse($p->period_month)->format('Y-m'))
                    ->map(fn ($group) => (float) $group->sum('amount'));

                // Hanya anggap bulan lunas jika total pokok >= harga kamar (agar cicilan tetap bisa dicatat)
                $paidMonths = $paidByMonth
                    ->filter(fn ($paidAmount) => $roomPrice > 0 ? $paidAmount >= $roomPrice : $paidAmount > 0)
                    ->keys()
                    ->values()
                    ->all();

                $remainingByPeriod = $paidByMonth
                    ->map(fn ($paidAmount) => max(0.0, $roomPrice - $paidAmount))
                    ->filter(fn ($remaining) => $remaining > 0)
                    ->all();

                $lastPaidDate = collect($paidMonths)
                    ->map(fn ($ym) => \Carbon\Carbon::createFromFormat('Y-m', $ym)->startOfMonth())
                    ->max();

                $lastPaidPeriod = $lastPaidDate ? $lastPaidDate->format('Y-m') : null;

                if ($lastPaidDate) {
                    $nextPeriod = $lastPaidDate->copy()->addMonth()->startOfMonth()->format('Y-m');
                } else {
                    $nextPeriod = $tenant->entry_date
                        ? \Carbon\Carbon::parse($tenant->entry_date)->startOfMonth()->format('Y-m')
                        : now()->format('Y-m');
                }

                $tenant->setAttribute('paid_periods', $paidMonths);
                $tenant->setAttribute('remaining_by_period', $remainingByPeriod);
                $tenant->setAttribute('last_paid_period', $lastPaidPeriod);
                $tenant->setAttribute('next_period', $nextPeriod);

                return $tenant;
            });

        return response()->json([
            'status' => 'success',
            'data' => $tenants,
        ]);
    }

    public function allRooms()
    {
        return Room::all();
    }

    public function availableRooms()
    {
        return Room::where('status', 'available')->get();
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'room_id' => 'required|string',
            'phone' => 'required',
            'id_card' => 'required',
            'password' => 'required|min:8',
            'address' => 'nullable|string',
            'entry_date' => 'nullable|date',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $photoPath = null;

        try {
            $room = Room::where(is_numeric($request->room_id) ? 'id' : 'uuid', $request->room_id)->firstOrFail();

            if ($room->status !== 'available') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Kamar sudah terisi atau tidak tersedia.',
                ], 422);
            }

            if ($request->hasFile('photo')) {
                $photoPath = $request->file('photo')->store('tenants', 'private');
            }

            $tenant = DB::transaction(function () use ($request, $room, $photoPath) {
                return $this->registration->registerWithUser([
                    'room_id' => $room->id,
                    'name' => $request->name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'id_card' => $request->id_card,
                    'address' => $request->address ?? '',
                    'entry_date' => $request->entry_date ?? now(),
                    'emergency_contact_name' => $request->emergency_contact_name ?? '',
                    'emergency_contact_phone' => $request->emergency_contact_phone ?? '',
                    'photo' => $photoPath,
                    'status' => 'active',
                ], $request->password);
            });

            LogHelper::log(
                'CREATE_TENANT',
                "Mendaftarkan tenant: {$request->name} di Kamar ".$room->room_number,
                $tenant->user
            );

            $message = $this->whatsapp->getWelcomeMessage($tenant->name);

            $cleanPhone = preg_replace('/[^0-9]/', '', (string) $tenant->phone);
            $waPhone = str_starts_with($cleanPhone, '0') ? '62'.substr($cleanPhone, 1) : $cleanPhone;
            $waUrl = 'https://wa.me/'.$waPhone.'?text='.urlencode($message);

            if (! empty($tenant->phone)) {
                try {
                    SendWhatsAppMessageJob::dispatch($tenant->phone, $message);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('SendWhatsAppMessageJob dispatch error: '.$e->getMessage());
                }
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Tenant berhasil didaftarkan!',
                'data' => $tenant->fresh()->load(['user', 'room']),
                'wa_url' => $waUrl,
                'message_text' => $message,
            ]);

        } catch (\InvalidArgumentException $e) {
            if ($photoPath) {
                Storage::disk('private')->delete($photoPath);
            }

            LogHelper::logError(
                'CREATE_TENANT_FAILED',
                'Gagal simpan tenant: '.$e->getMessage(),
                $e
            );

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        } catch (Throwable $e) {
            if ($photoPath) {
                Storage::disk('private')->delete($photoPath);
            }

            LogHelper::logError('CREATE_TENANT_FAILED', 'Gagal simpan tenant', $e);

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menyimpan data tenant. Periksa kembali input Anda.',
            ], 500);
        }
    }

    public function payments($uuid)
    {
        $tenant = Tenant::where(is_numeric($uuid) ? 'id' : 'uuid', $uuid)->firstOrFail();

        $payments = Payment::where('tenant_id', $tenant->id)
            ->with(['room'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $payments,
        ]);
    }

    public function photo(Request $request, $uuid)
    {
        $user = $request->user();
        if (! $user || (! $user->isAdmin() && ! $user->isStaff())) {
            abort(403, 'Akses foto identitas KTP tidak diizinkan.');
        }

        $tenant = Tenant::where(is_numeric($uuid) ? 'id' : 'uuid', $uuid)->firstOrFail();
        if (! $tenant->photo) {
            abort(404, 'Foto KTP tidak ditemukan.');
        }

        $disk = null;
        foreach (['private', 'local', 'public'] as $candidateDisk) {
            if (Storage::disk($candidateDisk)->exists($tenant->photo)) {
                $disk = $candidateDisk;
                break;
            }
        }

        if (! $disk) {
            abort(404, 'File foto tidak ditemukan di storage.');
        }

        return Storage::disk($disk)->response($tenant->photo);
    }

    public function destroy($uuid)
    {
        try {
            $tenant = Tenant::where(is_numeric($uuid) ? 'id' : 'uuid', $uuid)->firstOrFail();
            $name = $tenant->name;

            $tenant->update(['status' => 'inactive']);
            $tenant->room?->update(['status' => 'available']);

            if ($tenant->user) {
                $tenant->user->tokens()->delete();
                $tenant->user->delete();
            }

            $tenant->delete();

            LogHelper::log(
                'DELETE_TENANT',
                "Menghapus tenant: {$name}",
                null,
                ['deleted' => $tenant->toArray()]
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Tenant berhasil dihapus!',
            ]);
        } catch (Throwable $e) {
            LogHelper::logError(
                'DELETE_TENANT_FAILED',
                'Gagal hapus tenant: '.$uuid,
                $e
            );

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menghapus tenant',
            ], 500);
        }
    }

    public function update(Request $request, $uuid)
    {
        $newPhotoPath = null;
        $oldPhotoPath = null;

        try {
            $tenant = Tenant::where(is_numeric($uuid) ? 'id' : 'uuid', $uuid)->firstOrFail();

            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email,'.$tenant->user_id,
                'room_id' => 'required|string',
                'phone' => 'required',
                'id_card' => 'required',
                'address' => 'nullable|string',
                'entry_date' => 'nullable|date',
                'exit_date' => 'nullable|date',
                'emergency_contact_name' => 'nullable|string|max:255',
                'emergency_contact_phone' => 'nullable|string|max:20',
                'status' => 'nullable|in:active,inactive',
                'password' => 'nullable|string|min:8',
                'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            ]);

            if ($request->hasFile('photo')) {
                $oldPhotoPath = $tenant->photo;
                $newPhotoPath = $request->file('photo')->store('tenants', 'private');
            }

            $tenant = DB::transaction(function () use ($request, $tenant, $validated, $newPhotoPath, &$oldPhotoPath) {
                $room = Room::where(is_numeric($request->room_id) ? 'id' : 'uuid', $request->room_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $oldRoomId = $tenant->room_id;
                $newStatus = $validated['status'] ?? $tenant->status;

                if ($newStatus !== 'inactive' && $oldRoomId != $room->id && $room->status !== 'available') {
                    throw new \InvalidArgumentException('Kamar tujuan sudah terisi atau tidak tersedia.');
                }

                $updateData = [
                    'room_id' => $room->id,
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                    'id_card' => $validated['id_card'],
                    'address' => array_key_exists('address', $validated) ? $validated['address'] : $tenant->address,
                    'entry_date' => $validated['entry_date'] ?? $tenant->entry_date,
                    'exit_date' => array_key_exists('exit_date', $validated) ? $validated['exit_date'] : $tenant->exit_date,
                    'emergency_contact_name' => array_key_exists('emergency_contact_name', $validated) ? $validated['emergency_contact_name'] : $tenant->emergency_contact_name,
                    'emergency_contact_phone' => array_key_exists('emergency_contact_phone', $validated) ? $validated['emergency_contact_phone'] : $tenant->emergency_contact_phone,
                    'status' => $newStatus,
                ];

                if ($newPhotoPath) {
                    $updateData['photo'] = $newPhotoPath;
                } elseif ($request->boolean('remove_photo')) {
                    $oldPhotoPath = $tenant->photo;
                    $updateData['photo'] = null;
                }

                $tenant->update($updateData);

                if ($newStatus === 'inactive') {
                    Room::where('id', $tenant->room_id)->update(['status' => 'available']);
                } else {
                    if ($oldRoomId != $room->id) {
                        Room::where('id', $oldRoomId)->update(['status' => 'available']);
                    }
                    Room::where('id', $room->id)->update(['status' => 'occupied']);
                }

                if ($tenant->user && $tenant->user->email !== $validated['email']) {
                    $tenant->user->update(['email' => $validated['email']]);
                }

                if (! empty($validated['password']) && $tenant->user) {
                    $tenant->user->update(['password' => bcrypt($validated['password'])]);
                    $tenant->user->tokens()->delete();
                }

                return $tenant;
            });

            if ($oldPhotoPath && ($newPhotoPath || $request->boolean('remove_photo'))) {
                Storage::disk('private')->delete($oldPhotoPath);
                Storage::disk('local')->delete($oldPhotoPath);
            }

            LogHelper::log(
                'UPDATE_TENANT',
                "Mengupdate tenant: {$validated['name']}",
                $tenant->user
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Tenant berhasil diupdate!',
                'data' => $tenant->fresh()->load(['user', 'room']),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($newPhotoPath) {
                Storage::disk('private')->delete($newPhotoPath);
            }

            return response()->json([
                'status' => 'error',
                'message' => collect($e->errors())->flatten()->first() ?? 'Data tidak valid.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\InvalidArgumentException $e) {
            if ($newPhotoPath) {
                Storage::disk('private')->delete($newPhotoPath);
            }

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        } catch (Throwable $e) {
            if ($newPhotoPath) {
                Storage::disk('private')->delete($newPhotoPath);
            }

            LogHelper::logError(
                'UPDATE_TENANT_FAILED',
                'Gagal update tenant: '.($request->name ?? $uuid),
                $e
            );

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengupdate tenant',
            ], 500);
        }
    }
}
