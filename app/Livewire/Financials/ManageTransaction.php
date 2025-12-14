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
    public $selectedBusinessUnit; // User can override
    public $salesTransactionId; // Link to POS transaction for income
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
            'selectedBusinessUnit' => 'required|in:nanang_store,bakso',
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
        $this->selectedBusinessUnit = $businessUnit; // Default to current
        $this->startDate = now()->startOfMonth()->format('Y-m-d');
        $this->endDate = now()->endOfMonth()->format('Y-m-d');
        $this->date = now()->format('Y-m-d');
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
        
        // Prepare data with business unit override
        $data = array_merge($validatedData, [
            'business_unit' => $this->selectedBusinessUnit,
        ]);
        
        // Add sales transaction ID if this is income
        if ($this->type === 'income' && $this->salesTransactionId) {
            $data['transaction_id'] = $this->salesTransactionId;
        }
        
        if ($this->transactionId) {
            // Update existing transaction
            $transaction = FinancialTransaction::findOrFail($this->transactionId);
            $transaction->update($data);
            $message = 'Transaksi berhasil diupdate.';
        } else {
            // Create new transaction
            $data['user_id'] = auth()->id();
            FinancialTransaction::create($data);
            $message = 'Transaksi berhasil ditambahkan.';
        }

        $this->showModal = false;
        $this->dispatch('show-alert', ['type' => 'success', 'message' => $message]);
        $this->dispatch('financialsUpdated'); // Refresh parent dashboard and self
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

    public function render()
    {
        $query = FinancialTransaction::where('business_unit', $this->businessUnit)
            ->where('category', '!=', 'saldo_awal')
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