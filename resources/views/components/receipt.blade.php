@props([
    'number' => '0148',
])

@php
    /*
     * Illustrative data only. This card is decorative — it is hidden from
     * assistive technology — so it must never be the only place a piece of
     * information exists. Amounts use tabular figures for a settled, printed
     * look, and the totals are internally consistent (349 + 749 + 150).
     */
    $lines = [
        ['sku' => 'SKU-1042', 'name' => 'Desk lamp', 'qty' => '1', 'amount' => '349.00'],
        ['sku' => 'SKU-2091', 'name' => 'A4 paper · ream', 'qty' => '10', 'amount' => '749.00'],
        ['sku' => 'SKU-3310', 'name' => 'Gel pen · black', 'qty' => '3', 'amount' => '150.00'],
    ];
@endphp

{{--
    A receipt-style preview that gives the sign-in screen a point of view.
    Slight rotation + perforated edge make it read as a physical object.
--}}
<div {{ $attributes->merge(['class' => 'w-full max-w-sm -rotate-[1.25deg]']) }} aria-hidden="true">
    {{-- Soft cast shadow on its own layer keeps the card edge crisp. --}}
    <div class="absolute inset-x-2 bottom-0 top-2 rounded-lg bg-slate-900/15 blur-xl"></div>

    <div class="relative rounded-t-lg bg-white px-5 pb-6 pt-5 shadow-card ring-1 ring-slate-900/5">
        <div class="flex items-baseline justify-between font-mono text-[10px] uppercase tracking-[0.18em] text-slate-500">
            <span><span translate="no">Veyra</span> · Daily summary</span>
            <span>#{{ $number }}</span>
        </div>

        <div class="mt-4 space-y-3 border-t border-dashed border-slate-200 pt-4">
            @foreach ($lines as $line)
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-slate-800">{{ $line['name'] }}</p>
                        <p class="mt-0.5 font-mono text-[10px] uppercase tracking-wider text-slate-500">
                            {{ $line['sku'] }} · ×{{ $line['qty'] }}
                        </p>
                    </div>
                    <p class="nums shrink-0 font-mono text-sm text-slate-700">{{ $line['amount'] }}</p>
                </div>
            @endforeach
        </div>

        <div class="mt-4 flex items-center justify-between border-t border-dashed border-slate-200 pt-4">
            <span class="font-mono text-[10px] uppercase tracking-[0.18em] text-slate-500">Total</span>
            <span class="nums font-mono text-lg font-medium text-slate-900">₱1,248.00</span>
        </div>

        <div class="mt-3 flex items-center justify-between">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-2 py-0.5 font-mono text-[10px] font-medium uppercase tracking-[0.14em] text-brand-700">
                <span class="h-1.5 w-1.5 rounded-full bg-brand-500"></span>
                Paid
            </span>
            <span class="font-mono text-[10px] uppercase tracking-wider text-slate-500">14:32</span>
        </div>

        {{-- Barcode-ish detail; widths are fixed so it looks deliberate. --}}
        <div class="mt-5 flex h-7 items-stretch gap-[2px] opacity-80">
            @foreach ([2, 1, 3, 1, 2, 4, 1, 2, 1, 3, 2, 1, 4, 1, 2, 3, 1, 2, 3, 1, 2, 1, 3, 2, 1, 4, 1, 2] as $width)
                <span class="block bg-slate-900" style="width: {{ $width }}px"></span>
            @endforeach
        </div>
    </div>

    {{-- The torn edge: paper-coloured notches cut into the white strip. --}}
    <div class="receipt-perforation relative h-3 rounded-b-sm bg-white"></div>
</div>
