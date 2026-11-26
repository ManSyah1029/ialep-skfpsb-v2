<?php

namespace App\Livewire\Storefront;

use App\Models\AuditLog;
use App\Models\Cattle;
use App\Models\LiveCattleRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.storefront', ['title' => 'Live Cattle Purchase Requests'])]
class LiveCattlePortal extends Component
{
    public ?int $cattle_id = null;
    public string $requested_category = 'steer';
    public int $quantity = 1;
    public string $preferred_delivery_date = '';
    public string $customer_notes = '';

    public function selectAnimal(int $cattleId, string $category): void
    {
        $this->cattle_id = $cattleId;
        $this->requested_category = $category;
        $this->quantity = 1;
    }

    public function submitRequest(): void
    {
        if (! Auth::check()) {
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
        session()->flash('status', "Request {$req->request_no} submitted. Our team will quote pricing shortly.");
    }

    public function render()
    {
        $availableCattle = Cattle::query()
            ->with('operatingUnit:id,name')
            ->where('status', 'active')
            ->orderBy('tag_number')
            ->get(['id', 'tag_number', 'category', 'breed', 'current_weight_kg', 'operating_unit_id']);

        $myRequests = Auth::check()
            ? LiveCattleRequest::query()
                ->with('cattle:id,tag_number')
                ->where('user_id', Auth::id())
                ->orderByDesc('id')
                ->get()
            : collect();

        return view('livewire.storefront.live-cattle-portal', [
            'availableCattle' => $availableCattle,
            'myRequests' => $myRequests,
        ]);
    }
}
