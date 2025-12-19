<?php

namespace App\Livewire\CashDrawer;

use Livewire\Component;
use App\Models\CashDrawer;
use App\Models\FinancialTransaction;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class Management extends Component
{
    // State
    public $date;
    public $drawer;
    
    // Modals
    public $showTransactionModal = false;
    public $showCloseModal = false;
    
    // Transaction Form Inputs
    public $type = 'income';
    public $amount;
    public $category;
    public $description;
    public $salesTransactionId;
    
    // Close Form Inputs
    public $actualCount;
    
    // Options
    public $categoryOptions = [
        'income' => [
            'penjualan' => 'Penjualan', 
            'modal_awal' => 'Modal Awal',
            'lain_lain' => 'Lain-lain'
        ],
        'expense' => [
            'operasional' => 'Biaya Operasional',
            'pembelian_barang' => 'Pembelian Barang',
            'setor_bank' => 'Setor Bank/Owner',
            'gaji' => 'Gaji Karyawan',
            'lain_lain' => 'Lain-lain'
        ]
    ];
    
    protected $listeners = ['financialsUpdated' => '$refresh'];

    public function mount()
    {
        // Freemium Check
        $freemium = app(\App\Services\FreemiumService::class);
        $usage = $freemium->getUsage('reports_daily');
        
        if (!$freemium->checkLimit('reports_daily', $usage)) {
             $this->redirect(route('dashboard'));
             // We can't easily show the modal from here because we are redirecting.
             // Ideally we flashes a session message that triggers the modal on dashboard, 
             // but 'show-alert' is enough.
             session()->flash('error', 'Limit Akses Laporan Harian Tercapai (1x/Hari). Upgrade ke PRO!');
             return;
        }

        // Track Usage (Only count when they successfully access it)
        $freemium->trackUsage('reports_daily');

        $this->date = now()->toDateString();
        $this->loadDrawer();
    }
    
    public function updatedDate()
    {
        $this->loadDrawer();
    }
    
    public function loadDrawer()
    {
        $this->drawer = CashDrawer::where('date', $this->date)->first();
            
        // If today and no drawer, create automatically
        if (!$this->drawer && $this->date === now()->toDateString()) {
            $this->createDailyDrawer();
        }
    }
    
    public function createDailyDrawer()
    {
        // Get last drawer closing balance
        $lastDrawer = CashDrawer::where('date', '<', $this->date)
            ->orderBy('date', 'desc')
            ->first();
            
        $openingBalance = $lastDrawer ? $lastDrawer->closing_balance : 0;
        
        try {
            $this->drawer = CashDrawer::create([
                'date' => $this->date,
                'opening_balance' => $openingBalance,
                'status' => 'open'
            ]);
        } catch (\Exception $e) {
            // Re-fetch if race condition
            $this->drawer = CashDrawer::where('date', $this->date)->first();
        }
    }
    
    public function openTransactionModal($type)
    {
        $this->reset(['amount', 'category', 'description', 'salesTransactionId']);
        $this->type = $type;
        
        // Set default category
        if ($type === 'income') {
             $this->category = 'penjualan';
        } else {
             $this->category = array_key_first($this->categoryOptions['expense']);
        }
        
        $this->showTransactionModal = true;
    }
    
    public function saveTransaction()
    {
        $rules = [
            'amount' => 'required|numeric|min:0',
            'category' => 'required|string',
            'description' => 'required|string',
        ];
        
        $this->validate($rules);
        
        $transactionId = null;
        if ($this->salesTransactionId) {
             // Link to existing
             $trx = Transaction::where('invoice_number', $this->salesTransactionId)
                ->orWhere('id', $this->salesTransactionId)->first();
             if ($trx) $transactionId = $trx->id;
        } elseif ($this->type === 'income' && $this->category === 'penjualan') {
             // Create NEW POS Transaction for Manual Sale
             $trx = Transaction::create([
                'invoice_number' => Transaction::generateInvoiceNumber(),
                'user_id' => auth()->id(),
                'total_amount' => $this->amount,
                'paid_amount' => $this->amount,
                'change_amount' => 0,
                'payment_method' => 'cash',
                'transaction_type' => 'retail',
                'status' => 'completed',
                'notes' => 'Manual Input (Laci Kas): ' . $this->description
             ]);
             $transactionId = $trx->id;
        }
        
        FinancialTransaction::create([
            'user_id' => auth()->id(),
            'type' => $this->type,
            'category' => $this->category,
            'amount' => $this->amount,
            'description' => $this->description,
            'date' => $this->date,
            'transaction_id' => $transactionId
        ]);
        
        $this->showTransactionModal = false;
        $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Transaksi berhasil dicatat.']);
        $this->loadDrawer();
    }

    public function openCloseModal()
    {
        $this->actualCount = null;
        $this->showCloseModal = true;
    }
    
    public function closeDrawer()
    {
        $this->validate([
            'actualCount' => 'required|numeric|min:0',
        ]);
        
        if (!$this->drawer) return;
        
        $currentBalance = $this->drawer->getCurrentBalance();
        $variance = $this->actualCount - $currentBalance;
        
        DB::transaction(function () use ($currentBalance, $variance) {
            $this->drawer->update([
                'closing_balance' => $this->actualCount,
                'actual_count' => $this->actualCount,
                'variance' => $variance,
                'status' => 'closed',
                'closed_at' => now(),
                'closed_by' => auth()->id()
            ]);
            
            // Variance transaction (Adjustment)
            if (abs($variance) > 0) {
                 FinancialTransaction::create([
                    'user_id' => auth()->id(),
                    'type' => $variance > 0 ? 'income' : 'expense',
                    'category' => 'selisih_kas',
                    'amount' => abs($variance),
                    'description' => 'Selisih Kas Harian (Fisik: ' . number_format($this->actualCount) . ', Sistem: ' . number_format($currentBalance) . ')',
                    'date' => $this->date,
                ]);
            }
        });
        
        $this->showCloseModal = false;
        $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Laci kas berhasil ditutup.']);
        $this->loadDrawer();
    }
    
    public function getTransactionsProperty()
    {
        // Return ALL transactions for the date
        return FinancialTransaction::whereDate('date', $this->date)
            ->orderBy('created_at', 'desc')
            ->get();
    }
    
    public function getSummaryProperty()
    {
        $totalIncome = FinancialTransaction::whereDate('date', $this->date)->where('type', 'income')->sum('amount');
        $totalExpense = FinancialTransaction::whereDate('date', $this->date)->where('type', 'expense')->sum('amount');
            
        return [
            'total' => [
                'income' => $totalIncome,
                'expense' => $totalExpense
            ]
        ];
    }
    
    public function render()
    {
        return view('livewire.cash-drawer.management', [
            'transactions' => $this->transactions,
            'currentBalance' => $this->drawer ? $this->drawer->getCurrentBalance() : 0,
            'summary' => $this->summary
        ]);
    }
}
