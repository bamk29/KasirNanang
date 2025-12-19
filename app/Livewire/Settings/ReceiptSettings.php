<?php

namespace App\Livewire\Settings;

use App\Models\Setting;
use Livewire\Attributes\Layout;
use Livewire\Component;

class ReceiptSettings extends Component
{
    public $store_name;
    public $store_address;
    public $footer_text;

    public function mount()
    {
        $this->store_name = Setting::getValue('store_name', 'Giling Bakso Binjai Baru/Nanang.Mart');
        $this->store_address = Setting::getValue('store_address', 'Jl. Binjai Baru No. 123');
        $this->footer_text = Setting::getValue('receipt_footer', 'Terima Kasih! 🙏');
    }

    public function save()
    {
        $this->validate([
            'store_name' => 'required|string|max:255',
            'store_address' => 'nullable|string|max:255',
            'footer_text' => 'nullable|string|max:255',
        ]);

        Setting::setValue('store_name', $this->store_name);
        Setting::setValue('store_address', $this->store_address);
        Setting::setValue('receipt_footer', $this->footer_text);

        session()->flash('message', 'Pengaturan struk berhasil disimpan.');
    }

    #[Layout('components.layouts.app')] 
    public function render()
    {
        return view('livewire.settings.receipt-settings');
    }
}
