<div class="max-w-6xl mx-auto p-4">
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <!-- Header -->
        <div class="border-b border-slate-200 bg-slate-50 px-6 py-4">
            <h2 class="text-2xl font-bold text-slate-800">Database Backup & Restore</h2>
            <p class="text-sm text-slate-500 mt-1">Kelola backup database untuk keamanan data</p>
        </div>

        <div class="p-6">
            <!-- Info Alert -->
            <div class="mb-6 bg-blue-50 border border-blue-100 rounded-lg p-4 flex items-start gap-3">
                <svg class="w-6 h-6 text-blue-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <div>
                    <h3 class="font-bold text-blue-800">Database Backup</h3>
                    <p class="text-blue-600 text-sm mt-1">
                        Backup akan disimpan di <code class="bg-blue-100 px-1 rounded">storage/app/backups/</code>. 
                        Pastikan folder memiliki permission yang sesuai.
                    </p>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="flex gap-4 mb-6">
                <button wire:click="createBackup" wire:loading.attr="disabled"
                    class="px-5 py-2.5 bg-green-600 text-white rounded-xl hover:bg-green-700 font-medium transition-all active:scale-95 shadow-lg shadow-green-500/30 flex items-center gap-2">
                    <span wire:loading wire:target="createBackup" class="animate-spin">⏳</span>
                    💾 Create Backup
                </button>
                
                <button wire:click="refreshBackups" wire:loading.attr="disabled"
                    class="px-5 py-2.5 bg-slate-100 text-slate-700 rounded-xl hover:bg-slate-200 font-medium transition-all active:scale-95">
                    🔄 Refresh List
                </button>
            </div>

            <!-- Output Console -->
            @if(!empty($output))
            <div class="bg-slate-900 rounded-xl p-4 font-mono text-sm text-green-400 h-64 overflow-y-auto shadow-inner border border-slate-800 mb-6" id="backup-output">
                <div class="absolute top-2 right-2 px-2 py-1 bg-slate-800 rounded text-xs text-slate-400">Console Output</div>
                @foreach($output as $line)
                    <div class="mb-1 border-l-2 border-transparent hover:border-slate-700 pl-2">> {{ $line }}</div>
                @endforeach
            </div>
            @endif

            <!-- Backup List -->
            <div class="bg-slate-50 border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-4 py-3 bg-slate-100 border-b border-slate-200">
                    <h3 class="font-bold text-slate-800">Backup History</h3>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-slate-100 text-xs uppercase text-slate-600">
                            <tr>
                                <th class="px-4 py-3 text-left">Filename</th>
                                <th class="px-4 py-3 text-left">Size</th>
                                <th class="px-4 py-3 text-left">Type</th>
                                <th class="px-4 py-3 text-left">Created</th>
                                <th class="px-4 py-3 text-left">Status</th>
                                <th class="px-4 py-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse($backups as $backup)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <span class="text-2xl">📦</span>
                                        <span class="font-mono text-sm text-slate-700">{{ $backup->filename }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-600">
                                    {{ $backup->formatted_size }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 rounded-full text-xs font-medium
                                        {{ $backup->type === 'auto' ? 'bg-blue-100 text-blue-700' : 'bg-green-100 text-green-700' }}">
                                        {{ ucfirst($backup->type) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-600">
                                    {{ $backup->created_at->format('d M Y, H:i') }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 rounded-full text-xs font-medium
                                        {{ $backup->status === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                        {{ ucfirst($backup->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-center gap-2">
                                        <button wire:click="downloadBackup({{ $backup->id }})" 
                                            class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" 
                                            title="Download">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                        </button>
                                        
                                        <button wire:click="confirmRestore({{ $backup->id }})" 
                                            class="p-2 text-amber-600 hover:bg-amber-50 rounded-lg transition-colors" 
                                            title="Restore">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                        </button>
                                        
                                        <button wire:click="confirmDelete({{ $backup->id }})" 
                                            class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors" 
                                            title="Delete">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                    <div class="flex flex-col items-center gap-2">
                                        <span class="text-4xl">📭</span>
                                        <p>Belum ada backup. Klik "Create Backup" untuk membuat backup pertama.</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    @if($showDeleteModal)
    <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="$wire.showDeleteModal = false">
        <div class="bg-white rounded-xl shadow-2xl p-6 max-w-md w-full mx-4" wire:click.stop>
            <div class="flex items-center gap-3 mb-4">
                <div class="p-3 bg-red-100 rounded-full">
                    <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                </div>
                <h3 class="text-xl font-bold text-slate-800">Hapus Backup?</h3>
            </div>
            <p class="text-slate-600 mb-6">Apakah Anda yakin ingin menghapus backup ini? Tindakan ini tidak dapat dibatalkan.</p>
            <div class="flex gap-3">
                <button wire:click="showDeleteModal = false" 
                    class="flex-1 px-4 py-2 bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200 font-medium transition-colors">
                    Batal
                </button>
                <button wire:click="deleteBackup" 
                    class="flex-1 px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 font-medium transition-colors">
                    Hapus
                </button>
            </div>
        </div>
    </div>
    @endif

    <!-- Restore Confirmation Modal -->
    @if($showRestoreModal)
    <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click="$wire.showRestoreModal = false">
        <div class="bg-white rounded-xl shadow-2xl p-6 max-w-md w-full mx-4" wire:click.stop>
            <div class="flex items-center gap-3 mb-4">
                <div class="p-3 bg-amber-100 rounded-full">
                    <svg class="w-6 h-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                </div>
                <h3 class="text-xl font-bold text-slate-800">Restore Database?</h3>
            </div>
            <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-4">
                <p class="text-red-800 font-bold text-sm">⚠️ PERINGATAN:</p>
                <p class="text-red-700 text-sm mt-1">Database saat ini akan DIGANTI dengan backup. Semua perubahan setelah backup akan HILANG!</p>
            </div>
            <p class="text-slate-600 mb-6">Apakah Anda yakin ingin melanjutkan restore?</p>
            <div class="flex gap-3">
                <button wire:click="showRestoreModal = false" 
                    class="flex-1 px-4 py-2 bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200 font-medium transition-colors">
                    Batal
                </button>
                <button wire:click="restoreBackup" 
                    class="flex-1 px-4 py-2 bg-amber-600 text-white rounded-lg hover:bg-amber-700 font-medium transition-colors">
                    Ya, Restore
                </button>
            </div>
        </div>
    </div>
    @endif

    <!-- Auto scroll script -->
    <script>
        document.addEventListener('livewire:initialized', () => {
            const outputDiv = document.getElementById('backup-output');
            if(outputDiv) {
                const observer = new MutationObserver(() => {
                    outputDiv.scrollTop = outputDiv.scrollHeight;
                });
                observer.observe(outputDiv, { childList: true, subtree: true });
            }
        });
    </script>
</div>
