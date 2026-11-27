<?php

namespace App\Livewire\Storefront;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.storefront', ['title' => 'Commercial Catalog'])]
class ProductCatalog extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $category = '';

    #[Url]
    public string $sort = 'name_asc';

    #[Url]
    public bool $inStockOnly = false;

    /**
     * @var array<int, int|string>
     */
    public array $quantities = [];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategory(): void
    {
        $this->resetPage();
    }

    public function updatingSort(): void
    {
        $this->resetPage();
    }

    public function updatingInStockOnly(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->category = '';
        $this->sort = 'name_asc';
        $this->inStockOnly = false;
        $this->resetPage();
    }

    public function addToCart(int $productId, ?int $qty = null): void
    {
        $product = Product::query()->where('is_active', true)->findOrFail($productId);
        $requestedQty = max(1, (int) ($qty ?? ($this->quantities[$productId] ?? 1)));

        if ($product->available_stock < 1) {
            $message = "{$product->name} is currently out of stock.";
            session()->flash('error', $message);
            $this->dispatch('catalog-toast', type: 'error', message: $message);
            return;
        }

        $query = CartItem::forCurrentActor()->where('product_id', $product->id);
        $existing = $query->first();

        $newQty = ($existing?->quantity ?? 0) + $requestedQty;
        if ($newQty > $product->available_stock) {
            $available = number_format($product->available_stock, 0);
            $message = "Only {$available} x {$product->unit_of_measure} available for {$product->name}.";
            session()->flash('error', $message);
            $this->dispatch('catalog-toast', type: 'error', message: $message);
            return;
        }

        if ($existing) {
            $existing->update(['quantity' => $newQty]);
        } else {
            CartItem::query()->create([
                'user_id' => Auth::id(),
                'session_id' => Auth::check() ? null : session()->getId(),
                'product_id' => $product->id,
                'quantity' => $requestedQty,
            ]);
        }

        $this->quantities[$productId] = 1;
        $statusMessage = "Added {$requestedQty} x {$product->name} to your cart.";
        $this->dispatch('cart-updated');
        $this->dispatch('catalog-toast', type: 'success', message: $statusMessage);
        session()->flash('status', $statusMessage);
    }

    public function render()
    {
        $categories = ProductCategory::query()->where('is_active', true)->orderBy('name')->get();
        $cartQuantities = CartItem::forCurrentActor()->pluck('quantity', 'product_id')->all();

        $products = Product::query()
            ->with(['category', 'operatingUnit'])
            ->where('is_active', true)
            ->when($this->category !== '', function ($q) {
                $q->whereHas('category', fn ($c) => $c->where('slug', $this->category));
            })
            ->when($this->search !== '', function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('sku', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            })
            ->when($this->inStockOnly, fn ($q) => $q->whereRaw('(stock_quantity - reserved_quantity) > 0'))
            ->when($this->sort === 'price_asc', fn ($q) => $q->orderBy('price')->orderBy('name'))
            ->when($this->sort === 'price_desc', fn ($q) => $q->orderByDesc('price')->orderBy('name'))
            ->when($this->sort === 'newest', fn ($q) => $q->orderByDesc('id'))
            ->when(! in_array($this->sort, ['price_asc', 'price_desc', 'newest'], true), fn ($q) => $q->orderBy('name'))
            ->paginate(12);

        return view('livewire.storefront.product-catalog', [
            'categories' => $categories,
            'products' => $products,
            'cartQuantities' => $cartQuantities,
        ]);
    }
}
