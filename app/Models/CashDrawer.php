<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\FinancialTransaction;

class CashDrawer extends Model
{
    protected $fillable = [
        'business_unit', 'date', 'opening_balance', 
        'closing_balance', 'actual_count', 'variance',
        'status', 'closed_at', 'closed_by'
    ];
    
    protected $casts = [
        'date' => 'date',
        'opening_balance' => 'decimal:2',
        'closing_balance' => 'decimal:2',
        'actual_count' => 'decimal:2',
        'variance' => 'decimal:2',
        'closed_at' => 'datetime',
    ];
    
    public function getCurrentBalance()
    {
        $query = FinancialTransaction::whereDate('date', $this->date);

        // If specific unit (legacy or specific drawer), filter. 
        // If 'main', take all transactions for the day.
        if ($this->business_unit !== 'main') {
            $query->where('business_unit', $this->business_unit);
        }

        $income = (clone $query)->where('type', 'income')->sum('amount');
        $expense = (clone $query)->where('type', 'expense')->sum('amount');

        return $this->opening_balance + $income - $expense;
    }

    public function closedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'closed_by');
    }
}
