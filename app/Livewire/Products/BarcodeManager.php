<?php

namespace App\Livewire\Products;

use App\Models\Product;
use Illuminate\Support\Facades\Http;
use Livewire\Component;
use Livewire\WithPagination;

class BarcodeManager extends Component
{
    use WithPagination;

    // List Properties
    public $search = '';

    // Single Product Mode Properties
    public $selectedProduct = null;
    public $productSearch = '';
    public $scannedBarcode = '';
    public $isScanningProduct = false; // State to toggle focus
    public $productsList = [];

    // Updates query string to keep search in URL
    protected $queryString = [
        'search' => ['except' => ''],
        'page' => ['except' => 1]
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }
    
    // --- Single Product Logic ---

    public function updatedProductSearch($value)
    {
        if (strlen($value) >= 2) {
            $this->productsList = Product::where('name', 'like', '%' . $value . '%')
                ->orWhere('code', 'like', '%' . $value . '%')
                ->take(10)
                ->get();
        } else {
            $this->productsList = [];
        }
    }

    public function selectProduct($productId)
    {
        $this->selectedProduct = Product::find($productId);
        $this->productSearch = ''; // Clear search
        $this->productsList = [];
        $this->scannedBarcode = ''; // Reset barcode field for new input
        
        // Auto focus ke field barcode (handled by view x-init/watch)
        $this->dispatch('product-selected'); 
    }

    public function updateSingleBarcode()
    {
        if (!$this->selectedProduct) return;
        
        $newCode = trim($this->scannedBarcode);
        
        if (empty($newCode)) return;

        // Check uniqueness
        $exists = Product::where('code', $newCode)
            ->where('id', '!=', $this->selectedProduct->id)
            ->exists();

        if ($exists) {
            $this->dispatch('show-alert', ['type' => 'error', 'message' => "Barcode '$newCode' sudah digunakan!"]);
            $this->scannedBarcode = ''; // Clear to retry
            return;
        }

        // Save
        $this->selectedProduct->code = $newCode;
        $this->selectedProduct->save();

        $this->dispatch('show-alert', ['type' => 'success', 'message' => "Barcode tersimpan: {$this->selectedProduct->name}"]);
        
        // Optional: Reset selection or stay? 
        // User request: "bisa single produk ... scaner bisa mengisi otomatis langsung simpan".
        // Usually better to clear to process next product immediately?
        // Let's keep product selected to allow printing immediately, but maybe user wants next?
        // I'll keep it selected so they can verify/print, but clear barcode input? 
        // Or actually, if 'filling barcode' is the goal, maybe we are done with this product.
        // Let's keep it selected for now to allow Print Label action.
    }

    public function resetSelection()
    {
        $this->selectedProduct = null;
        $this->productSearch = '';
        $this->scannedBarcode = '';
        $this->productsList = [];
    }

    // --- End Single Product Logic ---

    public function updateBarcode($productId, $newCode)
    {
        $product = Product::find($productId);
        
        if (!$product) {
            $this->dispatch('show-alert', ['type' => 'error', 'message' => 'Produk tidak ditemukan.']);
            return;
        }

        // Validate unique code, ignoring current product
        $exists = Product::where('code', $newCode)
            ->where('id', '!=', $productId)
            ->exists();

        if ($exists) {
            $this->dispatch('show-alert', ['type' => 'error', 'message' => "Barcode '$newCode' sudah digunakan produk lain."]);
            return; // Don't update
        }

        $product->code = $newCode;
        $product->save();

        $this->dispatch('show-alert', ['type' => 'success', 'message' => "Barcode untuk {$product->name} berhasil disimpan."]);
    }

    public function printLabel($productId)
    {
        $product = Product::find($productId);
        if (!$product) return;

        $printData = [
            'printType' => 'priceLabel',
            'product' => [
                'name' => $product->name,
                'code' => $product->code,
                'price' => $product->retail_price,
            ]
        ];

        try {
            Http::timeout(5)->post('http://localhost:8000/print', $printData);
            $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Label harga dikirim ke printer.']);
        } catch (\Exception $e) {
            $this->dispatch('show-alert', ['type' => 'error', 'message' => 'Gagal koneksi ke Printer Server (Port 8000).']);
        }
    }

    public function printQR($productId)
    {
        $product = Product::find($productId);
        if (!$product) return;

        $printData = [
            'printType' => 'qrLabel',
            'product' => [
                'name' => $product->name,
                'code' => $product->code,
                'price' => $product->retail_price,
            ]
        ];

        try {
            Http::timeout(5)->post('http://localhost:8000/print', $printData);
            $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Label QR dikirim ke printer.']);
        } catch (\Exception $e) {
            $this->dispatch('show-alert', ['type' => 'error', 'message' => 'Gagal koneksi ke Printer Server.']);
        }
    }

    public function render()
    {
        $products = Product::query()
            ->when($this->search, function ($query) {
                // Search by name or code
                $query->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('code', 'like', '%' . $this->search . '%');
            })
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.products.barcode-manager', [
            'products' => $products
        ]);
    }
}
