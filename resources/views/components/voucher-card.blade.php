@props([
    'voucher',
    'notchBg' => 'bg-[#F6F7F5]',
])

@php
    $isShipping = $voucher->type === 'shipping';
    $isPercent = $voucher->type === 'percent';

    if ($isShipping) {
        $stubBg = 'bg-[#1B6B42]';
        $stubValue = 'Rp '.number_format((int) round($voucher->value / 1000), 0, ',', '.').'rb';
        $stubTop = 'Gratis Ongkir';
        $accentText = 'text-[#1B6B42]';
    } elseif ($isPercent) {
        $stubBg = 'bg-[#D45218]';
        $stubValue = $voucher->value.'%';
        $stubTop = 'Diskon';
        $accentText = 'text-[#D45218]';
    } else {
        $stubBg = 'bg-[#135031]';
        $stubValue = 'Rp '.number_format((int) round($voucher->value / 1000), 0, ',', '.').'rb';
        $stubTop = 'Potongan';
        $accentText = 'text-[#135031]';
    }

    $minLabel = $voucher->min_subtotal > 0
        ? 'Min. Rp '.number_format((int) round($voucher->min_subtotal / 1000), 0, ',', '.').'rb'
        : 'Tanpa minimal';
@endphp

<div
    class="tk-voucher-ticket relative flex rounded-xl border border-[#171A18]/12 overflow-hidden bg-white hover:border-[#1B6B42]/40 transition-colors"
    x-data="{ copied: false }"
>
    {{-- Left Discount Stub --}}
    <div class="{{ $stubBg }} text-white w-[76px] sm:w-[82px] shrink-0 px-2 py-3 flex flex-col items-center justify-center text-center relative">
        <span class="text-[10px] font-semibold opacity-90 leading-tight">{{ $stubTop }}</span>
        <span class="text-[15px] sm:text-base font-extrabold tracking-tight tabular-nums leading-tight mt-0.5">{{ $stubValue }}</span>
    </div>

    {{-- Perforated Ticket Divider + Semicircular Notches --}}
    <div class="relative w-0 border-l border-dashed border-[#171A18]/15 shrink-0">
        <span class="tk-coupon-notch-top -left-[7px] {{ $notchBg }}"></span>
        <span class="tk-coupon-notch-bottom -left-[7px] {{ $notchBg }}"></span>
    </div>

    {{-- Right Coupon Body --}}
    <div class="flex-1 min-w-0 px-3 py-2.5 flex flex-col justify-between gap-2">
        <div class="min-w-0">
            <div class="text-xs font-extrabold text-[#171A18] leading-snug line-clamp-2">
                {{ $voucher->benefitLabel() }}
            </div>
            <div class="text-[11px] text-[#58605B] mt-0.5 truncate">
                {{ $minLabel }}@if($voucher->ends_at) · s/d {{ $voucher->ends_at->format('d M') }}@endif
            </div>
        </div>

        <div class="flex items-center justify-between gap-2 pt-1.5 border-t border-dashed border-[#171A18]/10">
            <span class="text-[11px] font-mono font-bold text-[#58605B] truncate">{{ $voucher->code }}</span>
            <button
                type="button"
                @click="navigator.clipboard?.writeText(@js($voucher->code)); copied = true; $store.toast.show('Kode ' + @js($voucher->code) + ' disalin'); setTimeout(() => copied = false, 1800)"
                :class="copied ? 'bg-[#EFF8F3] text-[#135031] border-[#1B6B42]/30' : 'bg-white text-[#1B6B42] border-[#1B6B42] hover:bg-[#1B6B42] hover:text-white'"
                class="px-2.5 h-6 rounded-md border text-[11px] font-bold shrink-0 cursor-pointer transition-colors"
                x-text="copied ? 'Tersalin' : 'Salin'"
            >Salin</button>
        </div>
    </div>
</div>
