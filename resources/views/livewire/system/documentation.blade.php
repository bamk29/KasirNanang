<div>
    <div class="space-y-6">
        <!-- Header & Tabs -->
        <div class="bg-white shadow-lg rounded-2xl p-6 border border-slate-100">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-slate-800 tracking-tight flex items-center gap-2">
                        <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        System Documentation
                    </h2>
                    <p class="mt-2 text-slate-600 text-lg">
                        Panduan lengkap pemeliharaan dan perbaikan sistem.
                    </p>
                </div>
                
                <div class="hidden sm:block">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                        Version 1.0
                    </span>
                </div>
            </div>

            <div class="border-b border-slate-200">
                <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                    <button wire:click="setTab('setup')"
                        class="{{ $activeTab === 'setup' ? 'border-blue-500 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }} whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-all duration-200 flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        Setup Guide
                    </button>

                    <button wire:click="setTab('maintenance')"
                        class="{{ $activeTab === 'maintenance' ? 'border-blue-500 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }} whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-all duration-200 flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        Maintenance & Commands
                    </button>

                    <button wire:click="setTab('troubleshooting')"
                        class="{{ $activeTab === 'troubleshooting' ? 'border-blue-500 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }} whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-all duration-200 flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        Problem Solving
                    </button>
                </nav>
            </div>
        </div>

        <!-- Content -->
        <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-slate-100">
            <div class="p-8">
                <article class="prose prose-slate max-w-none 
                    prose-headings:text-slate-900 prose-headings:font-bold
                    prose-p:text-slate-600 prose-p:leading-8 prose-p:mb-6
                    prose-a:text-blue-600 prose-a:no-underline hover:prose-a:underline
                    prose-strong:text-slate-800
                    prose-code:text-pink-600 prose-code:bg-pink-50 prose-code:px-1.5 prose-code:py-0.5 prose-code:rounded-md prose-code:before:content-none prose-code:after:content-none
                    prose-pre:bg-slate-900 prose-pre:text-slate-50 prose-pre:shadow-lg prose-pre:rounded-xl prose-pre:my-8
                    prose-h2:border-b prose-h2:border-slate-100 prose-h2:pb-4 prose-h2:mt-16 prose-h2:mb-6 prose-h2:text-2xl
                    prose-h3:mt-10 prose-h3:mb-4 prose-h3:text-xl
                    prose-li:text-slate-600 prose-li:my-2 prose-ul:my-6 prose-ol:my-6
                    prose-hr:my-12 prose-hr:border-slate-200">
                    {!! $content !!}
                </article>
            </div>
        </div>
    </div>

    <style>
        /* Code Block Styling - Darker Background */
        .prose pre {
            background-color: #0f172a !important; /* Slate 900 - Very Dark */
            color: #f1f5f9 !important; /* Slate 100 - Light Text */
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            position: relative;
            padding-top: 3rem !important; /* Space for Copy button header */
            border: 1px solid #334155;
        }

        .prose code {
            color: #e2e8f0 !important;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        }

        /* Custom Scrollbar */
        pre::-webkit-scrollbar {
            height: 8px;
        }
        pre::-webkit-scrollbar-track {
            background: #1e293b;
            border-radius: 0 0 12px 12px;
        }
        pre::-webkit-scrollbar-thumb {
            background: #475569;
            border-radius: 4px;
        }
        pre::-webkit-scrollbar-thumb:hover {
            background: #64748b;
        }

        /* Copy Button Styling */
        .copy-btn {
            position: absolute;
            top: 0.75rem;
            right: 0.75rem;
            background-color: #334155;
            color: #e2e8f0;
            border: 1px solid #475569;
            border-radius: 0.375rem;
            padding: 0.35rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            z-index: 10;
        }
        .copy-btn:hover {
            background-color: #475569;
            color: #ffffff;
        }
        .copy-btn.copied {
            background-color: #059669; /* Emerald 600 */
            border-color: #047857;
            color: white;
        }
    </style>

    <script>
        document.addEventListener('livewire:navigated', () => {
            initCopyButtons();
        });

        // Re-init on Livewire updates (tab switch)
        document.addEventListener('livewire:initialized', () => {
             Livewire.hook('morph.updated', ({ el, component }) => {
                 initCopyButtons();
             });
        });

        function initCopyButtons() {
            const preTags = document.querySelectorAll('pre');
            
            preTags.forEach(pre => {
                // Check if button already exists
                if (pre.querySelector('.copy-btn')) return;

                const button = document.createElement('button');
                button.className = 'copy-btn';
                button.textContent = 'Copy';
                button.type = 'button';
                
                button.addEventListener('click', () => {
                    const code = pre.querySelector('code');
                    if (!code) return;
                    
                    const text = code.innerText;
                    
                    navigator.clipboard.writeText(text).then(() => {
                        button.textContent = 'Copied!';
                        button.classList.add('copied');
                        
                        setTimeout(() => {
                            button.textContent = 'Copy';
                            button.classList.remove('copied');
                        }, 2000);
                    }).catch(err => {
                        console.error('Failed to copy system commands: ', err);
                        button.textContent = 'Error';
                    });
                });

                pre.appendChild(button);
            });
        }
        
        // Initial run
        initCopyButtons();
    </script>
</div>
