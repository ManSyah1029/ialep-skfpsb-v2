<div class="max-w-[1360px] mx-auto space-y-6">
    <div class="bg-canvas border border-hairline rounded-[14px] p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-ink">Products &amp; Warehouse Stock</h2>
                <p class="text-sm text-muted">Manage commercial SKUs, farm feed items, low-stock thresholds, and stock movements.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="$set('showCategoryModal', true)"
                        class="h-10 px-4 rounded-lg border border-hairline hover:border-ink text-sm font-medium text-ink">
                    + Category
                </button>
                <button type="button" wire:click="openCreateProduct"
                        class="h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium">
                    + Add Product
                </button>
            </div>
        </div>

        @if (session('status'))
            <div class="px-4 py-3 rounded-lg bg-surface-soft border border-hairline text-sm font-medium text-ink">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-center">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search name or SKU..."
                   class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">

            <select wire:model.live="categoryFilter" class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink">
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
    </div>

    <div class="bg-canvas border border-hairline rounded-[14px] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                        <th class="px-5 py-3.5">SKU / Product</th>
                        <th class="px-5 py-3.5">Category</th>
                        <th class="px-5 py-3.5">Price</th>
                        <th class="px-5 py-3.5">On Hand / Reserved / Available</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft text-sm">
                    @forelse ($products as $p)
                        <tr class="hover:bg-surface-soft/50">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-ink">{{ $p->name }}</p>
                                <p class="text-xs text-muted tabular-nums">{{ $p->sku }} @if($p->is_feed_item) &middot; <span class="font-semibold text-ink">Feed Item</span> @endif</p>
                            </td>
                            <td class="px-5 py-3.5 text-body">{{ $p->category->name }}</td>
                            <td class="px-5 py-3.5 tabular-nums font-medium text-ink">RM {{ number_format((float) $p->price, 2) }} / {{ $p->unit_of_measure }}</td>
                            <td class="px-5 py-3.5 tabular-nums text-xs">
                                <span class="font-semibold text-ink">{{ number_format((float) $p->stock_quantity, 1) }}</span> /
                                <span class="text-muted">{{ number_format((float) $p->reserved_quantity, 1) }}</span> /
                                <span class="font-bold {{ $p->isLowStock() ? 'text-primary' : 'text-ink' }}">{{ number_format($p->available_stock, 1) }}</span>
                                <p class="text-[11px] text-muted">Threshold: {{ number_format((float) $p->low_stock_threshold, 0) }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($p->isLowStock())
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-primary/10 text-primary border border-primary/25">Low Stock</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-surface-soft text-ink border border-hairline">Healthy</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                <button type="button" wire:click="openStockModal({{ $p->id }})"
                                        class="px-3 py-1.5 rounded-lg border border-ink text-xs font-medium text-ink hover:bg-ink hover:text-on-dark">
                                    Restock / Adjust
                                </button>
                                <button type="button" wire:click="openEditProduct({{ $p->id }})"
                                        class="px-3 py-1.5 rounded-lg border border-hairline hover:border-ink text-xs font-medium text-ink">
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
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px] overflow-y-auto" role="dialog" aria-modal="true">
            <div class="w-full max-w-2xl bg-canvas border border-hairline rounded-[14px] p-6 shadow-xl space-y-4 my-8">
                <h3 class="text-lg font-semibold text-ink">{{ $editingProductId ? 'Edit Product' : 'Create Product' }}</h3>
                <form wire:submit="saveProduct" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1">SKU</label>
                            <input type="text" wire:model="sku" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm uppercase">
                            @error('sku') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1">Product Name</label>
                            <input type="text" wire:model="name" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm">
                            @error('name') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1">Category</label>
                            <select wire:model="product_category_id" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1">Operating Unit</label>
                            <select wire:model="operating_unit_id" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm">
                                <option value="">None</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1">Unit</label>
                            <input type="text" wire:model="unit_of_measure" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1">Price (RM)</label>
                            <input type="number" step="0.01" wire:model="price" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm tabular-nums">
                        </div>
                        @if (!$editingProductId)
                            <div>
                                <label class="block text-xs font-semibold text-ink mb-1">Initial Stock</label>
                                <input type="number" step="0.01" wire:model="stock_quantity" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm tabular-nums">
                            </div>
                        @endif
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1">Low-Stock Threshold</label>
                            <input type="number" step="0.01" wire:model="low_stock_threshold" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm tabular-nums">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink mb-1">Description</label>
                        <textarea rows="2" wire:model="description" class="w-full px-3 py-2 rounded-lg border border-hairline text-sm"></textarea>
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
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showProductModal', false)" class="h-10 px-4 rounded-lg border border-hairline text-sm">Cancel</button>
                        <button type="submit" class="h-10 px-5 rounded-lg bg-primary text-on-primary text-sm font-medium">Save Product</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Restock / Adjust Modal -->
    @if ($showStockModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px]" role="dialog" aria-modal="true">
            <div class="w-full max-w-md bg-canvas border border-hairline rounded-[14px] p-6 shadow-xl space-y-4">
                <h3 class="text-lg font-semibold text-ink">Stock Mutation: {{ $stockProductName }}</h3>
                <form wire:submit="applyStockChange" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-ink mb-1">Action</label>
                        <select wire:model="stockAction" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm">
                            <option value="add">Stock In (+)</option>
                            <option value="adjust">Manual Adjustment (+/-)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink mb-1">Quantity</label>
                        <input type="number" step="0.01" wire:model="stockDelta" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm tabular-nums">
                        @error('stockDelta') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink mb-1">Notes</label>
                        <input type="text" wire:model="stockNotes" placeholder="Reason or GRN reference..." class="w-full h-10 px-3 rounded-lg border border-hairline text-sm">
                        @error('stockNotes') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showStockModal', false)" class="h-10 px-4 rounded-lg border border-hairline text-sm">Cancel</button>
                        <button type="submit" class="h-10 px-5 rounded-lg bg-primary text-on-primary text-sm font-medium">Apply Stock</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Category Modal -->
    @if ($showCategoryModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px]" role="dialog" aria-modal="true">
            <div class="w-full max-w-md bg-canvas border border-hairline rounded-[14px] p-6 shadow-xl space-y-4">
                <h3 class="text-lg font-semibold text-ink">New Product Category</h3>
                <form wire:submit="saveCategory" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-ink mb-1">Category Name</label>
                        <input type="text" wire:model="catName" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm">
                        @error('catName') <p class="text-xs text-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink mb-1">Description</label>
                        <input type="text" wire:model="catDescription" class="w-full h-10 px-3 rounded-lg border border-hairline text-sm">
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showCategoryModal', false)" class="h-10 px-4 rounded-lg border border-hairline text-sm">Cancel</button>
                        <button type="submit" class="h-10 px-5 rounded-lg bg-primary text-on-primary text-sm font-medium">Create</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
