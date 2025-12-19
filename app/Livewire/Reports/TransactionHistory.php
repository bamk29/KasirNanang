<?php

namespace App\Livewire\Reports;

use App\Models\Transaction;
use App\Models\FinancialTransaction;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;
use Carbon\Carbon;

class TransactionHistory extends Component
{
    use WithPagination;

    public $selectedDate;
    public $search = '';

    public $showPaymentModal = false;
    public ?Transaction $editingTransaction = null;
    public $payment_method;
    public $paid_amount;
    public $notes;

    public function mount()
    {
        $this->selectedDate = Carbon::now()->format('Y-m-d');
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }
    
    public function updatedSelectedDate()
    {
        $this->resetPage();
    }

    public function render()
    {
        $transactions = Transaction::with(['customer', 'user'])
            ->whereDate('created_at', $this->selectedDate)
            ->where(function ($query) {
                $query->where('invoice_number', 'like', '%' . $this->search . '%')
                    ->orWhereHas('customer', function ($q) {
                        $q->where('name', 'like', '%' . $this->search . '%');
                    });
            })
            ->latest()
            ->paginate(20);

        // Freemium Check for UI
        $freemium = app(\App\Services\FreemiumService::class);
        $usage = $freemium->getUsage('corrections_daily');
        $canCorrect = $freemium->checkLimit('corrections_daily', $usage);

        return view('livewire.reports.transaction-history', [
            'transactions' => $transactions,
            'canCorrect' => $canCorrect,
        ]);
    }

    public function cancelTransaction($transactionId)
    {
        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($transactionId) {
                $transaction = Transaction::with('details.product', 'customer')->findOrFail($transactionId);

                // 1. Panggil method cancel dari model
                $transaction->cancel();
            });

            $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Transaksi berhasil dibatalkan.']);

        } catch (\Exception $e) {
            $this->dispatch('show-alert', ['type' => 'error', 'message' => 'Gagal membatalkan transaksi: ' . $e->getMessage()]);
        }
    }

    public function openPaymentModal($transactionId)
    {
        $this->editingTransaction = Transaction::find($transactionId);
        if ($this->editingTransaction) {
            $this->payment_method = $this->editingTransaction->payment_method;
            $this->paid_amount = $this->editingTransaction->paid_amount;
            $this->notes = $this->editingTransaction->notes;
            $this->showPaymentModal = true;
        }
    }

    public function closePaymentModal()
    {
        $this->showPaymentModal = false;
        $this->editingTransaction = null;
    }

    public function updatePayment()
    {
        $this->validate([
            'paid_amount' => 'required|numeric|min:0',
            'payment_method' => 'required|in:cash,transfer,debt',
        ]);

        if (!$this->editingTransaction) {
            $this->dispatch('show-alert', ['type' => 'error', 'message' => 'Transaksi tidak ditemukan untuk diedit.']);
            return;
        }

        try {
            DB::transaction(function () {
                $transaction = Transaction::with('customer', 'details.product')->findOrFail($this->editingTransaction->id);
                $customer = $transaction->customer;

                // 1. Reverse old financial state
                if ($customer) {
                    $oldDebtIncurred = $transaction->total_amount - $transaction->paid_amount;
                    $customer->decrement('debt', $oldDebtIncurred);
                }
                FinancialTransaction::where('transaction_id', $transaction->id)->delete();

                // 2. Apply new financial state
                $newPaidAmount = (float) $this->paid_amount;
                $newPaymentMethod = $this->payment_method;

                $transaction->paid_amount = $newPaidAmount;
                $transaction->payment_method = $newPaymentMethod;
                $transaction->notes = $this->notes;
                $transaction->save();

                if ($customer) {
                    $newDebtIncurred = $transaction->total_amount - $newPaidAmount;
                    if ($newDebtIncurred > 0) {
                        $customer->increment('debt', $newDebtIncurred);
                    } else {
                        // If overpaid, it might reduce existing debt, but we handle that separately for clarity.
                        // For now, just ensure debt doesn't go negative from this transaction alone.
                    }
                }

                if ($newPaidAmount > 0 && $newPaymentMethod !== 'debt') {
                    FinancialTransaction::create([
                        'type' => 'income',
                        'amount' => $newPaidAmount,
                        'description' => '[EDIT] Pembayaran dari penjualan (Invoice: ' . $transaction->invoice_number . ')',
                        'transaction_date' => $transaction->created_at,
                        'category' => optional(optional($transaction->details->first())->product)->category_id == 1 ? 'Giling Bakso' : 'Nanang Store',
                        'transaction_id' => $transaction->id,
                    ]);
                }
            });

            $this->closePaymentModal();
            $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Detail pembayaran berhasil diperbarui.']);

        } catch (\Exception $e) {
            $this->dispatch('show-alert', ['type' => 'error', 'message' => 'Gagal memperbarui pembayaran: ' . $e->getMessage()]);
        }
    }

    public function correctTransaction($transactionId)
    {
        // Freemium Check
        $freemium = app(\App\Services\FreemiumService::class);
        $usage = $freemium->getUsage('corrections_daily');
        
        if (!$freemium->checkLimit('corrections_daily', $usage)) {
            $this->dispatch('showUpgradeModal', feature: 'corrections_daily');
            return;
        }

        // Track Usage
        $freemium->trackUsage('corrections_daily');

        // Find the transaction with necessary relations to ensure accurate cancellation
        $transaction = Transaction::with(['details', 'customer'])->findOrFail($transactionId);

        try {
            DB::transaction(function () use ($transaction) {
                // Cancel the transaction immediately to revert stock and debt
                if ($transaction->status === 'completed') {
                    $transaction->cancel();
                }
            });

            $this->dispatch('show-alert', ['type' => 'info', 'message' => 'Transaksi lama telah dibatalkan. Silakan buat transaksi baru berdasarkan data lama.']);

            // Redirect with a query parameter to load the cancelled transaction data
            return $this->redirect(route('pos.index', ['correct' => $transactionId]), navigate: true);

        } catch (\Exception $e) {
            $this->dispatch('show-alert', ['type' => 'error', 'message' => 'Gagal memproses koreksi: ' . $e->getMessage()]);
        }
    }
}