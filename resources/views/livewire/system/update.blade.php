<div class="max-w-4xl mx-auto p-4">
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <h2 class="text-2xl font-bold text-slate-800 mb-4">System Update</h2>
        
        <div class="mb-6">
            <p class="text-slate-600 mb-4">
                Use this feature to update the application to the latest version.
                Please ensure you have a stable internet connection.
            </p>
            
            <div class="flex gap-4">
                <button wire:click="checkUpdate" wire:loading.attr="disabled" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200 font-medium transition-colors">
                    Check for Updates
                </button>
                
                <button wire:click="runUpdate" wire:loading.attr="disabled"
                    onclick="return confirm('Are you sure you want to update? This might take a few minutes.')"
                    class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium transition-colors shadow-sm flex items-center gap-2">
                    <span wire:loading wire:target="runUpdate" class="animate-spin">⏳</span>
                    Update Now
                </button>
            </div>
        </div>

        <div class="bg-slate-900 rounded-lg p-4 font-mono text-sm text-green-400 h-96 overflow-y-auto shadow-inner" id="terminal-output">
            @if(empty($output))
                <div class="text-slate-500 italic">Ready to update...</div>
            @else
                @foreach($output as $line)
                    <div class="mb-1">> {{ $line }}</div>
                @endforeach
            @endif
            <div wire:loading wire:target="runUpdate" class="mt-2 text-yellow-400">
                Updating in progress... Please wait...
            </div>
            
            <!-- Auto scroll to bottom -->
            <script>
                document.addEventListener('livewire:initialized', () => {
                    const outputDiv = document.getElementById('terminal-output');
                    const observer = new MutationObserver(() => {
                        outputDiv.scrollTop = outputDiv.scrollHeight;
                    });
                    observer.observe(outputDiv, { childList: true, subtree: true });
                });
            </script>
        </div>
    </div>
</div>
