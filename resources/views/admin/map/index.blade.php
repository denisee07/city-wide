@php
    $portal = 'admin';
@endphp
@extends('layouts.portal')

@section('title', 'Complaint map — '.config('app.name'))
@section('topbar-title', 'Complaint map')

@section('content')
    @php
        $statusLabels = \App\Enums\ComplaintStatus::options();

        /* The legend, the pins and the popups all read the same design tokens.
           They used to be five hardcoded hex values copied into a PHP array
           and again into the script below, so a theme change recoloured the
           rest of the console and left the map on yesterday's palette. */
        $colors = [
            'received' => '--primary',
            'in_progress' => '--warning',
            'on_hold' => '--accent',
            'resolved' => '--success',
            'closed' => '--danger',
        ];
        $complaintsUrl = url('/api/map/complaints').($barangayId ? '?barangay='.$barangayId : '');
    @endphp

    <div class="page-head">
        <div>
            <span class="eyebrow">Situational awareness</span>
            <h1>Complaint map</h1>
            <p class="sub">Every reported incident pinned across the barangay, refreshed live.</p>
        </div>
        <div class="row">
            <a href="{{ route('admin.complaints.index', \App\Support\BarangayFilter::params()) }}" class="btn btn-ghost">
                <x-icon name="alert" size="15" /> Complaints list
            </a>
            <span class="badge badge-cyan">{{ $plotted }} plotted</span>
            @if ($unplotted > 0)
                <span class="badge badge-neutral">{{ $unplotted }} without coordinates</span>
            @endif
        </div>
    </div>

    {{-- ============ filters ============ --}}
    <div class="toolbar">
        {{-- Toggle buttons, so the selection is a pressed state: colour alone
             told a screen reader nothing about which filter was in force. --}}
        <button type="button" class="chip active" data-map-filter="all" aria-pressed="true">
            All statuses <span class="tiny dim">{{ $total }}</span>
        </button>
        @foreach ($statusLabels as $key => $label)
            <button type="button" class="chip" data-map-filter="{{ $key }}" aria-pressed="false">
                {{ $label }} <span class="tiny dim">{{ $statusCounts[$key] ?? 0 }}</span>
            </button>
        @endforeach

        <span class="grow"></span>
        <span class="tiny dim">Auto-refreshes every 15 seconds</span>
    </div>

    <div class="grid grid-23">
        <section class="card">
            <div class="card-head">
                <h2 class="card-title"><x-icon name="map" /> Live incident map</h2>
                <span class="badge badge-cyan" id="mapShown" aria-live="polite">{{ $plotted }} marker(s)</span>
            </div>
            <div class="card-body">
                <div class="map-toolbar">
                    <span class="tiny dim">Showing {{ $scopeLabel }} · pins point at the reported coordinates</span>
                    <button type="button" class="btn btn-sm btn-ghost" id="adminMapFit">
                        <x-icon name="layers" size="14" /> Fit all pins
                    </button>
                </div>

                <div id="adminMap" class="map-wrap"></div>

                <div class="map-legend">
                    @foreach ($colors as $key => $token)
                        <span><i style="background:var({{ $token }})"></i>{{ $statusLabels[$key] }}</span>
                    @endforeach
                    <span><i style="background:var(--info)"></i>Barangay reference points</span>
                </div>
            </div>
        </section>

        <div class="stack">
            <section class="card">
                <div class="card-head">
                    <h2 class="card-title"><x-icon name="chart" /> Distribution</h2>
                </div>
                <div class="card-body">
                    <div class="bars">
                        @foreach ($statusLabels as $key => $label)
                            <div class="bar-row">
                                <span class="lbl">{{ $label }}</span>
                                <div class="progress">
                                    <i style="width: {{ $total > 0 ? max(4, (int) round(($statusCounts[$key] ?? 0) / max(1, $total) * 100)) : 0 }}%"></i>
                                </div>
                                <span class="val">{{ $statusCounts[$key] ?? 0 }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card-head">
                    <h2 class="card-title"><x-icon name="info" /> How to read it</h2>
                </div>
                <div class="card-body">
                    <div class="detail-list">
                        <div class="d"><dt>Pin colour</dt><dd>Current case status</dd></div>
                        <div class="d"><dt>Click a pin</dt><dd>Title, category &amp; reference</dd></div>
                        <div class="d"><dt>Blue dots</dt><dd>Barangay facilities &amp; landmarks</dd></div>
                        <div class="d"><dt>Without pins</dt><dd>{{ $unplotted }} report(s) filed without coordinates</dd></div>
                    </div>

                    <a href="{{ route('admin.complaints.index') }}" class="btn btn-ghost btn-block btn-sm mt-2">
                        <x-icon name="alert" size="15" /> Open the complaints queue
                    </a>
                </div>
            </section>
        </div>
    </div>

    @push('styles')<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">@endpush
    @push('scripts')<script src="{{ asset('vendor/leaflet/leaflet.js') }}" defer></script>@endpush

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var el = document.getElementById('adminMap');
                if (!el || typeof L === 'undefined') return;

                /* One palette, read from the design tokens via window.cssVar.
                   Re-read on every render, so flipping the contrast/terminal
                   theme in the access panel recolours the pins too. */
                var STATUS_TOKENS = {
                    received: '--primary',
                    in_progress: '--warning',
                    on_hold: '--accent',
                    resolved: '--success',
                    closed: '--danger'
                };

                var colors = {};

                function refreshColors() {
                    Object.keys(STATUS_TOKENS).forEach(function (key) {
                        colors[key] = window.cssVar(STATUS_TOKENS[key], '#ffe600');
                    });
                    colors.point = window.cssVar('--info', '#60a5fa');
                }

                refreshColors();

                /* MapController supplies the centre: the official's barangay, or the
                   whole city for the city office. Do not hardcode a location here. */
                var CENTER = [{{ $latitude }}, {{ $longitude }}];
                var HOME_ZOOM = {{ (int) $zoom }};
                var map = L.map(el, { scrollWheelZoom: false, fadeAnimation: false }).setView(CENTER, HOME_ZOOM);
                window.mapTiles(map);
                L.control.scale({ imperial: false, position: 'bottomleft' }).addTo(map);

                var complaints = L.layerGroup().addTo(map);
                var points = L.layerGroup().addTo(map);
                var all = [];
                var filter = 'all';
                var shownPoints = [];
                var initialFitDone = false;

                function esc(value) {
                    return String(value === null || value === undefined ? '' : value)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;');
                }

                function render() {
                    refreshColors();
                    complaints.clearLayers();
                    shownPoints = [];
                    var shown = 0;

                    all.forEach(function (c) {
                        if (filter !== 'all' && c.status !== filter) return;
                        if (c.latitude === null || c.latitude === undefined) return;
                        if (c.longitude === null || c.longitude === undefined) return;

                        var lat = Number(c.latitude);
                        var lng = Number(c.longitude);
                        if (!isFinite(lat) || !isFinite(lng)) return;

                        var color = colors[c.status] || colors.received;
                        shown++;
                        shownPoints.push([lat, lng]);

                        L.marker([lat, lng], {
                            icon: window.mapPinIcon(color),
                            title: c.title,
                            riseOnHover: true
                        })
                            .addTo(complaints)
                            .bindPopup(
                                '<strong>' + esc(c.title) + '</strong><br>' +
                                '<span style="color:var(--muted)">' + esc(c.reference_no) + ' · ' + esc(c.category) + '</span><br>' +
                                '<span style="color:var(--muted)">' + esc(c.location) + '</span>'
                            );
                    });

                    var badge = document.getElementById('mapShown');
                    if (badge) badge.textContent = shown + ' marker(s)';
                }

                function fitAll() {
                    window.mapFitBounds(map, shownPoints, CENTER, HOME_ZOOM);
                }

                document.querySelectorAll('[data-map-filter]').forEach(function (chip) {
                    chip.addEventListener('click', function () {
                        document.querySelectorAll('[data-map-filter]').forEach(function (c) {
                            c.classList.remove('active');
                            c.setAttribute('aria-pressed', 'false');
                        });
                        chip.classList.add('active');
                        chip.setAttribute('aria-pressed', 'true');
                        filter = chip.getAttribute('data-map-filter');
                        render();
                        fitAll();
                    });
                });

                var fitBtn = document.getElementById('adminMapFit');
                if (fitBtn) fitBtn.addEventListener('click', fitAll);

                window.pollUrl('{{ $complaintsUrl }}', function (data) {
                    all = Array.isArray(data) ? data : [];
                    render();
                    if (!initialFitDone) {
                        initialFitDone = true;
                        fitAll();
                    }
                }, 15000);

                window.pollUrl('{{ url('/api/map/points') }}', function (data) {
                    refreshColors();
                    points.clearLayers();
                    (Array.isArray(data) ? data : []).forEach(function (p) {
                        if (p.latitude === null || p.latitude === undefined) return;
                        if (p.longitude === null || p.longitude === undefined) return;

                        var lat = Number(p.latitude);
                        var lng = Number(p.longitude);
                        if (!isFinite(lat) || !isFinite(lng)) return;

                        L.circleMarker([lat, lng], {
                            radius: 5,
                            color: '#0b0907',
                            weight: 2,
                            fillColor: colors.point,
                            fillOpacity: .95
                        }).addTo(points).bindTooltip(p.label || 'Barangay point');
                    });
                }, 30000);
            });
        </script>
    @endpush
@endsection
