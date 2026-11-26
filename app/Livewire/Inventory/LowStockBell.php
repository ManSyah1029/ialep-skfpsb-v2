<?php

namespace App\Livewire\Inventory;

use App\Services\InventoryService;
use Livewire\Attributes\On;
use Livewire\Component;

class LowStockBell extends Component
{
    #[On('inventory-updated')]
    public function refreshAlerts(): void
    {
        // Re-render triggered automatically
    }

    public function render(InventoryService $inventory)
    {
        $lowStockProducts = $inventory->lowStockProducts();

        return view('livewire.inventory.low-stock-bell', [
            'lowStockProducts' => $lowStockProducts,
        ]);
    }
}
