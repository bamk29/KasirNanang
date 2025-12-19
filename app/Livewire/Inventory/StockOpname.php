<?php

namespace App\Livewire\Inventory;

use Livewire\Component;
use App\Models\Product;
use App\Models\TransactionDetail;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class StockOpname extends Component
{
    public $categoryFilter = 'all';
    public $searchTerm = '';
    public $periodType = 'today'; // Default to today
    public $startDate;
    public $endDate;
    
    // Array to store physical count inputs [product_id => quantity]
    public $physicalCounts = [];
    
    // Array to store selected products for batch save
    public $selectedProducts = [];

    // New stock filter
    public $stockFilter = 'all'; // all, low_stock
    
    public function mount()
    {
        $this->setPeriod('today');
    }
    
    public function setPeriod($type)
    {
        $this->periodType = $type;
        
        switch($type) {
            case 'today':
                $this->startDate = now()->startOfDay()->format('Y-m-d H:i:s');
                $this->endDate = now()->endOfDay()->format('Y-m-d H:i:s');
                break;
                
            case '7days':
                $this->startDate = now()->subDays(7)->startOfDay()->format('Y-m-d H:i:s');
                $this->endDate = now()->endOfDay()->format('Y-m-d H:i:s');
                break;
                
            case '30days':
                $this->startDate = now()->subDays(30)->startOfDay()->format('Y-m-d H:i:s');
                $this->endDate = now()->endOfDay()->format('Y-m-d H:i:s');
                break;
                
            case 'custom':
                // User will set dates manually
                if (!$this->startDate) {
                    $this->startDate = now()->subDays(7)->startOfDay()->format('Y-m-d H:i:s');
                }
                if (!$this->endDate) {
                    $this->endDate = now()->endOfDay()->format('Y-m-d H:i:s');
                }
                break;
        }
    }

    public function getProductsProperty()
    {
        $query = Product::query()
            ->where('product_type', '!=', 'bundle')
            ->with(['category', 'stockMovements' => function($q) {
                $q->where('type', 'stock_opname')
                  ->latest()
                  ->limit(1);
            }]);
        
        // Apply category filter
        if ($this->categoryFilter === 'giling_bakso') {
            $query->where('category_id', 1);
        } elseif ($this->categoryFilter === 'nanang_store') {
            $query->where('category_id', '!=', 1);
        }
        
        // Apply search filter
        if ($this->searchTerm) {
            $query->where(function($q) {
                $q->where('name', 'like', '%' . $this->searchTerm . '%')
                  ->orWhere('code', 'like', '%' . $this->searchTerm . '%');
            });
        }
        
        $products = $query->get();
        
        // Calculate sold quantity and expected stock for each product
        $mapped = $products->map(function($product) {
            $sold = (float) $this->getProductSold($product->id);
            $stockSystem = (float) $product->stock;
            $expected = $stockSystem - $sold;
            
            // Get physical count if entered
            $physicalCount = isset($this->physicalCounts[$product->id]) ? (float) $this->physicalCounts[$product->id] : null;
            $gap = $physicalCount !== null ? ($physicalCount - $expected) : null;
            
            // Get last opname date
            $lastOpname = $product->stockMovements->first();
            $lastOpnameDate = $lastOpname ? $lastOpname->created_at : null;
            
            return (object) [
                'id' => $product->id,
                'name' => $product->name,
                'code' => $product->code,
                'category_name' => $product->category->name ?? '',
                'stock_system' => $stockSystem,
                'sold' => $sold,
                'expected' => $expected,
                'physical_count' => $physicalCount,
                'gap' => $gap,
                'last_opname' => $lastOpnameDate,
            ];
        });

        // Filter by stock level if requested
        if ($this->stockFilter === 'low_stock') {
            $mapped = $mapped->filter(function($product) {
                return $product->stock_system > 0 && $product->stock_system < 10;
            });
        }
        
        // Sort by sold quantity descending (most sold first)
        return $mapped->sortByDesc('sold')->values();
    }
    
    protected function getProductSold($productId)
    {
        return TransactionDetail::where('product_id', $productId)
            ->whereHas('transaction', function($query) {
                $query->where('status', 'completed')
                      ->whereBetween('created_at', [$this->startDate, $this->endDate]);
            })
            ->sum('quantity');
    }
    
    public function saveOpname()
    {
        if (empty($this->selectedProducts)) {
            $this->dispatch('show-alert', [
                'type' => 'error',
                'message' => 'Pilih minimal 1 produk untuk disimpan'
            ]);
            return;
        }
        
        DB::beginTransaction();
        
        try {
            $updatedCount = 0;
            
            foreach ($this->selectedProducts as $productId) {
                // Skip if no physical count entered
                if (!isset($this->physicalCounts[$productId])) {
                    continue;
                }
                
                $product = Product::findOrFail($productId);
                $physicalCount = $this->physicalCounts[$productId];
                $oldStock = $product->stock;
                $difference = $physicalCount - $oldStock;
                
                // Update product stock
                $product->update(['stock' => $physicalCount]);
                
                // Create stock movement record
                StockMovement::create([
                    'product_id' => $productId,
                    'type' => 'stock_opname',
                    'quantity' => $difference,
                    'stock_before' => $oldStock,
                    'stock_after' => $physicalCount,
                    'description' => sprintf(
                        'Stok Opname (%s) - Stok fisik: %d, Expected: %d, Gap: %+d',
                        $this->periodType === 'today' ? 'Hari Ini' : ucfirst($this->periodType),
                        $physicalCount,
                        $oldStock - $this->getProductSold($productId),
                        $difference
                    ),
                    'reference_id' => null,
                    'user_id' => auth()->id(),
                ]);
                
                $updatedCount++;
            }
            
            DB::commit();
            
            // Reset selections and counts
            $this->selectedProducts = [];
            $this->physicalCounts = [];
            
            // Dispatch SweetAlert success
            $this->dispatch('show-alert', [
                'type' => 'success',
                'message' => "Berhasil memperbarui stok {$updatedCount} produk"
            ]);
            
            // Dispatch event to clear Alpine state (input fields)
            $this->dispatch('opname-saved');
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            $this->dispatch('show-alert', [
                'type' => 'error',
                'message' => 'Gagal menyimpan: ' . $e->getMessage()
            ]);
        }
    }
    
    public function render()
    {
        return view('livewire.inventory.stock-opname', [
            'products' => $this->products
        ]);
    }
}
