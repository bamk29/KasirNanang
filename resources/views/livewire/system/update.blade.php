<div class="max-w-4xl mx-auto p-4" x-data="{ activeTab: 'update' }">
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <!-- Header & Tabs -->
        <div class="border-b border-slate-200 bg-slate-50 px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-4">
            <h2 class="text-2xl font-bold text-slate-800">System Management</h2>
            
            <div class="flex space-x-1 bg-white p-1 rounded-lg border border-slate-200 shadow-sm">
                <button @click="activeTab = 'update'" 
                    :class="activeTab === 'update' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50'"
                    class="px-4 py-2 rounded-md text-sm font-medium transition-all duration-200">
                    Update
                </button>
                <button @click="activeTab = 'maintenance'" 
                    :class="activeTab === 'maintenance' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50'"
                    class="px-4 py-2 rounded-md text-sm font-medium transition-all duration-200">
                    Maintenance
                </button>
                <button @click="activeTab = 'logs'" 
                    :class="activeTab === 'logs' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50'"
                    class="px-4 py-2 rounded-md text-sm font-medium transition-all duration-200">
                    Logs
                </button>
            </div>
        </div>

        <div class="p-6">
            <!-- Update Tab -->
            <div x-show="activeTab === 'update'" x-transition:enter="transition fade-in duration-300">
                <div class="mb-6 bg-blue-50 border border-blue-100 rounded-lg p-4 flex items-start gap-3">
                    <svg class="w-6 h-6 text-blue-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <div>
                        <h3 class="font-bold text-blue-800">System Update</h3>
                        <p class="text-blue-600 text-sm mt-1">
                            Perbarui aplikasi ke versi terbaru. Pastikan koneksi internet stabil.
                            Proses ini akan mereset perubahan lokal pada file sistem.
                        </p>
                    </div>
                </div>

                <div class="flex gap-4 mb-6">
                    <button wire:click="checkUpdate" wire:loading.attr="disabled" class="px-5 py-2.5 bg-slate-100 text-slate-700 rounded-xl hover:bg-slate-200 font-medium transition-all active:scale-95">
                        🔍 Check Updates
                    </button>
                    
                    <button wire:click="runUpdate" wire:loading.attr="disabled"
                        onclick="return confirm('Apakah Anda yakin? Aplikasi akan di-reset dan di-update.')"
                        class="px-5 py-2.5 bg-blue-600 text-white rounded-xl hover:bg-blue-700 font-medium transition-all active:scale-95 shadow-lg shadow-blue-500/30 flex items-center gap-2">
                        <span wire:loading wire:target="runUpdate" class="animate-spin">⏳</span>
                        🚀 Update Now
                    </button>
                </div>

                <div class="bg-slate-900 rounded-xl p-4 font-mono text-sm text-green-400 h-80 overflow-y-auto shadow-inner border border-slate-800 relative" id="terminal-output">
                    <div class="absolute top-2 right-2 px-2 py-1 bg-slate-800 rounded text-xs text-slate-400">Terminal Output</div>
                    @if(empty($output))
                        <div class="text-slate-500 italic mt-6 text-center">Ready to update...</div>
                    @else
                        @foreach($output as $line)
                            <div class="mb-1 border-l-2 border-transparent hover:border-slate-700 pl-2">> {{ $line }}</div>
                        @endforeach
                    @endif
                    <div wire:loading wire:target="runUpdate" class="mt-2 text-yellow-400 animate-pulse">
                        > Updating in progress... Please wait...
                    </div>
                </div>
            </div>

            <!-- Maintenance Tab -->
            <div x-show="activeTab === 'maintenance'" x-transition:enter="transition fade-in duration-300" style="display: none;">
                <h3 class="text-lg font-bold text-slate-800 mb-4">System Maintenance</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Cache Cleaner -->
                    <div class="border border-slate-200 rounded-xl p-5 hover:border-blue-400 hover:shadow-md transition-all">
                        <div class="flex items-center gap-4 mb-3">
                            <div class="p-3 bg-amber-100 text-amber-600 rounded-lg">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.384-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"></path></svg>
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-700">Clear Cache</h4>
                                <p class="text-sm text-slate-500">Bersihkan cache aplikasi & config</p>
                            </div>
                        </div>
                        <p class="text-sm text-slate-600 mb-4">
                            Gunakan ini jika aplikasi terasa berat atau perubahan konfigurasi tidak muncul.
                        </p>
                        <button wire:click="clearCache" wire:loading.attr="disabled" class="w-full py-2 bg-amber-500 text-white rounded-lg hover:bg-amber-600 font-medium transition-colors active:scale-95 shadow-lg shadow-amber-500/20">
                            <span wire:loading wire:target="clearCache" class="animate-spin mr-2">♻️</span>
                            Bersihkan Cache
                        </button>
                    </div>
                </div>
            </div>

            <!-- Logs Tab -->
            <div x-show="activeTab === 'logs'" x-transition:enter="transition fade-in duration-300" style="display: none;">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-lg font-bold text-slate-800">System Logs</h3>
                        <p class="text-sm text-slate-500">Melihat 200 baris terakhir dari laravel.log</p>
                    </div>
                    <div class="flex gap-2">
                        <button wire:click="refreshLogs" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Refresh Logs">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                        </button>
                        <button wire:click="deleteLogs" onclick="return confirm('Hapus semua log? Tindakan ini tidak bisa dibatalkan.')" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Clear Logs">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </button>
                    </div>
                </div>

                <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 h-96 overflow-auto font-mono text-xs text-slate-700 whitespace-pre shadow-inner">
                    {{ $logs ?: 'Log file is empty or not found.' }}
                </div>
            </div>
        </div>
    </div>
    
    <!-- Auto scroll script -->
    <script>
        document.addEventListener('livewire:initialized', () => {
            const outputDiv = document.getElementById('terminal-output');
            if(outputDiv) {
                const observer = new MutationObserver(() => {
                    outputDiv.scrollTop = outputDiv.scrollHeight;
                });
                observer.observe(outputDiv, { childList: true, subtree: true });
            }
        });
    </script>
</div>
