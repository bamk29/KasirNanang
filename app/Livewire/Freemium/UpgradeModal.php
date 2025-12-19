<?php

namespace App\Livewire\Freemium;

use Livewire\Component;

class UpgradeModal extends Component
{
    public $showModal = false;
    public $featureName = '';

    protected $listeners = ['showUpgradeModal' => 'openModal'];

    public function openModal($feature)
    {
        $this->featureName = match($feature) {
            'print_daily' => 'Limit Cetak Struk Harian',
            'debt_customers' => 'Limit Pelanggan Hutang',
            'hold_transactions' => 'Limit Antrian (Hold)',
            'corrections_daily' => 'Limit Koreksi Transaksi',
            'reports_daily' => 'Akses Laporan Harian',
            default => 'Fitur Premium'
        };
        $this->showModal = true;
    }

    public function render()
    {
        return view('livewire.freemium.upgrade-modal');
    }
}
