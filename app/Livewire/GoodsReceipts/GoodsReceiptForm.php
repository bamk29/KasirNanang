<?php

namespace App\Livewire\GoodsReceipts;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\Product;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GoodsReceiptForm extends Component
{
    // Form state
    public $receiptId;
    public $receipt_number;
    public $supplier_id;
    public $purchase_order_id;
    public $receipt_date;
    public $notes;
    public $total_amount = 0;
    public $is_finalized = false;

    // UI state
    public $items = [];
    public $suppliers = [];
    public $purchaseOrders = [];

    protected function rules()
    {
        return [
            'receipt_date' => 'required|date',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'purchase_order_id' => 'nullable|exists:purchase_orders,id',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.quantity_received' => 'required|numeric|min:0',
            'items.*.cost' => 'required|numeric|min:0',
            'items.*.retail_price' => 'required|numeric|min:0',
            'items.*.wholesale_price' => 'nullable|numeric|min:0',
            'items.*.wholesale_min_qty' => 'nullable|numeric|min:0',
        ];
    }

    public function mount($receiptId = null)
    {
        $this->suppliers = Supplier::orderBy('name')->get();
        $this->purchaseOrders = PurchaseOrder::whereIn('status', ['ordered', 'partially_received', 'received'])->orderBy('order_number')->get();

        if ($receiptId) {
            $receipt = GoodsReceipt::with('items.product')->findOrFail($receiptId);
            $this->receiptId = $receipt->id;
            $this->receipt_number = $receipt->receipt_number;
            $this->supplier_id = $receipt->supplier_id;
            $this->purchase_order_id = $receipt->purchase_order_id;
            $this->receipt_date = $receipt->receipt_date;
            $this->notes = $receipt->notes;
            $this->total_amount = $receipt->total_amount;
            $this->is_finalized = true; // Existing records are considered finalized

            foreach ($receipt->items as $item) {
                $this->items[] = [
                    'product_id' => $item->product_id,
                    'product_name' => $item->product->name,
                    'quantity_received' => $item->quantity_received,
                    'cost' => $item->cost,
                    'retail_price' => $item->product->retail_price,
                    'wholesale_price' => $item->product->wholesale_price,
                    'wholesale_min_qty' => $item->product->wholesale_min_qty,
                    'total_cost' => $item->total_cost,
                ];
            }
        } else {
            $this->receipt_date = now()->format('Y-m-d');
            
            // Check for po_id query parameter (but don't auto-load)
            if (request()->has('po_id')) {
                $this->purchase_order_id = request()->query('po_id');
            }
        }
    }

    public function updatedPurchaseOrderId($poId)
    {
        // Disabled auto-load - user must click "Tarik Data" button
        // This method kept for compatibility but does nothing
    }

    public function loadPOData()
    {
        if (!$this->purchase_order_id) {
            return;
        }

        $po = PurchaseOrder::with('items.product')->findOrFail($this->purchase_order_id);
        $this->supplier_id = $po->supplier_id;
        
        // Build transformed items array for Goods Receipt
        $transformedItems = [];

        foreach ($po->items as $poItem) {
            $unitType = $poItem->unit_type ?? 'unit';
            $itemsPerBox = $poItem->items_per_box ?? ($poItem->product->units_in_box ?? 1);
            
            // Calculate qty for display based on unit_type
            // If bought by box, database stores total units, need to calc back to qty box
            if ($unitType === 'box' && $itemsPerBox > 1) {
                $qtyOrdered = $poItem->quantity / $itemsPerBox; // 200 / 200 = 1
                $qtyReceived = $poItem->received_quantity / $itemsPerBox;
            } else {
                $qtyOrdered = $poItem->quantity;
                $qtyReceived = $poItem->received_quantity;
            }
            
            $remaining_qty = $qtyOrdered - $qtyReceived;
            
            if ($remaining_qty > 0) {
                $transformedItems[] = [
                    'product_id' => $poItem->product_id,
                    'product_name' => $poItem->product->name,
                    'po_quantity' => $qtyOrdered,
                    'quantity_received' => $remaining_qty,
                    'cost' => $poItem->cost,
                    'retail_price' => $poItem->product->retail_price,
                    'wholesale_price' => $poItem->product->wholesale_price,
                    'wholesale_min_qty' => $poItem->product->wholesale_min_qty,
                    'total_cost' => $remaining_qty * $poItem->cost,
                    'po_item_id' => $poItem->id,
                    'is_box' => $unitType === 'box',
                    'units_in_box' => $poItem->product->units_in_box ?? 1,
                ];
            }
        }
        
        // Set to property for backend access
        $this->items = $transformedItems;
        
        // Dispatch transformed items to frontend
        $this->dispatch('items-loaded', items: $transformedItems);
    }

    public function saveAsDraft()
    {
        $this->validate();

        DB::transaction(function () {
            $receipt = new GoodsReceipt();
            $receipt->fill($this->only(['supplier_id', 'purchase_order_id', 'receipt_date', 'notes']));
            $receipt->receipt_number = 'GR-' . now()->format('YmdHis');
            $receipt->user_id = Auth::id();
            $receipt->total_amount = $this->total_amount;
            $receipt->save();

            foreach ($this->items as $itemData) {
                // Save receipt items only (no stock update)
                $receipt->items()->create([
                    'product_id' => $itemData['product_id'],
                    'quantity_received' => $itemData['quantity_received'],
                    'cost' => $itemData['cost'],
                    'total_cost' => $itemData['total_cost'],
                ]);
            }
        });

        session()->flash('message', 'Draft penerimaan barang berhasil disimpan. Stok belum diperbarui.');
        return redirect()->route('goods-receipts.index');
    }

    public function saveAsReceived()
    {
        $this->validate();

        DB::transaction(function () {
            $receipt = new GoodsReceipt();
            $receipt->fill($this->only(['supplier_id', 'purchase_order_id', 'receipt_date', 'notes']));
            $receipt->receipt_number = 'GR-' . now()->format('YmdHis');
            $receipt->user_id = Auth::id();
            $receipt->total_amount = $this->total_amount;
            $receipt->save();

            foreach ($this->items as $itemData) {
                // 1. Create Receipt Item
                $receipt->items()->create([
                    'product_id' => $itemData['product_id'],
                    'quantity_received' => $itemData['quantity_received'],
                    'cost' => $itemData['cost'],
                    'total_cost' => $itemData['total_cost'],
                ]);

                // 2. Update Product Stock & Cost
                $product = Product::find($itemData['product_id']);
                if ($product) {
                    // Use quantity_received directly (already calculated in frontend)
                    $actualStock = $itemData['quantity_received'];

                    // Update prices
                    $product->cost_price = $itemData['cost'];
                    $product->retail_price = $itemData['retail_price'];
                    $product->wholesale_price = $itemData['wholesale_price'] ?? 0;
                    $product->wholesale_min_qty = $itemData['wholesale_min_qty'] ?? 0;
                    
                    if ($product->units_in_box > 1) {
                        $product->box_cost = $itemData['cost'] * $product->units_in_box;
                    }

                    // Update stock using adjustStock (saves product automatically)
                    $isBox = $itemData['is_box'] ?? false;
                    $product->adjustStock(
                        $actualStock, 
                        'purchase', 
                        'Received from ' . $receipt->receipt_number . ($isBox ? ' (Box)' : ' (Unit)'), 
                        $receipt->id
                    );
                }

                // 3. Update PO Item received quantity if applicable
                if ($this->purchase_order_id && isset($itemData['po_item_id'])) {
                    $poItem = \App\Models\PurchaseOrderItem::find($itemData['po_item_id']);
                    if ($poItem) {
                        // Convert quantity_received back to total units for DB
                        // Because DB stores total units, not box qty
                        $unitType = $poItem->unit_type ?? 'unit';
                        $itemsPerBox = $poItem->items_per_box ?? 1;
                        
                        if ($unitType === 'box' && $itemsPerBox > 1) {
                            // quantity_received from frontend is already in units
                            // So use it directly
                            $poItem->increment('received_quantity', $itemData['quantity_received']);
                        } else {
                            $poItem->increment('received_quantity', $itemData['quantity_received']);
                        }
                    }
                }
            }

            // 4. Update PO status if applicable
            if ($this->purchase_order_id) {
                $po = PurchaseOrder::with('items')->find($this->purchase_order_id);
                if ($po) {
                    $all_items_fully_received = $po->items->every(fn($item) => $item->received_quantity >= $item->quantity);
                    $po->update([
                        'status' => $all_items_fully_received ? 'received' : 'partially_received'
                    ]);
                }
            }

            // Note: No financial transaction logged (user will input manually)
        });

        session()->flash('message', 'Penerimaan barang berhasil disimpan dan stok telah diperbarui.');
        return redirect()->route('goods-receipts.index');
    }

    public function render()
    {
        return view('livewire.goods-receipts.form');
    }
}
