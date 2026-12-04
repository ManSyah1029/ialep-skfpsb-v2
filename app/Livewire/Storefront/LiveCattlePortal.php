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
use Livewire\WithPagination;

#[Layout('layouts.storefront', ['title' => 'Live Cattle Purchase Requests'])]
class LiveCattlePortal extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $categoryFilter = '';

    #[Url]
    public string $unitFilter = '';

    public ?int $cattle_id = null;
    public string $requested_category = 'steer';
    public int $quantity = 1;
    public string $preferred_delivery_date = '';
    public string $customer_notes = '';

    public ?string $submittedRequestNo = null;
    public ?string $submittedSummary = null;
    public ?int $confirmingQuoteId = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingUnitFilter(): void
    {
        $this->resetPage();
    }

    public function mount(): void
    {
        if (session()->has('intended_cattle_id')) {
            $id = (int) session()->pull('intended_cattle_id');
            $cattle = Cattle::query()->marketReady()->find($id);
            if ($cattle) {
                $this->cattle_id = $cattle->id;
                $this->requested_category = $cattle->category;
                $this->quantity = 1;
            }
        }
    }

    public function updatedCattleId($value): void
    {
        if ($value) {
            $this->quantity = 1;
            $cattle = Cattle::query()->marketReady()->find((int) $value);
            if ($cattle) {
                $this->requested_category = $cattle->category;
            }
        }
    }

    public function selectAnimal(int $cattleId, string $category): void
    {
        $cattle = Cattle::query()->marketReady()->findOrFail($cattleId);
        $this->cattle_id = $cattle->id;
        $this->requested_category = $cattle->category ?: $category;
        $this->quantity = 1;
        $this->submittedRequestNo = null;
        $this->submittedSummary = null;

        if (! Auth::check()) {
            session(['intended_cattle_id' => $cattle->id]);
        }
    }

    public function clearAnimalSelection(): void
    {
        $this->cattle_id = null;
        session()->forget('intended_cattle_id');
        $this->resetErrorBag('quantity');
    }

    public function startNewRequest(): void
    {
        $this->submittedRequestNo = null;
        $this->submittedSummary = null;
    }

    public function submitRequest(): void
    {
        if (! Auth::check()) {
            if ($this->cattle_id) {
                session(['intended_cattle_id' => $this->cattle_id]);
            }
            session(['url.intended' => route('live-cattle.request')]);
            $this->redirectRoute('login');
            return;
        }

        if ($this->cattle_id) {
            $this->validate([
                'quantity' => ['required', 'integer', 'min:1', 'max:1'],
            ], [
                'quantity.max' => 'Quantity is locked to 1 head when requesting a specific ear-tagged animal.',
            ]);
        }

        $minDate = now()->addDays(2)->format('Y-m-d');
        $validated = $this->validate([
            'cattle_id' => ['nullable', 'integer', Rule::exists('cattle', 'id')],
            'requested_category' => ['required', Rule::in(['bull', 'cow', 'heifer', 'steer'])],
            'quantity' => ['required', 'integer', 'min:1', $this->cattle_id ? 'max:1' : 'max:100'],
            'preferred_delivery_date' => ['nullable', 'date', "after_or_equal:{$minDate}"],
            'customer_notes' => ['nullable', 'string', 'max:1500'],
        ], [
            'preferred_delivery_date.after_or_equal' => 'Please select a delivery or pickup date at least 2 days ahead to allow for quote review.',
        ]);

        $selectedCattle = null;
        if (! empty($validated['cattle_id'])) {
            $selectedCattle = Cattle::query()->marketReady()->findOrFail((int) $validated['cattle_id']);
        }

        $requestedCategory = $selectedCattle ? $selectedCattle->category : $validated['requested_category'];
        $qty = $selectedCattle ? 1 : (int) $validated['quantity'];

        $req = LiveCattleRequest::query()->create([
            'request_no' => LiveCattleRequest::generateRequestNo(),
            'user_id' => Auth::id(),
            'cattle_id' => $selectedCattle?->id,
            'requested_category' => $requestedCategory,
            'quantity' => $qty,
            'preferred_delivery_date' => $validated['preferred_delivery_date'] ?: null,
            'customer_notes' => $validated['customer_notes'] ?: null,
            'status' => 'pending',
        ]);

        AuditLog::record('live_cattle_request.submitted', $req, null, [
            'request_no' => $req->request_no,
            'requested_category' => $req->requested_category,
            'quantity' => $req->quantity,
        ]);

        $this->submittedRequestNo = $req->request_no;
        $this->submittedSummary = "{$qty}x " . ucfirst($req->requested_category) . ($selectedCattle ? " ({$selectedCattle->tag_number})" : '');

        $this->reset(['cattle_id', 'preferred_delivery_date', 'customer_notes']);
        $this->quantity = 1;
        session()->flash('status', "Request {$req->request_no} submitted. Updates and price quotes appear in your Live Cattle Requests tracker below within 1-2 working days.");
    }

    public function openAcceptQuoteModal(int $requestId): void
    {
        LiveCattleRequest::query()
            ->where('user_id', Auth::id())
            ->where('status', 'quoted')
            ->findOrFail($requestId);

        $this->confirmingQuoteId = $requestId;
    }

    public function closeAcceptQuoteModal(): void
    {
        $this->confirmingQuoteId = null;
    }

    public function confirmAcceptQuote(): void
    {
        if (! $this->confirmingQuoteId) {
            return;
        }

        $id = $this->confirmingQuoteId;
        $this->confirmingQuoteId = null;
        $this->acceptQuote($id);
    }

    public function acceptQuote(int $requestId): void
    {
        $req = LiveCattleRequest::query()
            ->where('user_id', Auth::id())
            ->where('status', 'quoted')
            ->findOrFail($requestId);

        if ($req->quoted_price === null) {
            session()->flash('quote_error', 'This quotation does not have a finalized RM price yet.');
            return;
        }

        $req->update(['status' => 'approved']);

        AuditLog::record('live_cattle_request.quote_accepted', $req, ['status' => 'quoted'], [
            'status' => 'approved',
            'quoted_price' => $req->quoted_price,
        ], Auth::id());

        session()->flash('quote_status', "Quote for {$req->request_no} accepted. Our operations team will prepare your invoice and transfer documentation and contact you.");
    }

    public function cancelRequest(int $requestId): void
    {
        $req = LiveCattleRequest::query()
            ->where('user_id', Auth::id())
            ->where('status', 'pending')
            ->findOrFail($requestId);

        $req->update(['status' => 'cancelled']);

        AuditLog::record('live_cattle_request.cancelled_by_customer', $req, ['status' => 'pending'], [
            'status' => 'cancelled',
        ], Auth::id());

        session()->flash('quote_status', "Request {$req->request_no} cancelled.");
    }

    public function declineQuote(int $requestId): void
    {
        $req = LiveCattleRequest::query()
            ->where('user_id', Auth::id())
            ->where('status', 'quoted')
            ->findOrFail($requestId);

        $req->update(['status' => 'rejected']);

        AuditLog::record('live_cattle_request.quote_declined', $req, ['status' => 'quoted'], [
            'status' => 'rejected',
            'quoted_price' => $req->quoted_price,
        ], Auth::id());

        session()->flash('quote_status', "Quote for {$req->request_no} declined.");
    }

    public function render()
    {
        $availableCattle = Cattle::query()
            ->with(['operatingUnit:id,name', 'sire:id,tag_number', 'dam:id,tag_number'])
            ->marketReady()
            ->when($this->search !== '', function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(fn ($sub) => $sub->where('tag_number', 'like', $term)->orWhere('breed', 'like', $term));
            })
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('category', $this->categoryFilter))
            ->when($this->unitFilter !== '', fn ($q) => $q->where('operating_unit_id', $this->unitFilter))
            ->orderBy('tag_number')
            ->paginate(10, ['id', 'tag_number', 'category', 'gender', 'breed', 'date_of_birth', 'current_weight_kg', 'operating_unit_id', 'sire_id', 'dam_id']);

        $selectedAnimal = $this->cattle_id
            ? Cattle::query()->with(['sire:id,tag_number', 'dam:id,tag_number'])->marketReady()->find($this->cattle_id, ['id', 'tag_number', 'category', 'breed', 'current_weight_kg', 'sire_id', 'dam_id'])
            : null;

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

        $confirmingQuote = ($this->confirmingQuoteId && Auth::check())
            ? LiveCattleRequest::query()
                ->with('cattle:id,tag_number,breed,current_weight_kg')
                ->where('user_id', Auth::id())
                ->where('status', 'quoted')
                ->find($this->confirmingQuoteId)
            : null;

        return view('livewire.storefront.live-cattle-portal', [
            'availableCattle' => $availableCattle,
            'selectedAnimal' => $selectedAnimal,
            'units' => $units,
            'myRequests' => $myRequests,
            'confirmingQuote' => $confirmingQuote,
        ]);
    }
}
