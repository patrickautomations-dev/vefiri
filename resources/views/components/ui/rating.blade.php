@props([
    'rating' => 0,
    'sold' => null,
    'compact' => false,
])

@php
    $starPath = 'm12 2.5 2.9 6 6.6.9-4.8 4.6 1.2 6.5-5.9-3.1L6.1 20.5l1.2-6.5-4.8-4.6 6.6-.9 2.9-6Z';
    $numericRating = (float) $rating;
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center gap-1.5 text-2xs text-muted']) }}>
    <span class="flex items-center gap-0.5" aria-label="{{ $numericRating }} out of 5 stars">
        @for ($star = 1; $star <= 5; $star++)
            @php($fillPercentage = (int) round(max(0, min(1, $numericRating - ($star - 1))) * 100))
            <span class="relative inline-flex size-3 shrink-0 text-[#dedede]">
                <svg viewBox="0 0 24 24" class="block size-3 fill-current" aria-hidden="true">
                    <path d="{{ $starPath }}" />
                </svg>
                @if ($fillPercentage > 0)
                    <span class="absolute inset-y-0 left-0 overflow-hidden" style="width: {{ $fillPercentage }}%">
                        <svg viewBox="0 0 24 24" class="block size-3 fill-[#ffb400]" aria-hidden="true">
                            <path d="{{ $starPath }}" />
                        </svg>
                    </span>
                @endif
            </span>
        @endfor
    </span>

    @if (! $compact)
        <span class="font-medium text-ink-soft">{{ number_format($numericRating, 1) }}</span>
    @endif

    @if ($sold)
        <span class="h-2.5 w-px bg-line" aria-hidden="true"></span>
        <span>{{ $sold }} sold</span>
    @endif
</div>
