@extends('layouts.admin')

@section('title', 'Produk & Stok Cabang — TaniKita OMS')
@section('page_title', 'Produk & Stok Cabang')
@section('page_subtitle', 'Kelola katalog produk, varian ukuran, harga & stok per cabang, promo tebus sore, dan mutasi stok.')

@section('topbar_actions')
    <button
        type="button"
        @click="$dispatch('open-add-product-modal')"
        class="oms-btn-primary h-9 px-3.5 text-[12.5px]"
    >
        <x-lucide-plus class="w-3.5 h-3.5" />
        <span>Tambah Produk</span>
    </button>
@endsection

@section('admin_content')
    @php
        $unitTypes = \App\Models\ProductVariant::UNIT_TYPES;
        $selectedStore = $stores->firstWhere('id', $selectedStoreId);
        $totalStoresCount = $stores->count();
        $canDeleteMaster = auth()->user()?->roleEnum() !== \App\Enums\UserRole::WarehouseStaff;
        $pageProductIds = $products->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
        $storesForJs = $stores->map(fn ($st): array => [
            'id' => (int) $st->id,
            'name' => $st->name,
            'city' => $st->city,
        ])->values()->all();
    @endphp

    <script>
        window.productPhotoManager = function (maxFiles = 7) {
            return {
                maxFiles,
                items: [],
                dragIndex: null,
                dragOverIndex: null,
                uidCounter: 0,
                loadExisting(list) {
                    this.revokeAllNew();
                    this.items = (Array.isArray(list) ? list : []).map((entry) => ({
                        kind: 'existing',
                        uid: 'e-' + (++this.uidCounter),
                        path: entry.path,
                        url: entry.url,
                    }));
                    this.syncInput();
                },
                addFiles(event) {
                    const incoming = Array.from(event.target.files || []);
                    for (const file of incoming) {
                        if (this.items.length >= this.maxFiles) break;
                        const duplicate = this.items.some(
                            (it) => it.kind === 'new' && it.file.name === file.name && it.file.size === file.size && it.file.lastModified === file.lastModified
                        );
                        if (!duplicate) {
                            this.items.push({
                                kind: 'new',
                                uid: 'n-' + (++this.uidCounter),
                                file,
                                name: file.name,
                                url: URL.createObjectURL(file),
                            });
                        }
                    }
                    event.target.value = '';
                    this.syncInput();
                },
                removeAt(index) {
                    const removed = this.items.splice(index, 1)[0];
                    if (removed && removed.kind === 'new' && removed.url) {
                        URL.revokeObjectURL(removed.url);
                    }
                    this.syncInput();
                },
                moveItem(from, to) {
                    if (from < 0 || to < 0 || from >= this.items.length || to >= this.items.length || from === to) return;
                    const moved = this.items.splice(from, 1)[0];
                    this.items.splice(to, 0, moved);
                    this.syncInput();
                },
                onDragStart(idx, event) {
                    this.dragIndex = idx;
                    if (event.dataTransfer) {
                        event.dataTransfer.effectAllowed = 'move';
                        event.dataTransfer.setData('text/plain', String(idx));
                    }
                },
                onDragOver(idx) {
                    this.dragOverIndex = idx;
                },
                onDrop(idx) {
                    if (this.dragIndex !== null && this.dragIndex !== idx) {
                        this.moveItem(this.dragIndex, idx);
                    }
                    this.dragIndex = null;
                    this.dragOverIndex = null;
                },
                onDragEnd() {
                    this.dragIndex = null;
                    this.dragOverIndex = null;
                },
                syncInput() {
                    if (!this.$refs.photosInput) return;
                    const dt = new DataTransfer();
                    for (const item of this.items) {
                        if (item.kind === 'new') dt.items.add(item.file);
                    }
                    this.$refs.photosInput.files = dt.files;
                },
                get photoOrderJson() {
                    let newIdx = 0;
                    return JSON.stringify(
                        this.items.map((item) => item.kind === 'existing' ? `existing:${item.path}` : `new:${newIdx++}`)
                    );
                },
                revokeAllNew() {
                    for (const item of this.items) {
                        if (item.kind === 'new' && item.url) URL.revokeObjectURL(item.url);
                    }
                },
                reset() {
                    this.revokeAllNew();
                    this.items = [];
                    this.syncInput();
                },
            };
        };

        window.inventoryPageState = function (config) {
            const unitSuffixMap = {
                gram: 'gr', kg: 'kg', ml: 'ml', liter: 'L', ikat: 'ikat',
                butir: 'butir', buah: 'buah', sisir: 'sisir', papan: 'papan',
                pcs: 'pcs', box: 'box', pouch: 'pouch', botol: 'botol', tray: 'tray', pack: 'pack',
            };

            const makeBranchState = (stores, defaultStoreId) => {
                const map = {};
                for (const st of stores) {
                    map[st.id] = { enabled: st.id === defaultStoreId, stock: 20 };
                }
                return map;
            };

            return {
                stores: config.stores || [],
                pageProductIds: config.pageProductIds || [],
                selectedStoreId: config.selectedStoreId || 0,
                selectedIds: [],
                addModal: false,
                editModal: false,
                bulkBranchModal: false,
                showAddAdvanced: false,
                showEditAdvanced: false,
                variantUid: 1,
                addVariants: [{ uid: 1, unit_value: 1, unit_type: 'kg', price: '', label: '' }],
                defaultVariantIndex: 0,
                branchSearch: '',
                quickBranchStock: 20,
                addBranches: makeBranchState(config.stores || [], config.selectedStoreId || 0),
                bulkBranchAction: 'assign',
                bulkBranchSearch: '',
                bulkInitialStock: 20,
                bulkStoreIds: [config.selectedStoreId || 0].filter(Boolean),
                editing: {
                    id: null, category_id: '', name: '', unit: '', default_variant_id: '',
                    price: 0, b2b_min_qty: 5, b2b_price: '', origin: '',
                    short_description: '', description: '', is_private_label: false,
                    is_active: true, photos: [], variants: [],
                },

                formatAutoLabel(val, type) {
                    const num = parseFloat(val);
                    if (Number.isNaN(num) || num <= 0) return '';
                    const formatted = Number.isInteger(num) ? String(num) : String(num).replace('.', ',');
                    return `${formatted} ${unitSuffixMap[type] || type}`;
                },
                openAddModal() {
                    this.variantUid = 1;
                    this.addVariants = [{ uid: 1, unit_value: 1, unit_type: 'kg', price: '', label: '' }];
                    this.defaultVariantIndex = 0;
                    this.branchSearch = '';
                    this.quickBranchStock = 20;
                    this.showAddAdvanced = false;
                    this.addBranches = makeBranchState(this.stores, this.selectedStoreId);
                    this.addModal = true;
                    this.$dispatch('reset-add-photos');
                },
                addVariantRow() {
                    this.variantUid += 1;
                    this.addVariants.push({ uid: this.variantUid, unit_value: 500, unit_type: 'gram', price: '', label: '' });
                },
                removeVariantRow(idx) {
                    if (this.addVariants.length <= 1) return;
                    this.addVariants.splice(idx, 1);
                    if (this.defaultVariantIndex >= this.addVariants.length) this.defaultVariantIndex = 0;
                },
                get filteredAddStores() {
                    const q = this.branchSearch.trim().toLowerCase();
                    if (!q) return this.stores;
                    return this.stores.filter((st) => st.name.toLowerCase().includes(q) || st.city.toLowerCase().includes(q));
                },
                get enabledAddBranchCount() {
                    return Object.values(this.addBranches).filter((b) => b.enabled).length;
                },
                selectAllAddBranches(flag) {
                    for (const st of this.stores) this.addBranches[st.id].enabled = flag;
                },
                applyQuickStockToEnabled() {
                    const val = Math.max(0, parseInt(this.quickBranchStock, 10) || 0);
                    for (const st of this.stores) {
                        if (this.addBranches[st.id].enabled) this.addBranches[st.id].stock = val;
                    }
                },
                get allPageSelected() {
                    return this.pageProductIds.length > 0 && this.pageProductIds.every((id) => this.selectedIds.includes(id));
                },
                toggleSelectAllPage(checked) {
                    this.selectedIds = checked ? [...this.pageProductIds] : [];
                },
                toggleSelectProduct(id, checked) {
                    if (checked) {
                        if (!this.selectedIds.includes(id)) this.selectedIds.push(id);
                    } else {
                        this.selectedIds = this.selectedIds.filter((item) => item !== id);
                    }
                },
                get filteredBulkStores() {
                    const q = this.bulkBranchSearch.trim().toLowerCase();
                    if (!q) return this.stores;
                    return this.stores.filter((st) => st.name.toLowerCase().includes(q) || st.city.toLowerCase().includes(q));
                },
                selectAllBulkBranches(flag) {
                    this.bulkStoreIds = flag ? this.stores.map((st) => st.id) : [];
                },
                openEdit(p) {
                    this.editing = { ...p };
                    this.showEditAdvanced = false;
                    this.editModal = true;
                    this.$nextTick(() => this.$dispatch('load-edit-photos', p.photos || []));
                },
            };
        };
    </script>

    <div
        x-data="inventoryPageState({
            stores: @js($storesForJs),
            pageProductIds: @js($pageProductIds),
            selectedStoreId: {{ (int) $selectedStoreId }}
        })"
        @open-add-product-modal.window="openAddModal()"
        @keydown.escape.window="addModal = false; editModal = false; bulkBranchModal = false"
        class="space-y-4"
    >
        {{-- Branch Stock Health KPI Strip --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <x-admin.stat-card
                label="SKU Aktif di Cabang"
                :value="$stockSummary['listed'].' SKU'"
                :subtext="$selectedStore?->name ?? 'Cabang terpilih'"
                icon="lucide-boxes"
                tone="brand"
                :href="route('admin.inventory.index', ['store_id' => $selectedStoreId, 'branch_status' => 'listed'])"
            />
            <x-admin.stat-card
                label="Stok Menipis (1–10)"
                :value="$stockSummary['low'].' SKU'"
                subtext="Perlu dijadwalkan restock"
                icon="lucide-alert-triangle"
                :tone="$stockSummary['low'] > 0 ? 'warn' : 'neutral'"
                :href="route('admin.inventory.index', ['store_id' => $selectedStoreId, 'stock_filter' => 'low'])"
            />
            <x-admin.stat-card
                label="Stok Habis (0)"
                :value="$stockSummary['out'].' SKU'"
                subtext="Berisiko kehilangan penjualan"
                icon="lucide-package-x"
                :tone="$stockSummary['out'] > 0 ? 'danger' : 'neutral'"
                :href="route('admin.inventory.index', ['store_id' => $selectedStoreId, 'stock_filter' => 'out'])"
            />
            <x-admin.stat-card
                label="Promo Tebus Sore"
                :value="$stockSummary['flash_sale'].' SKU'"
                subtext="Diskon khusus cabang ini"
                icon="lucide-zap"
                tone="info"
            />
        </div>

        {{-- View Switcher & Unified Filter Toolbar --}}
        <div class="oms-surface p-3 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-black/8">
                <div class="flex items-center gap-1">
                    <a href="{{ route('admin.inventory.index', ['store_id' => $selectedStoreId, 'view' => 'products']) }}" class="oms-tab {{ $viewTab === 'products' ? 'is-active' : '' }}">
                        Daftar Produk
                    </a>
                    <a href="{{ route('admin.inventory.index', ['store_id' => $selectedStoreId, 'view' => 'movements']) }}" class="oms-tab {{ $viewTab === 'movements' ? 'is-active' : '' }}">
                        Riwayat Mutasi Stok
                    </a>
                </div>
                <div class="text-[12px] text-[#58605b]">
                    Konteks harga &amp; stok: <strong class="text-[#135031]">{{ $selectedStore?->name ?? '-' }}</strong>
                </div>
            </div>

            <form action="{{ route('admin.inventory.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 text-[12.5px]">
                <input type="hidden" name="view" value="{{ $viewTab }}">
                <select name="store_id" aria-label="Pilih cabang" onchange="this.form.submit()" class="oms-input lg:col-span-3 h-9 px-2.5 font-semibold border-[#135031]/35 bg-[#ebf4ef]/45 text-[#135031]">
                    @foreach($stores as $st)
                        <option value="{{ $st->id }}" @selected($selectedStoreId === $st->id)>Cabang: {{ $st->name }}</option>
                    @endforeach
                </select>
                <div class="lg:col-span-3 relative">
                    <x-lucide-search class="w-4 h-4 text-[#6c7570] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama, SKU, atau kebun…" class="oms-input w-full h-9 pl-9 pr-3">
                </div>
                <select name="branch_status" aria-label="Status cabang" onchange="this.form.submit()" class="oms-input lg:col-span-2 h-9 px-2.5 font-medium">
                    <option value="all" @selected($branchStatus === 'all')>Semua Status</option>
                    <option value="listed" @selected($branchStatus === 'listed')>Dijual di Cabang</option>
                    <option value="unlisted" @selected($branchStatus === 'unlisted')>Belum Dijual</option>
                </select>
                <select name="category_id" aria-label="Kategori" class="oms-input lg:col-span-2 h-9 px-2.5 font-medium">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
                <div class="lg:col-span-2 flex gap-1.5">
                    <select name="stock_filter" aria-label="Filter stok" class="oms-input flex-1 h-9 px-2 font-medium">
                        <option value="all" @selected($stockFilter === 'all')>Semua Stok</option>
                        <option value="low" @selected($stockFilter === 'low')>Menipis (1–10)</option>
                        <option value="out" @selected($stockFilter === 'out')>Habis (0)</option>
                    </select>
                    <button type="submit" class="oms-btn-primary h-9 px-3 text-[12.5px]">Filter</button>
                </div>
            </form>
        </div>

        @if($viewTab === 'movements')
            {{-- Stock Movement Audit Ledger --}}
            <div class="oms-surface overflow-hidden">
                <div class="oms-ledger-wrap">
                    <table class="oms-ledger text-[13px]">
                        <thead>
                            <tr>
                                <th class="pl-5">Waktu</th>
                                <th class="oms-pin">Produk &amp; Cabang</th>
                                <th>Aktivitas</th>
                                <th class="text-right">Delta</th>
                                <th class="text-right">Stok Sebelum &rarr; Sesudah</th>
                                <th class="pr-5">Referensi &amp; Petugas</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($movements as $mov)
                                <tr>
                                    <td class="pl-5 whitespace-nowrap text-[#58605b] tabular-nums">{{ $mov->created_at->format('d M Y, H:i') }}</td>
                                    <th scope="row" class="oms-pin">
                                        <div class="font-semibold text-[#141816]">{{ $mov->product?->name }}</div>
                                        <div class="text-[11.5px] text-[#58605b]">{{ $mov->store?->name }}</div>
                                    </th>
                                    <td>
                                        <span class="px-2 py-0.5 rounded-md bg-[#eff1ee] text-[#424b46] text-[11.5px] font-medium">{{ $mov->typeLabel() }}</span>
                                    </td>
                                    <td class="text-right font-semibold tabular-nums {{ $mov->quantity_change > 0 ? 'text-[#135031]' : 'text-[#a61d24]' }}">
                                        {{ $mov->quantity_change > 0 ? '+'.$mov->quantity_change : $mov->quantity_change }}
                                    </td>
                                    <td class="text-right tabular-nums text-[#424b46]">
                                        <span class="inline-flex items-center justify-end gap-1.5">
                                            <span>{{ $mov->stock_before }}</span>
                                            <x-lucide-arrow-right class="w-3 h-3 text-[#6c7570]" />
                                            <strong class="text-[#141816]">{{ $mov->stock_after }}</strong>
                                        </span>
                                    </td>
                                    <td class="pr-5">
                                        <div class="font-medium text-[#141816]">{{ $mov->reference ?: '-' }}</div>
                                        <div class="text-[11.5px] text-[#58605b]">{{ $mov->notes }} @if($mov->actor) · {{ $mov->actor->name }} @endif</div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <x-admin.empty-state icon="lucide-history" title="Belum ada riwayat mutasi stok" description="Setiap restock, penyesuaian, dan potongan pesanan tercatat otomatis di sini." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="px-4 py-3 border-t border-black/8 bg-[#f8f9f7]">{{ $movements->links() }}</div>
            </div>
        @else
            {{-- Bulk Selection Bar --}}
            <div
                x-show="selectedIds.length > 0"
                x-cloak
                class="rounded-xl bg-[#141816] text-white px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-[12.5px]"
            >
                <div class="flex items-center gap-3">
                    <span class="font-semibold tabular-nums"><span x-text="selectedIds.length"></span> produk dipilih</span>
                    <button type="button" @click="selectedIds = []" class="text-white/70 hover:text-white underline cursor-pointer">Batal pilih</button>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="bulkBranchModal = true" class="h-8 px-3.5 rounded-lg bg-[#1b6b42] hover:bg-[#22804f] text-white font-semibold cursor-pointer">
                        Atur Cabang Massal
                    </button>
                    @if($canDeleteMaster)
                        <form
                            action="{{ route('admin.inventory.products.bulk_destroy') }}"
                            method="POST"
                            @submit="if (!confirm(`Hapus permanen ${selectedIds.length} produk terpilih dari SEMUA cabang? Tindakan ini tidak bisa dibatalkan.`)) { $event.preventDefault(); }"
                        >
                            @csrf
                            @method('DELETE')
                            <template x-for="id in selectedIds" :key="`bulk-del-${id}`">
                                <input type="hidden" name="product_ids[]" :value="id">
                            </template>
                            <button type="submit" class="h-8 px-3.5 rounded-lg bg-[#a61d24] hover:bg-[#8c161c] text-white font-semibold cursor-pointer">
                                Hapus Terpilih
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Products & Branch Stock Ledger --}}
            <div class="oms-surface overflow-hidden">
                <div class="oms-ledger-wrap">
                    <table class="oms-ledger text-[12.5px] [&_th]:!px-2.5 [&_td]:!px-2.5">
                        <thead>
                            <tr>
                                <th class="pl-3.5 pr-1.5 w-9">
                                    <input
                                        type="checkbox"
                                        aria-label="Pilih semua produk di halaman ini"
                                        :checked="allPageSelected"
                                        @change="toggleSelectAllPage($event.target.checked)"
                                        class="w-4 h-4 rounded accent-[#135031] cursor-pointer"
                                    >
                                </th>
                                <th class="oms-pin min-w-[190px] max-w-[230px]">Produk &amp; Varian</th>
                                <th>Status</th>
                                <th>Harga</th>
                                <th>Tebus Sore</th>
                                <th>Stok</th>
                                <th class="text-right pr-3.5">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($products as $product)
                                @php
                                    $stockRow = $product->storeStocks->first();
                                    $isSoldHere = (bool) ($stockRow && $stockRow->is_available);
                                    $stock = $stockRow?->stock ?? 0;
                                    $branchPrice = $product->priceForStore($selectedStoreId);
                                    $hasCustomPrice = $stockRow && $stockRow->price !== null && $stockRow->price !== $product->price;
                                    $branchFlash = $product->flashSaleForStore($selectedStoreId);
                                    $editPayload = [
                                        'id' => $product->id,
                                        'category_id' => $product->category_id,
                                        'name' => $product->name,
                                        'unit' => $product->unit,
                                        'default_variant_id' => $product->defaultVariant()?->id ?? ($product->variants->first()?->id ?? ''),
                                        'price' => $product->price,
                                        'b2b_min_qty' => $product->b2b_min_qty,
                                        'b2b_price' => $product->b2b_price ?? '',
                                        'origin' => $product->origin,
                                        'short_description' => $product->short_description,
                                        'description' => $product->description ?? '',
                                        'is_private_label' => (bool) $product->is_private_label,
                                        'is_active' => (bool) $product->is_active,
                                        'photos' => collect($product->galleryImages())
                                            ->map(fn (string $p): array => ['path' => $p, 'url' => asset($p)])
                                            ->values()
                                            ->all(),
                                        'variants' => $product->variants->map(fn ($v) => [
                                            'id' => $v->id,
                                            'label' => $v->label,
                                            'price' => $v->price,
                                            'is_default' => (bool) $v->is_default,
                                        ])->values()->all(),
                                    ];
                                @endphp
                                <tr :class="selectedIds.includes({{ $product->id }}) ? 'is-selected' : ''">
                                    <td class="pl-4 pr-2 align-middle">
                                        <input
                                            type="checkbox"
                                            aria-label="Pilih {{ $product->name }}"
                                            :checked="selectedIds.includes({{ $product->id }})"
                                            @change="toggleSelectProduct({{ $product->id }}, $event.target.checked)"
                                            class="w-4 h-4 rounded accent-[#135031] cursor-pointer"
                                        >
                                    </td>
                                    <th scope="row" class="oms-pin max-w-[230px]">
                                        <div class="flex items-center gap-2.5">
                                            <img src="{{ asset($product->image ?? 'images/products/tomat.webp') }}" alt="" class="w-9 h-9 rounded-lg object-cover bg-[#eff1ee] shrink-0">
                                            <div class="min-w-0">
                                                <div class="font-semibold text-[#141816] truncate">{{ $product->name }}</div>
                                                <div class="text-[11px] text-[#58605b] truncate">
                                                    <span class="font-mono">{{ $product->sku }}</span> · {{ $product->variants->count() }} uk · {{ (int) $product->active_stores_count }}/{{ $totalStoresCount }} cbg
                                                </div>
                                            </div>
                                        </div>
                                    </th>
                                    <td class="whitespace-nowrap">
                                        <form action="{{ route('admin.inventory.branch_availability', $product) }}" method="POST" class="inline-flex items-center gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="store_id" value="{{ $selectedStoreId }}">
                                            <input type="hidden" name="is_available" value="{{ $isSoldHere ? 0 : 1 }}">
                                            @if($isSoldHere)
                                                <x-admin.status-dot tone="success" label="Dijual" />
                                                <button type="submit" class="text-[11.5px] font-medium text-[#58605b] hover:text-[#a61d24] underline cursor-pointer">Tarik</button>
                                            @else
                                                <x-admin.status-dot tone="neutral" label="Nonaktif" />
                                                <button type="submit" class="oms-btn-primary h-6 px-2 text-[11px]">+ Jual</button>
                                            @endif
                                        </form>
                                    </td>
                                    <td>
                                        <form id="stock-form-{{ $product->id }}" action="{{ route('admin.inventory.stock', $product) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="store_id" value="{{ $selectedStoreId }}">
                                            <input type="number" name="price" value="{{ $branchPrice }}" min="500" class="oms-input w-21 h-8 px-2 text-[12px] font-semibold tabular-nums {{ $hasCustomPrice ? 'border-[#d97706] bg-[#fef7e6]/50' : '' }}">
                                            <div class="text-[11px] mt-0.5 {{ $hasCustomPrice ? 'text-[#924c0a] font-medium' : 'text-[#6c7570]' }}">
                                                {{ $hasCustomPrice ? 'Harga khusus' : 'Standar pusat' }}
                                            </div>
                                        </form>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <input type="checkbox" form="stock-form-{{ $product->id }}" name="is_flash_sale" value="1" @checked($branchFlash['is_flash_sale']) aria-label="Aktifkan tebus sore" class="w-4 h-4 accent-[#a61d24] cursor-pointer">
                                            <input type="number" form="stock-form-{{ $product->id }}" name="flash_sale_price" value="{{ $branchFlash['flash_sale_price'] }}" placeholder="Promo" class="oms-input w-20 h-8 px-2 text-[12px] tabular-nums">
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-1.5">
                                            <input type="number" form="stock-form-{{ $product->id }}" name="stock" value="{{ $stock }}" min="0" class="oms-input w-16 h-8 px-1.5 text-[12px] font-semibold tabular-nums {{ $isSoldHere && $stock <= 10 ? 'border-[#a61d24]/50 bg-[#fef0f0] text-[#a61d24]' : '' }}">
                                            <select form="stock-form-{{ $product->id }}" name="movement_type" aria-label="Jenis mutasi" class="oms-input h-8 px-1 text-[11px] bg-[#f8f9f7]">
                                                <option value="restock">Restock</option>
                                                <option value="adjustment">Opname</option>
                                            </select>
                                        </div>
                                    </td>
                                    <td class="text-right pr-4 whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="submit" form="stock-form-{{ $product->id }}" class="oms-btn-primary h-8 px-2.5 text-[12px]">Simpan</button>
                                            <button type="button" @click='openEdit(@json($editPayload))' class="oms-btn-secondary h-8 px-2.5 text-[12px]">Edit</button>
                                            @if($canDeleteMaster)
                                                <form action="{{ route('admin.inventory.products.destroy', $product) }}" method="POST" class="inline" onsubmit="return confirm('Hapus produk {{ addslashes($product->name) }} dari SEMUA cabang?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="h-8 px-2 rounded-lg border border-[#a61d24]/25 bg-[#fef0f0] hover:bg-[#fde2e2] text-[#a61d24] text-[12px] font-semibold cursor-pointer" title="Hapus produk">
                                                        <x-lucide-trash-2 class="w-3.5 h-3.5" />
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7">
                                        <x-admin.empty-state icon="lucide-boxes" title="Tidak ada produk ditemukan" description="Coba ubah cabang, kategori, atau reset pencarian Anda." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="px-4 py-3 border-t border-black/8 bg-[#f8f9f7] flex flex-wrap items-center justify-between gap-2 text-[12px] text-[#58605b] tabular-nums">
                    <span>Menampilkan <strong class="text-[#141816]">{{ $products->count() }}</strong> dari <strong class="text-[#141816]">{{ $products->total() }}</strong> produk katalog</span>
                    <div>{{ $products->links() }}</div>
                </div>
            </div>
        @endif

        {{-- Bulk Branch Assignment Modal --}}
        <div x-show="bulkBranchModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/35 backdrop-blur-[1px] p-4">
            <div @click.outside="bulkBranchModal = false" class="bg-white rounded-2xl border border-black/10 max-w-xl w-full p-5 max-h-[90vh] overflow-y-auto shadow-2xl space-y-4 text-[13px]">
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="oms-title text-[16px]">Atur Cabang Massal</h3>
                        <p class="text-[12px] text-[#58605b] mt-0.5">Terapkan ke <strong x-text="selectedIds.length"></strong> produk yang dipilih.</p>
                    </div>
                    <button type="button" @click="bulkBranchModal = false" aria-label="Tutup" class="p-1 text-[#6c7570] hover:text-[#141816] cursor-pointer"><x-lucide-x class="w-4 h-4" /></button>
                </div>

                <form action="{{ route('admin.inventory.products.bulk_branches') }}" method="POST" class="space-y-4">
                    @csrf
                    <template x-for="id in selectedIds" :key="`bulk-br-${id}`">
                        <input type="hidden" name="product_ids[]" :value="id">
                    </template>

                    <div class="grid grid-cols-2 gap-2">
                        <label :class="bulkBranchAction === 'assign' ? 'border-[#135031] bg-[#ebf4ef] text-[#135031]' : 'border-black/10 bg-white text-[#424b46]'" class="flex items-center gap-2 rounded-xl border p-3 font-semibold cursor-pointer">
                            <input type="radio" name="action" value="assign" x-model="bulkBranchAction" class="accent-[#135031]">
                            <span>Masukkan ke Cabang</span>
                        </label>
                        <label :class="bulkBranchAction === 'remove' ? 'border-[#a61d24] bg-[#fef0f0] text-[#a61d24]' : 'border-black/10 bg-white text-[#424b46]'" class="flex items-center gap-2 rounded-xl border p-3 font-semibold cursor-pointer">
                            <input type="radio" name="action" value="remove" x-model="bulkBranchAction" class="accent-[#a61d24]">
                            <span>Tarik dari Cabang</span>
                        </label>
                    </div>

                    <div x-show="bulkBranchAction === 'assign'" class="rounded-xl border border-black/8 bg-[#f8f9f7] p-3">
                        <label class="block text-[12px] font-semibold text-[#141816] mb-1">Stok Awal (untuk cabang baru)</label>
                        <input type="number" name="initial_stock" x-model.number="bulkInitialStock" min="0" max="99999" class="oms-input w-36 h-9 px-3 font-semibold tabular-nums">
                        <p class="text-[11.5px] text-[#58605b] mt-1">Produk yang sudah aktif di cabang tersebut tidak ditimpa stoknya.</p>
                    </div>

                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold text-[#141816]">Pilih Cabang (<span x-text="bulkStoreIds.length"></span> dipilih)</span>
                            <div class="flex items-center gap-2 text-[12px]">
                                <button type="button" @click="selectAllBulkBranches(true)" class="font-semibold text-[#135031] hover:underline cursor-pointer">Pilih Semua</button>
                                <span class="text-black/20">|</span>
                                <button type="button" @click="selectAllBulkBranches(false)" class="font-medium text-[#58605b] hover:underline cursor-pointer">Kosongkan</button>
                            </div>
                        </div>
                        <input type="search" x-model="bulkBranchSearch" placeholder="Cari cabang atau kota…" class="oms-input w-full h-9 px-3">
                        <div class="max-h-56 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-2 pr-1">
                            <template x-for="st in filteredBulkStores" :key="`bulk-st-${st.id}`">
                                <label :class="bulkStoreIds.includes(st.id) ? 'border-[#135031] bg-[#ebf4ef]/60' : 'border-black/10 bg-white'" class="flex items-start gap-2 rounded-xl border p-2.5 cursor-pointer">
                                    <input type="checkbox" name="store_ids[]" :value="st.id" x-model.number="bulkStoreIds" class="mt-0.5 accent-[#135031]">
                                    <div>
                                        <div class="font-semibold text-[#141816]" x-text="st.name"></div>
                                        <div class="text-[11.5px] text-[#58605b]" x-text="st.city"></div>
                                    </div>
                                </label>
                            </template>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-black/8">
                        <button type="button" @click="bulkBranchModal = false" class="oms-btn-secondary h-9 px-3.5 text-[12.5px]">Batal</button>
                        <button
                            type="submit"
                            :disabled="bulkStoreIds.length === 0"
                            :class="bulkBranchAction === 'assign' ? 'oms-btn-primary' : 'bg-[#a61d24] hover:bg-[#8c161c] text-white rounded-[9px] font-semibold cursor-pointer'"
                            class="h-9 px-4 text-[12.5px] disabled:opacity-40"
                            x-text="bulkBranchAction === 'assign' ? 'Masukkan ke Cabang Terpilih' : 'Tarik dari Cabang Terpilih'"
                        ></button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Add Product Modal --}}
        <div x-show="addModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/35 backdrop-blur-[1px] p-4">
            <div @click.outside="addModal = false" class="bg-white rounded-2xl border border-black/10 max-w-3xl w-full p-5 sm:p-6 max-h-[92vh] overflow-y-auto shadow-2xl">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <h3 class="oms-title text-[17px]">Tambah Produk Baru</h3>
                        <p class="text-[12px] text-[#58605b] mt-0.5">Isi detail produk, varian ukuran/harga, dan tentukan cabang beserta stok awalnya.</p>
                    </div>
                    <button type="button" @click="addModal = false" aria-label="Tutup" class="p-1 text-[#6c7570] hover:text-[#141816] cursor-pointer"><x-lucide-x class="w-4 h-4" /></button>
                </div>

                <form action="{{ route('admin.inventory.products.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-[13px]">
                    @csrf
                    <input type="hidden" name="branch_selection_mode" value="explicit">

                    {{-- Block 1: Basic Info --}}
                    <div class="space-y-3 rounded-xl border border-black/10 p-4">
                        <div class="font-semibold text-[#141816]">1. Informasi Produk</div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Nama Produk</label>
                                <input type="text" name="name" required placeholder="Contoh: Tomat Merah Segar" class="oms-input w-full h-9 px-3">
                            </div>
                            <div>
                                <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Kategori</label>
                                <select name="category_id" required class="oms-input w-full h-9 px-3">
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Deskripsi Produk (Opsional)</label>
                            <textarea name="description" rows="2" placeholder="Jelaskan kesegaran, kualitas panen, atau saran penyimpanan…" class="oms-input w-full p-3"></textarea>
                        </div>

                        <div x-data="productPhotoManager(7)" @reset-add-photos.window="reset()" class="space-y-2.5 rounded-xl border border-black/8 bg-[#f8f9f7] p-3">
                            <div class="flex items-center justify-between gap-2 text-[12px]">
                                <span class="font-semibold text-[#141816]">Foto Produk (Foto pertama menjadi Foto Utama)</span>
                                <span class="text-[#58605b] tabular-nums shrink-0" x-text="`${items.length}/${maxFiles}`"></span>
                            </div>
                            <input type="hidden" name="photo_order" :value="photoOrderJson">
                            <input type="file" x-ref="photosInput" name="photos[]" multiple class="hidden">
                            <input type="file" x-ref="pickerInput" multiple accept="image/jpeg,image/png,image/webp" @change="addFiles($event)" class="hidden">

                            <div x-show="items.length > 0" class="grid grid-cols-3 sm:grid-cols-5 gap-2">
                                <template x-for="(item, idx) in items" :key="item.uid">
                                    <div
                                        draggable="true"
                                        @dragstart="onDragStart(idx, $event)"
                                        @dragover.prevent="onDragOver(idx)"
                                        @dragleave="if (dragOverIndex === idx) dragOverIndex = null"
                                        @drop.prevent="onDrop(idx)"
                                        @dragend="onDragEnd()"
                                        :class="[idx === 0 ? 'border-2 border-[#135031]' : 'border border-black/10', dragOverIndex === idx ? 'ring-2 ring-[#1b6b42]' : '', dragIndex === idx ? 'opacity-50' : '']"
                                        class="relative rounded-lg bg-white p-1.5 cursor-grab active:cursor-grabbing select-none"
                                    >
                                        <img :src="item.url" alt="" class="w-full aspect-square object-cover rounded pointer-events-none">
                                        <span class="absolute top-2 left-2 px-1.5 py-0.5 rounded text-[10px] font-semibold leading-none" :class="idx === 0 ? 'bg-[#135031] text-white' : 'bg-black/70 text-white'" x-text="idx === 0 ? 'Utama' : `#${idx + 1}`"></span>
                                        <button type="button" @click.stop="removeAt(idx)" aria-label="Hapus foto" class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-[#a61d24] text-white text-xs font-bold flex items-center justify-center cursor-pointer">&times;</button>
                                        <div class="mt-1 flex items-center justify-between gap-1">
                                            <button type="button" @click="moveItem(idx, idx - 1)" :disabled="idx === 0" class="px-1.5 py-0.5 rounded bg-[#eff1ee] disabled:opacity-30 text-[10px] font-semibold cursor-pointer">&larr;</button>
                                            <button type="button" @click="moveItem(idx, idx + 1)" :disabled="idx === items.length - 1" class="px-1.5 py-0.5 rounded bg-[#eff1ee] disabled:opacity-30 text-[10px] font-semibold cursor-pointer">&rarr;</button>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <button type="button" @click="$refs.pickerInput.click()" :disabled="items.length >= maxFiles" class="w-full h-9 rounded-lg border border-dashed border-[#135031]/50 bg-white hover:bg-[#ebf4ef] disabled:opacity-40 text-[#135031] text-[12.5px] font-semibold cursor-pointer">
                                + Pilih Foto Produk
                            </button>
                        </div>
                    </div>

                    {{-- Block 2: Variants --}}
                    <div class="space-y-3 rounded-xl border border-black/10 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="font-semibold text-[#141816]">2. Pilihan Ukuran &amp; Harga</div>
                                <p class="text-[12px] text-[#58605b]">Tambahkan satu atau beberapa kemasan sekaligus dan pilih ukuran utama.</p>
                            </div>
                            <button type="button" @click="addVariantRow()" class="oms-btn-secondary h-8 px-3 text-[12px]">+ Tambah Ukuran</button>
                        </div>

                        <div class="space-y-2">
                            <template x-for="(variant, idx) in addVariants" :key="variant.uid">
                                <div class="grid grid-cols-12 gap-2 items-end rounded-xl border border-black/8 bg-[#f8f9f7] p-2.5">
                                    <div class="col-span-3 sm:col-span-2">
                                        <label class="block text-[11px] font-semibold text-[#58605b] mb-1">Jumlah</label>
                                        <input type="number" :name="`variants[${idx}][unit_value]`" x-model="variant.unit_value" step="0.01" min="0.01" required class="oms-input w-full h-8 px-2 text-[12.5px] tabular-nums">
                                    </div>
                                    <div class="col-span-4 sm:col-span-2">
                                        <label class="block text-[11px] font-semibold text-[#58605b] mb-1">Satuan</label>
                                        <select :name="`variants[${idx}][unit_type]`" x-model="variant.unit_type" required class="oms-input w-full h-8 px-2 text-[12.5px]">
                                            @foreach($unitTypes as $ut)
                                                <option value="{{ $ut }}">{{ $ut }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-span-5 sm:col-span-3">
                                        <label class="block text-[11px] font-semibold text-[#58605b] mb-1">Harga Eceran (Rp)</label>
                                        <input type="number" :name="`variants[${idx}][price]`" x-model="variant.price" min="500" required placeholder="15000" class="oms-input w-full h-8 px-2.5 text-[12.5px] font-semibold tabular-nums">
                                    </div>
                                    <div class="col-span-7 sm:col-span-3">
                                        <label class="block text-[11px] font-semibold text-[#58605b] mb-1">Label (Opsional)</label>
                                        <input type="text" :name="`variants[${idx}][label]`" x-model="variant.label" :placeholder="`Otomatis: ${formatAutoLabel(variant.unit_value, variant.unit_type)}`" class="oms-input w-full h-8 px-2.5 text-[12.5px]">
                                    </div>
                                    <div class="col-span-5 sm:col-span-2 flex items-center justify-between gap-1 pb-1 text-[12px]">
                                        <label class="inline-flex items-center gap-1 font-semibold text-[#135031] cursor-pointer">
                                            <input type="radio" name="default_variant_index" :value="idx" x-model.number="defaultVariantIndex" class="accent-[#135031]">
                                            <span>Utama</span>
                                        </label>
                                        <button type="button" x-show="addVariants.length > 1" @click="removeVariantRow(idx)" class="text-[#a61d24] hover:underline font-semibold cursor-pointer">Hapus</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Block 3: Branches & Stock --}}
                    <div class="space-y-3 rounded-xl border border-black/10 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="font-semibold text-[#141816]">
                                    3. Cabang Penjualan &amp; Stok Awal
                                    <span class="ml-1.5 px-2 py-0.5 rounded-md bg-[#ebf4ef] text-[#135031] text-[11px]" x-text="`${enabledAddBranchCount} cabang`"></span>
                                </div>
                                <p class="text-[12px] text-[#58605b]">Hanya cabang terpilih yang menampilkan produk ini di katalog.</p>
                            </div>
                            <div class="flex items-center gap-2 text-[12px]">
                                <button type="button" @click="selectAllAddBranches(true)" class="font-semibold text-[#135031] hover:underline cursor-pointer">Pilih Semua</button>
                                <span class="text-black/20">|</span>
                                <button type="button" @click="selectAllAddBranches(false)" class="font-medium text-[#58605b] hover:underline cursor-pointer">Kosongkan</button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <input type="search" x-model="branchSearch" placeholder="Cari cabang atau kota…" class="oms-input flex-1 min-w-[180px] h-9 px-3 text-[12.5px]">
                            <div class="inline-flex items-center gap-1.5 rounded-xl border border-black/8 bg-[#f8f9f7] px-2.5 py-1 text-[12px]">
                                <span class="text-[#58605b]">Samakan stok:</span>
                                <input type="number" x-model.number="quickBranchStock" min="0" class="oms-input w-16 h-7 px-2 font-semibold tabular-nums">
                                <button type="button" @click="applyQuickStockToEnabled()" class="oms-btn-secondary h-7 px-2.5 text-[11.5px]">Terapkan</button>
                            </div>
                        </div>

                        <div class="max-h-56 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-2 pr-1">
                            <template x-for="st in filteredAddStores" :key="`add-st-${st.id}`">
                                <div :class="addBranches[st.id].enabled ? 'border-[#135031] bg-[#ebf4ef]/55' : 'border-black/10 bg-white'" class="flex items-center justify-between gap-2 rounded-xl border p-2.5">
                                    <label class="flex items-start gap-2 cursor-pointer flex-1 min-w-0">
                                        <input type="checkbox" :name="`branch_stocks[${st.id}][enabled]`" value="1" x-model="addBranches[st.id].enabled" class="mt-0.5 accent-[#135031]">
                                        <div class="min-w-0">
                                            <div class="font-semibold text-[#141816] truncate" x-text="st.name"></div>
                                            <div class="text-[11px] text-[#58605b] truncate" x-text="st.city"></div>
                                        </div>
                                    </label>
                                    <div class="flex items-center gap-1 shrink-0" x-show="addBranches[st.id].enabled">
                                        <span class="text-[11px] text-[#58605b]">Stok</span>
                                        <input type="number" :name="`branch_stocks[${st.id}][stock]`" x-model.number="addBranches[st.id].stock" min="0" max="99999" class="oms-input w-16 h-7 px-2 font-semibold tabular-nums text-right">
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Block 4: Advanced --}}
                    <div class="rounded-xl border border-black/10 overflow-hidden">
                        <button type="button" @click="showAddAdvanced = !showAddAdvanced" class="w-full flex items-center justify-between px-4 py-2.5 bg-[#f8f9f7] hover:bg-[#eff1ee] text-left font-semibold text-[#2d3530] text-[12.5px] cursor-pointer">
                            <span>4. Pengaturan Tambahan (Harga Grosir B2B, Asal Kebun, Merek)</span>
                            <span class="text-[11.5px] text-[#58605b]" x-text="showAddAdvanced ? 'Sembunyikan' : 'Tampilkan'"></span>
                        </button>
                        <div x-show="showAddAdvanced" class="p-4 space-y-3 border-t border-black/8">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[12px] font-semibold mb-1">Minimal Beli Grosir</label>
                                    <input type="number" name="b2b_min_qty" value="5" min="1" class="oms-input w-full h-9 px-3 tabular-nums">
                                </div>
                                <div>
                                    <label class="block text-[12px] font-semibold mb-1">Harga Grosir (Opsional)</label>
                                    <input type="number" name="b2b_price" min="500" placeholder="Diskon otomatis" class="oms-input w-full h-9 px-3 tabular-nums">
                                </div>
                                <div>
                                    <label class="block text-[12px] font-semibold mb-1">Asal Kebun / Produsen</label>
                                    <input type="text" name="origin" placeholder="Contoh: Kebun Pelaihari" class="oms-input w-full h-9 px-3">
                                </div>
                            </div>
                            <label class="inline-flex items-center gap-2 font-medium text-[#2d3530] cursor-pointer">
                                <input type="checkbox" name="is_private_label" value="1" class="accent-[#135031]">
                                <span>Produk Merek TaniKita</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="addModal = false" class="oms-btn-secondary h-9 px-4 text-[12.5px]">Batal</button>
                        <button type="submit" :disabled="enabledAddBranchCount === 0" class="oms-btn-primary h-9 px-5 text-[12.5px] disabled:opacity-40">Simpan Produk</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Edit Product & Variants Modal --}}
        <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/35 backdrop-blur-[1px] p-4">
            <div @click.outside="editModal = false" class="bg-white rounded-2xl border border-black/10 max-w-3xl w-full p-5 sm:p-6 max-h-[92vh] overflow-y-auto shadow-2xl space-y-5">
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="oms-title text-[17px]">Edit Produk &amp; Pilihan Ukuran</h3>
                        <p class="text-[12px] text-[#58605b] mt-0.5">Perubahan di sini memperbarui data master produk dan harga standar pusat.</p>
                    </div>
                    <button type="button" @click="editModal = false" aria-label="Tutup" class="p-1 text-[#6c7570] hover:text-[#141816] cursor-pointer"><x-lucide-x class="w-4 h-4" /></button>
                </div>

                <form :action="`/admin/inventory/products/${editing.id}`" method="POST" enctype="multipart/form-data" class="space-y-4 text-[13px]">
                    @csrf
                    @method('PATCH')
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-[12px] font-semibold mb-1">Nama Produk</label>
                            <input type="text" name="name" x-model="editing.name" required class="oms-input w-full h-9 px-3">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold mb-1">Kategori</label>
                            <select name="category_id" x-model="editing.category_id" class="oms-input w-full h-9 px-3">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[12px] font-semibold mb-1">Ukuran Utama</label>
                            <template x-if="editing.variants && editing.variants.length > 0">
                                <select
                                    name="default_variant_id"
                                    x-model="editing.default_variant_id"
                                    @change="const v = editing.variants.find(item => String(item.id) === String(editing.default_variant_id)); if (v) { editing.unit = v.label; editing.price = v.price; }"
                                    class="oms-input w-full h-9 px-3"
                                >
                                    <template x-for="v in editing.variants" :key="v.id">
                                        <option :value="v.id" :selected="String(v.id) === String(editing.default_variant_id)" x-text="`${v.label} — Rp ${new Intl.NumberFormat('id-ID').format(v.price)}`"></option>
                                    </template>
                                </select>
                            </template>
                            <template x-if="!editing.variants || editing.variants.length === 0">
                                <input type="text" name="unit" x-model="editing.unit" readonly class="oms-input w-full h-9 px-3 bg-[#f8f9f7] text-[#58605b]">
                            </template>
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold mb-1">Harga Standar Pusat (Rp)</label>
                            <input type="number" name="price" x-model="editing.price" required min="500" class="oms-input w-full h-9 px-3 font-semibold tabular-nums">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[12px] font-semibold mb-1">Deskripsi Produk</label>
                        <textarea name="description" x-model="editing.description" rows="2" class="oms-input w-full p-3"></textarea>
                    </div>

                    <div x-data="productPhotoManager(7)" @load-edit-photos.window="loadExisting($event.detail)" class="space-y-2.5 rounded-xl border border-black/8 bg-[#f8f9f7] p-3">
                        <div class="flex items-center justify-between gap-2 text-[12px]">
                            <span class="font-semibold text-[#141816]">Foto Produk (Geser untuk urutkan)</span>
                            <span class="text-[#58605b] tabular-nums shrink-0" x-text="`${items.length}/${maxFiles}`"></span>
                        </div>
                        <input type="hidden" name="photo_order" :value="photoOrderJson">
                        <input type="file" x-ref="photosInput" name="photos[]" multiple class="hidden">
                        <input type="file" x-ref="pickerInput" multiple accept="image/jpeg,image/png,image/webp" @change="addFiles($event)" class="hidden">

                        <div x-show="items.length > 0" class="grid grid-cols-3 sm:grid-cols-5 gap-2">
                            <template x-for="(item, idx) in items" :key="item.uid">
                                <div
                                    draggable="true"
                                    @dragstart="onDragStart(idx, $event)"
                                    @dragover.prevent="onDragOver(idx)"
                                    @dragleave="if (dragOverIndex === idx) dragOverIndex = null"
                                    @drop.prevent="onDrop(idx)"
                                    @dragend="onDragEnd()"
                                    :class="[idx === 0 ? 'border-2 border-[#135031]' : 'border border-black/10', dragOverIndex === idx ? 'ring-2 ring-[#1b6b42]' : '', dragIndex === idx ? 'opacity-50' : '']"
                                    class="relative rounded-lg bg-white p-1.5 cursor-grab active:cursor-grabbing select-none"
                                >
                                    <img :src="item.url" alt="" class="w-full aspect-square object-cover rounded pointer-events-none">
                                    <span class="absolute top-2 left-2 px-1.5 py-0.5 rounded text-[10px] font-semibold leading-none" :class="idx === 0 ? 'bg-[#135031] text-white' : 'bg-black/70 text-white'" x-text="idx === 0 ? 'Utama' : `#${idx + 1}`"></span>
                                    <button type="button" @click.stop="removeAt(idx)" aria-label="Hapus foto" class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-[#a61d24] text-white text-xs font-bold flex items-center justify-center cursor-pointer">&times;</button>
                                    <div class="mt-1 flex items-center justify-between gap-1">
                                        <button type="button" @click="moveItem(idx, idx - 1)" :disabled="idx === 0" class="px-1.5 py-0.5 rounded bg-[#eff1ee] disabled:opacity-30 text-[10px] font-semibold cursor-pointer">&larr;</button>
                                        <button type="button" @click="moveItem(idx, idx + 1)" :disabled="idx === items.length - 1" class="px-1.5 py-0.5 rounded bg-[#eff1ee] disabled:opacity-30 text-[10px] font-semibold cursor-pointer">&rarr;</button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <button type="button" @click="$refs.pickerInput.click()" :disabled="items.length >= maxFiles" class="w-full h-9 rounded-lg border border-dashed border-[#135031]/50 bg-white hover:bg-[#ebf4ef] disabled:opacity-40 text-[#135031] text-[12.5px] font-semibold cursor-pointer">
                            + Tambah Foto Baru
                        </button>
                    </div>

                    <div class="rounded-xl border border-black/10 overflow-hidden">
                        <button type="button" @click="showEditAdvanced = !showEditAdvanced" class="w-full flex items-center justify-between px-3.5 py-2.5 bg-[#f8f9f7] hover:bg-[#eff1ee] text-left font-semibold text-[#2d3530] text-[12.5px] cursor-pointer">
                            <span>Pengaturan Tambahan (Harga Grosir, Asal Kebun)</span>
                            <span class="text-[11.5px] text-[#58605b]" x-text="showEditAdvanced ? 'Sembunyikan' : 'Tampilkan'"></span>
                        </button>
                        <div x-show="showEditAdvanced" class="p-3.5 grid grid-cols-1 sm:grid-cols-3 gap-3 border-t border-black/8">
                            <div>
                                <label class="block text-[12px] font-semibold mb-1">Minimal Beli Grosir</label>
                                <input type="number" name="b2b_min_qty" x-model="editing.b2b_min_qty" min="1" class="oms-input w-full h-9 px-3 tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[12px] font-semibold mb-1">Harga Grosir</label>
                                <input type="number" name="b2b_price" x-model="editing.b2b_price" min="500" placeholder="Diskon otomatis" class="oms-input w-full h-9 px-3 tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[12px] font-semibold mb-1">Asal Kebun</label>
                                <input type="text" name="origin" x-model="editing.origin" class="oms-input w-full h-9 px-3">
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-4 text-[12.5px]">
                        <label class="inline-flex items-center gap-2 font-medium cursor-pointer"><input type="checkbox" name="is_active" value="1" x-model="editing.is_active" class="accent-[#135031]"> Tampilkan di Katalog</label>
                        <label class="inline-flex items-center gap-2 font-medium cursor-pointer"><input type="checkbox" name="is_private_label" value="1" x-model="editing.is_private_label" class="accent-[#135031]"> Produk Merek TaniKita</label>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <button type="submit" class="oms-btn-primary flex-1 h-9 text-[12.5px]">Simpan Perubahan</button>
                        @if($canDeleteMaster)
                            <button type="submit" form="edit-delete-product-form" class="h-9 px-4 rounded-[9px] border border-[#a61d24]/25 bg-[#fef0f0] hover:bg-[#fde2e2] text-[#a61d24] text-[12.5px] font-semibold cursor-pointer">Hapus Produk</button>
                        @endif
                    </div>
                </form>

                @if($canDeleteMaster)
                    <form id="edit-delete-product-form" :action="`/admin/inventory/products/${editing.id}`" method="POST" class="hidden" onsubmit="return confirm('Hapus produk ini dari SEMUA cabang beserta semua pilihannya?');">
                        @csrf
                        @method('DELETE')
                    </form>
                @endif

                {{-- Variant Manager --}}
                <div class="pt-4 border-t border-black/8 space-y-3 text-[12.5px]">
                    <div>
                        <div class="font-semibold text-[#141816]">Daftar Pilihan Ukuran</div>
                        <p class="text-[12px] text-[#58605b]">Tambah atau hapus ukuran kemasan yang tersedia untuk produk ini.</p>
                    </div>
                    <div class="space-y-1.5">
                        <template x-for="v in editing.variants" :key="v.id">
                            <div class="flex items-center justify-between px-3 py-2 rounded-lg bg-[#f8f9f7] border border-black/8">
                                <div class="tabular-nums">
                                    <span class="font-semibold text-[#141816]" x-text="v.label"></span>
                                    <span class="text-[#58605b] ml-1.5" x-text="`Rp ${new Intl.NumberFormat('id-ID').format(v.price)}`"></span>
                                    <span x-show="v.is_default" class="ml-1.5 px-1.5 py-0.5 rounded bg-[#ebf4ef] text-[#135031] text-[10.5px] font-semibold">Utama</span>
                                </div>
                                <form :action="`/admin/inventory/variants/${v.id}`" method="POST" onsubmit="return confirm('Hapus ukuran ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[#a61d24] font-semibold hover:underline cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </template>
                    </div>

                    <form :action="`/admin/inventory/products/${editing.id}/variants`" method="POST" x-data="{ newVal: 1, newType: 'kg' }" class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-1">
                        @csrf
                        <input type="number" step="0.01" min="0.01" name="unit_value" x-model="newVal" required placeholder="Jumlah" class="oms-input h-8 px-2.5">
                        <select name="unit_type" x-model="newType" class="oms-input h-8 px-2">
                            @foreach($unitTypes as $ut)
                                <option value="{{ $ut }}">{{ $ut }}</option>
                            @endforeach
                        </select>
                        <input type="number" name="price" required min="500" placeholder="Harga (Rp)" class="oms-input h-8 px-2.5 tabular-nums">
                        <input type="text" name="label" :placeholder="`Otomatis: ${formatAutoLabel(newVal, newType)}`" class="oms-input h-8 px-2.5">
                        <button type="submit" class="oms-btn-secondary col-span-2 sm:col-span-4 h-8 text-[12px]">+ Tambah Ukuran Baru</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
