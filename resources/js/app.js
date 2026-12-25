import Alpine from 'alpinejs';

window.Alpine = Alpine;

window.formatRupiah = function formatRupiah(n) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(n || 0));
};

window.downloadInvoiceElementAsJpg = async function (...args) {
    const { downloadInvoiceElementAsJpg } = await import('./invoice-export');

    return downloadInvoiceElementAsJpg(...args);
};

window.openMidtransSnap = function openMidtransSnap(snapToken, syncUrl, redirectUrl = null) {
    const finishSync = async () => {
        try {
            await fetch(syncUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
            });
        } catch (e) {}

        if (redirectUrl) {
            window.location.href = redirectUrl;
        } else {
            window.location.reload();
        }
    };

    window.snap.pay(snapToken, {
        onSuccess: () => finishSync(),
        onPending: () => finishSync(),
        onClose: () => finishSync(),
        onError: () => {
            if (redirectUrl) {
                window.location.href = redirectUrl;
            } else {
                alert('Pembayaran gagal, silakan coba lagi.');
            }
        },
    });
};

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function formatNumberId(num) {
    if (Number.isInteger(num)) {
        return String(num);
    }
    return num.toFixed(2).replace(/\.?0+$/, '').replace('.', ',');
}

document.addEventListener('alpine:init', () => {
    const initial = window.__TANIKITA_CART__ || {
        count: 0,
        original_subtotal: 0,
        subtotal: 0,
        savings: 0,
        delivery_fee: 0,
        free_delivery_min: 100000,
        free_delivery_remaining: 100000,
        total: 0,
        quantities: {},
        items: [],
    };

    Alpine.store('toast', {
        visible: false,
        message: '',
        timer: null,
        show(message) {
            this.message = message;
            this.visible = true;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => {
                this.visible = false;
            }, 2200);
        },
    });

    Alpine.store('cart', {
        count: initial.count || 0,
        original_subtotal: initial.original_subtotal ?? ((initial.subtotal || 0) + (initial.savings || 0)),
        subtotal: initial.subtotal || 0,
        savings: initial.savings || 0,
        delivery_fee: initial.delivery_fee || 0,
        free_delivery_min: initial.free_delivery_min || 100000,
        free_delivery_remaining: initial.free_delivery_remaining ?? 100000,
        total: initial.total || 0,
        quantities: { ...(initial.quantities || {}) },
        items: [...(initial.items || [])],
        fulfillment: localStorage.getItem('tanikita_fulfillment') || 'delivery',
        isAuthenticated: Boolean(window.__TANIKITA_AUTH__),
        isStaff: Boolean(window.__TANIKITA_STAFF__),
        drawerOpen: false,
        authModalOpen: false,

        requireAuth() {
            if (this.isStaff) {
                Alpine.store('toast').show('Akun tim internal/admin tidak dapat berbelanja di katalog utama.');
                return false;
            }
            if (!this.isAuthenticated) {
                this.authModalOpen = true;
                return false;
            }
            return true;
        },

        openDrawer() {
            if (!this.requireAuth()) return;
            this.drawerOpen = true;
        },

        setFulfillment(mode) {
            this.fulfillment = mode;
            localStorage.setItem('tanikita_fulfillment', mode);
            Alpine.store('toast').show(
                mode === 'pickup'
                    ? 'Mode Ambil di Toko (Click & Collect · Rp 0) aktif'
                    : 'Mode Antar ke Rumah (Delivery) aktif'
            );
        },

        effectiveDeliveryFee() {
            return this.fulfillment === 'pickup' ? 0 : this.delivery_fee;
        },

        effectiveTotal() {
            return this.subtotal + this.effectiveDeliveryFee();
        },

        keyFor(productId, variantId = 0) {
            return `${productId}:${Number(variantId || 0)}`;
        },

        qtyOf(productId, variantId = null) {
            if (variantId !== null && variantId !== undefined) {
                return Number(this.quantities[this.keyFor(productId, variantId)] || 0);
            }
            const prefix = `${productId}:`;
            return Object.entries(this.quantities).reduce((sum, [k, v]) => {
                return k.startsWith(prefix) ? sum + Number(v || 0) : sum;
            }, 0);
        },

        rupiah(n) {
            return window.formatRupiah(n);
        },

        formatMeasurement(qty, unitType, unitValue, fallbackLabel = '') {
            const q = Math.max(1, Number(qty || 1));
            const val = Number(unitValue || 1) * q;

            if (unitType === 'gram') {
                if (val >= 1000) {
                    return `${formatNumberId(val / 1000)} kg`;
                }
                return `${Math.round(val)} gr`;
            }

            if (unitType === 'ml') {
                if (val >= 1000) {
                    return `${formatNumberId(val / 1000)} L`;
                }
                return `${Math.round(val)} ml`;
            }

            const suffixMap = {
                kg: 'kg',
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

            const suffix = suffixMap[unitType] || fallbackLabel || 'pack';
            return `${formatNumberId(val)} ${suffix}`;
        },

        freeProgressPercent() {
            if (!this.free_delivery_min) return 100;
            return Math.min(100, Math.round((this.subtotal / this.free_delivery_min) * 100));
        },

        applyPayload(cart) {
            if (!cart) return;
            this.count = cart.count;
            this.original_subtotal = cart.original_subtotal ?? (Number(cart.subtotal || 0) + Number(cart.savings || 0));
            this.subtotal = cart.subtotal;
            this.savings = cart.savings;
            this.delivery_fee = cart.delivery_fee;
            this.free_delivery_min = cart.free_delivery_min;
            this.free_delivery_remaining = cart.free_delivery_remaining;
            this.total = cart.total;
            this.quantities = { ...(cart.quantities || {}) };
            this.items = [...(cart.items || [])];
        },

        async sync() {
            if (!this.isAuthenticated || this.isStaff) return;

            try {
                const res = await fetch('/keranjang/state', {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store',
                    credentials: 'same-origin',
                });
                if (!res.ok) return;
                const data = await res.json();
                if (data.ok && data.cart) {
                    this.applyPayload(data.cart);
                }
            } catch (e) {
                console.error(e);
            }
        },

        async add(productId, qty = 1, variantId = null) {
            if (!this.requireAuth()) return;

            const key = this.keyFor(productId, variantId);
            const current = Number(this.quantities[key] || 0);
            if (variantId !== null) {
                this.quantities[key] = current + qty;
                this.count += qty;
            }

            try {
                const payload = { product_id: productId, quantity: qty };
                if (variantId !== null && variantId !== undefined && Number(variantId) > 0) {
                    payload.variant_id = Number(variantId);
                }

                const res = await fetch('/keranjang/tambah', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                    body: JSON.stringify(payload),
                });

                if (res.status === 401) {
                    this.isAuthenticated = false;
                    this.authModalOpen = true;
                    if (variantId !== null) {
                        this.quantities[key] = current;
                        this.count = Math.max(0, this.count - qty);
                    }
                    return;
                }

                const data = await res.json();
                if (data.cart) {
                    this.applyPayload(data.cart);
                }
                if (data.ok) {
                    Alpine.store('toast').show(data.message || 'Masuk keranjang');
                } else {
                    Alpine.store('toast').show(data.message || 'Stok tidak mencukupi');
                }
            } catch (e) {
                console.error(e);
            }
        },

        async setQty(productId, nextQty, variantId = null) {
            if (!this.requireAuth()) return;

            const cleanQty = Math.max(0, Math.min(99, Number(nextQty)));
            const key = this.keyFor(productId, variantId);
            const prevQty = Number(this.quantities[key] || 0);
            const delta = cleanQty - prevQty;

            if (variantId !== null) {
                if (cleanQty === 0) {
                    delete this.quantities[key];
                    this.items = this.items.filter((i) => i.key !== key);
                } else {
                    this.quantities[key] = cleanQty;
                    const found = this.items.find((i) => i.key === key);
                    if (found) {
                        found.quantity = cleanQty;
                        found.subtotal = found.unit_price * cleanQty;
                        found.total_measurement = this.formatMeasurement(cleanQty, found.unit_type, found.unit_value, found.unit);
                    }
                }
                this.count = Math.max(0, this.count + delta);
            }

            try {
                const payload = { quantity: cleanQty };
                if (variantId !== null && variantId !== undefined) {
                    payload.variant_id = Number(variantId);
                }

                const res = await fetch(`/keranjang/${productId}`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                    body: JSON.stringify(payload),
                });

                if (res.status === 401) {
                    this.isAuthenticated = false;
                    this.authModalOpen = true;
                    return;
                }

                const data = await res.json();
                if (data.cart) {
                    this.applyPayload(data.cart);
                }
                if (!data.ok && data.message) {
                    Alpine.store('toast').show(data.message);
                }
            } catch (e) {
                console.error(e);
            }
        },

        async remove(productId, variantId = null) {
            if (!this.requireAuth()) return;
            await this.setQty(productId, 0, variantId);
            Alpine.store('toast').show('Produk dihapus dari keranjang');
        },

        async buyNow(productId, qty = 1, variantId = null) {
            if (!this.requireAuth()) return;

            try {
                const payload = { product_id: productId, quantity: Math.max(1, Number(qty || 1)) };
                if (variantId !== null && variantId !== undefined && Number(variantId) > 0) {
                    payload.variant_id = Number(variantId);
                }

                const res = await fetch('/beli-langsung', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                    body: JSON.stringify(payload),
                });

                if (res.status === 401) {
                    this.isAuthenticated = false;
                    this.authModalOpen = true;
                    return;
                }

                const data = await res.json();
                if (data.ok && data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }

                Alpine.store('toast').show(data.message || 'Gagal memproses beli langsung');
            } catch (e) {
                console.error(e);
                Alpine.store('toast').show('Terjadi gangguan jaringan, coba lagi.');
            }
        },
    });
});

Alpine.start();

window.addEventListener('pageshow', (event) => {
    const navType = performance.getEntriesByType?.('navigation')?.[0]?.type;
    if (event.persisted || navType === 'back_forward') {
        Alpine.store('cart')?.sync();
    }
});
