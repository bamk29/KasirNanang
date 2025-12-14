<?php

namespace App\Livewire\Reports;

use App\Models\Product;
use App\Models\StockMovement;
use Livewire\Component;
use Carbon\Carbon;

class StockVarianceReport extends Component
{
    public $startDate;
    public $endDate;
    public $categoryFilter = 'all';
    public $storeFilter = 'all';
    public $varianceFilter = 'all'; // all, variance_only, critical
    public $varianceData = [];

    public function mount()
    {
        $this->setDateRange('month');
    }

    // Make filters reactive
    public function updated($propertyName)
    {
        if (in_array($propertyName, ['startDate', 'endDate', 'categoryFilter', 'storeFilter', 'varianceFilter'])) {
            $this->runReport();
        }
    }

    public function setDateRange($range)
    {
        if ($range === 'week') {
            $this->startDate = Carbon::now()->startOfWeek()->format('Y-m-d');
            $this->endDate = Carbon::now()->endOfWeek()->format('Y-m-d');
        } elseif ($range === 'month') {
            $this->startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
            $this->endDate = Carbon::now()->endOfMonth()->format('Y-m-d');
        } elseif ($range === 'year') {
            $this->startDate = Carbon::now()->startOfYear()->format('Y-m-d');
            $this->endDate = Carbon::now()->endOfYear()->format('Y-m-d');
        }
        
        $this->runReport();
    }

    public function runReport()
    {
        $startDateTime = Carbon::parse($this->startDate)->startOfDay();
        $endDateTime = Carbon::parse($this->endDate)->endOfDay();

        // Get all products with their stock movements
        // Exclude bundle products (they don't have physical stock)
        $query = Product::with(['category', 'stockMovements' => function ($q) use ($startDateTime, $endDateTime) {
            $q->whereBetween('created_at', [$startDateTime, $endDateTime])
              ->orderBy('created_at', 'asc');
        }])
        ->where('product_type', '!=', 'bundle');

        // Apply store filter
        if ($this->storeFilter === 'bakso') {
            $query->where('category_id', 1);
        } elseif ($this->storeFilter === 'nanang_store') {
            $query->where('category_id', '!=', 1);
        }

        // Apply category filter
        if ($this->categoryFilter !== 'all') {
            $query->where('category_id', $this->categoryFilter);
        }

        $products = $query->get();

        $varianceData = [];

        foreach ($products as $product) {
            $movements = $product->stockMovements;
            
            if ($movements->isEmpty()) {
                continue; // Skip products with no movement in this period
            }

            // Get stock at start of period (from first movement's stock_before)
            $firstMovement = $movements->first();
            $stockAtStart = $firstMovement->stock_before;

            // Get stock at end of period (from last movement's stock_after)
            $lastMovement = $movements->last();
            $stockAtEnd = $lastMovement->stock_after;

            // Current actual stock
            $currentStock = $product->stock;

            // Calculate movements by type using scopes (more efficient)
            $stockIn = StockMovement::forProduct($product->id)
                ->betweenDates($startDateTime, $endDateTime)
                ->stockIn()
                ->sum('quantity');

            $stockOut = abs(StockMovement::forProduct($product->id)
                ->betweenDates($startDateTime, $endDateTime)
                ->stockOut()
                ->sum('quantity'));

            // Expected stock = start + in - out
            $expectedStock = $stockAtStart + $stockIn - $stockOut;

            // Variance = actual - expected
            // If we're checking at current time and last movement was recent, use current stock
            // Otherwise use stock_after from last movement
            if (Carbon::now()->between($startDateTime, $endDateTime)) {
                $variance = $currentStock - $expectedStock;
                $actualStock = $currentStock;
            } else {
                $variance = $stockAtEnd - $expectedStock;
                $actualStock = $stockAtEnd;
            }

            // Determine severity
            $severity = 'normal';
            $absVariance = abs($variance);
            
            if ($absVariance > 10) {
                $severity = 'critical'; // Red
            } elseif ($absVariance >= 3) {
                $severity = 'warning'; // Yellow
            } elseif ($absVariance > 0) {
                $severity = 'minor'; // Light yellow
            }

            // Apply variance filter
            if ($this->varianceFilter === 'variance_only' && $variance == 0) {
                continue;
            }
            if ($this->varianceFilter === 'critical' && $severity !== 'critical') {
                continue;
            }

            $varianceData[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'category_name' => optional($product->category)->name ?? 'N/A',
                'stock_at_start' => $stockAtStart,
                'stock_in' => $stockIn,
                'stock_out' => $stockOut,
                'expected_stock' => $expectedStock,
                'actual_stock' => $actualStock,
                'variance' => $variance,
                'variance_percentage' => $expectedStock > 0 ? round(($variance / $expectedStock) * 100, 2) : 0,
                'severity' => $severity,
                'movement_count' => $movements->count(),
            ];
        }

        // Sort by absolute variance (biggest issues first)
        usort($varianceData, function ($a, $b) {
            return abs($b['variance']) <=> abs($a['variance']);
        });

        $this->varianceData = $varianceData;
    }

    public function getSummaryStats()
    {
        $totalProducts = count($this->varianceData);
        $productsWithVariance = collect($this->varianceData)->where('variance', '!=', 0)->count();
        $criticalVariances = collect($this->varianceData)->where('severity', 'critical')->count();
        $totalVariance = collect($this->varianceData)->sum('variance');

        return [
            'total_products' => $totalProducts,
            'products_with_variance' => $productsWithVariance,
            'critical_variances' => $criticalVariances,
            'total_variance' => $totalVariance,
        ];
    }

    public function render()
    {
        return view('livewire.reports.stock-variance-report', [
            'categories' => \App\Models\Category::orderBy('name')->get(),
            'stats' => $this->getSummaryStats(),
        ]);
    }
}
