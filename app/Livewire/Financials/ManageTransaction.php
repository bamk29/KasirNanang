<?php

namespace App\Livewire\Financials;

use Livewire\Component;
use App\Models\FinancialTransaction;
use Livewire\WithPagination;

class ManageTransaction extends Component
{
    use WithPagination;

    public $businessUnit;

    // Form properties
    public $showModal = false;
    public $transactionId;
    public $selectedBusinessUnit;
    public $salesTransactionId;
    public $type = 'expense';
    public $amount;
    public $description;
    public $date;
    public $category;

    // Filter properties
    public $startDate;
    public $endDate;
    public $typeFilter = '';
    public $categoryFilter = '';

    protected $listeners = ['financialsUpdated' => '$refresh'];

    protected function rules()
    {
        return [
            'salesTransactionId' => 'nullable|exists:transactions,id',
            'type' => 'required|in:income,expense',
            'amount' => 'required|numeric|min:0',
            'description' => 'required|string|max:255',
            'date' => 'required|date',
            'category' => 'required|string|max:50',
        ];
    }

    public function mount($businessUnit)
    {
        $this->businessUnit = $businessUnit;
        $this->selectedBusinessUnit = $businessUnit;
        $this->startDate = now()->startOfMonth()->format('Y-m-d');
        $this->endDate = now()->endOfMonth()->format('Y-m-d');
        $this->date = now()->format('Y-m-d');
    }

    public function setToday()
    {
        $this->startDate = now()->format('Y-m-d');
        $this->endDate = now()->format('Y-m-d');
        $this->applyFilters(); // Auto apply
    }

    public function setThisMonth()
    {
        $this->startDate = now()->startOfMonth()->format('Y-m-d');
        $this->endDate = now()->endOfMonth()->format('Y-m-d');
        $this->applyFilters();
    }

    public function applyFilters()
    {
        $this->resetPage();
        $this->dispatch('filters-updated', [
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
        ]);
    }

    public function openModal()
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function resetForm()
    {
        $this->reset([
            'transactionId', 'salesTransactionId', 'type', 'amount', 'description', 'category'
        ]);
        $this->selectedBusinessUnit = $this->businessUnit;
        $this->date = now()->format('Y-m-d');
        $this->type = 'expense';
    }

    public function saveTransaction()
    {
        $validatedData = $this->validate();
        
        $data = array_merge($validatedData, [
            'business_unit' => $this->businessUnit,
        ]);
        
        if ($this->type === 'income' && $this->salesTransactionId) {
            $data['transaction_id'] = $this->salesTransactionId;
        }
        
        if ($this->transactionId) {
            $transaction = FinancialTransaction::findOrFail($this->transactionId);
            $transaction->update($data);
            $message = 'Transaksi berhasil diupdate.';
        } else {
            $data['user_id'] = auth()->id();
            FinancialTransaction::create($data);
            $message = 'Transaksi berhasil ditambahkan.';
        }

        $this->showModal = false;
        $this->dispatch('show-alert', ['type' => 'success', 'message' => $message]);
        $this->dispatch('financialsUpdated');
    }

    public function editTransaction($id)
    {
        $transaction = FinancialTransaction::findOrFail($id);
        
        $this->transactionId = $id;
        $this->selectedBusinessUnit = $transaction->business_unit;
        $this->salesTransactionId = $transaction->transaction_id;
        $this->type = $transaction->type;
        $this->category = $transaction->category;
        $this->amount = $transaction->amount;
        $this->description = $transaction->description;
        $this->date = $transaction->date->format('Y-m-d');
        
        $this->showModal = true;
    }

    public function deleteTransaction($id)
    {
        FinancialTransaction::findOrFail($id)->delete();
        
        $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Transaksi berhasil dihapus.']);
        $this->dispatch('financialsUpdated');
    }

    // Tools Properties
    public $showToolsModal = false;
    public $activeTab = 'adjust';
    public $targetBalance;
    public $confirmReset = false;
    public $resetStartDate;
    public $resetEndDate;

    public function openToolsModal()
    {
        $this->showToolsModal = true;
        $this->activeTab = 'adjust';
        $this->confirmReset = false;
        $this->targetBalance = null;
        // Initialize reset dates from global filters
        $this->resetStartDate = $this->startDate;
        $this->resetEndDate = $this->endDate;
    }

    public function adjustBalance()
    {
        $this->validate([
            'targetBalance' => 'required|numeric|min:0',
        ]);

        // Calculate current balance
        $income = FinancialTransaction::where('business_unit', $this->businessUnit)
            ->where('type', 'income')
            ->sum('amount');
            
        $expense = FinancialTransaction::where('business_unit', $this->businessUnit)
            ->where('type', 'expense')
            ->sum('amount');
            
        $currentBalance = $income - $expense;
        $diff = $this->targetBalance - $currentBalance;
        
        if ($diff == 0) {
            $this->dispatch('show-alert', ['type' => 'info', 'message' => 'Saldo sudah sesuai, tidak ada perubahan.']);
            return;
        }

        // Create adjustment transaction
        FinancialTransaction::create([
            'business_unit' => $this->businessUnit,
            'user_id' => auth()->id(),
            'type' => $diff > 0 ? 'income' : 'expense',
            'category' => 'penyesuaian_saldo',
            'amount' => abs($diff),
            'description' => 'Penyesuaian Saldo Manual (Target: Rp ' . number_format($this->targetBalance, 0, ',', '.') . ')',
            'date' => now(),
        ]);

        $this->showToolsModal = false;
        $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Saldo berhasil disesuaikan.']);
        $this->dispatch('financialsUpdated');
    }

    public function resetData()
    {
        if (!$this->confirmReset) {
            return;
        }

        // Delete transactions within the selected date range
        $deletedCount = FinancialTransaction::where('business_unit', $this->businessUnit)
            ->whereBetween('date', [$this->resetStartDate, $this->resetEndDate])
            ->delete();

        $this->showToolsModal = false;
        $this->confirmReset = false;
        
        $start = \Carbon\Carbon::parse($this->resetStartDate)->format('d M Y');
        $end = \Carbon\Carbon::parse($this->resetEndDate)->format('d M Y');

        $this->dispatch('show-alert', ['type' => 'success', 'message' => "Berhasil menghapus $deletedCount transaksi periode $start - $end."]);
        $this->dispatch('financialsUpdated');
    }

    public function render()
    {
        $query = FinancialTransaction::where('business_unit', $this->businessUnit)
            // ->where('category', '!=', 'saldo_awal') // Commented out to potentially show opening balance if needed
            ->whereBetween('date', [$this->startDate, $this->endDate])
            ->when($this->typeFilter, function ($q) {
                $q->where('type', $this->typeFilter);
            })
            ->when($this->categoryFilter, function ($q) {
                $q->where('category', 'like', '%' . $this->categoryFilter . '%');
            });

        $transactions = $query->latest('date')->paginate(10);

        return view('livewire.financials.manage-transaction', [
            'transactions' => $transactions,
        ]);
    }
}