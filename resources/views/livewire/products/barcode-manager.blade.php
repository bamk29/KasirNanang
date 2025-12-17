<div class="min-h-screen bg-slate-50 pb-20">
    <!-- Header -->
    
        
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        
        <!-- Scanner / Single Product Section -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden" 
             x-data="{ 
                focusBarcode() { $nextTick(() => { $refs.barcodeInput?.focus() }); } 
             }"
             @product-selected.window="focusBarcode()">
            
            <div class="p-6 border-b border-slate-100 bg-slate-50/50">
                <h2 class="text-lg font-semibold text-slate-800 flex items-center gap-2">
                    <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                    Quick Assign Barcode
                </h2>
                <p class="text-sm text-slate-500 mt-1">Pilih produk, lalu scan barcode barang untuk menyimpan otomatis.</p>
            </div>

            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Left: Product Selection -->
                <div class="space-y-4">
                    <label class="block text-sm font-medium text-slate-700">1. Cari Produk</label>
                    
                    @if(!$selectedProduct)
                        <div class="relative">
                            <input type="text" 
                                wire:model.live.debounce.300ms="productSearch"
                                class="w-full rounded-xl border-slate-300 focus:border-blue-500 focus:ring focus:ring-blue-200 transition-all"
                                placeholder="Ketik nama produk...">

                            <!-- Dropdown Results -->
                            @if(!empty($productsList))
                                <div class="absolute z-10 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-60 overflow-y-auto">
                                    @foreach($productsList as $prod)
                                        <button type="button" 
                                            wire:click="selectProduct({{ $prod->id }})"
                                            class="w-full text-left px-4 py-3 hover:bg-slate-50 border-b border-slate-100 last:border-0 transition-colors">
                                            <div class="font-medium text-slate-800">{{ $prod->name }}</div>
                                            <div class="text-xs text-slate-500 flex items-center justify-between mt-1">
                                                <span>Stok: {{ $prod->stock }}</span>
                                                <span class="font-mono">{{ $prod->code ?: '-' }}</span>
                                            </div>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @else
                        <!-- Selected Product Card -->
                        <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 relative">
                            <button wire:click="resetSelection" class="absolute top-2 right-2 text-blue-400 hover:text-blue-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                            <div class="font-bold text-blue-800 text-lg">{{ $selectedProduct->name }}</div>
                            <div class="mt-2 text-sm text-blue-600">
                                Stok: <span class="font-semibold">{{ $selectedProduct->stock }}</span>
                            </div>
                            <div class="mt-4 flex gap-2">
                                <button wire:click="printLabel({{ $selectedProduct->id }})" class="px-3 py-1.5 bg-white text-blue-600 border border-blue-200 rounded-lg text-xs font-medium hover:bg-blue-50">
                                    Cetak Label
                                </button>
                                <button wire:click="printQR({{ $selectedProduct->id }})" class="px-3 py-1.5 bg-white text-blue-600 border border-blue-200 rounded-lg text-xs font-medium hover:bg-blue-50">
                                    Cetak QR
                                </button>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Right: Barcode Scanner Input -->
                <div class="space-y-4">
                    <label class="block text-sm font-medium text-slate-700">2. Scan Barcode</label>
                    
                    <div class="relative">
                        <input type="text" 
                            x-ref="barcodeInput"
                            wire:model="scannedBarcode"
                            wire:keydown.enter="updateSingleBarcode"
                            class="w-full rounded-xl border-slate-300 focus:border-emerald-500 focus:ring focus:ring-emerald-200 transition-all h-14 text-lg font-mono
                            {{ $selectedProduct ? 'bg-white' : 'bg-slate-100 text-slate-400' }}"
                            placeholder="{{ $selectedProduct ? 'Scan barcode di sini...' : 'Pilih produk dahulu' }}"
                            {{ !$selectedProduct ? 'disabled' : '' }}
                            autocomplete="off">
                            
                        <!-- Current Barcode Display -->
                        @if($selectedProduct && $selectedProduct->code)
                            <div class="absolute inset-y-0 right-0 pr-4 flex items-center">
                                <span class="text-xs bg-slate-100 text-slate-500 px-2 py-1 rounded border border-slate-200">
                                    Current: {{ $selectedProduct->code }}
                                </span>
                            </div>
                        @endif
                    </div>
                    
                    <button wire:click="resetSelection" class="w-full py-2 text-sm text-slate-500 hover:text-slate-700 hover:bg-slate-50 rounded-lg transition-colors border border-transparent hover:border-slate-200">
                        Selesai / Produk Selanjutnya
                    </button>
                </div>
            </div>
        </div>


        <!-- Search Section -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <h3 class="text-md font-bold text-slate-800 mb-4">Semua Produk</h3>
            <div class="relative" x-data="{ focusSearch() { $refs.mainSearch.focus() } }">
                <input type="text" 
                    x-ref="mainSearch"
                    wire:model.live.debounce.300ms="search" 
                    class="w-full rounded-xl border-slate-300 focus:border-blue-500 focus:ring focus:ring-blue-200 transition-all text-lg shadow-sm pr-10"
                    placeholder="Cari nama produk atau scan barcode saat ini...">
                
                @if($search)
                    <button type="button" 
                        wire:click="$set('search', '')"
                        @click="focusSearch()"
                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 transition-colors">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                @endif
            </div>
            <p class="mt-2 text-sm text-slate-500 ml-1">
                Tip: Gunakan scanner barcode untuk mencari produk jika sudah ada labelnya.
            </p>
        </div>

        <!-- Products List -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 font-semibold border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4 w-1/3">Produk</th>
                            <th class="px-6 py-4 text-center w-24">Stok</th>
                            <th class="px-6 py-4 w-1/3">Barcode / SKU</th>
                            <th class="px-6 py-4 text-right w-1/4">Aksi Cetak</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($products as $product)
                            <tr wire:key="prod-{{ $product->id }}" class="hover:bg-slate-50 transition-colors group">
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-800 text-base">{{ $product->name }}</div>
                                    <div class="text-xs text-slate-500 mt-1">
                                        Rp {{ number_format($product->retail_price, 0, ',', '.') }}
                                    </div>
                                </td>
                                
                                <td class="px-6 py-4 text-center">
                                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold {{ $product->stock > 10 ? 'bg-emerald-100 text-emerald-700' : ($product->stock > 0 ? 'bg-orange-100 text-orange-700' : 'bg-red-100 text-red-700') }}">
                                        {{ $product->stock }}
                                    </span>
                                </td>

                                <td class="px-6 py-4">
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                                        </div>
                                        <input type="text" 
                                            value="{{ $product->code }}"
                                            wire:change="updateBarcode({{ $product->id }}, $event.target.value)"
                                            class="pl-9 w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring focus:ring-blue-200 text-sm font-mono font-medium transition-all"
                                            placeholder="Scan/Input Barcode">
                                    </div>
                                </td>

                                <td class="px-6 py-4">
                                    <div class="flex justify-end gap-2">
                                        {{-- Print Label Price --}}
                                        <button wire:click="printLabel({{ $product->id }})" 
                                            class="inline-flex items-center justify-center p-2 rounded-lg text-blue-600 bg-blue-50 border border-blue-200 hover:bg-blue-100 transition-colors"
                                            title="Cetak Label Harga">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg>
                                        </button>

                                        {{-- Print QR --}}
                                        <button wire:click="printQR({{ $product->id }})" 
                                            class="inline-flex items-center justify-center p-2 rounded-lg text-slate-600 bg-slate-50 border border-slate-200 hover:bg-slate-100 transition-colors"
                                            title="Cetak QR Code">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center text-slate-400">
                                    <div class="flex flex-col items-center gap-2">
                                        <svg class="w-12 h-12 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                        <p class="text-lg font-medium">Produk tidak ditemukan</p>
                                        <p class="text-sm">Coba kata kunci lain atau scan barcode</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            <div class="p-4 border-t border-slate-100 bg-slate-50">
                {{ $products->links() }}
            </div>
        </div>
    </div>
</div>
