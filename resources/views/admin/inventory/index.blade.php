@extends('layouts.admin')

@section('title', 'Produk & Stok Cabang — TaniKita OMS')
@section('page_title', 'Produk & Stok Cabang')
@section('page_subtitle', 'Kelola katalog produk, pilihan ukuran/varian, harga & stok per cabang, serta riwayat keluar-masuk stok.')

@section('admin_content')
    @php
        $unitTypes = \App\Models\ProductVariant::UNIT_TYPES;
        $selectedStore = $stores->firstWhere('id', $selectedStoreId);
        $totalStoresCount = $stores->count();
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
                        if (this.items.length >= this.maxFiles) {
                            break;
                        }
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
                    if (from < 0 || to < 0 || from >= this.items.length || to >= this.items.length || from === to) {
                        return;
                    }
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
                    if (!this.$refs.photosInput) {
                        return;
                    }
                    const dt = new DataTransfer();
                    for (const item of this.items) {
                        if (item.kind === 'new') {
                            dt.items.add(item.file);
                        }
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
                        if (item.kind === 'new' && item.url) {
                            URL.revokeObjectURL(item.url);
                        }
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
                gram: 'gr',
                kg: 'kg',
                ml: 'ml',
                liter: 'L',
                ikat: 'ikat',
                butir: 'butir',
                buah: 'buah',
                sisir: 'sisir',
                papan: 'papan',
                pcs: 'pcs',
                box: 'box',
                pouch: 'pouch',
                botol: 'botol',
                tray: 'tray',
                pack: 'pack',
            };

            const makeBranchState = (stores, defaultStoreId) => {
                const map = {};
                for (const st of stores) {
                    map[st.id] = {
                        enabled: st.id === defaultStoreId,
                        stock: 20,
                    };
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

                // Add modal dynamic variants
                variantUid: 1,
                addVariants: [
                    { uid: 1, unit_value: 1, unit_type: 'kg', price: '', label: '' },
                ],
                defaultVariantIndex: 0,

                // Add modal branch selection & per-branch stock
                branchSearch: '',
                quickBranchStock: 20,
                addBranches: makeBranchState(config.stores || [], config.selectedStoreId || 0),

                // Bulk branch modal
                bulkBranchAction: 'assign',
                bulkBranchSearch: '',
                bulkInitialStock: 20,
                bulkStoreIds: [config.selectedStoreId || 0].filter(Boolean),

                // Edit modal state
                editing: {
                    id: null,
                    category_id: '',
                    name: '',
                    unit: '',
                    default_variant_id: '',
                    price: 0,
                    b2b_min_qty: 5,
                    b2b_price: '',
                    origin: '',
                    short_description: '',
                    description: '',
                    is_private_label: false,
                    is_active: true,
                    photos: [],
                    variants: [],
                },

                formatAutoLabel(val, type) {
                    const num = parseFloat(val);
                    if (Number.isNaN(num) || num <= 0) {
                        return '';
                    }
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
                    this.addVariants.push({
                        uid: this.variantUid,
                        unit_value: 500,
                        unit_type: 'gram',
                        price: '',
                        label: '',
                    });
                },

                removeVariantRow(idx) {
                    if (this.addVariants.length <= 1) {
                        return;
                    }
                    this.addVariants.splice(idx, 1);
                    if (this.defaultVariantIndex >= this.addVariants.length) {
                        this.defaultVariantIndex = 0;
                    }
                },

                get filteredAddStores() {
                    const q = this.branchSearch.trim().toLowerCase();
                    if (!q) {
                        return this.stores;
                    }
                    return this.stores.filter((st) => st.name.toLowerCase().includes(q) || st.city.toLowerCase().includes(q));
                },

                get enabledAddBranchCount() {
                    return Object.values(this.addBranches).filter((b) => b.enabled).length;
                },

                selectAllAddBranches(flag) {
                    for (const st of this.stores) {
                        this.addBranches[st.id].enabled = flag;
                    }
                },

                applyQuickStockToEnabled() {
                    const val = Math.max(0, parseInt(this.quickBranchStock, 10) || 0);
                    for (const st of this.stores) {
                        if (this.addBranches[st.id].enabled) {
                            this.addBranches[st.id].stock = val;
                        }
                    }
                },

                get allPageSelected() {
                    return this.pageProductIds.length > 0 && this.pageProductIds.every((id) => this.selectedIds.includes(id));
                },

                toggleSelectAllPage(checked) {
                    if (checked) {
                        this.selectedIds = [...this.pageProductIds];
                    } else {
                        this.selectedIds = [];
                    }
                },

                toggleSelectProduct(id, checked) {
                    if (checked) {
                        if (!this.selectedIds.includes(id)) {
                            this.selectedIds.push(id);
                        }
                    } else {
                        this.selectedIds = this.selectedIds.filter((item) => item !== id);
                    }
                },

                get filteredBulkStores() {
                    const q = this.bulkBranchSearch.trim().toLowerCase();
                    if (!q) {
                        return this.stores;
                    }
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
        class="space-y-5"
    >
        {{-- Top Sub-Navigation & Actions --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex rounded-xl bg-white border border-slate-200 p-1 text-xs font-bold">
                <a href="{{ route('admin.inventory.index', ['store_id' => $selectedStoreId, 'view' => 'products']) }}" class="px-3.5 py-1.5 rounded-lg {{ $viewTab === 'products' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    Daftar Produk
                </a>
                <a href="{{ route('admin.inventory.index', ['store_id' => $selectedStoreId, 'view' => 'movements']) }}" class="px-3.5 py-1.5 rounded-lg {{ $viewTab === 'movements' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    Riwayat Stok
                </a>
            </div>

            <button type="button" @click="openAddModal()" class="px-4 h-9 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold cursor-pointer">
                + Tambah Produk Baru
            </button>
        </div>

        {{-- Filter Bar --}}
        <form action="{{ route('admin.inventory.index') }}" method="GET" class="bg-white rounded-2xl border border-slate-200 p-4 grid grid-cols-2 md:grid-cols-7 gap-2.5 text-xs">
            <input type="hidden" name="view" value="{{ $viewTab }}">
            <select name="store_id" onchange="this.form.submit()" class="rounded-lg border border-emerald-400 bg-emerald-50/60 px-2.5 py-2 font-bold text-emerald-950">
                @foreach($stores as $st)
                    <option value="{{ $st->id }}" @selected($selectedStoreId === $st->id)>Cabang: {{ $st->name }}</option>
                @endforeach
            </select>
            <select name="branch_status" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-2.5 py-2 font-semibold">
                <option value="all" @selected($branchStatus === 'all')>Semua Status Cabang</option>
                <option value="listed" @selected($branchStatus === 'listed')>Dijual di Cabang Ini</option>
                <option value="unlisted" @selected($branchStatus === 'unlisted')>Belum Dijual di Cabang Ini</option>
            </select>
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama / kode produk..." class="col-span-2 rounded-lg border border-slate-300 px-3 py-2">
            <select name="category_id" class="rounded-lg border border-slate-300 px-2.5 py-2 font-semibold">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
            <select name="stock_filter" class="rounded-lg border border-slate-300 px-2.5 py-2 font-semibold">
                <option value="all" @selected($stockFilter === 'all')>Semua Stok</option>
                <option value="low" @selected($stockFilter === 'low')>Stok Menipis (1–10)</option>
                <option value="out" @selected($stockFilter === 'out')>Stok Habis (0)</option>
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 hover:bg-black text-white font-bold px-3 py-2 cursor-pointer">Terapkan</button>
        </form>

        @if($viewTab === 'movements')
            {{-- Stock Movement History Table --}}
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase text-slate-500">
                            <tr>
                                <th class="py-3 px-4">Waktu</th>
                                <th class="py-3 px-3">Produk &amp; Cabang</th>
                                <th class="py-3 px-3">Jenis Aktivitas</th>
                                <th class="py-3 px-3 text-right">Perubahan</th>
                                <th class="py-3 px-3 text-right">Stok Sebelum &rarr; Sesudah</th>
                                <th class="py-3 px-4">Catatan &amp; Petugas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($movements as $mov)
                                <tr>
                                    <td class="py-3 px-4 whitespace-nowrap text-slate-500">{{ $mov->created_at->format('d M Y, H:i') }}</td>
                                    <td class="py-3 px-3">
                                        <div class="font-bold text-slate-900">{{ $mov->product?->name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $mov->store?->name }}</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-800">{{ $mov->typeLabel() }}</span>
                                    </td>
                                    <td class="py-3 px-3 text-right font-extrabold tabular-nums {{ $mov->quantity_change > 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                        {{ $mov->quantity_change > 0 ? '+'.$mov->quantity_change : $mov->quantity_change }}
                                    </td>
                                    <td class="py-3 px-3 text-right tabular-nums text-slate-700">
                                        <span class="inline-flex items-center justify-end gap-1">
                                            <span>{{ $mov->stock_before }}</span>
                                            <x-lucide-arrow-right class="w-3 h-3 text-slate-400" />
                                            <strong>{{ $mov->stock_after }}</strong>
                                        </span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-semibold text-slate-800">{{ $mov->reference ?: '-' }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $mov->notes }} @if($mov->actor) · oleh {{ $mov->actor->name }} @endif</div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-10 text-center text-slate-500">Belum ada riwayat perubahan stok.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-slate-200">{{ $movements->links() }}</div>
            </div>
        @else
            {{-- Info Banner about Branch Context --}}
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-2.5 text-xs text-emerald-950">
                <div>
                    Menampilkan pengaturan harga &amp; stok khusus untuk cabang <strong>{{ $selectedStore?->name ?? '-' }}</strong>. Perubahan harga di tabel ini hanya berlaku untuk cabang ini.
                </div>
                <div class="text-[11px] text-emerald-800 font-semibold">
                    Centang produk untuk hapus massal atau atur cabang sekaligus.
                </div>
            </div>

            {{-- Bulk Action Toolbar --}}
            <div
                x-show="selectedIds.length > 0"
                x-cloak
                class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-900 bg-slate-900 text-white px-4 py-3 text-xs shadow-sm"
            >
                <div class="flex items-center gap-3">
                    <span class="font-extrabold"><span x-text="selectedIds.length"></span> produk dipilih</span>
                    <button type="button" @click="selectedIds = []" class="text-slate-300 hover:text-white underline cursor-pointer">
                        Batal Pilih
                    </button>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="bulkBranchModal = true"
                        class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold cursor-pointer"
                    >
                        Atur Cabang Massal
                    </button>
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
                        <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-500 text-white font-bold cursor-pointer">
                            Hapus Terpilih
                        </button>
                    </form>
                </div>
            </div>

            {{-- Products & Branch Stock Table --}}
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase text-slate-500">
                            <tr>
                                <th class="py-3 pl-4 pr-2 w-9">
                                    <input
                                        type="checkbox"
                                        aria-label="Pilih semua produk di halaman ini"
                                        :checked="allPageSelected"
                                        @change="toggleSelectAllPage($event.target.checked)"
                                        class="w-4 h-4 rounded accent-emerald-700 cursor-pointer"
                                    >
                                </th>
                                <th class="py-3 px-3">Produk &amp; Ukuran</th>
                                <th class="py-3 px-3">Status di Cabang Ini</th>
                                <th class="py-3 px-3">Harga Cabang</th>
                                <th class="py-3 px-3">Promo Tebus Sore</th>
                                <th class="py-3 px-3">Stok Cabang</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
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
                                <tr class="hover:bg-slate-50/60" :class="selectedIds.includes({{ $product->id }}) ? 'bg-emerald-50/40' : ''">
                                    <td class="py-3 pl-4 pr-2 align-middle">
                                        <input
                                            type="checkbox"
                                            aria-label="Pilih {{ $product->name }}"
                                            :checked="selectedIds.includes({{ $product->id }})"
                                            @change="toggleSelectProduct({{ $product->id }}, $event.target.checked)"
                                            class="w-4 h-4 rounded accent-emerald-700 cursor-pointer"
                                        >
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="flex items-center gap-3">
                                            <img src="{{ asset($product->image ?? 'images/products/tomat.webp') }}" alt="" class="w-10 h-10 rounded-lg object-cover bg-slate-100 shrink-0">
                                            <div>
                                                <div class="font-bold text-slate-900">{{ $product->name }}</div>
                                                <div class="text-[11px] text-slate-500">
                                                    {{ $product->sku }} · {{ $product->category?->name }} · {{ $product->variants->count() }} ukuran
                                                    · <span class="font-semibold text-slate-700">Dijual di {{ (int) $product->active_stores_count }}/{{ $totalStoresCount }} cabang</span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <form action="{{ route('admin.inventory.branch_availability', $product) }}" method="POST" class="inline-flex items-center gap-1.5">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="store_id" value="{{ $selectedStoreId }}">
                                            <input type="hidden" name="is_available" value="{{ $isSoldHere ? 0 : 1 }}">
                                            @if($isSoldHere)
                                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">Dijual</span>
                                                <button type="submit" class="text-[11px] font-bold text-slate-500 hover:text-rose-700 underline cursor-pointer">
                                                    Tarik
                                                </button>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold">Tidak Dijual</span>
                                                <button type="submit" class="px-2 py-0.5 rounded-md bg-emerald-700 hover:bg-emerald-800 text-white text-[10px] font-bold cursor-pointer">
                                                    + Jual
                                                </button>
                                            @endif
                                        </form>
                                    </td>
                                    <td class="py-3 px-3">
                                        <form id="stock-form-{{ $product->id }}" action="{{ route('admin.inventory.stock', $product) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="store_id" value="{{ $selectedStoreId }}">
                                            <input type="number" name="price" value="{{ $branchPrice }}" min="500" class="w-24 rounded-lg border {{ $hasCustomPrice ? 'border-amber-400 bg-amber-50/50' : 'border-slate-300' }} px-2 py-1.5 font-bold tabular-nums">
                                            <div class="text-[10px] mt-0.5 {{ $hasCustomPrice ? 'text-amber-700 font-bold' : 'text-slate-400' }}">
                                                {{ $hasCustomPrice ? 'Harga khusus cabang' : 'Ikut harga standar' }}
                                            </div>
                                        </form>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="flex items-center gap-2">
                                            <input type="checkbox" form="stock-form-{{ $product->id }}" name="is_flash_sale" value="1" @checked($branchFlash['is_flash_sale']) class="accent-rose-600">
                                            <input type="number" form="stock-form-{{ $product->id }}" name="flash_sale_price" value="{{ $branchFlash['flash_sale_price'] }}" placeholder="Harga promo" class="w-24 rounded-lg border border-slate-300 px-2 py-1.5 tabular-nums">
                                        </div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="flex items-center gap-1.5">
                                            <input type="number" form="stock-form-{{ $product->id }}" name="stock" value="{{ $stock }}" min="0" class="w-20 rounded-lg border {{ $isSoldHere && $stock <= 10 ? 'border-rose-400 bg-rose-50 text-rose-900' : 'border-slate-300' }} px-2 py-1.5 font-extrabold tabular-nums">
                                            <select form="stock-form-{{ $product->id }}" name="movement_type" class="rounded-lg border border-slate-200 bg-slate-50 px-1.5 py-1.5 text-[10px] font-semibold">
                                                <option value="restock">Tambah Stok</option>
                                                <option value="adjustment">Penyesuaian</option>
                                            </select>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap space-x-1.5">
                                        <button type="submit" form="stock-form-{{ $product->id }}" class="px-2.5 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-bold cursor-pointer">
                                            Simpan
                                        </button>
                                        <button type="button" @click='openEdit(@json($editPayload))' class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-bold text-slate-700 cursor-pointer">
                                            Edit / Varian
                                        </button>
                                        <form action="{{ route('admin.inventory.products.destroy', $product) }}" method="POST" class="inline" onsubmit="return confirm('Hapus produk {{ addslashes($product->name) }} dari SEMUA cabang?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 font-bold text-rose-700 cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-10 text-center text-slate-500">
                                        Tidak ada produk yang cocok dengan filter saat ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-slate-200">{{ $products->links() }}</div>
            </div>
        @endif

        {{-- Bulk Branch Assignment Modal --}}
        <div x-show="bulkBranchModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.outside="bulkBranchModal = false" class="bg-white rounded-2xl max-w-xl w-full p-6 max-h-[90vh] overflow-y-auto shadow-xl space-y-4 text-xs">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Atur Cabang Massal</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Terapkan ke <strong x-text="selectedIds.length"></strong> produk yang dipilih.</p>
                    </div>
                    <button type="button" @click="bulkBranchModal = false" class="text-slate-400 hover:text-slate-700 text-xl cursor-pointer">&times;</button>
                </div>

                <form action="{{ route('admin.inventory.products.bulk_branches') }}" method="POST" class="space-y-4">
                    @csrf
                    <template x-for="id in selectedIds" :key="`bulk-br-${id}`">
                        <input type="hidden" name="product_ids[]" :value="id">
                    </template>

                    <div class="grid grid-cols-2 gap-2">
                        <label
                            :class="bulkBranchAction === 'assign' ? 'border-emerald-600 bg-emerald-50 text-emerald-950' : 'border-slate-200 bg-white text-slate-700'"
                            class="flex items-center gap-2 rounded-xl border p-3 font-bold cursor-pointer"
                        >
                            <input type="radio" name="action" value="assign" x-model="bulkBranchAction" class="accent-emerald-700">
                            <span>Masukkan ke Cabang</span>
                        </label>
                        <label
                            :class="bulkBranchAction === 'remove' ? 'border-rose-600 bg-rose-50 text-rose-950' : 'border-slate-200 bg-white text-slate-700'"
                            class="flex items-center gap-2 rounded-xl border p-3 font-bold cursor-pointer"
                        >
                            <input type="radio" name="action" value="remove" x-model="bulkBranchAction" class="accent-rose-600">
                            <span>Tarik dari Cabang</span>
                        </label>
                    </div>

                    <div x-show="bulkBranchAction === 'assign'" class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <label class="block font-bold text-slate-800 mb-1">Stok Awal (untuk produk yang belum ada di cabang)</label>
                        <input type="number" name="initial_stock" x-model.number="bulkInitialStock" min="0" max="99999" class="w-36 rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-bold tabular-nums">
                        <p class="text-[11px] text-slate-500 mt-1">Produk yang sudah aktif di cabang tersebut tidak akan ditimpa stoknya.</p>
                    </div>

                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold text-slate-900">Pilih Cabang (<span x-text="bulkStoreIds.length"></span> dipilih)</span>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="selectAllBulkBranches(true)" class="text-[11px] font-bold text-emerald-700 hover:underline cursor-pointer">Pilih Semua</button>
                                <span class="text-slate-300">|</span>
                                <button type="button" @click="selectAllBulkBranches(false)" class="text-[11px] font-bold text-slate-500 hover:underline cursor-pointer">Kosongkan</button>
                            </div>
                        </div>
                        <input type="search" x-model="bulkBranchSearch" placeholder="Cari nama cabang atau kota..." class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        <div class="max-h-56 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-2 pr-1">
                            <template x-for="st in filteredBulkStores" :key="`bulk-st-${st.id}`">
                                <label
                                    :class="bulkStoreIds.includes(st.id) ? 'border-emerald-500 bg-emerald-50/70' : 'border-slate-200 bg-white'"
                                    class="flex items-start gap-2 rounded-xl border p-2.5 cursor-pointer"
                                >
                                    <input
                                        type="checkbox"
                                        name="store_ids[]"
                                        :value="st.id"
                                        x-model.number="bulkStoreIds"
                                        class="mt-0.5 accent-emerald-700"
                                    >
                                    <div>
                                        <div class="font-bold text-slate-900" x-text="st.name"></div>
                                        <div class="text-[10px] text-slate-500" x-text="st.city"></div>
                                    </div>
                                </label>
                            </template>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200">
                        <button type="button" @click="bulkBranchModal = false" class="px-4 h-9 rounded-xl border border-slate-300 font-bold text-slate-700 cursor-pointer">Batal</button>
                        <button
                            type="submit"
                            :disabled="bulkStoreIds.length === 0"
                            :class="bulkBranchAction === 'assign' ? 'bg-emerald-700 hover:bg-emerald-800' : 'bg-rose-600 hover:bg-rose-700'"
                            class="px-5 h-9 rounded-xl disabled:opacity-40 text-white font-extrabold cursor-pointer"
                            x-text="bulkBranchAction === 'assign' ? 'Masukkan ke Cabang Terpilih' : 'Tarik dari Cabang Terpilih'"
                        ></button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Add Product Modal (Wide, Multi-Variant & Per-Branch Stock) --}}
        <div x-show="addModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.outside="addModal = false" class="bg-white rounded-2xl max-w-3xl w-full p-6 max-h-[92vh] overflow-y-auto shadow-xl">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Tambah Produk Baru</h3>
                        <p class="text-[11px] text-slate-500">Isi informasi produk, pilihan ukuran/harga, dan pilih cabang tempat produk akan dijual.</p>
                    </div>
                    <button type="button" @click="addModal = false" class="text-slate-400 hover:text-slate-700 text-xl cursor-pointer">&times;</button>
                </div>

                <form action="{{ route('admin.inventory.products.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5 text-xs">
                    @csrf
                    <input type="hidden" name="branch_selection_mode" value="explicit">

                    {{-- Blok 1: Informasi Dasar --}}
                    <div class="space-y-3 rounded-2xl border border-slate-200 p-4">
                        <div class="font-extrabold text-slate-900 text-[13px]">1. Informasi Produk</div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block font-bold mb-1">Nama Produk</label>
                                <input type="text" name="name" required placeholder="Contoh: Tomat Merah Segar" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                            </div>
                            <div>
                                <label class="block font-bold mb-1">Kategori</label>
                                <select name="category_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold mb-1">Deskripsi Produk (Opsional)</label>
                            <textarea name="description" rows="2" placeholder="Jelaskan kesegaran, kualitas panen, atau saran penyimpanan produk..." class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
                        </div>

                        <div x-data="productPhotoManager(7)" @reset-add-photos.window="reset()" class="space-y-2.5 rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-900">Foto Produk (Geser untuk urutkan — foto pertama jadi Foto Utama)</span>
                                <span class="text-[11px] text-slate-500 tabular-nums shrink-0" x-text="`${items.length}/${maxFiles}`"></span>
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
                                        :class="[
                                            idx === 0 ? 'border-2 border-emerald-600' : 'border border-slate-200',
                                            dragOverIndex === idx ? 'ring-2 ring-emerald-400 scale-[1.02]' : '',
                                            dragIndex === idx ? 'opacity-50' : ''
                                        ]"
                                        class="relative rounded-lg bg-white p-1.5 cursor-grab active:cursor-grabbing transition select-none"
                                    >
                                        <img :src="item.url" alt="" class="w-full aspect-square object-cover rounded pointer-events-none">
                                        <span
                                            class="absolute top-2 left-2 px-1.5 py-0.5 rounded text-[9px] font-extrabold leading-none shadow-xs"
                                            :class="idx === 0 ? 'bg-emerald-600 text-white' : 'bg-slate-900/70 text-white'"
                                            x-text="idx === 0 ? 'Foto Utama' : `#${idx + 1}`"
                                        ></span>
                                        <button
                                            type="button"
                                            @click.stop="removeAt(idx)"
                                            aria-label="Hapus foto"
                                            class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-rose-600 text-white text-xs font-extrabold flex items-center justify-center shadow cursor-pointer"
                                        >&times;</button>
                                        <div class="mt-1 flex items-center justify-between gap-1">
                                            <button type="button" @click="moveItem(idx, idx - 1)" :disabled="idx === 0" class="px-1.5 py-0.5 rounded bg-slate-100 hover:bg-slate-200 disabled:opacity-30 text-[10px] font-bold cursor-pointer">&larr;</button>
                                            <span class="text-[9px] text-slate-400">Geser</span>
                                            <button type="button" @click="moveItem(idx, idx + 1)" :disabled="idx === items.length - 1" class="px-1.5 py-0.5 rounded bg-slate-100 hover:bg-slate-200 disabled:opacity-30 text-[10px] font-bold cursor-pointer">&rarr;</button>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <button
                                type="button"
                                @click="$refs.pickerInput.click()"
                                :disabled="items.length >= maxFiles"
                                class="w-full py-2 px-3 rounded-xl border border-dashed border-emerald-500 bg-white hover:bg-emerald-50 disabled:opacity-50 text-emerald-800 font-bold cursor-pointer transition"
                            >
                                + Pilih / Tambah Foto Produk (maks. 7 foto, maks. 2MB/foto)
                            </button>
                        </div>
                    </div>

                    {{-- Blok 2: Pilihan Ukuran & Harga (Multi-Varian Langsung) --}}
                    <div class="space-y-3 rounded-2xl border border-slate-200 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="font-extrabold text-slate-900 text-[13px]">2. Pilihan Ukuran &amp; Harga</div>
                                <p class="text-[11px] text-slate-500">Tambahkan satu atau beberapa ukuran sekaligus (mis. 500 gram, 1 kg, 2 kg). Pilih satu sebagai ukuran utama.</p>
                            </div>
                            <button
                                type="button"
                                @click="addVariantRow()"
                                class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-black text-white font-bold cursor-pointer"
                            >
                                + Tambah Ukuran
                            </button>
                        </div>

                        <div class="space-y-2">
                            <template x-for="(variant, idx) in addVariants" :key="variant.uid">
                                <div class="grid grid-cols-12 gap-2 items-end rounded-xl border border-slate-200 bg-slate-50/70 p-2.5">
                                    <div class="col-span-3 sm:col-span-2">
                                        <label class="block text-[10px] font-bold text-slate-600 mb-1">Jumlah</label>
                                        <input
                                            type="number"
                                            :name="`variants[${idx}][unit_value]`"
                                            x-model="variant.unit_value"
                                            step="0.01"
                                            min="0.01"
                                            required
                                            class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 tabular-nums"
                                        >
                                    </div>
                                    <div class="col-span-4 sm:col-span-2">
                                        <label class="block text-[10px] font-bold text-slate-600 mb-1">Satuan</label>
                                        <select
                                            :name="`variants[${idx}][unit_type]`"
                                            x-model="variant.unit_type"
                                            required
                                            class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5"
                                        >
                                            @foreach($unitTypes as $ut)
                                                <option value="{{ $ut }}">{{ $ut }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-span-5 sm:col-span-3">
                                        <label class="block text-[10px] font-bold text-slate-600 mb-1">Harga Eceran (Rp)</label>
                                        <input
                                            type="number"
                                            :name="`variants[${idx}][price]`"
                                            x-model="variant.price"
                                            min="500"
                                            required
                                            placeholder="15000"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-bold tabular-nums"
                                        >
                                    </div>
                                    <div class="col-span-7 sm:col-span-3">
                                        <label class="block text-[10px] font-bold text-slate-600 mb-1">Nama Tampilan (Opsional)</label>
                                        <input
                                            type="text"
                                            :name="`variants[${idx}][label]`"
                                            x-model="variant.label"
                                            :placeholder="`Otomatis: ${formatAutoLabel(variant.unit_value, variant.unit_type)}`"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5"
                                        >
                                    </div>
                                    <div class="col-span-5 sm:col-span-2 flex items-center justify-between gap-1 pb-1">
                                        <label class="inline-flex items-center gap-1 font-bold text-emerald-800 cursor-pointer">
                                            <input type="radio" name="default_variant_index" :value="idx" x-model.number="defaultVariantIndex" class="accent-emerald-700">
                                            <span>Utama</span>
                                        </label>
                                        <button
                                            type="button"
                                            x-show="addVariants.length > 1"
                                            @click="removeVariantRow(idx)"
                                            class="text-rose-600 hover:underline font-bold cursor-pointer"
                                        >Hapus</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Blok 3: Pilih Cabang & Stok Awal per Cabang --}}
                    <div class="space-y-3 rounded-2xl border border-slate-200 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="font-extrabold text-slate-900 text-[13px]">
                                    3. Jual di Cabang Mana &amp; Stok Awal
                                    <span class="ml-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px]" x-text="`${enabledAddBranchCount} cabang dipilih`"></span>
                                </div>
                                <p class="text-[11px] text-slate-500">Hanya cabang yang dicentang yang akan menjual produk ini. Stok awal bisa diisi berbeda per cabang.</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="selectAllAddBranches(true)" class="text-[11px] font-bold text-emerald-700 hover:underline cursor-pointer">Pilih Semua</button>
                                <span class="text-slate-300">|</span>
                                <button type="button" @click="selectAllAddBranches(false)" class="text-[11px] font-bold text-slate-500 hover:underline cursor-pointer">Kosongkan</button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <input type="search" x-model="branchSearch" placeholder="Cari nama cabang atau kota..." class="flex-1 min-w-[180px] rounded-xl border border-slate-300 px-3 py-1.5">
                            <div class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1">
                                <span class="text-[11px] font-semibold text-slate-600">Samakan stok:</span>
                                <input type="number" x-model.number="quickBranchStock" min="0" class="w-16 rounded-lg border border-slate-300 bg-white px-2 py-1 font-bold tabular-nums">
                                <button type="button" @click="applyQuickStockToEnabled()" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-black text-white font-bold cursor-pointer">Terapkan</button>
                            </div>
                        </div>

                        <div class="max-h-56 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-2 pr-1">
                            <template x-for="st in filteredAddStores" :key="`add-st-${st.id}`">
                                <div
                                    :class="addBranches[st.id].enabled ? 'border-emerald-500 bg-emerald-50/60' : 'border-slate-200 bg-white'"
                                    class="flex items-center justify-between gap-2 rounded-xl border p-2.5"
                                >
                                    <label class="flex items-start gap-2 cursor-pointer flex-1 min-w-0">
                                        <input
                                            type="checkbox"
                                            :name="`branch_stocks[${st.id}][enabled]`"
                                            value="1"
                                            x-model="addBranches[st.id].enabled"
                                            class="mt-0.5 accent-emerald-700"
                                        >
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-900 truncate" x-text="st.name"></div>
                                            <div class="text-[10px] text-slate-500 truncate" x-text="st.city"></div>
                                        </div>
                                    </label>
                                    <div class="flex items-center gap-1 shrink-0" x-show="addBranches[st.id].enabled">
                                        <span class="text-[10px] text-slate-500">Stok</span>
                                        <input
                                            type="number"
                                            :name="`branch_stocks[${st.id}][stock]`"
                                            x-model.number="addBranches[st.id].stock"
                                            min="0"
                                            max="99999"
                                            class="w-16 rounded-lg border border-slate-300 bg-white px-2 py-1 font-bold tabular-nums text-right"
                                        >
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Blok 4: Pengaturan Tambahan (Opsional, Bisa Dilipat) --}}
                    <div class="rounded-2xl border border-slate-200 overflow-hidden">
                        <button
                            type="button"
                            @click="showAddAdvanced = !showAddAdvanced"
                            class="w-full flex items-center justify-between px-4 py-3 bg-slate-50 hover:bg-slate-100 text-left font-bold text-slate-700 cursor-pointer"
                        >
                            <span>4. Pengaturan Tambahan (Harga Grosir, Asal Kebun, Merek) — Opsional</span>
                            <span class="text-[11px] text-slate-500" x-text="showAddAdvanced ? 'Sembunyikan' : 'Tampilkan'"></span>
                        </button>
                        <div x-show="showAddAdvanced" class="p-4 space-y-3 border-t border-slate-200">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block font-bold mb-1">Minimal Beli Grosir</label>
                                    <input type="number" name="b2b_min_qty" value="5" min="1" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                                </div>
                                <div>
                                    <label class="block font-bold mb-1">Harga Grosir (Opsional)</label>
                                    <input type="number" name="b2b_price" min="500" placeholder="Kosongkan untuk diskon otomatis" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                                </div>
                                <div>
                                    <label class="block font-bold mb-1">Asal Kebun / Produsen</label>
                                    <input type="text" name="origin" placeholder="Contoh: Kebun Pelaihari" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                                </div>
                            </div>
                            <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                                <input type="checkbox" name="is_private_label" value="1" class="accent-emerald-700">
                                <span>Produk Merek TaniKita</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2">
                        <button type="button" @click="addModal = false" class="px-4 h-10 rounded-xl border border-slate-300 font-bold text-slate-700 cursor-pointer">Batal</button>
                        <button
                            type="submit"
                            :disabled="enabledAddBranchCount === 0"
                            class="px-6 h-10 rounded-xl bg-emerald-700 hover:bg-emerald-800 disabled:opacity-40 text-white font-extrabold cursor-pointer"
                        >
                            Simpan Produk
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Edit Product & Variants Modal --}}
        <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.outside="editModal = false" class="bg-white rounded-2xl max-w-3xl w-full p-6 max-h-[92vh] overflow-y-auto shadow-xl space-y-5">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Edit Produk &amp; Pilihan Ukuran</h3>
                        <p class="text-[11px] text-slate-500">Perubahan di sini memperbarui data utama produk dan harga standar pusat.</p>
                    </div>
                    <button type="button" @click="editModal = false" class="text-slate-400 hover:text-slate-700 text-xl cursor-pointer">&times;</button>
                </div>

                <form :action="`/admin/inventory/products/${editing.id}`" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                    @csrf
                    @method('PATCH')
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block font-bold mb-1">Nama Produk</label>
                            <input type="text" name="name" x-model="editing.name" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Kategori</label>
                            <select name="category_id" x-model="editing.category_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold mb-1">Ukuran Utama (Tampil Pertama di Katalog)</label>
                            <template x-if="editing.variants && editing.variants.length > 0">
                                <div>
                                    <select
                                        name="default_variant_id"
                                        x-model="editing.default_variant_id"
                                        @change="const v = editing.variants.find(item => String(item.id) === String(editing.default_variant_id)); if (v) { editing.unit = v.label; editing.price = v.price; }"
                                        class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white"
                                    >
                                        <template x-for="v in editing.variants" :key="v.id">
                                            <option
                                                :value="v.id"
                                                :selected="String(v.id) === String(editing.default_variant_id)"
                                                x-text="`${v.label} — Rp ${new Intl.NumberFormat('id-ID').format(v.price)}`"
                                            ></option>
                                        </template>
                                    </select>
                                    <p class="text-[10px] text-slate-500 mt-1">Ukuran mengikuti daftar pilihan ukuran di bagian bawah.</p>
                                </div>
                            </template>
                            <template x-if="!editing.variants || editing.variants.length === 0">
                                <input type="text" name="unit" x-model="editing.unit" readonly class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3 py-2 text-slate-600">
                            </template>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Harga Standar Pusat (Rp)</label>
                            <input type="number" name="price" x-model="editing.price" required min="500" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-bold tabular-nums">
                            <p class="text-[10px] text-slate-500 mt-1">Dipakai oleh semua cabang yang tidak memiliki harga khusus.</p>
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold mb-1">Deskripsi Produk</label>
                        <textarea name="description" x-model="editing.description" rows="3" placeholder="Jelaskan kualitas panen, kesegaran, dan saran penyimpanan produk..." class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
                    </div>

                    <div x-data="productPhotoManager(7)" @load-edit-photos.window="loadExisting($event.detail)" class="space-y-2.5 rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-900">Foto Produk (Geser untuk urutkan — foto pertama jadi Foto Utama)</span>
                            <span class="text-[11px] text-slate-500 tabular-nums shrink-0" x-text="`${items.length}/${maxFiles}`"></span>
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
                                    :class="[
                                        idx === 0 ? 'border-2 border-emerald-600' : 'border border-slate-200',
                                        dragOverIndex === idx ? 'ring-2 ring-emerald-400 scale-[1.02]' : '',
                                        dragIndex === idx ? 'opacity-50' : ''
                                    ]"
                                    class="relative rounded-lg bg-white p-1.5 cursor-grab active:cursor-grabbing transition select-none"
                                >
                                    <img :src="item.url" alt="" class="w-full aspect-square object-cover rounded pointer-events-none">
                                    <span
                                        class="absolute top-2 left-2 px-1.5 py-0.5 rounded text-[9px] font-extrabold leading-none shadow-xs"
                                        :class="idx === 0 ? 'bg-emerald-600 text-white' : 'bg-slate-900/70 text-white'"
                                        x-text="idx === 0 ? 'Foto Utama' : `#${idx + 1}`"
                                    ></span>
                                    <button
                                        type="button"
                                        @click.stop="removeAt(idx)"
                                        aria-label="Hapus foto"
                                        class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-rose-600 text-white text-xs font-extrabold flex items-center justify-center shadow cursor-pointer"
                                    >&times;</button>
                                    <div class="mt-1 flex items-center justify-between gap-1">
                                        <button type="button" @click="moveItem(idx, idx - 1)" :disabled="idx === 0" class="px-1.5 py-0.5 rounded bg-slate-100 hover:bg-slate-200 disabled:opacity-30 text-[10px] font-bold cursor-pointer">&larr;</button>
                                        <span class="text-[9px] text-slate-400">Geser</span>
                                        <button type="button" @click="moveItem(idx, idx + 1)" :disabled="idx === items.length - 1" class="px-1.5 py-0.5 rounded bg-slate-100 hover:bg-slate-200 disabled:opacity-30 text-[10px] font-bold cursor-pointer">&rarr;</button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <button
                            type="button"
                            @click="$refs.pickerInput.click()"
                            :disabled="items.length >= maxFiles"
                            class="w-full py-2 px-3 rounded-xl border border-dashed border-emerald-500 bg-white hover:bg-emerald-50 disabled:opacity-50 text-emerald-800 font-bold cursor-pointer transition"
                        >
                            + Tambah Foto Baru
                        </button>
                    </div>

                    {{-- Pengaturan Tambahan di Edit --}}
                    <div class="rounded-xl border border-slate-200 overflow-hidden">
                        <button
                            type="button"
                            @click="showEditAdvanced = !showEditAdvanced"
                            class="w-full flex items-center justify-between px-3.5 py-2.5 bg-slate-50 hover:bg-slate-100 text-left font-bold text-slate-700 cursor-pointer"
                        >
                            <span>Pengaturan Tambahan (Harga Grosir, Asal Kebun, Status)</span>
                            <span class="text-[11px] text-slate-500" x-text="showEditAdvanced ? 'Sembunyikan' : 'Tampilkan'"></span>
                        </button>
                        <div x-show="showEditAdvanced" class="p-3.5 space-y-3 border-t border-slate-200">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block font-bold mb-1">Minimal Beli Grosir</label>
                                    <input type="number" name="b2b_min_qty" x-model="editing.b2b_min_qty" min="1" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                                </div>
                                <div>
                                    <label class="block font-bold mb-1">Harga Grosir (Opsional)</label>
                                    <input type="number" name="b2b_price" x-model="editing.b2b_price" min="500" placeholder="Diskon otomatis" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                                </div>
                                <div>
                                    <label class="block font-bold mb-1">Asal Kebun / Produsen</label>
                                    <input type="text" name="origin" x-model="editing.origin" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-4">
                        <label class="inline-flex items-center gap-1.5 font-semibold cursor-pointer"><input type="checkbox" name="is_active" value="1" x-model="editing.is_active" class="accent-emerald-700"> Tampilkan di Katalog</label>
                        <label class="inline-flex items-center gap-1.5 font-semibold cursor-pointer"><input type="checkbox" name="is_private_label" value="1" x-model="editing.is_private_label" class="accent-emerald-700"> Produk Merek TaniKita</label>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <button type="submit" class="flex-1 h-10 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold cursor-pointer">Simpan Perubahan</button>
                        <button type="submit" form="edit-delete-product-form" class="px-4 h-10 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 font-extrabold cursor-pointer">Hapus Produk</button>
                    </div>
                </form>
                <form id="edit-delete-product-form" :action="`/admin/inventory/products/${editing.id}`" method="POST" class="hidden" onsubmit="return confirm('Hapus produk ini dari SEMUA cabang beserta semua pilihannya?');">
                    @csrf
                    @method('DELETE')
                </form>

                {{-- Variant Manager --}}
                <div class="pt-4 border-t border-slate-200 space-y-3 text-xs">
                    <div>
                        <div class="font-extrabold text-slate-900">Daftar Pilihan Ukuran</div>
                        <p class="text-[11px] text-slate-500">Tambah atau hapus ukuran kemasan yang tersedia untuk produk ini.</p>
                    </div>
                    <div class="space-y-1.5">
                        <template x-for="v in editing.variants" :key="v.id">
                            <div class="flex items-center justify-between px-3 py-2 rounded-lg bg-slate-50 border border-slate-200">
                                <div>
                                    <span class="font-bold text-slate-900" x-text="v.label"></span>
                                    <span class="text-slate-500 ml-1" x-text="`Rp ${new Intl.NumberFormat('id-ID').format(v.price)}`"></span>
                                    <span x-show="v.is_default" class="ml-1 px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">Utama</span>
                                </div>
                                <form :action="`/admin/inventory/variants/${v.id}`" method="POST" onsubmit="return confirm('Hapus ukuran ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 font-bold hover:underline cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </template>
                    </div>

                    <form
                        :action="`/admin/inventory/products/${editing.id}/variants`"
                        method="POST"
                        x-data="{ newVal: 1, newType: 'kg' }"
                        class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2"
                    >
                        @csrf
                        <input type="number" step="0.01" min="0.01" name="unit_value" x-model="newVal" required placeholder="Jumlah (mis. 500)" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <select name="unit_type" x-model="newType" class="rounded-lg border border-slate-300 px-2 py-1.5 bg-white">
                            @foreach($unitTypes as $ut)
                                <option value="{{ $ut }}">{{ $ut }}</option>
                            @endforeach
                        </select>
                        <input type="number" name="price" required min="500" placeholder="Harga (Rp)" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="label" :placeholder="`Otomatis: ${formatAutoLabel(newVal, newType)}`" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <button type="submit" class="col-span-2 sm:col-span-4 h-8 rounded-lg bg-slate-900 hover:bg-black text-white font-bold cursor-pointer">+ Tambah Ukuran Baru</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
