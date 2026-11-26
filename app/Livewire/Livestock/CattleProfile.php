<?php

namespace App\Livewire\Livestock;

use App\Models\Cattle;
use Livewire\Component;

class CattleProfile extends Component
{
    public Cattle $cattle;

    public function mount(Cattle $cattle): void
    {
        $this->cattle = $cattle->load([
            'operatingUnit',
            'creator',
            'sire',
            'dam',
            'offspringAsSire.operatingUnit',
            'offspringAsDam.operatingUnit',
            'healthRecords.recorder',
            'mortalityRecord.recorder',
            'mortalityRecord.approver',
            'calvingAsCalf',
            'voucherItems.voucher.sourceUnit',
            'voucherItems.voucher.destinationUnit',
        ]);
    }

    public function render()
    {
        $offspring = $this->cattle->offspringAsSire
            ->merge($this->cattle->offspringAsDam)
            ->unique('id')
            ->sortByDesc('date_of_birth');

        return view('livewire.livestock.cattle-profile', [
            'offspring' => $offspring,
        ])->layout('layouts.app', [
            'title' => "Cattle {$this->cattle->tag_number}",
            'header' => "Cattle Profile: {$this->cattle->tag_number}",
        ]);
    }
}
