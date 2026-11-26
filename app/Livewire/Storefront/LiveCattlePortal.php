<?php

namespace App\Livewire\Storefront;

use App\Models\AuditLog;
use App\Models\Cattle;
use App\Models\LiveCattleRequest;
use App\Models\OperatingUnit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.storefront', ['title' => 'Live Cattle Purchase Requests'])]
class LiveCattlePortal extends Component
{
    #[Url]
    public string $categoryFilter = '';

    #[Url]
    public string $unitFilter = '';

    public ?int $cattle_id = null;
    public string $requested_category = 'steer';
    public int $quantity = 1;
    public string $preferred_delivery_date = '';
    public string $customer_notes = '';

    public function mount(): void
    {
        if (session()->has('intended_cattle_id')) {
            $id = (int) session()->pull('intended_cattle_id');
            $cattle = Cattle::query()->where('status', 'active')->find($id);
            if ($cattle) {
                $this->cattle_id = $cattle->id;
                $this->requested_category = $cattle->category;
            }
        }
    }

    public function selectAnimal(int $cattleId, string $category): void
    {
        $this->cattle_id = $cattleId;
        $this->requested_category = $category;
        $this->quantity = 1;

        if (! Auth::check()) {
            session(['intended_cattle_id' => $cattleId]);
        }
    }

    public function submitRequest(): void
    {
        if (! Auth::check()) {
            if ($this->cattle_id) {
                session(['intended_cattle_id' => $this->cattle_id]);
            }
            $this->redirectRoute('login');
            return;
        }

        $validated = $this->validate([
            'cattle_id' => ['nullable', 'integer', 'exists:cattle,id'],
            'requested_category' => ['required', Rule::in(['bull', 'cow', 'heifer', 'steer', 'calf'])],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'preferred_delivery_date' => ['nullable', 'date', 'after_or_equal:today'],
            'customer_notes' => ['nullable', 'string', 'max:1500'],
        ]);

        $req = LiveCattleRequest::query()->create([
            'request_no' => LiveCattleRequest::generateRequestNo(),
            'user_id' => Auth::id(),
            'cattle_id' => $validated['cattle_id'] ?: null,
            'requested_category' => $validated['requested_category'],
            'quantity' => $validated['quantity'],
            'preferred_delivery_date' => $validated['preferred_delivery_date'] ?: null,
            'customer_notes' => $validated['customer_notes'] ?: null,
            'status' => 'pending',
        ]);

        AuditLog::record('live_cattle_request.submitted', $req, null, [
            'request_no' => $req->request_no,
            'requested_category' => $req->requested_category,
            'quantity' => $req->quantity,
        ]);

        $this->reset(['cattle_id', 'preferred_delivery_date', 'customer_notes']);
        $this->quantity = 1;
        session()->flash('status', "Request {$req->request_no} submitted. Our team will quote pricing within 1–2 business days.");
    }

    public function render()
    {
        $availableCattle = Cattle::query()
            ->with('operatingUnit:id,name')
            ->where('status', 'active')
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('category', $this->categoryFilter))
            ->when($this->unitFilter !== '', fn ($q) => $q->where('operating_unit_id', $this->unitFilter))
            ->orderBy('tag_number')
            ->get(['id', 'tag_number', 'category', 'breed', 'current_weight_kg', 'operating_unit_id']);

        $allActiveCattle = Cattle::query()
            ->where('status', 'active')
            ->orderBy('tag_number')
            ->get(['id', 'tag_number', 'category', 'breed']);

        $units = OperatingUnit::query()
            ->where('is_active', true)
            ->whereIn('type', ['estate', 'breedlot', 'feedlot'])
            ->orderBy('name')
            ->get(['id', 'name']);

        $myRequests = Auth::check()
            ? LiveCattleRequest::query()
                ->with('cattle:id,tag_number')
                ->where('user_id', Auth::id())
                ->orderByDesc('id')
                ->get()
            : collect();

        return view('livewire.storefront.live-cattle-portal', [
            'availableCattle' => $availableCattle,
            'allActiveCattle' => $allActiveCattle,
            'units' => $units,
            'myRequests' => $myRequests,
        ]);
    }
}
