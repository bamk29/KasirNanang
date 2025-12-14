<?php

namespace App\Livewire\Reports;

use App\Models\TransactionDetail;
use App\Models\Category;
use Livewire\Component;
use Carbon\Carbon;

class ProductReport extends Component
{
    public $startDate;
    public $endDate;
    public $categoryFilter = 'all';
    public $storeFilter = 'all'; // all, nanang_store, bakso
    public $sortBy = 'total_profit'; // total_profit, total_sales, total_quantity
    public $compareMode = false; // New: comparison toggle

    public $productsData = [];

    public function mount()
    {
        $this->setDateRange('today');
    }

    public function setDateRange($range)
    {
        if ($range === 'today') {
            $this->startDate = Carbon::today()->format('Y-m-d');
            $this->endDate = Carbon::today()->format('Y-m-d');
        } elseif ($range === 'week') {
            $this->startDate = Carbon::now()->startOfWeek()->format('Y-m-d');
            $this->endDate = Carbon::now()->endOfWeek()->format('Y-m-d');
        } elseif ($range === 'month') {
            $this->startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
            $this->endDate = Carbon::now()->endOfMonth()->format('Y-m-d');
        }
        
        $this->runReport();
    }

    public function runReport()
    {
        $currentData = $this->getDataForPeriod($this->startDate, $this->endDate);
        
        if ($this->compareMode) {
            // Calculate previous period dates
            $start = Carbon::parse($this->startDate);
            $end = Carbon::parse($this->endDate);
            $periodLength = $start->diffInDays($end) + 1;
            
            $prevStart = $start->copy()->subDays($periodLength)->format('Y-m-d');
            $prevEnd = $start->copy()->subDay()->format('Y-m-d');
            
            $previousData = $this->getDataForPeriod($prevStart, $prevEnd);
            
            // Merge and calculate changes
            $this->productsData = $this->mergeWithComparison($currentData, $previousData);
        } else {
            $this->productsData = $currentData;
        }
        
        // Sort
        $this->productsData = collect($this->productsData)->sortByDesc($this->sortBy)->values()->all();
    }

    private function getDataForPeriod($startDate, $endDate)
    {
        $query = TransactionDetail::with('product.category')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->where('transactions.status', 'completed')
            ->whereBetween('transactions.created_at', [Carbon::parse($startDate)->startOfDay(), Carbon::parse($endDate)->endOfDay()]);

        if ($this->storeFilter === 'bakso') {
            $query->whereHas('product', function ($q) {
                $q->where('category_id', 1);
            });
        } elseif ($this->storeFilter === 'nanang_store') {
            $query->whereHas('product', function ($q) {
                $q->where('category_id', '!=', 1);
            });
        }

        if ($this->categoryFilter !== 'all') {
            $query->whereHas('product', function ($q) {
                $q->where('category_id', $this->categoryFilter);
            });
        }

        $details = $query->get();

        return $details->groupBy('product_id')->map(function ($productDetails) {
            $firstDetail = $productDetails->first();
            $product = $firstDetail->product;

            $totalQuantity = $productDetails->sum('quantity');
            $totalSales = $productDetails->sum('subtotal');
            
            // Calculate actual cost (including bundle products)
            $totalCost = 0;
            if ($product->product_type === 'bundle') {
                // Bundle: Calculate cost from components for each transaction
                foreach ($productDetails as $detail) {
                    $bundleProduct = \App\Models\Product::with('bundleComponents')->find($detail->product_id);
                    if ($bundleProduct) {
                        foreach ($bundleProduct->bundleComponents as $component) {
                            $totalCost += $component->cost_price * $component->pivot->quantity * $detail->quantity;
                        }
                    }
                }
            } else {
                // Simple product: use current cost_price
                $currentCostPrice = $product->cost_price ?? 0;
                $totalCost = $currentCostPrice * $totalQuantity;
            }
            
            $totalProfit = $totalSales - $totalCost;
            
            $avgPrice = $totalQuantity > 0 ? $totalSales / $totalQuantity : 0;
            $marginPercentage = $totalSales > 0 ? ($totalProfit / $totalSales) * 100 : 0;

            return [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'product_type' => $product->product_type ?? 'simple',
                'category_name' => $product->category->name ?? 'N/A',
                'total_quantity' => $totalQuantity,
                'total_sales' => $totalSales,
                'total_cost' => $totalCost,
                'total_profit' => $totalProfit,
                'avg_price' => $avgPrice,
                'margin_percentage' => $marginPercentage,
            ];
        })->all();
    }

    private function mergeWithComparison($currentData, $previousData)
    {
        $previousDataById = collect($previousData)->keyBy('product_id');
        
        return collect($currentData)->map(function ($current) use ($previousDataById) {
            $productId = $current['product_id'];
            $previous = $previousDataById->get($productId);
            
            if ($previous) {
                // Calculate changes
                $qtyChange = $current['total_quantity'] - $previous['total_quantity'];
                $qtyChangePercent = $previous['total_quantity'] > 0 
                    ? round(($qtyChange / $previous['total_quantity']) * 100, 1) 
                    : 0;
                
                $salesChange = $current['total_sales'] - $previous['total_sales'];
                $salesChangePercent = $previous['total_sales'] > 0 
                    ? round(($salesChange / $previous['total_sales']) * 100, 1) 
                    : 0;
                
                $profitChange = $current['total_profit'] - $previous['total_profit'];
                $profitChangePercent = $previous['total_profit'] > 0 
                    ? round(($profitChange / $previous['total_profit']) * 100, 1) 
                    : 0;
                
                $current['prev_quantity'] = $previous['total_quantity'];
                $current['qty_change'] = $qtyChange;
                $current['qty_change_percent'] = $qtyChangePercent;
                $current['prev_sales'] = $previous['total_sales'];
                $current['sales_change'] = $salesChange;
                $current['sales_change_percent'] = $salesChangePercent;
                $current['prev_profit'] = $previous['total_profit'];
                $current['profit_change'] = $profitChange;
                $current['profit_change_percent'] = $profitChangePercent;
                $current['trend'] = $qtyChange > 0 ? 'up' : ($qtyChange < 0 ? 'down' : 'stable');
            } else {
                // New product (tidak ada di periode sebelumnya)
                $current['prev_quantity'] = 0;
                $current['qty_change'] = $current['total_quantity'];
                $current['qty_change_percent'] = 0;
                $current['prev_sales'] = 0;
                $current['sales_change'] = $current['total_sales'];
                $current['sales_change_percent'] = 0;
                $current['prev_profit'] = 0;
                $current['profit_change'] = $current['total_profit'];
                $current['profit_change_percent'] = 0;
                $current['trend'] = 'new';
            }
            
            return $current;
        })->all();
    }

    public function render()
    {
        return view('livewire.reports.product-report', [
            'categories' => Category::orderBy('name')->get(),
        ]);
    }
}
