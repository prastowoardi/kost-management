<?php

namespace App\Models;

use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Finance extends Model
{
    use \App\Models\Concerns\HasUuidColumn, \App\Models\Concerns\InvalidatesDashboardAnalytics, HasFactory, SoftDeletes;

    protected $fillable = [
        'type', 'category', 'transaction_date', 'amount', 'description', 'notes', 'receipt_file', 'payment_id',
    ];

    protected $hidden = ['id'];

    protected $appends = ['receipt_url', 'receipt_path'];

    protected $casts = [
        'transaction_date' => 'date',
        'amount' => 'integer',
    ];

    // --- LOCAL SCOPES (Solusi untuk Error income() dan month()) ---

    /**
     * Scope untuk mengambil transaksi bertipe 'income' (pemasukan).
     */
    public function scopeIncome(Builder $query): void
    {
        $query->where('type', 'income');
    }

    /**
     * Scope untuk mengambil transaksi bertipe 'expense' (pengeluaran).
     */
    public function scopeExpense(Builder $query): void
    {
        $query->where('type', 'expense');
    }

    /**
     * Scope untuk memfilter berdasarkan bulan dan tahun.
     * Menggantikan panggilan method month() yang error.
     * Usage: Finance::byMonthYear(12, 2025)->get()
     */
    public function scopeByMonthYear(Builder $query, int $month, int $year): void
    {
        $query->whereYear('transaction_date', $year)
            ->whereMonth('transaction_date', $month);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }

    /**
     * Resolusi path file bukti transaksi dari receipt_file atau dari relasi payment.
     */
    public function getReceiptPathAttribute(): ?string
    {
        if ($this->receipt_file) {
            return $this->receipt_file;
        }

        return $this->payment?->receipt_path;
    }

    /**
     * URL file bukti transaksi untuk tampilan web dan API.
     * Cerdas mendeteksi lokasi file di disk lokal (public) maupun cloud (AWS / Cloudflare R2).
     */
    public function getReceiptUrlAttribute(): ?string
    {
        return MediaUrl::resolve($this->receipt_path);
    }
}
