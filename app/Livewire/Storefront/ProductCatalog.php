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

    public function addToCart(int $productId): void
    {
        $product = Product::query()->where('is_active', true)->findOrFail($productId);

        if ($product->available_stock < 1) {
            session()->flash('error', "{$product->name} is currently out of stock.");
            return;
        }

        $query = CartItem::forCurrentActor()->where('product_id', $product->id);
        $existing = $query->first();

        $newQty = ($existing?->quantity ?? 0) + 1;
        if ($newQty > $product->available_stock) {
            session()->flash('error', "Only {$product->available_stock} {$product->unit_of_measure} available for {$product->name}.");
            return;
        }

        if ($existing) {
            $existing->update(['quantity' => $newQty]);
        } else {
            CartItem::query()->create([
                'user_id' => Auth::id(),
                'session_id' => Auth::check() ? null : session()->getId(),
                'product_id' => $product->id,
                'quantity' => 1,
            ]);
        }

        $this->dispatch('cart-updated');
        session()->flash('status', "Added {$product->name} to your cart.");
    }

    public function render()
    {
        $categories = ProductCategory::query()->where('is_active', true)->orderBy('name')->get();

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
        ]);
    }
}
