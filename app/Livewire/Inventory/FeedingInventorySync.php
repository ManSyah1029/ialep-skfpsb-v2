<?php

namespace App\Livewire\Inventory;

use App\Models\FeedingLog;
use App\Models\InventoryMovement;
use App\Models\OperatingUnit;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Feeding vs. Inventory Sync', 'header' => 'Feeding vs. Inventory Sync'])]
class FeedingInventorySync extends Component
{
    use WithPagination;

    public ?int $operating_unit_id = null;
    public ?int $product_id = null;
    public string $feeding_date = '';
    public string $quantity_consumed = '';
    public string $cattle_headcount = '';
    public string $pasture_or_pen = '';
    public string $remarks = '';

    /** @var array<string, array{avail: float, threshold: float, uom: string}> */
    public array $feedPreviewMap = [];

    public function mount(): void
    {
        $this->feeding_date = now('Asia/Kuala_Lumpur')->format('Y-m-d');
        $this->operating_unit_id = Auth::user()->operating_unit_id
            ?? OperatingUnit::query()->where('is_active', true)->value('id');
        $this->product_id = Product::query()->where('is_feed_item', true)->where('is_active', true)->value('id');
        $this->refreshFeedPreviewMap();
    }

    public function recordFeeding(InventoryService $inventory): void
    {
        $validated = $this->validate([
            'operating_unit_id' => ['required', 'integer', 'exists:operating_units,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'feeding_date' => ['required', 'date'],
            'quantity_consumed' => ['required', 'numeric', 'min:0.01'],
            'cattle_headcount' => ['required', 'integer', 'min:1'],
            'pasture_or_pen' => ['nullable', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $log = $inventory->recordFarmFeeding($validated, Auth::user());
        } catch (InvalidArgumentException $e) {
            $this->addError('quantity_consumed', $e->getMessage());
            $this->refreshFeedPreviewMap();
            return;
        }

        $this->reset(['quantity_consumed', 'cattle_headcount', 'pasture_or_pen', 'remarks']);
        $this->refreshFeedPreviewMap();
        $this->dispatch('inventory-updated');
        session()->flash('status', "Feed consumption logged ({$log->quantity_consumed} deducted from warehouse inventory).");
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Product>|null  $feedProducts
     */
    private function refreshFeedPreviewMap($feedProducts = null): void
    {
        $products = $feedProducts ?? Product::query()
            ->where('is_feed_item', true)
            ->orderBy('name')
            ->get();

        $this->feedPreviewMap = $products->mapWithKeys(fn (Product $product): array => [
            (string) $product->id => [
                'avail' => (float) $product->available_stock,
                'threshold' => (float) $product->low_stock_threshold,
                'uom' => $product->unit_of_measure,
            ],
        ])->all();
    }

    public function render()
    {
        $feedProducts = Product::query()
            ->where('is_feed_item', true)
            ->withSum(
                ['movements as total_farm_consumed' => fn ($q) => $q->where('movement_type', InventoryMovement::TYPE_FARM_FEED)],
                'quantity_change'
            )
            ->withSum(
                ['movements as total_commercial_deducted' => fn ($q) => $q->where('movement_type', InventoryMovement::TYPE_ORDER_DEDUCTION)],
                'quantity_change'
            )
            ->orderBy('name')
            ->get();

        $this->refreshFeedPreviewMap($feedProducts);

        $feedingLogs = FeedingLog::query()
            ->with(['operatingUnit', 'product', 'recorder'])
            ->orderByDesc('feeding_date')
            ->orderByDesc('id')
            ->paginate(10);

        return view('livewire.inventory.feeding-inventory-sync', [
            'feedProducts' => $feedProducts,
            'feedingLogs' => $feedingLogs,
            'units' => OperatingUnit::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
