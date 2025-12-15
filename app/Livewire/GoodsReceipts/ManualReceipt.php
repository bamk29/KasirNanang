<?php

namespace App\Livewire\GoodsReceipts;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class ManualReceipt extends Component
{
    public $product_id;
    public $product_name;
    public $current_stock = 0;
    public $supplier_id; // Added
    
    public $quantity = 0;
    public $cost_price = 0;
    public $retail_price = 0;
    public $wholesale_price;
    public $wholesale_min_qty;
    public $box_cost;
    public $units_in_box;
    public $notes;
    
    // Computed properties
    public $current_cost = 0;
    public $current_retail = 0;
    public $current_wholesale = 0;

    protected $rules = [
        'product_id' => 'required|exists:products,id',
        'supplier_id' => 'nullable|exists:suppliers,id', // Added
        'quantity' => 'required|numeric|min:0.01',
        'cost_price' => 'required|numeric|min:0',
        'retail_price' => 'required|numeric|min:0|gte:cost_price',
        'wholesale_price' => 'nullable|numeric|min:0',
        'wholesale_min_qty' => 'nullable|integer|min:1',
        'box_cost' => 'nullable|numeric|min:0',
        'units_in_box' => 'nullable|integer|min:1',
        'notes' => 'nullable|string|max:500',
    ];

    protected $messages = [
        'product_id.required' => 'Pilih produk terlebih dahulu',
        'quantity.required' => 'Kuantitas harus diisi',
        'quantity.min' => 'Kuantitas minimal 0.01',
        'cost_price.required' => 'Harga modal harus diisi',
        'cost_price.min' => 'Harga modal harus lebih dari 0',
        'retail_price.required' => 'Harga jual harus diisi',
        'retail_price.gte' => 'Harga jual harus lebih besar atau sama dengan harga modal',
    ];

    public function selectProduct(
        $productId, 
        $productName, 
        $currentStock = 0,
        $costPrice = null,
        $retailPrice = null,
        $wholesalePrice = null,
        $wholesaleMinQty = null,
        $boxCost = null,
        $unitsInBox = null
    ) {
        $product = Product::findOrFail($productId);
        
        $this->product_id = $productId;
        $this->product_name = $productName;
        $this->current_stock = $currentStock;
        
        // Load current prices for reference
        $this->current_cost = $product->cost_price ?? 0;
        $this->current_retail = $product->retail_price ?? 0;
        $this->current_wholesale = $product->wholesale_price ?? 0;
        
        // Pre-fill with current prices from database
        $this->cost_price = $costPrice ?? $product->cost_price ?? 0;
        $this->retail_price = $retailPrice ?? $product->retail_price ?? 0;
        $this->wholesale_price = $wholesalePrice ?? $product->wholesale_price;
        $this->wholesale_min_qty = $wholesaleMinQty ?? $product->wholesale_min_qty;
        $this->box_cost = $boxCost ?? $product->box_cost;
        $this->units_in_box = $unitsInBox ?? $product->units_in_box;
        
        // Dispatch event to trigger focus
        $this->dispatch('product-selected');
    }

    public function getTotalCostProperty()
    {
        return $this->quantity * $this->cost_price;
    }

    public function getRetailMarginProperty()
    {
        if ($this->cost_price <= 0) return 0;
        return (($this->retail_price - $this->cost_price) / $this->cost_price) * 100;
    }

    public function getWholesaleMarginProperty()
    {
        if ($this->cost_price <= 0 || !$this->wholesale_price) return 0;
        return (($this->wholesale_price - $this->cost_price) / $this->cost_price) * 100;
    }

    public function save()
    {
        $this->validate();

        DB::beginTransaction();

        try {
            $product = Product::findOrFail($this->product_id);
            $oldStock = $product->stock;
            $newStock = $oldStock + $this->quantity;

            // Round cost price to avoid messy decimals (round UP to prevent loss)
            $roundedCostPrice = ceil($this->cost_price);

            // Update product stock and prices
            $product->update([
                'stock' => $newStock,
                'cost_price' => $roundedCostPrice,
                'retail_price' => $this->retail_price,
                'wholesale_price' => $this->wholesale_price,
                'wholesale_min_qty' => $this->wholesale_min_qty,
                'box_cost' => $this->box_cost,
                'units_in_box' => $this->units_in_box,
            ]);

            // Generate receipt number
            $receiptNumber = 'MR-' . date('Ymd') . '-' . str_pad(
                \App\Models\GoodsReceipt::whereDate('created_at', today())->count() + 1, 
                4, 
                '0', 
                STR_PAD_LEFT
            );

            // Create goods receipt record
            $goodsReceipt = \App\Models\GoodsReceipt::create([
                'receipt_number' => $receiptNumber,
                'supplier_id' => $this->supplier_id,
                'purchase_order_id' => null, // Manual receipt has no PO
                'user_id' => auth()->id(),
                'receipt_date' => now(),
                'total_amount' => $this->quantity * $roundedCostPrice,
                'notes' => $this->notes,
            ]);

            // Create goods receipt item
            \App\Models\GoodsReceiptItem::create([
                'goods_receipt_id' => $goodsReceipt->id,
                'product_id' => $this->product_id,
                'quantity_ordered' => $this->quantity,
                'quantity_received' => $this->quantity,
                'cost' => $roundedCostPrice,
                'total_cost' => $this->quantity * $roundedCostPrice,
            ]);

            // Create stock movement (linked to goods receipt)
            StockMovement::create([
                'product_id' => $this->product_id,
                'type' => 'manual_receipt',
                'quantity' => $this->quantity,
                'stock_before' => $oldStock,
                'stock_after' => $newStock,
                'description' => sprintf(
                    'Manual Receipt #%s - Terima: %s unit @ %s%s',
                    $receiptNumber,
                    number_format($this->quantity, 2),
                    number_format($this->cost_price, 0, ',', '.'),
                    $this->notes ? ' | ' . $this->notes : ''
                ),
                'reference_id' => $goodsReceipt->id,
                'user_id' => auth()->id(),
            ]);

            DB::commit();

            // Dispatch success alert
            $this->dispatch('show-alert', [
                'type' => 'success',
                'message' => sprintf(
                    'Berhasil menerima %s unit %s. Receipt: %s',
                    number_format($this->quantity, 2),
                    $product->name,
                    $receiptNumber
                )
            ]);

            $this->resetForm();

        } catch (\Exception $e) {
            DB::rollBack();

            $this->dispatch('show-alert', [
                'type' => 'error',
                'message' => 'Gagal menyimpan: ' . $e->getMessage()
            ]);
        }
    }

    public function resetForm()
    {
        $this->reset([
            'product_id',
            'product_name',
            'current_stock',
            'supplier_id', // Added
            'quantity',
            'cost_price',
            'retail_price',
            'wholesale_price',
            'wholesale_min_qty',
            'box_cost',
            'units_in_box',
            'notes',
            'current_cost',
            'current_retail',
            'current_wholesale',
        ]);
    }

    public function getSuppliersProperty()
    {
        return \App\Models\Supplier::orderBy('name')->get();
    }

    public function getRecentReceiptsProperty()
    {
        return \App\Models\GoodsReceipt::where('purchase_order_id', null) // Manual receipts only
            ->with(['supplier', 'items.product'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
    }

    public function render()
    {
        return view('livewire.goods-receipts.manual-receipt');
    }
}
