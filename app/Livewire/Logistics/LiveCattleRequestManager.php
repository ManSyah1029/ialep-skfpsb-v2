<?php

namespace App\Livewire\Logistics;

use App\Models\AuditLog;
use App\Models\LiveCattleRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Live Cattle Requests', 'header' => 'Live Cattle Purchase Requests'])]
class LiveCattleRequestManager extends Component
{
    use WithPagination;

    public string $statusFilter = '';

    public bool $showModal = false;
    public ?int $reviewingId = null;
    public string $requestNo = '';
    public string $quoted_price = '';
    public string $status = 'quoted';
    public string $admin_notes = '';

    public function openReviewModal(int $id): void
    {
        $req = LiveCattleRequest::query()->findOrFail($id);
        $this->reviewingId = $req->id;
        $this->requestNo = $req->request_no;
        $this->quoted_price = $req->quoted_price !== null ? (string) $req->quoted_price : '';
        $this->status = $req->status === 'pending' ? 'quoted' : $req->status;
        $this->admin_notes = $req->admin_notes ?? '';
        $this->resetValidation();
        $this->showModal = true;
    }

    public function saveReview(): void
    {
        $validated = $this->validate([
            'quoted_price' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['pending', 'quoted', 'approved', 'rejected', 'cancelled', 'completed'])],
            'admin_notes' => ['nullable', 'string', 'max:1500'],
        ]);

        $req = LiveCattleRequest::query()->findOrFail($this->reviewingId);
        $oldStatus = $req->status;

        $req->update([
            'quoted_price' => $validated['quoted_price'] !== '' ? $validated['quoted_price'] : null,
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?: null,
            'reviewed_by' => Auth::id(),
        ]);

        AuditLog::record('live_cattle_request.reviewed', $req, ['status' => $oldStatus], [
            'status' => $req->status,
            'quoted_price' => $req->quoted_price,
        ]);

        $this->showModal = false;
        session()->flash('status', "Request {$req->request_no} updated to {$req->status}.");
    }

    public function render()
    {
        $requests = LiveCattleRequest::query()
            ->with(['user', 'cattle', 'reviewer', 'voucher'])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderByDesc('id')
            ->paginate(10);

        return view('livewire.logistics.live-cattle-request-manager', [
            'requests' => $requests,
        ]);
    }
}
