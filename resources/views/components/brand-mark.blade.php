@props(['size' => null, 'radius' => null])

@php
    /* The mark used to be the literal text "BS" while the name printed beside
       it read "Santa Rosa City" — a first-time visitor reads that mismatch as
       an unfinished placeholder. It is now a drawn seal: a ring around a sun,
       which is the one civic emblem that reads at 24px in a sidebar and needs
       no font metrics or guessed initials. Everything is currentColor, so the
       terminal and high-contrast themes recolour it for free. */
    $style = collect([
        $size !== null ? 'width:'.$size.'px;height:'.$size.'px' : null,
        $radius !== null ? 'border-radius:'.$radius.'px' : null,
    ])->filter()->implode(';');
@endphp

<span {{ $attributes->class(['brand-mark'])->merge($style !== '' ? ['style' => $style] : []) }} aria-hidden="true">
    <svg viewBox="0 0 32 32" focusable="false" role="presentation">
        <circle cx="16" cy="16" r="14.2" fill="none" stroke="currentColor" stroke-width="1.4" opacity=".5" />
        <circle cx="16" cy="16" r="5.6" fill="currentColor" />
        <g stroke="currentColor" stroke-width="1.9" stroke-linecap="round">
            <path d="M16 2.9V6M16 26v3.1M2.9 16H6M26 16h3.1" />
            <path d="M7.2 7.2l2.2 2.2M22.6 22.6l2.2 2.2M24.8 7.2l-2.2 2.2M9.4 22.6l-2.2 2.2" />
        </g>
    </svg>
</span>
