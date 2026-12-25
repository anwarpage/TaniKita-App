@props([
    'icon' => 'lucide-inbox',
    'title' => 'Belum ada data',
    'description' => null,
])

<div {{ $attributes->class(['py-12 px-6 text-center flex flex-col items-center justify-center gap-2']) }}>
    <div class="w-10 h-10 rounded-xl bg-[#f1f3f1] text-[#58605b] flex items-center justify-center">
        <x-dynamic-component :component="$icon" class="w-5 h-5" />
    </div>
    <div class="text-sm font-semibold text-[#141816]">{{ $title }}</div>
    @if($description)
        <p class="text-[12.5px] text-[#58605b] max-w-md">{{ $description }}</p>
    @endif
    @if($slot->isNotEmpty())
        <div class="mt-2">{{ $slot }}</div>
    @endif
</div>
