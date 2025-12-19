<?php

namespace App\Livewire\Reports;

use App\Models\Transaction;
use Livewire\Component;
use Carbon\Carbon;

class TodayTransaction extends Component
{
    public $selectedDate;
    // public $storeFilter = 'all'; // Removed
    public $transactions;

    public function mount()
    {
        $this->selectedDate = Carbon::now()->format('Y-m-d');
        $this->loadTransactions();
    }

    public function loadTransactions()
    {
        $date = Carbon::parse($this->selectedDate);

        $query = Transaction::with(['details.product', 'customer', 'user'])
            ->whereDate('created_at', $date)
            ->where('status', 'completed')
            ->latest();

        // Store Logic Removed


        $this->transactions = $query->get();
    }


    
    public function updatedSelectedDate()
    {
        $this->loadTransactions();
    }

    public function render()
    {
        return view('livewire.reports.today-transaction');
    }
}