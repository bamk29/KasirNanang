<?php

namespace App\Livewire\Reports;

use App\Models\TransactionDetail;
use App\Models\Product;
use Livewire\Component;
use Carbon\Carbon;
use Livewire\Attributes\Url;

class ComponentUsageReport extends Component
{
    #[Url]
    public $selectedDate;

    #[Url]
    public $storeFilter = 'all'; // all, bakso, nanang_store

    public $summary = [];
    public $componentUsageData = [];

    public function mount()
    {
        $this->selectedDate = Carbon::now()->format('Y-m-d');
        $this->runReport();
    }

    public function runReport()
    {
        $date = Carbon::parse($this->selectedDate);

        // Get all transaction details for the day
        $detailsQuery = TransactionDetail::whereHas('transaction', function ($q) use ($date) {
            $q->whereDate('created_at', $date)->where('status', 'completed');
        })->with(['product.bundleComponents', 'transaction']);

        // Apply store filter
        if ($this->storeFilter === 'bakso') {
            $detailsQuery->whereHas('product', function ($q) {
                $q->where('category_id', 1);
            });
        } elseif ($this->storeFilter === 'nanang_store') {
            $detailsQuery->whereHas('product', function ($q) {
                $q->where('category_id', '!=', 1);
            });
        }

        $details = $detailsQuery->get();

        // Track component usage
        $componentUsage = collect();

        foreach ($details as $detail) {
            $product = $detail->product;
            
            if ($product->isBundle()) {
                // Bundle sold - track component usage
                foreach ($product->bundleComponents as $component) {
                    $componentQty = $component->pivot->quantity * $detail->quantity;
                    
                    $item = $componentUsage->get($component->id, [
                        'product_id' => $component->id,
                        'product_name' => $component->name,
                        'direct_sales' => 0,
                        'bundle_usage' => 0,
                        'total_usage' => 0,
                        'bundles' => [],
                    ]);
                    
                    $item['bundle_usage'] += $componentQty;
                    $item['total_usage'] += $componentQty;
                    
                    // Track which bundles used this component
                    $bundleKey = $product->id;
                    if (!isset($item['bundles'][$bundleKey])) {
                        $item['bundles'][$bundleKey] = [
                            'bundle_name' => $product->name,
                            'bundles_sold' => 0,
                            'component_qty_per_bundle' => $component->pivot->quantity,
                            'total_component_used' => 0,
                        ];
                    }
                    $item['bundles'][$bundleKey]['bundles_sold'] += $detail->quantity;
                    $item['bundles'][$bundleKey]['total_component_used'] += $componentQty;
                    
                    $componentUsage->put($component->id, $item);
                }
            } else {
                // Simple product sold directly
                $item = $componentUsage->get($product->id, [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'direct_sales' => 0,
                    'bundle_usage' => 0,
                    'total_usage' => 0,
                    'bundles' => [],
                ]);
                
                $item['direct_sales'] += $detail->quantity;
                $item['total_usage'] += $detail->quantity;
                
                $componentUsage->put($product->id, $item);
            }
        }

        // Calculate percentages, get current stock, and calculate starting stock
        $this->componentUsageData = $componentUsage->map(function ($item) {
            // Get current stock for this component
            $product = Product::find($item['product_id']);
            $currentStock = $product ? $product->stock : 0;
            
            // Starting stock = current stock + total usage (what was sold/used today)
            $startingStock = $currentStock + $item['total_usage'];
            
            $item['current_stock'] = $currentStock;
            $item['starting_stock'] = $startingStock;
            $item['bundle_percentage'] = $item['total_usage'] > 0 
                ? round(($item['bundle_usage'] / $item['total_usage']) * 100, 1)
                : 0;
            return $item;
        })->sortByDesc('total_usage')->values()->all();

        // Summary
        $totalComponents = count($this->componentUsageData);
        $totalDirectSales = collect($this->componentUsageData)->sum('direct_sales');
        $totalBundleUsage = collect($this->componentUsageData)->sum('bundle_usage');
        $totalUsage = $totalDirectSales + $totalBundleUsage;

        $this->summary = [
            'total_components' => $totalComponents,
            'total_direct_sales' => $totalDirectSales,
            'total_bundle_usage' => $totalBundleUsage,
            'total_usage' => $totalUsage,
            'bundle_percentage' => $totalUsage > 0 ? round(($totalBundleUsage / $totalUsage) * 100, 1) : 0,
        ];
    }

    public function setStoreFilter($filter)
    {
        $this->storeFilter = $filter;
        $this->runReport();
    }

    public function render()
    {
        return view('livewire.reports.component-usage-report');
    }
}
