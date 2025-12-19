<div x-data="posManager()"
     x-init="init()"
     @cart-updated.window="cartItemIds = $event.detail.items.map(item => item.id); cartTotal = $event.detail.total || 0"
     @cart:reset.window="handleCartReset()"
     @transaction-saved.window="handleCartReset()"
     @pending-transaction-loaded.window="if (!isDesktop) isCartVisible = true"
     @customer:selected.window="setCustomer($event.detail.customer)"
     @customer:cleared.window="clearCustomer()"
     @play-sound.window="playSound($event.detail.type)"
     @keydown.window="handleGlobalKeydown($event)"
     class="h-screen flex flex-col md:flex-row bg-gray-50 overflow-hidden">
     
    <!-- Camera Scanner Component -->
    <x-camera-scanner @scan-completed="handleScannedCode($event.detail)" />

    <!-- GHOST INPUT / TRAP INPUT FOR SCANNER MODE (F3) -->
    <!-- Positioned off-screen/hidden but active for focus -->
    <input type="text" 
           x-ref="scannerTrap"
           x-model="ghostQuery"
           class="fixed top-0 left-0 w-px h-px opacity-0 overflow-hidden -z-10"
           autocomplete="off"
           @keydown="handleTrapKeydown($event)"
           @blur="if(isScannerMode) $nextTick(() => $el.focus())"
    >

    <!-- Left Column (Products & Search) -->
    <div class="flex-1 flex flex-col">
        <!-- Top Bar -->
        <div class="flex-shrink-0 bg-white/80 backdrop-blur-md p-3 space-y-3 z-10 lg:shadow sticky top-0">
            <div class="flex items-center gap-2">
                <!-- Home Button -->
                <a href="{{ route('dashboard') }}" wire:navigate class="p-2 rounded-lg bg-gray-100 hover:bg-blue-100 text-gray-600 hover:text-blue-600 transition-colors" title="Ke Dashboard Utaman">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                </a>
                <div class="relative flex-1">
                    <input x-ref="searchInput" x-model.debounce.300ms="searchQuery" @keydown.enter="if(!isScanning) fetchProducts()" @keyup="debugTyping($event)" type="text"
                        :readonly="isScannerMode"
                        :class="{ 'bg-gray-100 focus:bg-gray-100 cursor-not-allowed': isScannerMode, 'bg-white focus:ring-4 focus:ring-blue-100': !isScannerMode && !isSearchFocusedByShortcut, 'ring-4 ring-yellow-300 focus:ring-yellow-300 transition-none': isSearchFocusedByShortcut }"
                        class="border-gray-300 rounded-xl px-4 py-2.5 w-full text-base shadow-sm focus:border-blue-500 transition-all duration-200 pr-32" placeholder="Cari produk atau scan barcode...">
                        
                    <!-- Search Shortcut Badge (/) -->
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none" 
                         x-show="searchQuery.length === 0 && !isScannerMode">
                        <kbd class="hidden sm:inline-block px-2 py-0.5 text-xs font-semibold text-gray-400 bg-gray-50 border border-gray-200 rounded-md shadow-sm">/</kbd>
                    </div>
                    
                    <!-- Camera Button for POS (Merged) -->
                     <div class="absolute inset-y-0 right-0 flex items-center pr-2">


                        <button @click="resetSearchAndFocus()"
                                x-show="searchQuery.length > 0 && !isScannerMode"
                                x-transition:enter="transition-opacity ease-out duration-200"
                                x-transition:enter-start="opacity-0"
                                x-transition:enter-end="opacity-100"
                                x-transition:leave="transition-opacity ease-in duration-150"
                                x-transition:leave-start="opacity-100"
                                x-transition:leave-end="opacity-0"
                                class="px-2 py-1 border border-zinc-800 bg-zinc-100 rounded-md text-sm font-medium text-zinc-700 hover:text-zinc-900 hover:bg-zinc-20 mr-2 flex items-center gap-1">
                            Clear <kbd class="text-[10px] px-1 bg-white border border-gray-300 rounded text-gray-500">Del</kbd>
                        </button>
                        <span x-show="isScannerMode" x-transition class="text-xs text-blue-600 font-bold mr-2 animate-pulse">SCANNER AKTIF</span>
                        <button @click="isScannerMode = !isScannerMode"
                                class="p-2 rounded-lg transition-all duration-200"
                                :class="isScannerMode ? 'bg-blue-500 text-white shadow-lg shadow-blue-500/30 ring-2 ring-blue-300 ring-offset-1' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                                title="Toggle Mode Scanner (F3)">
                            <div class="relative">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path d="M4 6a2 2 0 012-2h12a2 2 0 012 2v12a2 2 0 01-2 2H6a2 2 0 01-2-2V6z"/>
                                    <path stroke-linecap="round" d="M9 10v4M12 10v4M15 10v4"/>
                                    <path stroke-linecap="round" d="M7 18h10"/>
                                </svg>
                                <span class="absolute -bottom-3 -right-3 px-1 py-0.5 text-[9px] font-bold bg-gray-800 text-white rounded border border-gray-600 shadow-sm" x-show="!isScannerMode">F3</span>
                            </div>
                        </button>
                    </div>
                </div>
                <button @click="$dispatch('open-camera-scanner')" class="p-2 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-600 lg:hidden" title="Scan Kamera">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                </button>
                <button @click="showShortcutModal = true" class="p-2 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-600" title="Shortcut Keyboard (?)">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                    </svg>
                </button>
                <button @click="showOpsModal = true" class="p-2 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-600" title="Menu Operasional (F10)">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
            </div>

            <div x-data="{ showAll: false }">
                <div class="flex items-center gap-2">
                    <div class="flex-1 flex overflow-x-auto gap-2 pb-2 scrollbar-none">
                        


                        <!-- Semua -->
                        <button @click="categoryId = ''"
                            class="flex-none px-4 py-2 rounded-full text-sm font-bold whitespace-nowrap transition-all duration-200 active:scale-95"
                            :class="{ 'bg-slate-800 text-white shadow-md': categoryId === '' , 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:border-gray-300': categoryId !== '' }">
                            Semua
                        </button>



                        <!-- Pinned Categories (ID 1 & 15) -->
                        <template x-for="category in categories.filter(c => c.id == 1 || c.id == 15)" :key="category.id">
                            <button @click="categoryId = category.id" class="flex-none px-4 py-2 rounded-full text-sm font-bold whitespace-nowrap transition-all duration-200 active:scale-95"
                            :class="{ 'bg-slate-800 text-white shadow-md': categoryId === category.id, 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 hover:border-gray-300': categoryId !== category.id }">
                                <span x-text="category.name"></span>
                            </button>
                        </template>
                    </div>

                    <!-- Lainnya Dropdown Toggle -->
                    <template x-if="categories.filter(c => c.id != 1 && c.id != 15).length > 0">
                        <button @click="showAll = !showAll" class="flex-none flex items-center gap-1 px-4 py-2 rounded-full text-sm font-bold bg-white border border-gray-200 hover:bg-gray-50 transition-colors">
                            <span>Lainnya</span>
                            <svg class="w-4 h-4 transition-transform" :class="{ 'rotate-180': showAll }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                    </template>
                </div>

                <!-- Lainnya Dropdown Content -->
                <div x-show="showAll" x-collapse class="mt-3 pt-3 border-t border-gray-100">
                    <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-4 lg:grid-cols-6 gap-2">
                        <template x-for="category in categories.filter(c => c.id != 1 && c.id != 15)" :key="category.id">
                            <button @click="categoryId = category.id; showAll = false;" class="w-full text-left px-3 py-2 rounded-lg text-sm font-medium transition-colors"
                            :class="{ 'bg-blue-500 text-white': categoryId === category.id, 'bg-gray-100 text-gray-700 hover:bg-gray-200': categoryId !== category.id }">
                                <span x-text="category.name"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Products Section -->
        <!-- Products Section -->
        <div class="flex-1 flex flex-col relative overflow-hidden">
            <!-- Inner Scrolling Container -->
            <div class="absolute inset-0 overflow-y-auto p-2 sm:p-4" @scroll="showScrollToTop = $el.scrollTop > 100">
                <!-- Loading Overlay -->
                <div x-show="isLoading"
                     x-transition:enter="transition-opacity ease-out duration-200"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition-opacity ease-in duration-300"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="absolute inset-0 bg-white/70 backdrop-blur-sm flex items-center justify-center z-10 rounded-lg" x-cloak>
                    <svg class="animate-spin h-8 w-8 text-blue-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </div>

                <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-4 lg:grid-cols-4 xl:grid-cols-6 gap-2 auto-rows-fr">
                    <template x-for="(product, index) in products" :key="product.id">
                        <div @click="openModal(product)"
                            :id="'product-' + index"
                            class="relative bg-white rounded-xl shadow-xl hover:shadow-2xl hover:-translate-y-1 active:scale-95 transition-all duration-200 cursor-pointer border border-gray-300 overflow-hidden group"
                            :class="{
                                'ring-4 ring-blue-600 ring-offset-2': cartItemIds.includes(product.id),
                                'ring-4 ring-orange-500 ring-offset-2 shadow-orange-500/50': index === selectedIndex && !isAnyModalOpen && !showShortcutModal && !isCartModalOpen,
                                'border-pink-500 border-2': product.is_recommended && index !== selectedIndex
                            }">

                            <!-- Pink Badge for Recommended Items (Moved to Bottom Right) -->
                            <div x-show="product.is_recommended" class="absolute bottom-0 right-0 z-10 bg-pink-500 text-white text-[10px] font-bold px-2 py-1 rounded-tl-lg shadow-sm">
                                FAVORIT
                            </div>

                            <button @click.stop="quickAddToCart(product)" x-show="!cartItemIds.includes(product.id)" class="absolute top-1 right-1 z-10 w-8 h-8 bg-white/90 backdrop-blur-sm text-emerald-600 rounded-full hover:bg-emerald-500 hover:text-white active:scale-90 transition-all flex items-center justify-center shadow-lg border border-emerald-100 group-hover:scale-110">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                            </button>

                            <div class="p-1.5 flex flex-col h-full">
                                <div class="mb-0.5 flex-grow pr-6">
                                    <h3 class="text-sm font-bold text-gray-800 leading-none line-clamp-2" x-text="product.name"></h3>
                                    <div class="text-[10px] text-gray-500 mt-0.5" x-text="product.code"></div>
                                </div>
                                <div class="mt-auto pt-0.5 border-t border-gray-100">
                                    <div class="text-base font-extrabold text-slate-800 leading-tight" x-text="formatCurrency(product.retail_price)"></div>
                                    <div class="inline-flex items-center px-1.5 py-0.5 text-[9px] font-bold rounded-full mt-0.5"
                                        :class="{
                                            'bg-emerald-100 text-emerald-700': product.stock > 5,
                                            'bg-amber-100 text-amber-700': product.stock > 0 && product.stock <= 5,
                                            'bg-rose-100 text-rose-700': product.stock <= 0
                                        }">
                                        <span x-text="product.stock > 0 ? 'Stok: ' + product.stock : 'Habis'"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
                <template x-if="!isLoading && products.length === 0">
                    <div class="text-center py-12 flex-1 flex items-center justify-center">
                        <p class="text-gray-500">Produk tidak ditemukan.</p>
                    </div>
                </template>
            </div>

            <!-- Scroll to Top Button (Outside Scroll Container) -->
            <button x-show="showScrollToTop" x-cloak
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 translate-y-4"
                    @click="$el.previousElementSibling.scrollTo({top: 0, behavior: 'smooth'})"
                    class="absolute bottom-32 right-6 lg:bottom-20 lg:right-8 z-30 p-3 bg-slate-800 text-white rounded-full shadow-lg hover:bg-slate-700 active:scale-95 transition-all opacity-90 hover:opacity-100">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"></path></svg>
            </button>
        </div>
    </div>

    <!-- UNIFIED CART SECTION (Single Component for Mobile & Desktop) -->
    <!-- Wrapper ensures correct positioning on Desktop -->
    <div class="lg:w-1/3 xl:w-1/3 lg:border-l lg:bg-white lg:flex lg:flex-col lg:h-full lg:static">
        
        <!-- Mobile Backdrop (Hidden on Sidebar Mode) -->
        <div x-show="isCartVisible && !isDesktop" @click="isCartVisible = false"
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-black/40 z-30 lg:hidden" x-cloak>
        </div>

        <!-- Mobile FAB (Hidden on Sidebar Mode) -->
        <div x-show="!isCartVisible" class="fixed bottom-6 right-6 z-20 lg:hidden" x-cloak>
            <button @click="isCartVisible = true" class="relative bg-blue-600 text-white rounded-full h-16 w-16 flex items-center justify-center shadow-lg hover:bg-blue-700 active:scale-95 transition-transform">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                <span x-show="cartItemIds.length > 0" class="absolute -top-1 -right-1 bg-red-500 text-white text-xs font-bold rounded-full h-6 w-6 flex items-center justify-center" x-text="cartItemIds.length"></span>
                <div x-show="cartTotal > 0" class="absolute -bottom-2 left-1/2 transform -translate-x-1/2 bg-white text-blue-600 text-[10px] font-bold px-2 py-0.5 rounded-full shadow-sm border border-blue-100 whitespace-nowrap" x-text="formatCurrency(cartTotal)"></div>
            </button>
        </div>

        <!-- SHARED CART CONTAINER -->
        <!-- Mobile: Fixed Bottom Sheet | Desktop: Static Sidebar -->
        <div x-show="isCartVisible || isDesktop"
             class="fixed bottom-0 left-0 right-0 z-40 flex flex-col bg-white rounded-t-2xl shadow-[0_-10px_25px_-5px_rgba(0,0,0,0.1)] lg:shadow-none lg:rounded-none lg:static lg:h-full lg:w-full lg:bg-transparent lg:z-auto"
             :style="!isDesktop ? (isLandscape ? 'height: 65vh;' : 'height: 85vh;') : ''"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="transform translate-y-full"
             x-transition:enter-end="transform translate-y-0"
             x-transition:leave="transition ease-in duration-300"
             x-transition:leave-start="transform translate-y-0"
             x-transition:leave-end="transform translate-y-full">
             
            <!-- Mobile Header (Close Button etc - Hidden on Desktop) -->
            <div class="p-3 bg-white border-b border-gray-200 flex items-center justify-between rounded-t-2xl lg:hidden">
                <div class="flex items-center gap-2">
                    <h2 class="font-bold text-lg text-gray-800">Keranjang</h2>
                    <button @click="shareBill()" class="text-green-600 hover:text-green-800 p-1 rounded-full hover:bg-green-50" title="Copy Struk WA">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-8.683-2.031-9.672-.272-.989-.471-1.135-.644-1.135-.174 0-.371-.006-.57-.006-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413z"/></svg>
                    </button>
                </div>
                <button @click="isCartVisible = false" class="p-2 rounded-full hover:bg-gray-100">
                    <svg class="w-6 h-6 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            
            <!-- THE LIVEWIRE COMPONENT -->
            <!-- Use bg-white for desktop consistency, bg-gray-100 for mobile separation -->
            <div class="flex-1 bg-gray-100 lg:bg-white min-h-0 overflow-hidden relative">
                <livewire:pos.cart />
            </div>
        </div>
    </div>

    <!-- Floating Notification -->
    <div x-data="{ show: false, message: '', type: 'success' }"
        x-on:show-alert.window="show = true; message = $event.detail.message; type = $event.detail.type; setTimeout(() => { show = false }, 3000)"
        x-show="show" x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 transform translate-y-2"
        x-transition:enter-end="opacity-100 transform translate-y-0"
        x-transition:leave="transition ease-in duration-300"
        x-transition:leave-start="opacity-100 transform translate-y-0"
        x-transition:leave-end="opacity-0 transform translate-y-2"
        class="fixed bottom-safe inset-x-0 mx-auto max-w-sm px-4 py-3 rounded-t-xl text-white text-center font-medium shadow-lg z-50"
        :class="{ 'bg-green-500': type === 'success', 'bg-red-500': type === 'error' }" style="display: none;">
        <p x-text="message"></p>
    </div>



    <!-- Shortcut Help Modal -->
    <div x-show="showShortcutModal" x-cloak 
         class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
         x-transition:enter="ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        <div @click.away="showShortcutModal = false" class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden">
            <div class="p-5 border-b bg-gray-50 flex justify-between items-center">
                <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                    </svg>
                    Shortcut Keyboard
                </h3>
                <button @click="showShortcutModal = false" class="text-gray-400 hover:text-gray-600 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4 max-h-[70vh] overflow-y-auto">
                <!-- Group 1: Transaksi -->
                <div>
                    <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">Transaksi</h4>
                    <ul class="space-y-3">
                        <li class="flex justify-between items-center">
                            <span class="text-gray-700 font-medium">Bayar / Checkout</span>
                            <kbd class="px-2 py-1 text-xs font-bold text-gray-800 bg-gray-100 border border-gray-300 rounded-lg shadow-sm">F2</kbd>
                        </li>
                        <li class="flex justify-between items-center">
                            <span class="text-gray-700 font-medium">Uang Pas (di menu bayar)</span>
                            <kbd class="px-2 py-1 text-xs font-bold text-gray-800 bg-gray-100 border border-gray-300 rounded-lg shadow-sm">F1</kbd>
                        </li>
                        <li class="flex justify-between items-center">
                            <span class="text-gray-700 font-medium">Pending / Hold</span>
                            <kbd class="px-2 py-1 text-xs font-bold text-gray-800 bg-gray-100 border border-gray-300 rounded-lg shadow-sm">F4</kbd>
                        </li>
                        <li class="flex justify-between items-center">
                            <span class="text-gray-700 font-medium">Diskon Manual</span>
                            <kbd class="px-2 py-1 text-xs font-bold text-gray-800 bg-gray-100 border border-gray-300 rounded-lg shadow-sm">F7</kbd>
                        </li>
                    </ul>
                </div>

                <!-- Group 2: Produk & Keranjang -->
                <div>
                    <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">Produk & Keranjang</h4>
                    <ul class="space-y-3">
                        <li class="flex justify-between items-center">
                            <span class="text-gray-700 font-medium">Cari Produk</span>
                            <div class="flex gap-1">
                                <kbd class="px-2 py-1 text-xs font-bold text-gray-800 bg-gray-100 border border-gray-300 rounded-lg shadow-sm">/</kbd>
                                <span class="text-xs text-gray-400 self-center">atau</span>
                                <kbd class="px-2 py-1 text-xs font-bold text-gray-800 bg-gray-100 border border-gray-300 rounded-lg shadow-sm">Spasi 2x</kbd>
                            </div>
                        </li>
                        <li class="flex justify-between items-center">
                            <span class="text-gray-700 font-medium">Navigasi Produk</span>
                            <kbd class="px-2 py-1 text-xs font-bold text-gray-800 bg-gray-100 border border-gray-300 rounded-lg shadow-sm">Arrow Down ↓</kbd>
                        </li>
                        <li class="flex justify-between items-center">
                            <span class="text-gray-700 font-medium">Hapus Pencarian</span>
                            <kbd class="px-2 py-1 text-xs font-bold text-gray-800 bg-gray-100 border border-gray-300 rounded-lg shadow-sm">Del</kbd>
                        </li>
                        <li class="flex justify-between items-center">
                            <span class="text-gray-700 font-medium">Mode Scanner</span>
                            <kbd class="px-2 py-1 text-xs font-bold text-gray-800 bg-gray-100 border border-gray-300 rounded-lg shadow-sm">F3</kbd>
                        </li>
                        <li class="flex justify-between items-center">
                            <span class="text-gray-700 font-medium">Ubah Jumlah (Manual)</span>
                            <kbd class="px-2 py-1 text-xs font-bold text-gray-800 bg-gray-100 border border-gray-300 rounded-lg shadow-sm">F8</kbd>
                        </li>
                        <li class="flex justify-between items-center">
                            <span class="text-gray-700 font-medium">Cepat Tambah/Kurang Qty</span>
                            <div class="flex gap-1">
                                <kbd class="px-2 py-1 text-xs font-bold text-gray-800 bg-gray-100 border border-gray-300 rounded-lg shadow-sm">+</kbd>
                                <kbd class="px-2 py-1 text-xs font-bold text-gray-800 bg-gray-100 border border-gray-300 rounded-lg shadow-sm">-</kbd>
                            </div>
                        </li>
                    </ul>
                </div>

                <!-- Group 3: Lainnya -->
                <div class="md:col-span-2 mt-2 pt-4 border-t border-gray-100">
                    <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">Lainnya</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-3">
                        <li class="flex justify-between items-center">
                            <span class="text-gray-700 font-medium">Pilih Pelanggan</span>
                            <kbd class="px-2 py-1 text-xs font-bold text-gray-800 bg-gray-100 border border-gray-300 rounded-lg shadow-sm">F9</kbd>
                        </li>
                        <li class="flex justify-between items-center">
                            <span class="text-gray-700 font-medium">Tutup Modal / Batal</span>
                            <kbd class="px-2 py-1 text-xs font-bold text-gray-800 bg-gray-100 border border-gray-300 rounded-lg shadow-sm">Esc</kbd>
                        </li>
                    </div>
                </div>
            </div>
            <div class="p-4 bg-gray-50 border-t text-center">
                <button @click="showShortcutModal = false" class="px-6 py-2 bg-blue-600 text-white font-bold rounded-xl hover:bg-blue-700 transition-colors shadow-lg shadow-blue-500/30">
                    Mengerti
                </button>
            </div>
            </div>
        </div>



<script>
    function posManager() {
        // Manager initialized
        return {
            // UI State
            // Updated breakpoint to 1024px (lg) to match CSS 'hidden lg:flex'
            // This ensures tablets (768-1023px) use the mobile view (FAB) instead of empty desktop view
            isDesktop: window.innerWidth >= 1024, 
            isCartVisible: window.innerWidth >= 1024,
            isLandscape: window.matchMedia("(orientation: landscape)").matches,
            isScannerMode: false,
            isScanning: false,
            isScanning: false,
            scanningTimeout: null,
            scanQueue: [], // Queue for barcode scans
            isProcessingScan: false, // Flag to track processing status
            showScrollToTop: false, // Scroll helper visibility

            // Product Search State
            products: [],
            categories: [],
            searchQuery: '',
            ghostQuery: '', // Buffer for F3 Ghost Input
            categoryId: '',
            isLoading: true,
            fetchTimeout: null, // Debounce timer
            lastFetchId: 0, // Track request order
            selectedIndex: -1, // -1 means no selection
            ignoreNextSearchQueryWatch: false,
            ignoreNextCategoryWatch: false,
            recommendedProducts: [],
            isCustomerSelected: false,
            currentCustomerId: null,
            customer: null,

            // Cart State
            cartItemIds: [],
            cartTotal: 0,

            // Quantity Modal State
            // Refactored to Cart Component
            // We now track general modal state via events
            isAnyModalOpen: false,
            
            // Cart Modal (Mobile)
            isCartModalOpen: false,

            // Shortcut Modal
            showShortcutModal: false,
            showOpsModal: false, // New Operations Panel
            isSearchFocusedByShortcut: false,

            // Keyboard State
            barcodeBuffer: '',
            lastKeyTime: 0,
            scanTimeout: null,
            lastSpaceTime: 0,
            lastScannedBarcode: '',
            lastScanTime: 0,
            
            // DEBUG State
            showDebug: false,

            // Init
            init() {
                this.fetchCategories();
                this.fetchProducts();
                // this.initKeyboardListeners(); // Removed manual listener
                
                // Preload Sounds
                this.sounds = {
                    success: new Audio('/sounds/success.mp3'),
                    error: new Audio('/sounds/error.mp3')
                };

                // Set initial state of main navigation
                this.$store.ui.isBottomNavVisible = false;

                const handleResize = () => {
                    const wasDesktop = this.isDesktop;
                    this.isDesktop = window.innerWidth >= 1024;
                    this.isLandscape = window.matchMedia("(orientation: landscape)").matches;
                    
                    // Only change visibility if mode changes
                    if (this.isDesktop && !wasDesktop) {
                         // Default behavior for desktop
                    } else if (!this.isDesktop && wasDesktop) {
                        this.isCartVisible = false;
                    }
                };
                window.addEventListener('resize', handleResize);
                
                // Listener for Modal State from Cart (to pause shortcuts)
                window.addEventListener('modal-state-change', (e) => {
                    this.isAnyModalOpen = e.detail.isOpen;
                });

                // Check URL on init to auto-open cart for resume/correction on mobile
                const urlParams = new URLSearchParams(window.location.search);
                if ((urlParams.has('resume') || urlParams.has('correct')) && !this.isDesktop) {
                    // Use a small timeout to ensure cart items are rendered before animation
                    setTimeout(() => {
                        this.isCartVisible = true;
                    }, 100);
                }

                // When leaving the page, restore the bottom nav
                window.addEventListener('beforeunload', () => {
                    this.$store.ui.isBottomNavVisible = true;
                });

                // WORKFLOW FIX: Listen for focus return request from Cart (after Quantity Save)
                window.addEventListener('focus-product-search', () => {
                    this.$nextTick(() => {
                        if (this.$refs.searchInput) {
                            this.$refs.searchInput.focus();
                            // Optional: Restore last selection visual state?
                            // For now, focusing search allows "Arrow Down" to resume navigation perfectly.
                            this.formattedSearchQuery = this.searchQuery; // Ensure sync
                        }
                    });
                });

                this.$watch('searchQuery', (value) => {
                    console.log('👀 Watcher ACTIVE. Query:', value, 'Ignore:', this.ignoreNextSearchQueryWatch, 'IsScanning:', this.isScanning); // DEBUG watcher
                    
                    if (this.isScanning) {
                         console.log('🛑 Aborting: Scanner Mode is ON'); 
                         return;
                    }
                    if (this.ignoreNextSearchQueryWatch) {
                        console.log('✋ Watcher IGNORED due to flag');
                        this.ignoreNextSearchQueryWatch = false;
                        return;
                    }
                    // If scanner mode is on, do nothing as the scanner "types"
                    if (this.isScannerMode) {
                        return;
                    }
                    // Otherwise, filter products as a normal user types
                    this.selectedIndex = -1; // Reset selection on new search
                    // SET FLAG before changing categoryId to prevent loop
                    this.ignoreNextCategoryWatch = true;
                    this.categoryId = ''; // Reset category filter
                    this.fetchProducts();
                });
                this.$watch('categoryId', (value) => {
                    // CHECK FLAG and skip if triggered by searchQuery watcher
                    if (this.ignoreNextCategoryWatch) {
                        this.ignoreNextCategoryWatch = false;
                        return;
                    }
                    
                    this.selectedIndex = -1; // Reset selection on new category
                    this.searchQuery = ''; // Only clear search if user clicked category
                    
                    this.fetchProducts();
                });

                // F3 Scanner Mode Watcher - Switch Focus to Ghost Input
                this.$watch('isScannerMode', (value) => {
                    if (value) {
                        this.$nextTick(() => {
                            if (this.$refs.scannerTrap) this.$refs.scannerTrap.focus();
                        });
                    } else {
                        // Return to search
                        this.$nextTick(() => {
                            if (this.$refs.searchInput) this.$refs.searchInput.focus();
                        });
                    }
                });
            },

            handleTrapKeydown(e) {
                // Allow control keys (F3 to toggle, Escape to exit) to bubble up to global listener
                if (e.key === 'F3' || e.key === 'Escape') {
                    return;
                }

                // Stop global listener from also trying to process this (text input)
                e.stopPropagation();
                
                if (e.key === 'Enter') {
                    e.preventDefault();
                    
                    // Robust value retrieval: Try x-model then DOM value
                    // This handles cases where x-model update lags behind high-speed scanners
                    let val = this.ghostQuery;
                    if (!val || val.length === 0) {
                        val = e.target.value;
                    }
                    
                    if (val && val.length > 2) {
                        this.handleScannedCode(val);
                        this.ghostQuery = '';
                        e.target.value = ''; // Manual clear to be safe
                    }
                }
            },

            playSound(type) {
                if (this.sounds && this.sounds[type]) {
                    // Clone node to allow overlapping sounds (fast scanning)
                    const sound = this.sounds[type].cloneNode();
                    sound.play().catch(e => console.error("Error playing sound:", e));
                }
            },

            setCustomer(customer) {
                console.log('👤 setCustomer called with:', customer); // DEBUG
                this.customer = customer;
                this.currentCustomerId = customer ? customer.id : null;
                this.isCustomerSelected = !!customer;
                this.selectedIndex = -1; // Reset product selection to avoid confusion
                
                // UNIFIED WORKFLOW: 
                // We do NOT switch category anymore.
                // We just refresh the product list, and the backend will merge recommendations at the top.
                console.log('🔄 Calling fetchProducts() from setCustomer...'); // DEBUG
                this.fetchProducts();
            },

            clearCustomer() {
                this.isCustomerSelected = false;
                this.currentCustomerId = null;
                this.customer = null;
                this.recommendedProducts = [];
                if (this.categoryId === 'recommendations') {
                    this.categoryId = '';
                }
            },

            fetchProducts() {
                // Debounce to prevent double-fetching on initialization (Watcher vs Init race)
                if (this.fetchTimeout) clearTimeout(this.fetchTimeout);
                
                this.fetchTimeout = setTimeout(() => {
                    this.executeFetch();
                }, 50); // 50ms buffer to merge upgrade/init calls
            },

            executeFetch() {
                // Generate unique ID for this request to prevent race conditions (stale overwrites)
                const requestId = Date.now();
                this.lastFetchId = requestId;

                console.log('🚀 fetchProducts START. RequestID:', requestId, 'CustomerID:', this.currentCustomerId); // DEBUG
                this.isLoading = true;
                
                // Base URL with Cache Buster for Mobile
                let url = `/api/products?q=${this.searchQuery}&category_id=${this.categoryId}&t=${Date.now()}`;
                
                // NEW: Pass customer_id to fetch personalized recommendations
                if (this.currentCustomerId) {
                    url += `&customer_id=${this.currentCustomerId}`;
                }
                
                fetch(url, {
                    headers: {
                        'X-XSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    credentials: 'include'
                })
                    .then(response => response.json())
                    .then(data => {
                        // RACE CONDITION FIX:
                        // If a newer request has started since this one, ignore this result
                        if (requestId !== this.lastFetchId) {
                            console.log('⚠️ Ignoring stale response. RequestID:', requestId, 'Latest:', this.lastFetchId);
                            return;
                        }

                        this.products = data; 
                        this.isLoading = false;
                        
                        // DEBUG REQUESTED BY USER - Removed strict checks to keep log cleaner
                        // if (this.currentCustomerId) ...
                    })
                    .catch(error => {
                        if (requestId === this.lastFetchId) {
                             console.error('Error fetching products:', error); 
                             this.isLoading = false;
                        }
                    });
            },

            handleEscape() {
                if (this.isModalOpen) {
                    this.closeModal();
                } else {
                    this.clearSearchAndExit();
                }
            },

            clearSearchAndExit() {
                this.searchQuery = '';
                this.selectedIndex = -1;
                this.$refs.searchInput.blur();
            },

            resetSearchAndFocus() {
                // Optimize: prevent fetching "All Products" (default view) when clearing.
                // We assume user is about to type something new immediately.
                this.ignoreNextSearchQueryWatch = true; 
                this.searchQuery = '';
                this.products = []; // Clear grid immediately for visual feedback
                this.selectedIndex = -1;
                if (this.isDesktop) {
                    this.$refs.searchInput.focus();
                }
            },

            prepareForModal() {
                this.selectedIndex = -1;
                this.$refs.searchInput.blur();
            },

            getGridColumns() {
                const width = window.innerWidth;
                if (width >= 1280) return 6; // xl
                if (width >= 640) return 4;  // sm, md, lg
                return 3;                    // mobile
            },

            handleCartReset() {
                // Reset all UI state after payment/hold
                this.categoryId = '';
                this.searchQuery = '';
                this.selectedIndex = -1;
                this.clearCustomer();
                
                // Handle mobile cart visibility
                if (!this.isDesktop) {
                    this.isCartVisible = false;
                }
                
                // Re-fetch default product list
                this.fetchProducts();
            },

            // Keyboard Listeners (Refactored to Alpine Method)
            handleGlobalKeydown(e) {
                // Ignore if modal/cart open (except Escape)
                // We use isAnyModalOpen from the event listener
                if (this.isAnyModalOpen || this.showShortcutModal || this.isCartModalOpen || (!this.isDesktop && this.isCartVisible)) {
                     // Allow Escape to close things
                     if (e.key === 'Escape') {
                         this.handleEscape();
                         return;
                     }
                     return;
                }

                // Ops Modal Speed Dial (Only when Ops Modal is Open) - Handled in logic below or separate check?
                // Actually handleEscape handles closing. We need to catch 1-4 if Ops Modal is open.
                if (this.showOpsModal) {
                    if (e.key === '1' || e.key === 'h' || e.key === 'H') window.location.href = "{{ route('dashboard') }}";
                    if (e.key === '2' || e.key === 'r' || e.key === 'R') window.location.href = "{{ route('reports.transaction-history') }}";
                    if (e.key === '3' || e.key === 't' || e.key === 'T') window.location.href = "{{ route('transactions.pending') }}";
                    if (e.key === '4' || e.key === 's' || e.key === 'S') window.location.href = "{{ route('cash-drawer.management') }}";
                    if (e.key === 'Escape') this.showOpsModal = false;
                    return; 
                }
                
                // === GLOBAL SHORTCUTS ===
                if (e.key === 'F2') { e.preventDefault(); this.prepareForModal(); window.dispatchEvent(new CustomEvent('shortcut:pay')); return; }
                if (e.key === 'F3') { e.preventDefault(); this.isScannerMode = !this.isScannerMode; return; }
                if (e.key === 'F4') { e.preventDefault(); this.prepareForModal(); window.dispatchEvent(new CustomEvent('shortcut:hold')); return; }
                if (e.key === 'F7') { e.preventDefault(); this.prepareForModal(); window.dispatchEvent(new CustomEvent('shortcut:reduction')); return; }
                if (e.key === 'F8') { e.preventDefault(); this.prepareForModal(); window.dispatchEvent(new CustomEvent('shortcut:quantity')); return; }
                if (e.key === 'F9') { e.preventDefault(); this.prepareForModal(); window.dispatchEvent(new CustomEvent('shortcut:customer')); return; }
                if (e.key === 'F10') { e.preventDefault(); this.showOpsModal = true; return; }
                if (e.key === 'Escape') { this.handleEscape(); return; }
                
                // !!! CRITICAL: Ignore other shortcuts if customer modal is open (prevent leak)
                // We check for the presence of the customer modal in the DOM or focus state
                if (document.activeElement && document.activeElement.closest('[x-data="customerSearch()"]')) {
                    return;
                }
                
                const targetIsInput = e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.isContentEditable;
                const targetIsSearch = e.target === this.$refs.searchInput;

                // New Shortcuts
                if (e.key === '+' || e.key === '=') { e.preventDefault(); window.dispatchEvent(new CustomEvent('shortcut:quantity-inc')); return; }
                if (e.key === '-' || e.key === '_') { e.preventDefault(); window.dispatchEvent(new CustomEvent('shortcut:quantity-dec')); return; }
                if (e.key === '/' && !targetIsInput) { e.preventDefault(); this.resetSearchAndFocus(); return; }
                
                // Delete: Clear search if not input OR if input is search box
                if (e.key === 'Delete' && (!targetIsInput || targetIsSearch)) { 
                    e.preventDefault(); 
                    this.resetSearchAndFocus(); 
                    return; 
                }
                
                if (e.key === '?' && !targetIsInput) { e.preventDefault(); this.showShortcutModal = !this.showShortcutModal; return; }

                // Ignore if modal/cart open (CHECK MOVED TO TOP OF FUNCTION)
                // if (this.isAnyModalOpen ... ) return; 


                // Double space shortcut
                if (e.key === ' ' && !targetIsInput) {
                    e.preventDefault();
                    const now = Date.now();
                    if (now - this.lastSpaceTime < 300) { 
                        this.resetSearchAndFocus(); 
                        this.lastSpaceTime = 0; 
                    } else { 
                        this.lastSpaceTime = now; 
                    }
                    return;
                }

                // Global ArrowDown: Focus search and ensure selection
                if (e.key === 'ArrowDown' && !targetIsSearch && this.barcodeBuffer.length === 0) {
                    e.preventDefault();
                    this.$refs.searchInput.focus();
                    
                    // Visual feedback
                    this.isSearchFocusedByShortcut = true;
                    setTimeout(() => this.isSearchFocusedByShortcut = false, 300);

                    // If no product selected, select the first one
                    if (this.selectedIndex === -1) {
                        if (this.products.length > 0) {
                            this.selectedIndex = 0;
                            this.scrollIntoView();
                        }
                        return;
                    }
                    // If product IS selected, we fall through to the 'Navigation' block below
                    // to handle the actual movement (Next Item)
                }

                // Navigation
                if (this.selectedIndex > -1) {
                    if(['ArrowDown','ArrowRight','ArrowUp','ArrowLeft','Enter'].includes(e.key)) {
                        // Only handle navigation if buffer is empty (not scanning)
                        if (this.barcodeBuffer.length === 0) {
                            e.preventDefault();
                            const cols = this.getGridColumns();
                            
                            if(e.key === 'ArrowRight') { 
                                this.selectedIndex = Math.min(this.products.length - 1, this.selectedIndex + 1); 
                                this.scrollIntoView(); 
                            }
                            if(e.key === 'ArrowLeft') { 
                                this.selectedIndex = Math.max(0, this.selectedIndex - 1); 
                                this.scrollIntoView(); 
                            }
                            if(e.key === 'ArrowDown') { 
                                this.selectedIndex = Math.min(this.products.length - 1, this.selectedIndex + cols); 
                                this.scrollIntoView(); 
                            }
                            if(e.key === 'ArrowUp') { 
                                this.selectedIndex = Math.max(0, this.selectedIndex - cols); 
                                this.scrollIntoView(); 
                            }
                            
                            if(e.key === 'Enter' && this.products[this.selectedIndex]) { this.openModal(this.products[this.selectedIndex]); }
                            return;
                        }
                    }
                }

                // Enter navigation from search
                if (targetIsSearch && e.key === 'ArrowDown' && this.barcodeBuffer.length === 0) {
                    e.preventDefault();
                    if (this.products.length > 0) { this.selectedIndex = 0; this.scrollIntoView(); }
                    return;
                }

                // --- OPTIMIZED BARCODE SCANNER LOGIC ---
                const now = Date.now();
                const timeDiff = now - this.lastKeyTime;
                this.lastKeyTime = now;

                // Check if input is fast (scanner usually < 30-50ms, but Bluetooth can be slower)
                const isFast = timeDiff < 150; // Increased from 60

                // FIX: Do NOT enable scanner mode if user is typing in the search box.
                // This allows humans to type fast (80-100ms) without triggering "Scanner Mode ABORT"
                if (isFast && !targetIsSearch) {
                    this.isScanning = true;
                    if (this.scanningTimeout) clearTimeout(this.scanningTimeout);
                    this.scanningTimeout = setTimeout(() => {
                        this.isScanning = false;
                    }, 500); // Increased from 200
                }

                // If typing in an input but it's SLOW, ignore (let it be manual input)
                // If it's FAST, we assume it's a scanner, even if focused on an input
                if (!isFast && targetIsInput && !targetIsSearch) {
                    this.barcodeBuffer = ''; // Reset buffer on manual typing
                    return; 
                }

                // Reset buffer if gap is too long
                if (timeDiff > 500) { // Increased from 100
                    this.barcodeBuffer = '';
                }

                if (e.key === 'Enter') {
                    // Determine what to process: buffer or search input
                    let codeToProcess = '';
                    
                    if (this.barcodeBuffer.length > 2) {
                        codeToProcess = this.barcodeBuffer;
                        e.preventDefault(); 
                        e.stopPropagation();
                    } else if (targetIsSearch && this.searchQuery.length > 2) {
                        // Fallback for manual entry in search box
                        codeToProcess = this.searchQuery;
                    }

                    if (codeToProcess) {
                        this.handleScannedCode(codeToProcess);
                        this.barcodeBuffer = ''; 
                        if (this.scanTimeout) clearTimeout(this.scanTimeout);
                        
                        if (targetIsSearch) {
                            this.searchQuery = ''; 
                            this.ignoreNextSearchQueryWatch = true;
                            // Optimize Auto Clear: Force render update immediately
                            if (this.$refs.searchInput) this.$refs.searchInput.value = '';
                        }
                    }
                    return;
                }

                // Ignore special keys
                if (e.key.length > 1) return;

                // CRITICAL FIX: If typing in Search Box, DO NOT use barcode buffer.
                // Prevents "System Confused" (Search Debounce vs Scanner Timeout race condition)
                if (targetIsSearch) {
                    return;
                }

                this.barcodeBuffer += e.key;
                
                // Auto-submit on pause (if no Enter is sent)
                if (this.scanTimeout) clearTimeout(this.scanTimeout);
                this.scanTimeout = setTimeout(() => {
                    if (this.barcodeBuffer.length > 5) {
                        this.handleScannedCode(this.barcodeBuffer);
                        this.barcodeBuffer = '';
                    }
                }, 200);
            },

            handleScannedCode(code) {
                // Push code to queue and trigger processing
                this.scanQueue.push(code);
                this.processScanQueue();

                // SELF-HEALING FOCUS:
                // Regardless of where the scan came from (global buffer or input),
                // we need to return focus to the correct element.
                this.$nextTick(() => {
                    if (this.isScannerMode) {
                        if (this.$refs.scannerTrap) this.$refs.scannerTrap.focus();
                    } else if (this.$refs.searchInput) {
                        this.$refs.searchInput.focus();
                    }
                });
            },

            processScanQueue() {
                // Process all items currently in the queue immediately
                while (this.scanQueue.length > 0) {
                    const code = this.scanQueue.shift();
                    // Fire and forget - allow parallel requests for speed
                    this.fetchProductsByBarcode(code);
                }
            },

            async fetchProductsByBarcode(barcode) {
                try {
                    // Optimistic UI: Play sound immediately? No, wait for result to know if success/error.
                    // But we want it "fast".
                    
                    const response = await fetch(`/api/products/by-code/${barcode}`, {
                        headers: {
                            'X-XSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        },
                        credentials: 'include'
                    });
                    const product = await response.json();

                    if (response.ok) {
                        this.quickAddToCart(product);
                        // Sound is played in quickAddToCart
                        
                        // Clear search if it was populated
                        if (this.searchQuery === barcode) {
                            this.searchQuery = '';
                            this.ignoreNextSearchQueryWatch = true;
                        }
                    } else {
                        this.playSound('error');
                        window.Livewire.dispatch('show-alert', { type: 'error', message: product.message || 'Produk tidak ditemukan.' });
                    }
                } catch (error) {
                    console.error('Error fetching product by barcode:', error);
                    this.playSound('error');
                    window.Livewire.dispatch('show-alert', { type: 'error', message: 'Gagal mengambil data produk.' });
                }
            },

            // Product Search Methods
            fetchCategories() {
                fetch('/api/categories?t=' + Date.now(), {
                    headers: {
                        'X-XSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    credentials: 'include'
                })
                    .then(response => response.json())
                    .then(data => { 
                        console.log('📦 Categories Fetched:', data); // DEBUG
                        // Data Integrity Check
                        if (data.length > 0 && data[0].hasOwnProperty('retail_price')) {
                            console.error('🚨 CRITICAL: Product Data detected in Categories Variable!', data[0]);
                            window.Livewire.dispatch('show-alert', { type: 'error', message: 'Error: Data Kategori Tercemar Produk!' });
                        }
                        this.categories = data; 
                    });
            },


            // Cart Methods
            quickAddToCart(product) {
                if (product.stock <= 0) {
                    this.playSound('error');
                    window.Livewire.dispatch('show-alert', { type: 'error', message: 'Stok produk habis.' });
                    return;
                }
                this.playSound('success');
                this.$dispatch('add-to-cart', {
                    product: product,
                    quantity: 1
                });
            },

            // Quantity Modal Methods - REFACTORED TO CART
            openModal(product) {
                if (product.stock <= 0) {
                    window.Livewire.dispatch('show-alert', { type: 'error', message: 'Stok produk habis.' });
                    return;
                }
                
                // CRITICAL FIX: Blur current element (Search Input / Button) to release focus.
                // This solves the issue on iOS/Tablet where focus stays on the list, preventing the Modal Input from focusing.
                if (document.activeElement instanceof HTMLElement) {
                    document.activeElement.blur();
                }

                // Dispatch event to Cart component
                console.log('Dispatching trigger-quantity-modal for:', product.name);
                window.dispatchEvent(new CustomEvent('trigger-quantity-modal', { 
                    detail: { product: product, mode: 'add' },
                    bubbles: true,
                    composed: true
                }));
            },
            
            closeModal() {
               // No-op (Legacy)
            },

            // Helper
            formatCurrency(amount) {
                return new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    minimumFractionDigits: 0
                }).format(amount);
            },

            scrollIntoView() {
                this.$nextTick(() => {
                    const element = document.getElementById('product-' + this.selectedIndex);
                    if (element) {
                        element.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                });
            },
            playSound(type) {
                if (this.sounds && this.sounds[type]) {
                    const sound = this.sounds[type].cloneNode();
                    sound.play().catch(e => console.error("Error playing sound:", e));
                }
            },
            shareDebt() {
                if (!this.customer || !this.customer.phone) {
                    window.Livewire.dispatch('show-alert', { type: 'error', message: 'Nomor HP pelanggan tidak tersedia.' });
                    return;
                }
                // Remove leading 0 and replace with 62 if necessary, or just use as is if already formatted
                let phone = this.customer.phone.replace(/\D/g, '');
                if (phone.startsWith('0')) {
                    phone = '62' + phone.substring(1);
                }
                
                const message = `Halo ${this.customer.name}, Anda memiliki total hutang sebesar ${this.formatCurrency(this.customer.debt)} di NanangStore. Mohon segera dilunasi. Terima kasih.`;
                const url = `https://wa.me/${phone}?text=${encodeURIComponent(message)}`;
                window.open(url, '_blank');
            },
            shareBill() {
                // Dispatch event to Livewire to handle bill sharing (since we need cart items)
                window.Livewire.dispatch('share-bill');
            },

            // DEBUGGING TOOLS
            debugTyping(e) {
                const now = Date.now();
                if (!this.lastDebugKeyTime) {
                    this.lastDebugKeyTime = now;
                    return;
                }
                const diff = now - this.lastDebugKeyTime;
                this.lastDebugKeyTime = now;
                
                const speedType = diff < 50 ? '⚡ FAST (Scanner/Robot)' : (diff < 150 ? '🏎️ FAST (Human)' : '🚶 SLOW');
                
                console.groupCollapsed(`⌨️ Key: "${e.key}" | Diff: ${diff}ms | ${speedType}`);
                console.log('Current Query:', this.searchQuery);
                console.log('Input Value:', e.target.value);
                console.log('Is Scanner Mode:', this.isScannerMode);
                console.log('Pending Watcher:', this.ignoreNextSearchQueryWatch);
                console.groupEnd();
            }
        }
    }
</script>

<!-- Operations Panel Modal (Teleported) -->
<template x-teleport="body">
    <div x-show="showOpsModal" x-cloak 
         class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
         x-transition:enter="ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95">
        <div @click.away="showOpsModal = false" class="bg-white rounded-3xl shadow-2xl w-full max-w-lg overflow-hidden border border-gray-100">
            <div class="p-6 bg-gradient-to-r from-gray-50 to-white border-b flex justify-between items-center">
                <div>
                    <h3 class="text-xl font-black text-gray-800 tracking-tight">Menu Operasional</h3>
                    <p class="text-sm text-gray-500 font-medium">Pilih menu atau tekan angka shortcut</p>
                </div>
                <button @click="showOpsModal = false" class="p-2 rounded-full hover:bg-gray-100 text-gray-400 hover:text-gray-600 transition-all">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            
            <div class="p-6 grid grid-cols-2 gap-4">
                <!-- 1. Dashboard -->
                <a href="{{ route('dashboard') }}" wire:navigate class="group relative flex flex-col items-center justify-center p-6 bg-blue-50 hover:bg-blue-600 rounded-2xl border border-blue-100 transition-all duration-200 hover:shadow-xl hover:shadow-blue-500/20 hover:-translate-y-1">
                    <div class="absolute top-3 left-3 w-8 h-8 rounded-full bg-white text-blue-600 font-bold flex items-center justify-center shadow-sm text-sm group-hover:bg-white/20 group-hover:text-white">1</div>
                    <svg class="w-10 h-10 text-blue-600 group-hover:text-white mb-3 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                    <span class="font-bold text-gray-700 group-hover:text-white text-lg">Dashboard</span>
                    <span class="text-xs text-gray-400 group-hover:text-blue-100 mt-1">Halaman Utama</span>
                </a>

                <!-- 2. Riwayat Transaksi -->
                <a href="{{ route('reports.transaction-history') }}" wire:navigate class="group relative flex flex-col items-center justify-center p-6 bg-purple-50 hover:bg-purple-600 rounded-2xl border border-purple-100 transition-all duration-200 hover:shadow-xl hover:shadow-purple-500/20 hover:-translate-y-1">
                    <div class="absolute top-3 left-3 w-8 h-8 rounded-full bg-white text-purple-600 font-bold flex items-center justify-center shadow-sm text-sm group-hover:bg-white/20 group-hover:text-white">2</div>
                    <svg class="w-10 h-10 text-purple-600 group-hover:text-white mb-3 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span class="font-bold text-gray-700 group-hover:text-white text-lg">Riwayat</span>
                    <span class="text-xs text-gray-400 group-hover:text-purple-100 mt-1">Cetak Ulang Struk</span>
                </a>

                <!-- 3. Ambil Tunda -->
                <a href="{{ route('transactions.pending') }}" wire:navigate class="group relative flex flex-col items-center justify-center p-6 bg-amber-50 hover:bg-amber-500 rounded-2xl border border-amber-100 transition-all duration-200 hover:shadow-xl hover:shadow-amber-500/20 hover:-translate-y-1">
                    <div class="absolute top-3 left-3 w-8 h-8 rounded-full bg-white text-amber-600 font-bold flex items-center justify-center shadow-sm text-sm group-hover:bg-white/20 group-hover:text-white">3</div>
                    <svg class="w-10 h-10 text-amber-600 group-hover:text-white mb-3 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span class="font-bold text-gray-700 group-hover:text-white text-lg">Ambil Tunda</span>
                    <span class="text-xs text-gray-400 group-hover:text-amber-100 mt-1">Recall Pending</span>
                </a>

                <!-- 4. Laci Kasir -->
                <a href="{{ route('cash-drawer.management') }}" wire:navigate class="group relative flex flex-col items-center justify-center p-6 bg-emerald-50 hover:bg-emerald-600 rounded-2xl border border-emerald-100 transition-all duration-200 hover:shadow-xl hover:shadow-emerald-500/20 hover:-translate-y-1">
                    <div class="absolute top-3 left-3 w-8 h-8 rounded-full bg-white text-emerald-600 font-bold flex items-center justify-center shadow-sm text-sm group-hover:bg-white/20 group-hover:text-white">4</div>
                    <svg class="w-10 h-10 text-emerald-600 group-hover:text-white mb-3 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    <span class="font-bold text-gray-700 group-hover:text-white text-lg">Laci Kasir</span>
                    <span class="text-xs text-gray-400 group-hover:text-emerald-100 mt-1">Masuk/Keluar Uang</span>
                </a>
            </div>
            
            <!-- DEBUG TOGGLE -->
            <div class="p-6 border-t bg-gray-50">
                 <button @click="showDebug = !showDebug; showOpsModal = false" class="w-full py-3 bg-gray-800 hover:bg-black text-white rounded-xl font-bold transition-all">
                    <span x-text="showDebug ? 'Matikan Debug Mode' : 'Aktifkan Debug Mode'"></span>
                </button>
            </div>
        </div>
    </div>
</template>

<!-- DEBUG OVERLAY -->
<div x-show="showDebug" x-cloak class="fixed inset-0 z-[100] bg-black/80 text-white p-4 overflow-auto font-mono text-xs">
    <div class="flex justify-between items-center mb-4 sticky top-0 bg-black/90 p-2 border-b border-gray-700">
        <h2 class="text-xl font-bold text-red-500">DEBUG MODE ACTIVE</h2>
        <button @click="showDebug = false" class="px-4 py-2 bg-gray-700 rounded hover:bg-gray-600">Close</button>
    </div>
    
    <div class="grid grid-cols-2 gap-4">
        <div class="border border-gray-700 p-2 rounded">
            <h3 class="font-bold text-green-400 mb-2">Status</h3>
            <p>Scanning: <span x-text="isScanning"></span></p>
            <p>Loading: <span x-text="isLoading"></span></p>
            <p>Category ID: <span x-text="categoryId"></span></p>
            <p>Search Query: <span x-text="searchQuery"></span></p>
            <p>Products Count: <span x-text="products.length"></span></p>
            <p>Categories Count: <span x-text="categories.length"></span></p>
        </div>
        
        <div class="border border-gray-700 p-2 rounded">
             <h3 class="font-bold text-blue-400 mb-2">First Category Sample</h3>
             <pre x-text="JSON.stringify(categories[0], null, 2)" class="overflow-auto max-h-40"></pre>
        </div>
        
        <div class="col-span-2 border border-gray-700 p-2 rounded">
             <h3 class="font-bold text-yellow-400 mb-2">Products Data Snapshot (First 3)</h3>
             <pre x-text="JSON.stringify(products.slice(0, 3), null, 2)" class="overflow-auto max-h-96"></pre>
        </div>
        
        <div class="col-span-2 border border-gray-700 p-2 rounded">
             <h3 class="font-bold text-purple-400 mb-2">Products Data Snapshot (Last 3)</h3>
             <pre x-text="JSON.stringify(products.slice(-3), null, 2)" class="overflow-auto max-h-96"></pre>
        </div>
    </div>
</div>
</div>

