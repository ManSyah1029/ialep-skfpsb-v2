<?php

namespace App\Livewire\Logistics;

use App\Models\CattleVoucher;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class VoucherDetail extends Component
{
    public CattleVoucher $voucher;

    public bool $showRejectForm = false;
    public string $rejection_reason = '';

    public function mount(CattleVoucher $cattleVoucher): void
    {
        $this->voucher = $cattleVoucher;
        $this->loadRelations();
    }

    private function loadRelations(): void
    {
        $this->voucher->load([
            'sourceUnit',
            'destinationUnit',
            'liveCattleRequest',
            'items.cattle',
            'issuer',
            'verifier',
            'witness',
            'approver',
        ]);
    }

    public function verify(): void
    {
        $this->voucher->verifyBy(Auth::user());
        $this->loadRelations();
        session()->flash('status', "Voucher {$this->voucher->voucher_no} verified.");
    }

    public function witness(): void
    {
        $this->voucher->witnessBy(Auth::user());
        $this->loadRelations();
        session()->flash('status', "Voucher {$this->voucher->voucher_no} witnessed.");
    }

    public function approve(): void
    {
        if (! Auth::user()->isAdmin()) {
            abort(403, 'Only System Administrators can approve and lock vouchers.');
        }

        $this->voucher->approveBy(Auth::user());
        $this->loadRelations();
        session()->flash('status', "Voucher {$this->voucher->voucher_no} approved, locked, and cattle records updated atomically.");
    }

    public function reject(): void
    {
        if (! Auth::user()->isAdmin()) {
            abort(403, 'Only System Administrators can reject vouchers.');
        }

        $this->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $this->voucher->rejectBy(Auth::user(), $this->rejection_reason);
        $this->showRejectForm = false;
        $this->rejection_reason = '';
        $this->loadRelations();
        session()->flash('status', "Voucher {$this->voucher->voucher_no} rejected.");
    }

    public function render()
    {
        return view('livewire.logistics.voucher-detail')
            ->layout('layouts.app', [
                'title' => $this->voucher->voucher_no,
                'header' => "Voucher: {$this->voucher->voucher_no}",
            ]);
    }
}
