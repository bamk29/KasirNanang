<?php

namespace App\Livewire\Freemium;

use Livewire\Component;

class LicenseActivation extends Component
{
    public $licenseKey = '';
    public $machineId = '';

    public function mount()
    {
        $this->machineId = \App\Services\HardwareService::getMachineId();
    }

    public function activate()
    {
        
        $this->validate([
            'licenseKey' => 'required|min:10',
        ]);

        $freemium = app(\App\Services\FreemiumService::class);
        $result = $freemium->activateLicense($this->licenseKey);

        if ($result === true) {
            $this->dispatch('show-alert', [
                'type' => 'success',
                'message' => 'Aktivasi Berhasil! Silakan refresh halaman.'
            ]);
            $this->dispatch('activation-success');
            
            // Optional: reset message or redirect
        } else {
            $this->dispatch('show-alert', [
                'type' => 'error',
                'message' => $result
            ]);
            $this->dispatch('activation-failed');
        }
    }

    public function render()
    {
        return view('livewire.freemium.license-activation')->layout('components.layouts.app');
    }
}
