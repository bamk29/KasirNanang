<?php

namespace App\Livewire\System;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Livewire\Component;

class Documentation extends Component
{
    public $activeTab = 'setup';
    public $content = '';
    public $title = '';

    public function mount()
    {
        $this->loadContent('setup');
    }

    public function setTab($tab)
    {
        $this->activeTab = $tab;
        $this->loadContent($tab);
    }

    public function loadContent($tab)
    {
        $path = '';
        
        switch ($tab) {
            case 'setup':
                $this->title = 'Setup Guide';
                $path = base_path('docs/Task/SetubSTB/README.md');
                break;
            case 'maintenance':
                $this->title = 'Maintenance & Permissions';
                $path = base_path('docs/Task/SetubSTB/5-PermissionsAndMaintenance.md');
                break;
            case 'troubleshooting':
                $this->title = 'Troubleshooting';
                // Using the same file as it contains the troubleshooting section
                // In a real app we might want to split this or parse specific sections
                $path = base_path('docs/Task/SetubSTB/5-PermissionsAndMaintenance.md');
                break;
            default:
                $this->title = 'Documentation';
                $path = base_path('docs/Task/SetubSTB/README.md');
        }

        if (File::exists($path)) {
            $markdown = File::get($path);
            $this->content = Str::markdown($markdown);
        } else {
            $this->content = '<div class="p-4 bg-red-100 text-red-700 rounded">Documentation file not found at: ' . $path . '</div>';
        }
    }

    public function render()
    {
        return view('livewire.system.documentation');
    }
}
