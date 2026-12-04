<?php

namespace App\Livewire\Storefront;

use App\Models\CartItem;
use App\Models\Cattle;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.storefront', ['title' => 'Commercial Catalog'])]
class ProductCatalog extends Component
{
    use WithPagination;

    private const SEARCH_SYNONYMS = [
        'baja' => ['fertilizer', 'fertilizers', 'compost', 'mulch', 'booster'],
        'kompos' => ['compost', 'organic', 'fertilizer'],
        'lembu' => ['beef', 'cattle', 'brisket', 'tenderloin', 'ribeye', 'steak'],
        'daging' => ['beef', 'brisket', 'tenderloin', 'ribeye', 'steak'],
        'makanan' => ['feed', 'forage', 'silage', 'pellet', 'pellets'],
        'dedak' => ['feed', 'pellet', 'pellets', 'kernel'],
        'rumput' => ['grass', 'napier', 'silage', 'forage'],
        'sawit' => ['palm', 'kernel', 'efb', 'skfpsb'],
        'garam' => ['salt', 'mineral', 'lick'],
        'minyak' => ['oil', 'palm'],
        'fertilizer' => ['fertilizer', 'fertilizers', 'compost', 'mulch'],
        'fertilizers' => ['fertilizer', 'fertilizers', 'compost', 'mulch'],
        'feed' => ['feed', 'silage', 'napier', 'pellet', 'pellets', 'forage'],
        'pellet' => ['pellet', 'pellets'],
        'pellets' => ['pellet', 'pellets'],
    ];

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

    public function selectCategoryShortcut(string $slug): void
    {
        $this->category = $slug;
        $this->search = '';
        $this->inStockOnly = false;
        $this->resetPage();
    }

    public function addToCart(int $productId, ?int $qty = null): bool
    {
        $product = Product::query()->where('is_active', true)->find($productId);

        if (! $product) {
            $this->dispatch('catalog-toast', type: 'error', message: 'This product is no longer available in the catalog.');
            return false;
        }

        $requestedQty = max(1, (int) ($qty ?? ($this->quantities[$productId] ?? 1)));

        $existing = CartItem::forCurrentActor()->where('product_id', $product->id)->first();
        $inCart = (int) ($existing?->quantity ?? 0);
        $newQty = $inCart + $requestedQty;

        if ($newQty > $product->available_stock) {
            $this->dispatch('catalog-toast', type: 'error', message: $product->stockLimitMessage($inCart));
            return false;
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
        $this->dispatch('cart-updated');
        $this->dispatch('catalog-toast', type: 'success', message: "Added {$requestedQty} x {$product->name} to your cart.");

        return true;
    }

    /**
     * Build per-token alternative term groups with unit spacing normalization and Malay synonyms.
     *
     * @return array<int, array<int, string>>
     */
    private function extractSearchTokenGroups(string $raw): array
    {
        $normalized = Str::lower(trim($raw));
        if ($normalized === '') {
            return [];
        }

        // Normalize spaces between numbers and weight/volume units ("50 kg" -> "50kg")
        $normalized = preg_replace('/(\d+(?:\.\d+)?)\s+(kg|g|l|ml|mt|t)\b/i', '$1$2', $normalized) ?? $normalized;
        $tokens = preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $groups = [];
        foreach ($tokens as $token) {
            $variants = [$token];

            if (preg_match('/^(\d+(?:\.\d+)?)(kg|g|l|ml|mt|t)$/i', $token, $matches)) {
                $variants[] = $matches[1] . $matches[2];
                $variants[] = $matches[1] . ' ' . $matches[2];
            }

            if (isset(self::SEARCH_SYNONYMS[$token])) {
                foreach (self::SEARCH_SYNONYMS[$token] as $syn) {
                    $variants[] = $syn;
                }
            }

            $groups[] = array_values(array_unique($variants));
        }

        return $groups;
    }

    public function render()
    {
        $categories = ProductCategory::query()->where('is_active', true)->orderBy('name')->get();
        $cartQuantities = CartItem::forCurrentActor()->pluck('quantity', 'product_id')->all();
        $tokenGroups = $this->extractSearchTokenGroups($this->search);

        $products = Product::query()
            ->with(['category', 'operatingUnit'])
            ->where('is_active', true)
            ->when($this->category !== '', function ($q) {
                $q->whereHas('category', fn ($c) => $c->where('slug', $this->category));
            })
            ->when($tokenGroups !== [], function ($q) use ($tokenGroups) {
                foreach ($tokenGroups as $variants) {
                    $q->where(function ($tokenQuery) use ($variants) {
                        foreach ($variants as $variant) {
                            $like = '%' . $variant . '%';
                            $tokenQuery
                                ->orWhere('name', 'like', $like)
                                ->orWhere('sku', 'like', $like)
                                ->orWhere('description', 'like', $like)
                                ->orWhere('unit_of_measure', 'like', $like)
                                ->orWhereHas('category', fn ($catQ) => $catQ->where('name', 'like', $like));
                        }
                    });
                }
            })
            ->when($this->inStockOnly, fn ($q) => $q->whereRaw('(stock_quantity - reserved_quantity) > 0'))
            ->when($this->sort === 'price_asc', fn ($q) => $q->orderBy('price')->orderBy('name'))
            ->when($this->sort === 'price_desc', fn ($q) => $q->orderByDesc('price')->orderBy('name'))
            // Products without a known weight go last. "* 1.0" stops SQLite from dividing whole numbers.
            ->when($this->sort === 'per_kg_asc', fn ($q) => $q
                ->orderByRaw('CASE WHEN net_weight_kg > 0 THEN 0 ELSE 1 END')
                ->orderByRaw('price * 1.0 / NULLIF(net_weight_kg, 0)')
                ->orderBy('name'))
            ->when($this->sort === 'newest', fn ($q) => $q->orderByDesc('id'))
            ->when(! in_array($this->sort, ['price_asc', 'price_desc', 'per_kg_asc', 'newest'], true), fn ($q) => $q->orderBy('name'))
            ->paginate(12);

        return view('livewire.storefront.product-catalog', [
            'categories' => $categories,
            'products' => $products,
            'cartQuantities' => $cartQuantities,
            'marketReadyCattleCount' => Cattle::query()->marketReady()->count(),
        ]);
    }
}
