<?php

namespace App\Http\Controllers;

use App\Helpers\LogHelper;
use App\Models\Payment;
use Illuminate\Http\Request;
use Throwable;

class PaymentPageController extends Controller
{
    public function show($hash)
    {
        try {
            $id = decrypt($hash);
        } catch (Throwable) {
            abort(404);
        }

        $payment = Payment::with(['tenant.room'])->where('id', $id)->firstOrFail();

        if ($payment->status === 'paid') {
            return view('payments.success', compact('payment'));
        }

        return view('payments.public_checkout', compact('payment', 'hash'));
    }

    public function upload(Request $request, $hash)
    {
        try {
            $paymentId = decrypt($hash);
        } catch (Throwable) {
            abort(404);
        }

        $payment = Payment::findOrFail($paymentId);

        if ($payment->status === 'paid') {
            return redirect()->route('public.pay.success', $hash)
                ->with('info', 'Pembayaran ini sudah lunas dan tidak dapat diunggah ulang.');
        }

        $request->validate([
            'proof' => 'required|image|max:5120',
        ]);

        try {
            if ($request->hasFile('proof')) {
                $path = $request->file('proof')->store('receipts');

                $payment->update([
                    'receipt_file' => $path,
                    'proof_of_payment' => $path,
                    'status' => 'pending',
                ]);

                try {
                    $this->notifyAdmin($payment);
                } catch (Throwable $notifyError) {
                    LogHelper::logError('NOTIFY_ADMIN_PAYMENT_FAILED', 'Gagal kirim notifikasi upload bukti bayar', $notifyError);
                }

                LogHelper::log(
                    'UPLOAD_PAYMENT_PROOF',
                    "Upload bukti bayar untuk {$payment->invoice_number} (".($payment->tenant?->name ?? '-').')',
                    $payment
                );

                return back()->with('success', 'Bukti berhasil diunggah!');
            }

            return back()->with('error', 'Tidak ada file bukti yang diunggah.');
        } catch (Throwable $e) {
            LogHelper::logError('UPLOAD_PAYMENT_PROOF_FAILED', 'Gagal upload bukti bayar', $e);

            return back()->with('error', 'Gagal mengunggah bukti pembayaran.');
        }
    }

    public function success($hash)
    {
        try {
            $id = decrypt($hash);
        } catch (Throwable) {
            abort(404);
        }

        $payment = Payment::with(['tenant.room'])->where('id', $id)->firstOrFail();

        return view('payments.success', compact('payment'));
    }

    private function notifyAdmin($payment)
    {
        $adminPhone = config('services.whatsapp.admin_phone', '');
        if (! $adminPhone) {
            return;
        }

        \App\Jobs\SendWhatsAppMessageJob::dispatch(
            $adminPhone,
            "📩 *Bukti Bayar Masuk!*\n\n".
            'Dari: '.($payment->tenant?->name ?? '-')."\n".
            'Kamar: '.($payment->tenant?->room?->room_number ?? '-')."\n".
            'Total: Rp '.number_format($payment->total, 0, ',', '.')
        );
    }
}
