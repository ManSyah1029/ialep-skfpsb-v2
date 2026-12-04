<?php

namespace App\Livewire\Inventory;

use App\Models\AuditLog;
use App\Models\OperatingUnit;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\InventoryService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Product & Stock Management', 'header' => 'Warehouse Stock & Products'])]
class ProductManagement extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';
    public string $categoryFilter = '';
    public bool $lowStockOnly = false;

    public bool $showProductModal = false;
    public ?int $editingProductId = null;
    public ?int $product_category_id = null;
    public ?int $operating_unit_id = null;
    public string $sku = '';
    public string $name = '';
    public string $description = '';
    public string $unit_of_measure = '50kg bag';
    public string $net_weight_kg = '';
    public string $storage_type = '';
    public string $price = '0.00';
    public string $stock_quantity = '0';
    public string $low_stock_threshold = '50';
    public bool $is_feed_item = false;
    public bool $is_active = true;
    public $image = null;
    public ?string $existingImagePath = null;
    public bool $removeImage = false;

    public bool $showStockModal = false;
    public ?int $stockProductId = null;
    public string $stockProductName = '';
    public string $stockAction = 'add';
    public string $stockDelta = '';
    public string $stockNotes = '';

    public bool $showCategoryModal = false;
    public string $catName = '';
    public string $catDescription = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingLowStockOnly(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'categoryFilter', 'lowStockOnly']);
        $this->resetPage();
    }

    public function openCreateProduct(): void
    {
        $this->reset([
            'editingProductId', 'sku', 'name', 'description', 'net_weight_kg', 'storage_type', 'image', 'existingImagePath',
        ]);
        $this->removeImage = false;
        $this->unit_of_measure = '50kg bag';
        $this->price = '0.00';
        $this->stock_quantity = '0';
        $this->low_stock_threshold = '50';
        $this->is_feed_item = false;
        $this->is_active = true;
        $this->product_category_id = ProductCategory::query()->where('is_active', true)->value('id');
        $this->operating_unit_id = OperatingUnit::query()->where('type', 'warehouse')->value('id')
            ?? OperatingUnit::query()->value('id');
        $this->resetValidation();
        $this->showProductModal = true;
    }

    public function openEditProduct(int $productId): void
    {
        $p = Product::query()->findOrFail($productId);
        $this->editingProductId = $p->id;
        $this->product_category_id = $p->product_category_id;
        $this->operating_unit_id = $p->operating_unit_id;
        $this->sku = $p->sku;
        $this->name = $p->name;
        $this->description = $p->description;
        $this->unit_of_measure = $p->unit_of_measure;
        $this->net_weight_kg = $p->net_weight_kg !== null ? (string) (float) $p->net_weight_kg : '';
        $this->storage_type = (string) $p->storage_type;
        $this->price = (string) $p->price;
        $this->stock_quantity = (string) $p->stock_quantity;
        $this->low_stock_threshold = (string) $p->low_stock_threshold;
        $this->is_feed_item = $p->is_feed_item;
        $this->is_active = $p->is_active;
        $this->image = null;
        $this->existingImagePath = $p->image_path;
        $this->removeImage = false;
        $this->resetValidation();
        $this->showProductModal = true;
    }

    public function updatedImage(): void
    {
        $this->removeImage = false;
        $this->validateOnly('image', [
            'image' => ['nullable', 'image', 'max:2048'],
        ]);
    }

    public function removeUploadedImage(): void
    {
        if ($this->image !== null) {
            $this->image = null;
            $this->resetValidation('image');
        } elseif ($this->existingImagePath) {
            $this->removeImage = true;
        }
    }

    public function saveProduct(): void
    {
        $rules = [
            'product_category_id' => ['required', 'integer', 'exists:product_categories,id'],
            'operating_unit_id' => ['nullable', 'integer', 'exists:operating_units,id'],
            'sku' => ['required', 'string', 'max:60', Rule::unique('products', 'sku')->ignore($this->editingProductId)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:3000'],
            'unit_of_measure' => ['required', 'string', 'max:50'],
            'net_weight_kg' => ['nullable', 'numeric', 'gt:0', 'max:999999'],
            'storage_type' => ['nullable', Rule::in(array_keys(Product::STORAGE_TYPES))],
            'price' => ['required', 'numeric', 'min:0'],
            'low_stock_threshold' => ['required', 'numeric', 'min:0'],
            'is_feed_item' => ['boolean'],
            'is_active' => ['boolean'],
            'image' => ['nullable', 'image', 'max:2048'],
        ];

        if ($this->editingProductId === null) {
            $rules['stock_quantity'] = ['required', 'numeric', 'min:0'];
        }

        $validated = $this->validate($rules);

        $existingProduct = $this->editingProductId
            ? Product::query()->findOrFail($this->editingProductId)
            : null;

        $slugBase = Str::slug($validated['name']);
        $slug = $existingProduct
            ? $existingProduct->slug
            : ($slugBase . '-' . Str::lower(Str::random(4)));

        $imagePath = $existingProduct?->image_path;

        if ($this->image) {
            $newPath = $this->image->store('products', 'public');
            if ($imagePath && ! str_starts_with($imagePath, 'images/') && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $newPath;
        } elseif ($this->removeImage && $imagePath) {
            if (! str_starts_with($imagePath, 'images/') && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = null;
        }

        $payload = [
            'product_category_id' => $validated['product_category_id'],
            'operating_unit_id' => $validated['operating_unit_id'] ?: null,
            'sku' => strtoupper(trim($validated['sku'])),
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'],
            'unit_of_measure' => $validated['unit_of_measure'],
            'net_weight_kg' => $validated['net_weight_kg'] !== '' ? $validated['net_weight_kg'] : null,
            'storage_type' => $validated['storage_type'] ?: null,
            'price' => $validated['price'],
            'low_stock_threshold' => $validated['low_stock_threshold'],
            'is_feed_item' => $validated['is_feed_item'],
            'is_active' => $validated['is_active'],
            'image_path' => $imagePath,
        ];

        if ($this->editingProductId === null) {
            $product = Product::query()->create($payload);
            $initialStock = (float) $validated['stock_quantity'];
            if ($initialStock > 0) {
                app(InventoryService::class)->addStock($product, $initialStock, Auth::user(), 'Initial stock on product creation');
            }
            AuditLog::record('product.created', $product, null, $payload);
            session()->flash('status', "Product {$product->name} created.");
        } else {
            $product = $existingProduct;
            $product->update($payload);
            AuditLog::record('product.updated', $product, null, $payload);
            session()->flash('status', "Product {$product->name} updated.");
        }

        $this->image = null;
        $this->existingImagePath = null;
        $this->removeImage = false;
        $this->showProductModal = false;
        $this->dispatch('inventory-updated');
    }

    public function openStockModal(int $productId): void
    {
        $product = Product::query()->findOrFail($productId);
        $this->stockProductId = $product->id;
        $this->stockProductName = $product->name;
        $this->stockAction = 'add';
        $this->stockDelta = '';
        $this->stockNotes = '';
        $this->resetValidation();
        $this->showStockModal = true;
    }

    public function applyStockChange(InventoryService $inventory): void
    {
        $this->validate([
            'stockAction' => ['required', Rule::in(['add', 'adjust'])],
            'stockDelta' => ['required', 'numeric'],
            'stockNotes' => ['required', 'string', 'max:500'],
        ]);

        $product = Product::query()->findOrFail($this->stockProductId);

        try {
            if ($this->stockAction === 'add') {
                $inventory->addStock($product, (float) $this->stockDelta, Auth::user(), $this->stockNotes);
            } else {
                $inventory->adjustStock($product, (float) $this->stockDelta, Auth::user(), $this->stockNotes);
            }
        } catch (InvalidArgumentException $e) {
            $this->addError('stockDelta', $e->getMessage());
            return;
        }

        $this->showStockModal = false;
        $this->dispatch('inventory-updated');
        session()->flash('status', "Stock updated for {$product->name}.");
    }

    public function saveCategory(): void
    {
        $validated = $this->validate([
            'catName' => ['required', 'string', 'max:255'],
            'catDescription' => ['nullable', 'string', 'max:500'],
        ]);

        ProductCategory::query()->create([
            'name' => $validated['catName'],
            'slug' => Str::slug($validated['catName']) . '-' . Str::lower(Str::random(3)),
            'description' => $validated['catDescription'] ?: null,
            'is_active' => true,
        ]);

        $this->reset(['catName', 'catDescription', 'showCategoryModal']);
        session()->flash('status', 'Product category created.');
    }

    public function render()
    {
        $products = Product::query()
            ->with(['category', 'operatingUnit'])
            ->when($this->search !== '', function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $term)->orWhere('sku', 'like', $term));
            })
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('product_category_id', $this->categoryFilter))
            ->when($this->lowStockOnly, fn ($q) => $q->whereRaw('(stock_quantity - reserved_quantity) <= low_stock_threshold'))
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.inventory.product-management', [
            'products' => $products,
            'categories' => ProductCategory::query()->orderBy('name')->get(),
            'units' => OperatingUnit::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
