<div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
    <div class="md:flex md:items-center md:justify-between mb-6">
        <div class="flex-1 min-w-0">
            <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                Laci Kas Harian (Gabungan)
            </h2>
        </div>
        <div class="mt-4 flex md:mt-0 md:ml-4 space-x-2">
            <!-- Filter Tanggal -->
            <input type="date" wire:model.live="date" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
        </div>
    </div>

    <!-- Balance Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <!-- Saldo Awal -->
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <dt class="text-sm font-medium text-gray-500 truncate">Total Saldo Awal</dt>
                <dd class="mt-1 text-2xl font-semibold text-gray-900">
                    Rp {{ number_format($drawer ? $drawer->opening_balance : 0, 0, ',', '.') }}
                </dd>
                <div class="mt-2">
                    @if($drawer && $drawer->status === 'closed')
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800">Closed</span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">Open</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Nanang Store Summary -->
        <div class="bg-white overflow-hidden shadow rounded-lg border-t-4 border-indigo-500">
            <div class="px-4 py-5 sm:p-6">
                <h3 class="text-sm font-medium text-indigo-600 truncate mb-2">Nanang Store</h3>
                <div class="flex justify-between text-sm mb-1">
                    <span class="text-gray-500">Masuk:</span>
                    <span class="text-green-600 font-semibold">+{{ number_format($summary['nanang']['income'] ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-gray-500">Keluar:</span>
                    <span class="text-red-600 font-semibold">-{{ number_format($summary['nanang']['expense'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
        
        <!-- Giling Bakso Summary -->
        <div class="bg-white overflow-hidden shadow rounded-lg border-t-4 border-orange-500">
            <div class="px-4 py-5 sm:p-6">
                <h3 class="text-sm font-medium text-orange-600 truncate mb-2">Giling Bakso</h3>
                 <div class="flex justify-between text-sm mb-1">
                    <span class="text-gray-500">Masuk:</span>
                    <span class="text-green-600 font-semibold">+{{ number_format($summary['bakso']['income'] ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-gray-500">Keluar:</span>
                    <span class="text-red-600 font-semibold">-{{ number_format($summary['bakso']['expense'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
        
        <!-- Saldo Akhir -->
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <dt class="text-sm font-medium text-gray-500 truncate">
                    Total Saldo Akhir 
                </dt>
                <dd class="mt-1 text-2xl font-semibold text-gray-900">
                    Rp {{ number_format($currentBalance, 0, ',', '.') }}
                </dd>
                 <dd class="mt-1 text-xs text-gray-400">
                    (Fisik di Laci)
                </dd>
            </div>
        </div>
    </div>
    
    <!-- Actions -->
    <div class="mb-6 flex space-x-3">
        @if(!$drawer || $drawer->status === 'open')
            <button wire:click="openTransactionModal('income')" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700">
                + Tambah Pemasukan
            </button>
            <button wire:click="openTransactionModal('expense')" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-red-600 hover:bg-red-700">
                - Tambah Pengeluaran
            </button>
            <div class="flex-grow"></div>
            <button wire:click="openCloseModal" class="inline-flex items-center px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                <svg class="h-5 w-5 mr-2 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
                Tutup Laci Kas
            </button>
        @else
             <div class="p-3 w-full bg-gray-100 rounded-lg text-center text-gray-500 font-medium">
                Laci kas sudah ditutup. 
                @if($drawer)
                    (Oleh: {{ $drawer->closedBy->name ?? 'System' }} pada {{ $drawer->closed_at->format('H:i') }})
                @endif
             </div>
        @endif
    </div>
    
    <!-- Transaction List -->
    <div class="bg-white shadow overflow-hidden sm:rounded-lg">
        <div class="px-4 py-5 sm:px-6">
            <h3 class="text-lg leading-6 font-medium text-gray-900">Riwayat Transaksi Gabungan</h3>
        </div>
        <div class="border-t border-gray-200">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jam</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Toko</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Keterangan</th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Jumlah (Rp)</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($transactions as $transaction)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $transaction->created_at->format('H:i') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if($transaction->business_unit === 'nanang_store')
                                    <span class="text-indigo-600 font-semibold">Nanang Store</span>
                                @elseif($transaction->business_unit === 'giling_bakso')
                                    <span class="text-orange-600 font-semibold">Giling Bakso</span>
                                @else
                                    <span class="text-gray-500">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $transaction->type === 'income' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                    {{ ucfirst($transaction->category) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900">
                                {{ $transaction->description }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium {{ $transaction->type === 'income' ? 'text-green-600' : 'text-red-600' }}">
                                {{ $transaction->type === 'income' ? '+' : '-' }} {{ number_format($transaction->amount, 0, ',', '.') }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">
                                Belum ada transaksi hari ini.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Modals -->
    <!-- ... Transaction Modal ... -->
    <div x-data="{ show: @entangle('showTransactionModal') }" x-show="show" x-cloak class="fixed z-50 inset-0 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
             <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                     <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
                        {{ $type === 'income' ? 'Tambah Pemasukan' : 'Tambah Pengeluaran' }}
                     </h3>
                     <div class="space-y-4">
                         <!-- Transaction ID Input (Only for Income/Penjualan) -->
                         <div x-show="$wire.type === 'income' && $wire.category === 'penjualan'" class="transition-all duration-300">
                             <label class="block text-sm font-medium text-gray-700">ID Transaksi / No. Invoice (Opsional)</label>
                             <div class="mt-1 flex rounded-md shadow-sm">
                                 <input type="text" wire:model.live.debounce.500ms="salesTransactionId" placeholder="INV-..." class="flex-1 min-w-0 block w-full px-3 py-2 rounded-md border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                             </div>
                             <p class="mt-1 text-xs text-gray-500">Otomatis deteksi toko berdasarkan produk.</p>
                         </div>

                         <!-- Store Selection -->
                         <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Pilih Toko Sumber/Tujuan</label>
                            <div class="grid grid-cols-2 gap-4">
                                <label class="flex items-center p-3 border rounded-md cursor-pointer hover:bg-gray-50 {{ $formBusinessUnit === 'nanang_store' ? 'border-indigo-500 bg-indigo-50' : 'border-gray-200' }}">
                                    <input type="radio" wire:model.live="formBusinessUnit" value="nanang_store" class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300">
                                    <span class="ml-3 block text-sm font-medium text-gray-700">Nanang Store</span>
                                </label>
                                <label class="flex items-center p-3 border rounded-md cursor-pointer hover:bg-gray-50 {{ $formBusinessUnit === 'giling_bakso' ? 'border-orange-500 bg-orange-50' : 'border-gray-200' }}">
                                    <input type="radio" wire:model.live="formBusinessUnit" value="giling_bakso" class="h-4 w-4 text-orange-600 focus:ring-orange-500 border-gray-300">
                                    <span class="ml-3 block text-sm font-medium text-gray-700">Giling Bakso</span>
                                </label>
                            </div>
                            @error('formBusinessUnit') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                         </div>
                     
                         <div>
                             <label class="block text-sm font-medium text-gray-700">Jumlah (Rp)</label>
                             <input type="number" wire:model="amount" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                             @error('amount') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                         </div>
                         <div>
                             <label class="block text-sm font-medium text-gray-700">Kategori</label>
                             <select wire:model="category" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                @if(isset($categoryOptions[$type]))
                                    @foreach($categoryOptions[$type] as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                @endif
                             </select>
                             @error('category') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                         </div>
                         <div>
                             <label class="block text-sm font-medium text-gray-700">Keterangan</label>
                             <textarea wire:model="description" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"></textarea>
                             @error('description') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                         </div>
                     </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button wire:click="saveTransaction" type="button" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm">
                        Simpan
                    </button>
                    <button wire:click="$set('showTransactionModal', false)" type="button" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- ... Close Modal ... -->
    <div x-data="{ show: @entangle('showCloseModal') }" x-show="show" x-cloak class="fixed z-50 inset-0 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
             <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                     <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
                        Tutup Laci Kas (Finalisasi)
                     </h3>
                     <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-4">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-yellow-700">
                                    Aksi ini akan menutup transaksi untuk SELURUH toko hari ini.
                                </p>
                            </div>
                        </div>
                    </div>
                     <div class="space-y-4">
                         <div>
                             <dt class="text-sm font-medium text-gray-500">Saldo Akhir di Sistem</dt>
                             <dd class="text-2xl font-bold text-gray-900">Rp {{ number_format($currentBalance, 0, ',', '.') }}</dd>
                         </div>
                         <div>
                             <label class="block text-sm font-medium text-gray-700">Jumlah Uang Fisik (Actual)</label>
                             <input type="number" wire:model="actualCount" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                             @error('actualCount') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                         </div>
                     </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button wire:click="closeDrawer" type="button" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm">
                        Tutup Laci Sekarang
                    </button>
                    <button wire:click="$set('showCloseModal', false)" type="button" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
