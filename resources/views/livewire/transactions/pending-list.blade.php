<div class="h-screen flex flex-col">
    <div class="p-2 sm:p-2 lg:p-2 flex-shrink-0 mx-4">
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-xl font-semibold text-gray-900">Transaksi Tertunda</h1>
            </div>
        </div>

        <!-- Minimalist Summary -->
        <div class="mt-1 p-4 bg-blue-50 rounded-lg shadow-sm">
            <div class="text-sm text-gray-700 flex flex-wrap gap-x-6 gap-y-2">
                <p>
                    <span class="font-semibold text-gray-900">{{ $total_pending_transactions }}</span> Transaksi Tertunda
                </p>
                <p>
                    Total Nilai: <span class="font-semibold text-gray-900">Rp {{ number_format($total_pending_amount, 0, ',', '.') }}</span>
                </p>
                <p>
                    Stok Tertunda ({{ $product_2_name }}): <span class="font-semibold text-gray-900">{{ number_format($product_2_quantity, 2, ',', '.') }} Kg</span>
                </p>
            </div>
        </div>
    </div>

    <div class="flex-grow p-4 sm:p-6 lg:p-8 bg-gray-100 overflow-y-auto">
        @if($transactions->isEmpty())
            <div class="flex items-center justify-center h-full">
                <div class="text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path vector-effect="non-scaling-stroke" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m-9 1V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">Tidak ada transaksi tertunda</h3>
                    <p class="mt-1 text-sm text-gray-500">Semua transaksi sudah selesai atau dibatalkan.</p>
                </div>
            </div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-4">
                @php
                    $customerCounts = $transactions->whereNotNull('customer_id')->groupBy('customer_id')->map->count();
                @endphp
                @foreach ($transactions as $transaction)
                    @php
                        $isDuplicate = false;
                        if ($transaction->customer_id) {
                            $isDuplicate = ($customerCounts[$transaction->customer_id] ?? 0) > 1;
                        }
                    @endphp
                    <div class="bg-white rounded-xl shadow-md p-4 flex flex-col h-full text-center relative {{ $isDuplicate ? 'border-2 border-red-500 ring-4 ring-red-100' : '' }}">
                        @if ($isDuplicate)
                            <div class="absolute -top-3 -right-3 bg-red-500 text-white rounded-full p-1.5 shadow-md z-10 animate-bounce">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            </div>
                        @endif
                        <div class="flex-grow">
                            <p class="text-xs text-gray-500">{{ $transaction->created_at->diffForHumans() }}</p>
                            <p class="mt-2 font-semibold text-gray-800 truncate">{{ $transaction->customer->name ?? 'Pelanggan Umum' }}</p>
                            
                            @if ($isDuplicate)
                                <p class="text-[10px] text-red-600 font-bold bg-red-100 rounded-full px-2 py-0.5 inline-block mb-1">Duplikat!</p>
                            @endif

                            <p class="mt-1 text-lg font-bold text-blue-600">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</p>
                        </div>
                        <div class="mt-4 pt-4 border-t border-gray-100 flex flex-col space-y-2">
                            <a href="{{ route('pos.index', ['resume' => $transaction->id]) }}"
                               class="w-full text-center px-3 py-2 bg-blue-500 text-white rounded-lg text-sm font-semibold hover:bg-blue-600 transition-colors duration-200">
                                Lanjutkan
                            </a>
                            <button wire:click="confirmCancel({{ $transaction->id }})"
                               class="w-full text-center px-3 py-2 bg-gray-200 text-gray-700 rounded-lg text-sm font-semibold hover:bg-gray-300 transition-colors duration-200">
                                Batalkan
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Modal Konfirmasi Batal -->
    @if($transaction_to_cancel)
    <div class="fixed inset-0 bg-black bg-opacity-60 flex items-center justify-center z-50 p-4" x-data x-cloak>
        <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md" @click.away="$wire.set('transaction_to_cancel', null)">
            <h3 class="text-lg font-bold mb-2">Batalkan Transaksi?</h3>
            <p class="text-sm text-gray-600 mb-4">Anda yakin ingin membatalkan transaksi ini? Aksi ini tidak dapat diurungkan.</p>
            <div class="flex justify-end space-x-4">
                <button @click="$wire.set('transaction_to_cancel', null)" class="px-4 py-2 rounded-lg text-gray-600 bg-gray-100 hover:bg-gray-200">Tidak</button>
                <button wire:click="cancelTransaction" class="px-4 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700">Ya, Batalkan</button>
            </div>
        </div>
    </div>
    @endif
</div>
