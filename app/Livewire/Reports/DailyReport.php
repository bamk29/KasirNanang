<?php

namespace App\Livewire\Reports;

use App\Models\Transaction;
use Livewire\Component;
use Carbon\Carbon;
use Livewire\Attributes\Url;

class DailyReport extends Component
{
    #[Url]
    public $selectedDate;

    #[Url]
    // public $storeFilter = 'all'; // Removed

    public $summary = [];

    public $productSalesData = [];

    public $salesByPaymentMethod = [];



    public function mount()
    {
        $this->selectedDate = Carbon::now()->format('Y-m-d');
        $this->runReport();
    }

    public function runReport()
    {
        $date = Carbon::parse($this->selectedDate);

        // 1. Get all relevant transaction *details* directly
        $detailsQuery = \App\Models\TransactionDetail::whereHas('transaction', function ($q) use ($date) {
            $q->whereDate('created_at', $date)->where('status', 'completed');
        })->with(['product', 'transaction']); // Eager load relationships

        // Store filter removed (Single Store Mode)

        $filteredDetails = $detailsQuery->get();

        // 3. Calculate summaries from the filtered details
        $totalSales = 0;
        $totalCost = 0;
        $totalProfit = 0;

        // 5. Calculate product performance (Moved up to combine loops for efficiency)
        $productPerformance = collect();

        foreach ($filteredDetails as $detail) {
            // Calculate Reduction Ratio for this transaction
            $transaction = $detail->transaction;
            $grossTotal = $transaction->total_amount + $transaction->total_reduction_amount;
            $ratio = $grossTotal > 0 ? ($transaction->total_amount / $grossTotal) : 1; // Default to 1 if no gross total (shouldn't happen for valid sales)

            // Apply ratio to subtotal
            $adjustedSubtotal = $detail->subtotal * $ratio;
            $adjustedPrice = $detail->price * $ratio;

            $totalSales += $adjustedSubtotal;

            if ($detail->product) {
                // Calculate actual cost (including bundle products)
                $cost = 0;
                if ($detail->product->product_type === 'bundle') {
                    // Bundle: Calculate cost from components
                    $bundleProduct = \App\Models\Product::with('bundleComponents')->find($detail->product_id);
                    if ($bundleProduct) {
                        foreach ($bundleProduct->bundleComponents as $component) {
                            $cost += $component->cost_price * $component->pivot->quantity * $detail->quantity;
                        }
                    }
                } else {
                    // Simple product: use product cost_price
                    $cost = $detail->product->cost_price * $detail->quantity;
                }
                
                $totalCost += $cost;
                
                $profit = $adjustedSubtotal - $cost;
                $totalProfit += $profit;

                // Product Performance Data
                $productId = $detail->product_id;
                
                // For bundle products, calculate virtual stock instead of actual stock
                $remainingStock = $detail->product->stock;
                $startingStock = $remainingStock + $detail->quantity; // Add back what was sold today
                
                if ($detail->product->product_type === 'bundle') {
                    $bundleProduct = \App\Models\Product::with('bundleComponents')->find($detail->product_id);
                    $remainingStock = $bundleProduct ? $bundleProduct->getAvailableQuantity() : 0;
                    // For bundle, starting stock is current virtual stock + sold quantity
                    $startingStock = $remainingStock + $detail->quantity;
                }
                
                $item = $productPerformance->get($productId, [
                    'product_name' => $detail->product->name,
                    'product_type' => $detail->product->product_type ?? 'simple',
                    'starting_stock' => 0, // Will be calculated
                    'remaining_stock' => $remainingStock,
                    'total_quantity' => 0,
                    'total_sales' => 0,
                    'total_profit' => 0,
                    'cost_price' => 0, // Will be calculated based on type
                    'avg_selling_price' => 0,
                    'prices' => [],
                ]);
                
                // Update starting stock (max of current or accumulated)
                // This gives us stock BEFORE today's sales
                $item['starting_stock'] = max($item['starting_stock'], $startingStock);

                $item['total_quantity'] += $detail->quantity;
                $item['total_sales'] += $adjustedSubtotal;
                $item['total_profit'] += $profit;
                $item['prices'][] = $adjustedPrice;
                
                // Calculate average cost per unit
                if ($item['total_quantity'] > 0) {
                    // Add this transaction's cost to running total
                    $item['cost_price'] = ($item['cost_price'] * ($item['total_quantity'] - $detail->quantity) + $cost) / $item['total_quantity'];
                }

                $productPerformance->put($productId, $item);
            }
        }

        $this->productSalesData = $productPerformance->map(function ($item) {
            if (count($item['prices']) > 0) {
                $item['avg_selling_price'] = collect($item['prices'])->avg();
            }
            
            // Calculate margin percentage
            $item['margin_percentage'] = $item['total_sales'] > 0 
                ? round(($item['total_profit'] / $item['total_sales']) * 100, 1) 
                : 0;
            
            unset($item['prices']);
            return $item;
        })->sortByDesc('total_profit')->values()->all();

        // 4. Group details by payment method
        
        $salesByPaymentMethod = [
            'cash' => 0,
            'transfer' => 0,
            'debt' => 0,
        ];
        
        $totalDiscount = 0;

        foreach ($filteredDetails as $detail) {
             // Calculate Reduction Ratio (Duplicate logic, but safe)
            $transaction = $detail->transaction;
            $grossTotal = $transaction->total_amount + $transaction->total_reduction_amount;
            $ratio = $grossTotal > 0 ? ($transaction->total_amount / $grossTotal) : 1;
            $adjustedSubtotal = $detail->subtotal * $ratio;

            $paymentMethod = $transaction->payment_method;
            if (array_key_exists($paymentMethod, $salesByPaymentMethod)) {
                $salesByPaymentMethod[$paymentMethod] += $adjustedSubtotal;
            }
        }
        
        // Count total reduction from unique transactions
        // Note: Logic simplified as we don't need to split by store anymore
        $date = Carbon::parse($this->selectedDate);
        $totalDiscount = Transaction::whereDate('created_at', $date)
            ->where('status', 'completed')
            ->sum('total_reduction_amount');

        $transactions = $filteredDetails->groupBy('transaction_id'); // Keep this for count
        
        $this->summary = [
            'total_sales' => $totalSales,
            'total_cost' => $totalCost,
            'total_profit' => $totalProfit,
            'total_transactions' => $transactions->count(),
            'sales_by_payment' => $salesByPaymentMethod,
            'total_discount' => $totalDiscount,
        ];
    }

    public function render()
    {
        return view('livewire.reports.daily-report');
    }
}
