<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\LogHelper;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class ReceiptController extends Controller
{
    public function manualCreate()
    {
        $today = date('Ymd');
        $prefix = 'INV-'.$today.'-';

        $lastManual = DB::table('manual_receipts')
            ->where('invoice_number', 'like', $prefix.'%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $nextNumber = 1;
        if ($lastManual) {
            $suffix = substr($lastManual, strlen($prefix));
            if (ctype_digit($suffix)) {
                $nextNumber = ((int) $suffix) + 1;
            }
        }

        $newInvoiceNumber = $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);

        return view('admin.receipt.manual_form', compact('newInvoiceNumber'));
    }

    public function manualStore(Request $request)
    {
        try {
            $request->validate([
                'tenant_name' => 'required|string|max:255',
                'room_number' => 'required|string',
                'period' => 'required|string',
                'total_amount' => 'required|numeric|min:1',
                'invoice_number' => ['required', 'string', Rule::unique('manual_receipts', 'invoice_number')->whereNull('deleted_at')],
            ]);

            $receipt = new \App\Models\ManualReceipt;
            $receipt->invoice_number = $request->invoice_number;
            $receipt->tenant_name = $request->tenant_name;
            $receipt->room_number = $request->room_number;
            $receipt->period = $request->period;
            $receipt->total_amount = $request->total_amount;
            $receipt->save();

            LogHelper::log('CREATE_MANUAL_RECEIPT', "Membuat kwitansi manual {$receipt->invoice_number} untuk {$receipt->tenant_name}", $receipt);

            return redirect()->route('admin.receipt.print', $receipt->uuid)
                ->with('success', 'Kwitansi berhasil dibuat!');
        } catch (Throwable $e) {
            LogHelper::logError('CREATE_MANUAL_RECEIPT_FAILED', 'Gagal membuat kwitansi manual', $e);

            return back()->with('error', 'Gagal membuat kwitansi')->withInput();
        }
    }

    public function manualPrint($id)
    {
        $payment = \App\Models\ManualReceipt::where(is_numeric($id) ? 'id' : 'uuid', $id)
            ->firstOrFail();

        return view('admin.receipt.manual_print', compact('payment'));
    }

    public function manualHistory(Request $request)
    {
        $receipts = \App\Models\ManualReceipt::when($request->search, fn ($q) => $q->where(function ($q) use ($request) {
            $q->where('tenant_name', 'like', '%'.$request->search.'%')
                ->orWhere('invoice_number', 'like', '%'.$request->search.'%');
        }))
            ->when($request->period, fn ($q) => $q->where('period', $request->period))
            ->when($request->amount_min, fn ($q) => $q->where('total_amount', '>=', $request->amount_min))
            ->when($request->amount_max, fn ($q) => $q->where('total_amount', '<=', $request->amount_max))
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('admin.receipt.manual_history', compact('receipts'));
    }
}
