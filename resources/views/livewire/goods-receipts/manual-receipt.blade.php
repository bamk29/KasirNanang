<div class="min-h-screen bg-slate-50 pb-20" 
     x-data="{
         isScanning: false,
         handleKeyPress(event) {
             if (event.key === 'Enter' && event.target.id !== 'productSearch') {
                 this.isScanning = true;
                 setTimeout(() => this.isScanning = false, 2000);
             }
         }
     }" 
     @keypress.window="handleKeyPress"
     @product-selected.window="
         setTimeout(() => {
             const input = document.getElementById('quantityInput');
             if (input) {
                 input.focus();
                 input.select();
             }
         }, 100);
     ">

    <div class="max-w-4xl mx-auto px-1 sm:px-1 lg:px-1 py-1">
        
        <!-- Scanning Indicator -->
        <div class="mb-1 h-1 flex items-center">
            <div x-show="isScanning" x-transition class="w-full p-3 rounded-xl bg-blue-50 border border-blue-200 text-blue-700 flex items-center gap-2">
                <svg class="w-5 h-5 animate-pulse" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M2 5a2 2 0 012-2h12a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V5zm3.293 1.293a1 1 0 011.414 0l3 3a1 1 0 010 1.414l-3 3a1 1 0 01-1.414-1.414L7.586 10 5.293 7.707a1 1 0 010-1.414zM11 12a1 1 0 100 2h3a1 1 0 100-2h-3z" clip-rule="evenodd"/>
                </svg>
                <span class="font-medium">Scanner aktif - Scan barcode produk</span>
            </div>
        </div>

        <!-- Product Search -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 mb-6"
             x-data="{
                 search: '',
                 products: [],
                 isSearching: false,
                 
                 async searchProducts() {
                     if (this.search.length < 2) {
                         this.products = [];
                         return;
                     }
                     
                     this.isSearching = true;
                     try {
                         const response = await fetch(`/api/products?q=${encodeURIComponent(this.search)}`, {
                             headers: {
                                 'Accept': 'application/json',
                                 'X-Requested-With': 'XMLHttpRequest'
                             }
                         });
                         
                         if (response.ok) {
                             this.products = await response.json();
                             if (this.products.length === 1) {
                                 this.selectProduct(this.products[0]);
                             }
                         }
                     } catch (error) {
                         console.error('Search error:', error);
                     } finally {
                         this.isSearching = false;
                     }
                 },
                 
                 selectProduct(product) {
                     this.search = product.name;
                     this.products = [];
                     
                     // Blur search input (release cursor)
                     if (this.$refs.searchInput) {
                         this.$refs.searchInput.blur();
                     }
                     
                     // Call Livewire to populate form
                     $wire.selectProduct(product.id, product.name, product.stock);
                 },
                 
                 focusQuantity() {
                     // Will be called by Livewire event
                     setTimeout(() => {
                         const input = document.getElementById('quantityInput');
                         if (input) {
                             input.focus();
                             input.select();
                         }
                     }, 100);
                 },
                 
                 clear() {
                     this.search = '';
                     this.products = [];
                     $wire.resetForm();
                 }
             }">
            <label class="block text-sm font-medium text-slate-700 mb-2">Cari Produk</label>
            <div class="flex gap-2">
                <div class="flex-1 relative">
                    <input type="text" 
                        id="productSearch"
                        x-ref="searchInput"
                        x-model="search"
                        @input.debounce.300ms="searchProducts()"
                        placeholder="Ketik nama atau scan barcode..."
                        class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring focus:ring-blue-200 pr-10">
                    
                    <!-- Loading spinner -->
                    <div x-show="isSearching" class="absolute inset-y-0 right-0 flex items-center pr-3">
                        <svg class="animate-spin h-5 w-5 text-blue-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>
                    
                    <!-- Autocomplete dropdown -->
                    <div x-show="products.length > 0" x-cloak class="absolute z-50 mt-1 w-full bg-white rounded-xl shadow-xl border border-slate-200 max-h-60 overflow-y-auto">
                        <template x-for="product in products" :key="product.id">
                            <button type="button" 
                                @click="selectProduct(product)"
                                class="w-full text-left px-4 py-3 hover:bg-slate-50 transition-colors border-b border-slate-100 last:border-0 group">
                                <div class="font-medium text-slate-800 group-hover:text-blue-600" x-text="product.name"></div>
                                <div class="text-xs text-slate-500">
                                    Stok: <span class="font-bold" x-text="product.stock"></span>
                                    <span x-show="product.code" class="ml-2 text-slate-400">| Kode: <span x-text="product.code"></span></span>
                                </div>
                            </button>
                        </template>
                    </div>
                </div>
                
                <button @click="clear()" type="button" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            
            @error('product_id')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        @if($product_id)
            <!-- 2 Column Cards -->
            <div class="grid md:grid-cols-2 gap-4 mb-4">
                
                <!-- Left Card: Form Inputs -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
                    <h3 class="text-lg font-bold text-slate-800 mb-4 pb-2 border-b">Input Penerimaan</h3>
                    
                    <!-- Selected Product -->
                    <div class="mb-4 p-3 bg-blue-50 rounded-lg">
                        <div class="font-semibold text-blue-900 text-sm">{{ $product_name }}</div>
                        <div class="text-xs text-blue-700 mt-1">Stok: <span class="font-bold">{{ number_format($current_stock, 2) }}</span></div>
                    </div>

                    <!-- Supplier -->
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Supplier (Opsional)</label>
                        <select wire:model="supplier_id" class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring focus:ring-blue-200 text-sm">
                            <option value="">- Pilih Supplier -</option>
                            @foreach($this->suppliers as $supplier)
                                <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Dari supplier mana barang ini diterima?</p>
                    </div>

                    <!-- Quantity -->
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jumlah *</label>
                        <input type="number" 
                            id="quantityInput"
                            wire:model.live="quantity" 
                            step="0.01" 
                            placeholder="0"
                            class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring focus:ring-blue-200">
                        @error('quantity')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                        @if($quantity > 0)
                            <p class="mt-1 text-xs text-slate-500">
                                Stok baru: <span class="font-bold text-blue-600">{{ number_format($current_stock + $quantity, 2) }}</span>
                            </p>
                        @endif
                    </div>

                    <!-- Box Calculator -->
                    <div class="mb-3 p-3 bg-slate-50 rounded-lg" 
                         x-data="{ 
                             boxCost: @entangle('box_cost'),
                             unitsInBox: @entangle('units_in_box'),
                             calculateCost() {
                                 if (this.boxCost > 0 && this.unitsInBox > 0) {
                                     // Round UP to nearest 10
                                     let unitCost = this.boxCost / this.unitsInBox;
                                     let rounded = Math.ceil(unitCost / 10) * 10;
                                     $wire.set('cost_price', rounded);
                                 }
                             }
                         }">
                        <label class="block text-sm font-medium text-slate-700 mb-2">Kalkulator Box</label>
                        <div class="grid grid-cols-2 gap-2 mb-2">
                            <input type="number" x-model="boxCost" step="0.01" 
                                placeholder="Harga Box"
                                class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring focus:ring-blue-200">
                            <input type="number" x-model="unitsInBox" 
                                placeholder="Unit/Box"
                                class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring focus:ring-blue-200">
                        </div>
                        <button type="button" @click="calculateCost()" 
                            x-show="boxCost > 0 && unitsInBox > 0"
                            class="w-full bg-emerald-500 text-white px-3 py-1.5 rounded-lg hover:bg-emerald-600 text-xs font-medium">
                            ↓ Atur ke Harga Modal (dibulatkan)
                        </button>
                        <template x-if="boxCost > 0 && unitsInBox > 0">
                            <div class="mt-2 text-xs text-blue-700">
                                Per unit: <span class="font-bold" x-text="Math.ceil((boxCost / unitsInBox) / 10) * 10"></span>
                                <span class="text-slate-500 ml-1">(dibulatkan ke puluhan)</span>
                            </div>
                        </template>
                    </div>

                    <!-- Cost Price -->
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Harga Modal *</label>
                        <input type="number" wire:model.live="cost_price" step="0.01" 
                            placeholder="0"
                            class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring focus:ring-blue-200">
                        @error('cost_price')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                        @if($quantity > 0 && $cost_price > 0)
                            <p class="mt-1 text-xs text-slate-600">
                                Total: <span class="font-bold">{{ number_format($this->totalCost, 0, ',', '.') }}</span>
                            </p>
                        @endif
                    </div>

                    <!-- Notes -->
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Catatan</label>
                        <textarea wire:model="notes" rows="2" 
                            placeholder="Supplier, no. surat jalan..." 
                            class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring focus:ring-blue-200 text-sm"></textarea>
                    </div>
                </div>

                <!-- Right Card: Prices -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
                    <h3 class="text-lg font-bold text-slate-800 mb-4 pb-2 border-b">Harga Jual</h3>

                    <!-- Retail Price -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Eceran *</label>
                        <input type="number" wire:model.live="retail_price" step="0.01" 
                            placeholder="0"
                            class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring focus:ring-blue-200">
                        @if($cost_price > 0)
                            <p class="mt-1 text-xs text-blue-600">
                                💡 Min. 10%: {{ number_format($cost_price * 1.1, 0, ',', '.') }}
                            </p>
                        @endif
                        @error('retail_price')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                        @if($retail_price > 0 && $cost_price > 0)
                            <div class="mt-2 p-2 rounded-lg text-center {{ $this->retailMargin >= 10 ? 'bg-green-50' : ($this->retailMargin > 0 ? 'bg-yellow-50' : 'bg-red-50') }}">
                                <span class="text-xs {{ $this->retailMargin >= 10 ? 'text-green-700' : ($this->retailMargin > 0 ? 'text-yellow-700' : 'text-red-700') }}">
                                    Margin: <span class="font-bold">{{ number_format($this->retailMargin, 1) }}%</span>
                                    @if($this->retailMargin >= 10) ✅ @elseif($this->retailMargin > 0) ⚠️ @else ❌ @endif
                                </span>
                            </div>
                        @endif
                    </div>

                    <!-- Wholesale Price -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Grosir (Opsional)</label>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" wire:model.live="wholesale_price" step="0.01" 
                                placeholder="Harga"
                                class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring focus:ring-blue-200">
                            <input type="number" wire:model="wholesale_min_qty" 
                                placeholder="Min Qty"
                                class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring focus:ring-blue-200">
                        </div>
                        @if($wholesale_price > 0 && $cost_price > 0)
                            <p class="mt-2 text-xs text-center {{ $this->wholesaleMargin >= 5 ? 'text-green-600' : 'text-yellow-600' }}">
                                Margin: <span class="font-bold">{{ number_format($this->wholesaleMargin, 1) }}%</span>
                            </p>
                        @endif
                    </div>

                    <!-- Actions -->
                    <div class="flex gap-2 mt-6">
                        <button wire:click="save" type="button" 
                            class="flex-1 bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 font-medium text-sm flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                            Simpan
                        </button>
                        <button wire:click="resetForm" type="button" 
                            class="px-4 py-2 border border-slate-300 bg-white text-slate-700 rounded-lg hover:bg-slate-50 text-sm">
                            Reset
                        </button>
                    </div>
                </div>
            </div>
        @else
            <!-- Empty State -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-12 text-center">
                <svg class="w-16 h-16 mx-auto text-slate-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
                <h3 class="text-lg font-semibold text-slate-700 mb-2">Pilih Produk</h3>
                <p class="text-sm text-slate-500">Cari produk menggunakan search box di atas atau scan barcode</p>
            </div>
        @endif

        <!-- History Table -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 mt-4">
            <h3 class="text-lg font-bold text-slate-800 mb-4 pb-2 border-b">History Penerimaan Manual</h3>
            
            @if($this->recentReceipts->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-slate-600">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold">No. Receipt</th>
                                <th class="px-3 py-2 text-left font-semibold">Waktu</th>
                                <th class="px-3 py-2 text-left font-semibold">Supplier</th>
                                <th class="px-3 py-2 text-left font-semibold">Produk</th>
                                <th class="px-3 py-2 text-right font-semibold">Qty</th>
                                <th class="px-3 py-2 text-right font-semibold">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($this->recentReceipts as $receipt)
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-3 py-2 font-medium text-blue-600">
                                        {{ $receipt->receipt_number }}
                                    </td>
                                    <td class="px-3 py-2 text-slate-600 whitespace-nowrap">
                                        {{ $receipt->created_at->format('d M, H:i') }}
                                    </td>
                                    <td class="px-3 py-2 text-slate-700">
                                        {{ $receipt->supplier?->name ?? '-' }}
                                    </td>
                                    <td class="px-3 py-2">
                                        @foreach($receipt->items as $item)
                                            @if($item->product)
                                                <div class="font-medium text-slate-800">{{ $item->product->name }}</div>
                                                <div class="text-xs text-slate-500">{{ $item->product->code }}</div>
                                            @else
                                                <div class="text-xs text-slate-400 italic">Produk tidak ditemukan</div>
                                            @endif
                                        @endforeach
                                    </td>
                                    <td class="px-3 py-2 text-right font-medium text-slate-800">
                                        @foreach($receipt->items as $item)
                                            {{ number_format($item->quantity_received, 2) }}
                                        @endforeach
                                    </td>
                                    <td class="px-3 py-2 text-right font-medium text-slate-800">
                                        {{ number_format($receipt->total_amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-8 text-slate-500">
                    <svg class="w-12 h-12 mx-auto mb-2 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <p class="text-sm">Belum ada penerimaan manual</p>
                </div>
            @endif
        </div>
    </div>
</div>
