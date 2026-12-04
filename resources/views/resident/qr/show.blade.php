@php $portal = 'resident'; @endphp
@extends('layouts.portal')

@section('title', 'My QR code — '.config('app.name'))
@section('topbar-title', 'My QR Code')

@section('content')
    <div class="page-head">
        <div><span class="eyebrow">Identification</span><h1>My resident QR code</h1></div>
        <div class="page-head-actions">
            <button type="button" class="btn" onclick="window.print()">
                <x-icon name="printer" size="16" /> Print
            </button>
        </div>
    </div>

    <section class="card" style="max-width:440px">
        <div class="card-body" style="text-align:center">
            <div class="qr-plate">{!! $qrSvg !!}</div>

            <div class="qr-name">{{ $user->name }}</div>
            <div class="small dim">
                {{ $user->barangay?->name ?? 'Barangay not set' }}@if ($user->purok) &middot; {{ $user->purok }}@endif
            </div>

            <code class="qr-code">{{ $user->qr_code }}</code>

            <p class="small dim" style="margin-top:1rem;margin-bottom:0">
                Present this code for verification at the barangay hall and city services.
                It is yours alone — do not share a photo of it with anyone else.
            </p>
        </div>
    </section>
@endsection
