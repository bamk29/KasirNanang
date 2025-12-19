<?php

namespace App\Livewire\Pos;

use App\Models\Transaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Component;

class Invoice extends Component
{
    public $transaction;

    public function mount(Transaction $transaction)
    {
        $this->transaction = $transaction->load('details.product', 'customer', 'user');
    }

    public function newTransaction()
    {
        return redirect()->route('pos.index');
    }

    public function printInvoice()
    {
        // Freemium Check
        $freemium = app(\App\Services\FreemiumService::class);
        $usage = $freemium->getUsage('print_daily');
        
        if (!$freemium->checkLimit('print_daily', $usage)) {
            $this->dispatch('showUpgradeModal', feature: 'print_daily');
            return;
        }

        $headerType = 'store'; // Default to store header for server print
    // Logika perhitungan tetap sama
    $itemSubtotal = $this->transaction->details->sum('subtotal');
    $totalReductionAmountRaw = $this->transaction->total_reduction_amount; // Digunakan untuk Potongan Akhir

    // Perhitungan Hutang Lama yang Dibayar
    $oldDebtPaid = $this->transaction->total_amount - $itemSubtotal + $totalReductionAmountRaw;

    $items = [];
    foreach ($this->transaction->details as $detail) {

        // FIX TERAKHIR: Menggunakan sumber data harga yang sama dengan UI Anda
        $priceUsed = $detail->price; 
        $priceLabel = ''; // Label Grosir/Retail dihilangkan untuk menyederhanakan

        $items[] = [
            'productName' => $detail->product->name . $priceLabel,
            'quantity' => rtrim(rtrim(number_format($detail->quantity, 2, ',', '.'), '0'), ','),

            // Kunci yang dibutuhkan oleh Node.js, kini diisi oleh $detail->price
            'price_applied_formatted' => number_format($priceUsed, 0, ',', '.'),

            'subtotal' => number_format($detail->subtotal, 0, ',', '.')
        ];
    }

    $printData = [
        'printType' => 'transaction',
        'headerType' => $headerType,
        'dateTime' => $this->transaction->created_at->format('d/m/y H:i'),
        'cashier' => Str::limit($this->transaction->user->name, 8),
        'invoiceNumber' => $this->transaction->invoice_number,
        'customerName' => optional($this->transaction->customer)->name,
        'items' => $items,
        'itemSubtotal' => number_format($itemSubtotal, 0, ',', '.'),

        // Kunci untuk Hutang Lama
        'oldDebtPaid' => $oldDebtPaid, 
        'oldDebtPaidFormatted' => number_format($oldDebtPaid, 0, ',', '.'),

        'customerDebt' => optional($this->transaction->customer)->debt ?? 0,
        'customerDebtFormatted' => number_format(optional($this->transaction->customer)->debt ?? 0, 0, ',', '.'),

        // Kunci untuk Potongan Akhir
        'totalDiscountRaw' => $totalReductionAmountRaw, 
        'totalDiscountFormatted' => number_format($totalReductionAmountRaw, 0, ',', '.'),

        'totalAmount' => number_format($this->transaction->total_amount, 0, ',', '.'),
        'paidAmount' => number_format($this->transaction->paid_amount, 0, ',', '.'),
        'paidAmount' => number_format($this->transaction->paid_amount, 0, ',', '.'),
        'changeAmount' => number_format($this->transaction->change_amount, 0, ',', '.'),

        // Receipt Settings from Database
        'storeName' => \App\Models\Setting::getValue('store_name', 'KasirNanang'),
        'storeAddress' => \App\Models\Setting::getValue('store_address', ''),
        'storePhone' => \App\Models\Setting::getValue('store_phone', ''),
        'receiptHeader' => \App\Models\Setting::getValue('receipt_header', ''),
        'receiptFooter' => \App\Models\Setting::getValue('receipt_footer', 'Terima Kasih'),
    ];
    
    // Add Freemium Footer if Lite
    if (!$freemium->isPro()) {
         $printData['receiptFooter'] .= "\n\nPowered by KasirNanang (Free Version)";
    }

    $printServerUrl = 'http://localhost:8000/print';

    try {
        Http::timeout(5)->post($printServerUrl, $printData);
        
        // Track Usage on Success
        $freemium->trackUsage('print_daily');
        
        $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Perintah cetak berhasil dikirim!']);
    } catch (\Exception $e) {
        $errorMessage = 'Gagal terhubung ke server printer.';
        if (Str::contains($e->getMessage(), ['timeout', 'refused'])) {
             $errorMessage .= ' Cek PM2 (pm2 status) di STB Anda.';
        }
        $this->dispatch('show-alert', ['type' => 'error', 'message' => $errorMessage]);
    }
}


    public function render()
    {
        return view('livewire.pos.invoice')
            ->layout('components.layouts.app');
    }
}
