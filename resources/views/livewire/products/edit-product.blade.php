<div x-data="productFormScanner()" x-init="init()" class="p-4 sm:p-6 lg:p-8">
    <div class="mb-6">
        <h2 class="text-2xl font-semibold text-gray-900">Ubah Data Produk</h2>
        <a href="{{ route('products.index') }}" class="text-sm text-blue-600 hover:text-blue-700">&larr; Kembali ke Daftar Produk</a>
    </div>

    <form wire:submit.prevent="save" class="space-y-8">
        <!-- Informasi Dasar -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-medium leading-6 text-gray-900 mb-6">Informasi Dasar</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Product Type Selector (Editable with Warning) -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tipe Produk</label>
                    <div class="flex gap-4 mb-2">
                        <label class="inline-flex items-center">
                            <input type="radio" wire:model.live="product_type" value="simple" class="form-radio text-blue-600">
                            <span class="ml-2">Produk Biasa</span>
                        </label>
                        <label class="inline-flex items-center">
                            <input type="radio" wire:model.live="product_type" value="bundle" class="form-radio text-blue-600">
                            <span class="ml-2">Paket/Bundle</span>
                        </label>
                    </div>
                    <div class="p-3 bg-yellow-50 border border-yellow-200 rounded-md">
                        <p class="text-xs text-yellow-800">
                            <strong>⚠️ Perhatian:</strong> 
                            @if($product_type === 'simple')
                                Mengubah ke Bundle akan menghapus komponen lama (jika ada) dan Anda harus setup ulang.
                            @else
                                Mengubah ke Simple akan menghapus semua komponen dan Anda harus set stok manual.
                            @endif
                        </p>
                    </div>
                </div>
                
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700">Nama Produk</label>
                    <input type="text" id="name" wire:model="name" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    @error('name') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="code" class="block text-sm font-medium text-gray-700">Kode Produk</label>
                    <div class="mt-1 flex rounded-md shadow-sm">
                        <input type="text" id="code" wire:model="code" class="block w-full rounded-none rounded-l-md border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                        <!-- Camera Trigger Button -->
                        <button type="button" @click="$dispatch('open-camera-scanner')" class="inline-flex items-center rounded-r-md border border-l-0 border-gray-300 bg-gray-50 px-3 text-gray-500 hover:bg-gray-100 hover:text-blue-600 transition-colors" title="Scan Barcode">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        </button>
                    </div>
                    @error('code') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                    
                    <x-camera-scanner @scan-completed="$wire.set('code', $event.detail)" />
                </div>
                <div>
                    <label for="category_id" class="block text-sm font-medium text-gray-700">Kategori</label>
                    <select id="category_id" wire:model="category_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"><option value="">Pilih Kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>
                    @error('category_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="supplier_id" class="block text-sm font-medium text-gray-700">Supplier (Opsional)</label>
                    <select id="supplier_id" wire:model="supplier_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"><option value="">Pilih Supplier</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->name }}</option>@endforeach</select>
                    @error('supplier_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="mt-6">
                <label for="description" class="block text-sm font-medium text-gray-700">Deskripsi (Opsional)</label>
                <textarea id="description" wire:model="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></textarea>
                @error('description') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
            </div>
        </div>

        <!-- Pengaturan Satuan -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-medium leading-6 text-gray-900 mb-6">Pengaturan Satuan & Harga Jual</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div>
                    <label for="base_unit_id" class="block text-sm font-medium text-gray-700">Satuan Dasar (Eceran)</label>
                    <select id="base_unit_id" wire:model="base_unit_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"><option value="">Pilih Satuan</option>@foreach($base_units as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->code }})</option>@endforeach</select>
                    @error('base_unit_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="box_unit_id" class="block text-sm font-medium text-gray-700">Satuan Besar (Grosir)</label>
                    <select id="box_unit_id" wire:model="box_unit_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"><option value="">Pilih Satuan</option>@foreach($box_units as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->code }})</option>@endforeach</select>
                    @error('box_unit_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="units_in_box" class="block text-sm font-medium text-gray-700">Isi Satuan Besar</label>
                    <input type="text" inputmode="decimal" id="units_in_box"
                           wire:model="units_in_box"
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" placeholder="Contoh: 12">
                    @error('units_in_box') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="retail_price" class="block text-sm font-medium text-gray-700">Harga Jual Eceran</label>
                    <input type="text" inputmode="decimal" id="retail_price"
                           wire:model="retail_price"
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    @error('retail_price') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="wholesale_price" class="block text-sm font-medium text-gray-700">Harga Jual Grosir (per box)</label>
                    <input type="text" inputmode="decimal" id="wholesale_price"
                           wire:model="wholesale_price"
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    @error('wholesale_price') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="wholesale_min_qty" class="block text-sm font-medium text-gray-700">Min. Kuantitas Grosir</label>
                    <input type="text" inputmode="decimal" id="wholesale_min_qty"
                           wire:model="wholesale_min_qty"
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    @error('wholesale_min_qty') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <!-- Bundle Components (Only for bundle products) -->
        @if($product_type === 'bundle')
            <div class="bg-white rounded-lg shadow p-6 border-2 border-blue-200">
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h3 class="text-lg font-medium leading-6 text-gray-900">Komponen Paket</h3>
                        <p class="mt-1 text-sm text-gray-500">Kelola produk yang menjadi komponen paket ini</p>
                    </div>
                    <button type="button" wire:click="addComponent" class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Tambah Komponen
                    </button>
                </div>

                <div class="space-y-4">
                    @if(empty($components))
                        <div class="text-center py-8 bg-gray-50 rounded-lg border-2 border-dashed border-gray-300">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                            </svg>
                            <p class="mt-2 text-sm text-gray-600">Belum ada komponen. Klik "Tambah Komponen" untuk menambahkan.</p>
                        </div>
                    @else
                        @foreach($components as $index => $component)
                            <div class="flex gap-3 items-start p-4 bg-gray-50 rounded-lg border border-gray-200">
                                <div class="flex-1">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Produk</label>
                                    
                                    <!-- Alpine Search Component -->
                                    <div x-data="{
                                        search: '',
                                        products: [],
                                        isSearching: false,
                                        selectedName: @js($component['product_id'] ? \App\Models\Product::find($component['product_id'])?->name ?? '' : ''),
                                        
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
                                                }
                                            } catch (error) {
                                                console.error('Search error:', error);
                                            } finally {
                                                this.isSearching = false;
                                            }
                                        },
                                        
                                        selectProduct(product) {
                                            $wire.set('components.{{ $index }}.product_id', product.id);
                                            this.selectedName = product.name;
                                            this.search = '';
                                            this.products = [];
                                        }
                                    }" class="relative">
                                        <input type="text"
                                               x-model="search"
                                               @input.debounce.300ms="searchProducts()"
                                               :placeholder="selectedName || 'Cari produk...'"
                                               class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200">
                                        
                                        <!-- Loading indicator -->
                                        <div x-show="isSearching" class="absolute inset-y-0 right-0 flex items-center pr-3">
                                            <svg class="animate-spin h-4 w-4 text-blue-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                            </svg>
                                        </div>
                                        
                                        <!-- Search results dropdown -->
                                        <div x-show="products.length > 0" 
                                             x-cloak
                                             class="absolute z-50 mt-1 w-full bg-white rounded-lg shadow-xl border border-gray-200 max-h-60 overflow-y-auto">
                                            <template x-for="product in products" :key="product.id">
                                                <button type="button"
                                                        @click="selectProduct(product)"
                                                        class="w-full text-left px-4 py-3 hover:bg-blue-50 transition-colors border-b border-gray-100 last:border-0">
                                                    <div class="font-medium text-gray-800" x-text="product.name"></div>
                                                    <div class="text-xs text-gray-500 mt-1">
                                                        Stok: <span class="font-semibold" x-text="product.stock"></span>
                                                        <span x-show="product.code" class="ml-2">| Kode: <span x-text="product.code"></span></span>
                                                    </div>
                                                </button>
                                            </template>
                                        </div>
                                        
                                        <!-- Selected product display -->
                                        <div x-show="selectedName && !search" class="mt-2 text-xs text-blue-600">
                                            ✓ <span x-text="selectedName"></span>
                                        </div>
                                    </div>
                                    
                                    @error("components.{$index}.product_id") 
                                        <span class="text-red-500 text-xs">{{ $message }}</span> 
                                    @enderror
                                </div>
                                <div class="w-32">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah</label>
                                    <input type="number" 
                                           wire:model="components.{{ $index }}.quantity" 
                                           step="0.01" 
                                           min="0.01"
                                           class="block w-full rounded-md border-gray-300 shadow-sm"
                                           placeholder="1">
                                    @error("components.{$index}.quantity") 
                                        <span class="text-red-500 text-xs">{{ $message }}</span> 
                                    @enderror
                                </div>
                                <div class="pt-7">
                                    <button type="button" 
                                            wire:click="removeComponent({{ $index }})" 
                                            class="inline-flex items-center p-2 border border-red-300 rounded-md text-red-700 bg-white hover:bg-red-50">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                        
                        @error('components')
                            <div class="text-red-500 text-sm">{{ $message }}</div>
                        @enderror
                    @endif
                </div>
                
                <!-- Virtual Stock Calculator -->
                @if(!empty($components))
                    <div class="mt-6 space-y-3">
                        <!-- Component Value Summary -->
                        <div class="p-4 bg-gradient-to-r from-green-50 to-emerald-50 border-2 border-green-300 rounded-lg">
                            <h4 class="text-sm font-semibold text-gray-900 mb-3">💰 Nilai Komponen per Paket</h4>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p class="text-xs text-gray-600 mb-1">Total Harga Jual Komponen:</p>
                                    <p class="text-xl font-bold text-green-600">
                                        Rp {{ number_format($this->totalComponentRetailPrice, 0, ',', '.') }}
                                    </p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-600 mb-1">Total Modal Komponen:</p>
                                    <p class="text-xl font-bold text-orange-600">
                                        Rp {{ number_format($this->totalComponentCostPrice, 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>
                            @if($this->totalComponentRetailPrice > 0)
                                <div class="mt-3 pt-3 border-t border-green-200">
                                    <p class="text-xs text-gray-600">
                                        💡 <strong>Saran:</strong> Set harga jual paket 
                                        <strong class="text-green-700">lebih murah</strong> dari Rp {{ number_format($this->totalComponentRetailPrice, 0, ',', '.') }}
                                        untuk menarik pembeli. Atau sama dengan total untuk convenience.
                                    </p>
                                </div>
                            @endif
                        </div>
                        
                        <!-- Virtual Stock Display -->
                        <div class="p-4 bg-gradient-to-r from-blue-50 to-indigo-50 border-2 border-blue-300 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="text-sm font-semibold text-gray-900 mb-1">📦 Stok Paket Tersedia (Virtual)</h4>
                                    <p class="text-xs text-gray-600">Dihitung otomatis dari stok komponen</p>
                                </div>
                                <div class="text-right">
                                    <div class="text-3xl font-bold text-blue-600">
                                        {{ $this->bundleAvailableQuantity }}
                                    </div>
                                    <div class="text-xs text-gray-500">paket</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <!-- Stok & Modal (Only for simple products) -->
        @if($product_type === 'simple')
            <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-medium leading-6 text-gray-900 mb-6">Stok & Modal</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div>
                    <label for="stock" class="block text-sm font-medium text-gray-700">Total Stok (Satuan Dasar)</label>
                    <input type="text" inputmode="decimal" id="stock"
                           wire:model="stock"
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    @error('stock') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="box_stock" class="block text-sm font-medium text-gray-700">Stok Boks</label>
                    <input type="text" inputmode="decimal" id="box_stock"
                           wire:model="calculatedBoxStock"
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm bg-gray-100" readonly>
                    <p class="mt-1 text-xs text-gray-500">Dihitung otomatis dari total stok.</p>
                </div>
                <div>
                    <label for="box_cost" class="block text-sm font-medium text-gray-700">Modal per Box dari Supplier</label>
                    <input type="text" inputmode="decimal" id="box_cost"
                           wire:model="box_cost"
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    @error('box_cost') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="cost_price" class="block text-sm font-medium text-gray-700">Modal per Satuan Dasar</label>
                    <input type="text" inputmode="decimal" id="cost_price"
                           wire:model="cost_price"
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    @error('cost_price') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                    <p class="mt-1 text-xs text-gray-500">Rekomendasi Modal: <span class="font-semibold">Rp {{ number_format($this->getRecommendedCostPriceProperty(), 0, ',', '.') }}</span></p>
                </div>
                </div>
            </div>
        @endif

        <div class="flex justify-end pt-4">
            <button type="button" wire:click="printQR" wire:loading.attr="disabled" class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-6 py-3 text-base font-medium text-gray-700 shadow-sm hover:bg-gray-50 mr-3">
                <span wire:loading wire:target="printQR" class="animate-spin inline-block w-4 h-4 border-2 border-current border-t-transparent rounded-full mr-2" role="status" aria-hidden="true"></span>
                Cetak QR Code
            </button>
            <button type="button" wire:click="printLabel" wire:loading.attr="disabled" class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-6 py-3 text-base font-medium text-gray-700 shadow-sm hover:bg-gray-50 mr-3">
                <span wire:loading wire:target="printLabel" class="animate-spin inline-block w-4 h-4 border-2 border-current border-t-transparent rounded-full mr-2" role="status" aria-hidden="true"></span>
                Cetak Label
            </button>
            <button type="submit" class="inline-flex items-center justify-center rounded-md border border-transparent bg-blue-600 px-6 py-3 text-base font-medium text-white shadow-sm hover:bg-blue-700">
                <span wire:loading wire:target="save" class="animate-spin inline-block w-4 h-4 border-2 border-current border-t-transparent rounded-full mr-2" role="status" aria-hidden="true"></span>
                Perbarui Produk
            </button>
        </div>
    </form>
</div>

<script>
function productFormScanner() {
    return {
        init() {
            let barcode = '';
            let lastKeystrokeTime = 0;

            window.addEventListener('keydown', (e) => {
                if (e.target.id === 'code') {
                    return;
                }
                const isTyping = e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA';
                const now = Date.now();
                if (now - lastKeystrokeTime > 100) {
                    barcode = '';
                }
                if (e.key === 'Enter') {
                    if (barcode.length > 3) {
                        e.preventDefault();
                        this.$wire.set('code', barcode);
                        this.$nextTick(() => {
                            document.getElementById('code').focus();
                        });
                    }
                    barcode = '';
                    return;
                }
                if (e.key.length > 1) return;
                barcode += e.key;
                lastKeystrokeTime = now;
            });
        }
    }
}
</script>