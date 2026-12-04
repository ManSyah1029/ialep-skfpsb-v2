<div class="max-w-[1360px] mx-auto space-y-6">
    <div class="bg-canvas border border-hairline rounded-[14px] p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-ink">Products &amp; Warehouse Stock</h2>
                <p class="text-sm text-muted">Manage commercial SKUs, farm feed items, low-stock thresholds, and stock movements.</p>
            </div>
            <div class="flex flex-wrap gap-2 flex-shrink-0">
                <button type="button" wire:click="$set('showCategoryModal', true)"
                        class="min-h-[44px] sm:h-10 px-4 rounded-lg border border-hairline hover:border-ink text-sm font-medium text-ink whitespace-nowrap shrink-0">
                    + Category
                </button>
                <button type="button" wire:click="openCreateProduct"
                        class="min-h-[44px] sm:h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium whitespace-nowrap shrink-0">
                    + Add Product
                </button>
            </div>
        </div>

        @if (session('status'))
            <div role="status" aria-live="polite"
                 class="px-4 py-3 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-sm font-medium text-emerald-900 dark:text-emerald-200 flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-700 dark:text-emerald-400 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-center">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search name or SKU..."
                   aria-label="Search products by name or SKU"
                   class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">

            <select wire:model.live="categoryFilter" aria-label="Filter by product category" class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink">
                <option value="">All Categories</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>

            <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                <input type="checkbox" wire:model.live="lowStockOnly" class="rounded border-hairline text-primary">
                <span>Show Low-Stock Items Only</span>
            </label>
        </div>

        @if ($search !== '' || $categoryFilter !== '' || $lowStockOnly)
            <div class="flex justify-end">
                <button type="button" wire:click="clearFilters"
                        class="text-xs font-semibold text-primary dark:text-emerald-400 hover:underline underline-offset-4">
                    Clear filters
                </button>
            </div>
        @endif
    </div>

    <div wire:loading.class="opacity-60 pointer-events-none"
         wire:target="search,categoryFilter,lowStockOnly,clearFilters,gotoPage,previousPage,nextPage"
         class="bg-canvas border border-hairline rounded-[14px] overflow-hidden transition-opacity duration-150">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                        <th class="px-3 py-3">SKU / Product</th>
                        <th class="px-3 py-3">Category</th>
                        <th class="px-3 py-3">Price</th>
                        <th class="px-3 py-3">Stock (On Hand / Res / Avail)</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft text-sm">
                    @forelse ($products as $p)
                        <tr class="hover:bg-surface-soft/50">
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-2.5">
                                    @if ($p->image_url)
                                        <img src="{{ $p->image_url }}" alt="{{ $p->name }}" width="48" height="36" class="w-12 h-9 aspect-[4/3] rounded-md object-cover bg-[#F5F4F0] dark:bg-slate-800 border border-hairline flex-shrink-0">
                                    @endif
                                    <div class="min-w-0">
                                        <p class="font-semibold text-ink">{{ $p->name }}</p>
                                        <p class="text-xs text-muted tabular-nums whitespace-nowrap">{{ $p->sku }} @if($p->is_feed_item) &middot; <span class="font-semibold text-ink">Feed Item</span> @endif</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3 text-xs text-body">{{ $p->category->name }}</td>
                            <td class="px-3 py-3 tabular-nums whitespace-nowrap">
                                <p class="font-medium text-ink">RM {{ number_format((float) $p->price, 2) }}</p>
                                <p class="text-xs text-muted">per {{ $p->unit_of_measure }}</p>
                            </td>
                            <td class="px-3 py-3 tabular-nums whitespace-nowrap text-xs">
                                <span class="font-semibold text-ink">{{ number_format((float) $p->stock_quantity, 1) }}</span> /
                                <span class="text-muted">{{ number_format((float) $p->reserved_quantity, 1) }}</span> /
                                <span class="font-bold {{ $p->available_stock < 1 ? 'text-error' : ($p->isLowStock() ? 'text-danger dark:text-rose-400' : 'text-ink') }}">{{ number_format($p->available_stock, 1) }}</span>
                                <p class="text-xs text-muted">Threshold: {{ number_format((float) $p->low_stock_threshold, 0) }}</p>
                            </td>
                            <td class="px-3 py-3">
                                @if ($p->isLowStock())
                                    <x-status-badge tone="crimson" class="py-1">{{ $p->available_stock < 1 ? 'Out of Stock' : 'Low Stock' }}</x-status-badge>
                                @else
                                    <x-status-badge tone="emerald" class="py-1">Healthy</x-status-badge>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-right space-x-1.5 whitespace-nowrap">
                                <button type="button" wire:click="openStockModal({{ $p->id }})"
                                        class="min-h-[44px] sm:min-h-0 inline-flex items-center px-2.5 py-1.5 rounded-lg border border-hairline hover:border-ink text-xs font-medium text-ink hover:bg-surface-soft transition-colors">
                                    Restock / Adjust
                                </button>
                                <button type="button" wire:click="openEditProduct({{ $p->id }})"
                                        class="min-h-[44px] sm:min-h-0 inline-flex items-center px-2.5 py-1.5 rounded-lg border border-hairline hover:border-ink text-xs font-medium text-ink transition-colors">
                                    Edit
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-muted">No products found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($products->hasPages())
            <div class="px-5 py-3.5 border-t border-hairline-soft">{{ $products->links() }}</div>
        @endif
    </div>

    <!-- Product Modal -->
    @if ($showProductModal)
        <div x-data
             x-trap.noscroll="true"
             @keydown.escape.window="$wire.set('showProductModal', false)"
             @click.self="$wire.set('showProductModal', false)"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px]"
             role="dialog"
             aria-modal="true"
             aria-labelledby="product-modal-title">
            <div class="w-full max-w-2xl max-h-[90vh] bg-canvas border border-hairline rounded-[14px] shadow-xl flex flex-col overflow-hidden">
                <div class="px-6 py-4 border-b border-hairline flex items-center justify-between gap-3 flex-shrink-0">
                    <h3 id="product-modal-title" class="text-lg font-semibold text-ink">{{ $editingProductId ? 'Edit Product' : 'Create Product' }}</h3>
                    <button type="button" wire:click="$set('showProductModal', false)" class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center rounded-lg text-muted hover:text-ink hover:bg-surface-soft" aria-label="Close modal">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                <form wire:submit="saveProduct" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="prod-sku" class="block text-xs font-semibold text-ink mb-1">SKU</label>
                            <input id="prod-sku" type="text" wire:model="sku" @error('sku') aria-invalid="true" aria-describedby="prod-sku-error" @enderror class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm uppercase focus:border-ink focus:outline-none">
                            @error('sku') <p id="prod-sku-error" role="alert" class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="prod-name" class="block text-xs font-semibold text-ink mb-1">Product Name</label>
                            <input id="prod-name" type="text" wire:model="name" @error('name') aria-invalid="true" aria-describedby="prod-name-error" @enderror class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none">
                            @error('name') <p id="prod-name-error" role="alert" class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="prod-cat" class="block text-xs font-semibold text-ink mb-1">Category</label>
                            <select id="prod-cat" wire:model="product_category_id" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="prod-unit" class="block text-xs font-semibold text-ink mb-1">Operating Unit</label>
                            <select id="prod-unit" wire:model="operating_unit_id" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none">
                                <option value="">None</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label for="prod-uom" class="block text-xs font-semibold text-ink mb-1">Unit</label>
                            <input id="prod-uom" type="text" wire:model="unit_of_measure" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none">
                            @error('unit_of_measure') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="prod-price" class="block text-xs font-semibold text-ink mb-1">Price (RM)</label>
                            <input id="prod-price" type="number" step="0.01" min="0" wire:model="price" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm tabular-nums focus:border-ink focus:outline-none">
                            @error('price') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                        @if (!$editingProductId)
                            <div>
                                <label for="prod-stock" class="block text-xs font-semibold text-ink mb-1">Initial Stock</label>
                                <input id="prod-stock" type="number" step="0.01" min="0" wire:model="stock_quantity" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm tabular-nums focus:border-ink focus:outline-none">
                                @error('stock_quantity') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                            </div>
                        @endif
                        <div>
                            <label for="prod-threshold" class="block text-xs font-semibold text-ink mb-1">Low-Stock Threshold</label>
                            <input id="prod-threshold" type="number" step="0.01" min="0" wire:model="low_stock_threshold" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm tabular-nums focus:border-ink focus:outline-none">
                            @error('low_stock_threshold') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="prod-weight" class="block text-xs font-semibold text-ink mb-1">Net Weight per Unit (kg)</label>
                            <input id="prod-weight" type="number" step="0.001" min="0" wire:model="net_weight_kg" aria-describedby="prod-weight-hint" @error('net_weight_kg') aria-invalid="true" @enderror class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm tabular-nums focus:border-ink focus:outline-none">
                            <p id="prod-weight-hint" class="text-xs text-muted mt-1">Customers see RM per kg from this. Leave blank if the weight is not known.</p>
                            @error('net_weight_kg') <p role="alert" class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="prod-storage" class="block text-xs font-semibold text-ink mb-1">Storage</label>
                            <select id="prod-storage" wire:model="storage_type" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none">
                                <option value="">Not stated</option>
                                @foreach (\App\Models\Product::STORAGE_TYPES as $storageValue => $storageLabel)
                                    <option value="{{ $storageValue }}">{{ $storageLabel }}</option>
                                @endforeach
                            </select>
                            @error('storage_type') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label for="prod-desc" class="block text-xs font-semibold text-ink mb-1">Description</label>
                        <textarea id="prod-desc" rows="2" wire:model="description" class="w-full px-3 py-2 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none"></textarea>
                        @error('description') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="prod-image" class="block text-xs font-semibold text-ink mb-1">Product Image</label>
                        <input id="prod-image" type="file" wire:model="image" accept="image/*"
                               class="block w-full text-xs text-muted border border-hairline rounded-lg bg-canvas px-2.5 py-2 file:mr-3 file:rounded-md file:border-0 file:bg-surface-soft file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-ink hover:file:bg-surface-strong focus:border-ink focus:outline-none">
                        <p class="text-xs text-muted mt-1">PNG, JPG, or WebP up to 2 MB.</p>
                        <p wire:loading wire:target="image" class="text-xs text-primary dark:text-emerald-400 font-medium mt-1.5">Uploading preview...</p>
                        @error('image') <p role="alert" class="text-xs text-error mt-1">{{ $message }}</p> @enderror

                        @php
                            $existingImageUrl = \App\Models\Product::resolveImageUrl($existingImagePath);
                        @endphp
                        @if ($image && $errors->missing('image') && method_exists($image, 'isPreviewable') && $image->isPreviewable())
                            <div class="mt-2.5 flex items-center gap-3">
                                <img src="{{ $image->temporaryUrl() }}" alt="New product preview" width="112" height="84" class="w-28 aspect-[4/3] rounded-lg object-cover bg-[#F5F4F0] dark:bg-slate-800 border border-hairline">
                                <button type="button" wire:click="removeUploadedImage" class="px-3 py-1.5 rounded-lg border border-hairline hover:border-error text-xs font-medium text-error transition-colors">
                                    Remove
                                </button>
                            </div>
                        @elseif ($existingImageUrl && !$removeImage)
                            <div class="mt-2.5 flex items-center gap-3">
                                <img src="{{ $existingImageUrl }}" alt="{{ $name ?: 'Current product image' }}" width="112" height="84" class="w-28 aspect-[4/3] rounded-lg object-cover bg-[#F5F4F0] dark:bg-slate-800 border border-hairline">
                                <button type="button" wire:click="removeUploadedImage" class="px-3 py-1.5 rounded-lg border border-hairline hover:border-error text-xs font-medium text-error transition-colors">
                                    Remove image
                                </button>
                            </div>
                        @elseif ($existingImagePath && $removeImage)
                            <div class="mt-2 flex items-center gap-3 text-xs text-muted">
                                <span>Current image will be removed when you save.</span>
                                <button type="button" wire:click="$set('removeImage', false)" class="font-semibold text-primary dark:text-emerald-400 underline underline-offset-4">
                                    Undo
                                </button>
                            </div>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-6">
                        <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                            <input type="checkbox" wire:model="is_feed_item" class="rounded border-hairline text-primary">
                            <span>Farm Feed Item (syncs with Feeding Logs)</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                            <input type="checkbox" wire:model="is_active" class="rounded border-hairline text-primary">
                            <span>Active in Storefront</span>
                        </label>
                    </div>
                    </div>
                    <div class="px-6 py-4 border-t border-hairline bg-surface-soft flex items-center justify-end gap-2 flex-shrink-0">
                        <button type="button" wire:click="$set('showProductModal', false)" class="min-h-[44px] sm:h-10 px-4 rounded-lg border border-hairline bg-canvas text-sm font-medium text-ink hover:bg-surface-soft">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveProduct,image" class="min-h-[44px] sm:h-10 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveProduct">Save Product</span>
                            <span wire:loading wire:target="saveProduct">Saving...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Restock / Adjust Modal -->
    @if ($showStockModal)
        <div x-data
             x-trap.noscroll="true"
             @keydown.escape.window="$wire.set('showStockModal', false)"
             @click.self="$wire.set('showStockModal', false)"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px]"
             role="dialog"
             aria-modal="true"
             aria-labelledby="stock-modal-title">
            <div class="w-full max-w-md max-h-[90vh] bg-canvas border border-hairline rounded-[14px] shadow-xl flex flex-col overflow-hidden">
                <div class="px-6 py-4 border-b border-hairline flex items-center justify-between gap-3 flex-shrink-0">
                    <h3 id="stock-modal-title" class="text-lg font-semibold text-ink">Stock Mutation: {{ $stockProductName }}</h3>
                    <button type="button" wire:click="$set('showStockModal', false)" class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center rounded-lg text-muted hover:text-ink hover:bg-surface-soft" aria-label="Close modal">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                <form wire:submit="applyStockChange" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                        <div>
                            <label for="stock-action" class="block text-xs font-semibold text-ink mb-1">Action</label>
                            <select id="stock-action" wire:model="stockAction" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none">
                                <option value="add">Stock In (+)</option>
                                <option value="adjust">Manual Adjustment (+/-)</option>
                            </select>
                        </div>
                        <div>
                            <label for="stock-delta" class="block text-xs font-semibold text-ink mb-1">Quantity</label>
                            <input id="stock-delta" type="number" step="0.01" wire:model="stockDelta" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm tabular-nums focus:border-ink focus:outline-none">
                            @error('stockDelta') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="stock-notes" class="block text-xs font-semibold text-ink mb-1">Notes</label>
                            <input id="stock-notes" type="text" wire:model="stockNotes" placeholder="Reason or GRN reference..." class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none">
                            @error('stockNotes') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="px-6 py-4 border-t border-hairline bg-surface-soft flex items-center justify-end gap-2 flex-shrink-0">
                        <button type="button" wire:click="$set('showStockModal', false)" class="min-h-[44px] sm:h-10 px-4 rounded-lg border border-hairline bg-canvas text-sm font-medium text-ink hover:bg-surface-soft">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="applyStockChange" class="min-h-[44px] sm:h-10 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium disabled:opacity-60">
                            <span wire:loading.remove wire:target="applyStockChange">Apply Stock</span>
                            <span wire:loading wire:target="applyStockChange">Applying...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Category Modal -->
    @if ($showCategoryModal)
        <div x-data
             x-trap.noscroll="true"
             @keydown.escape.window="$wire.set('showCategoryModal', false)"
             @click.self="$wire.set('showCategoryModal', false)"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px]"
             role="dialog"
             aria-modal="true"
             aria-labelledby="category-modal-title">
            <div class="w-full max-w-md max-h-[90vh] bg-canvas border border-hairline rounded-[14px] shadow-xl flex flex-col overflow-hidden">
                <div class="px-6 py-4 border-b border-hairline flex items-center justify-between gap-3 flex-shrink-0">
                    <h3 id="category-modal-title" class="text-lg font-semibold text-ink">New Product Category</h3>
                    <button type="button" wire:click="$set('showCategoryModal', false)" class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center rounded-lg text-muted hover:text-ink hover:bg-surface-soft" aria-label="Close modal">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                <form wire:submit="saveCategory" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                        <div>
                            <label for="cat-name" class="block text-xs font-semibold text-ink mb-1">Category Name</label>
                            <input id="cat-name" type="text" wire:model="catName" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none">
                            @error('catName') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="cat-desc" class="block text-xs font-semibold text-ink mb-1">Description</label>
                            <input id="cat-desc" type="text" wire:model="catDescription" class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-ink text-sm focus:border-ink focus:outline-none">
                        </div>
                    </div>
                    <div class="px-6 py-4 border-t border-hairline bg-surface-soft flex items-center justify-end gap-2 flex-shrink-0">
                        <button type="button" wire:click="$set('showCategoryModal', false)" class="min-h-[44px] sm:h-10 px-4 rounded-lg border border-hairline bg-canvas text-sm font-medium text-ink hover:bg-surface-soft">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveCategory" class="min-h-[44px] sm:h-10 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveCategory">Create</span>
                            <span wire:loading wire:target="saveCategory">Creating...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
