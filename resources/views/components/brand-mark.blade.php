@props(['size' => null])

@php
    /* The mark is the official Santa Rosa City seal (Lungsod ng Santa Rosa,
       Laguna). Before this it was a drawn sun, and before that the letters
       "BS"; the seal is the emblem residents already know from paper
       documents. The image is square with a white ground, so the tile clips
       it to a circle and the image fills the box at any size. */
    $style = $size !== null ? 'width:'.$size.'px;height:'.$size.'px' : null;
@endphp

<span {{ $attributes->class(['brand-mark'])->merge($style !== null ? ['style' => $style] : []) }} aria-hidden="true">
    <img src="{{ asset('img/santa-rosa-seal.png') }}" alt="" width="64" height="64">
</span>
