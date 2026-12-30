@php
    $portal = 'resident';
@endphp
@extends('layouts.portal')

@section('title', 'Barangay Map — '.config('app.name'))
@section('topbar-title', 'Barangay Map')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Situation map</span>
            <h1>Barangay map</h1>
            <p class="sub">Live pins for reported concerns and community landmarks around the barangay centre.</p>
        </div>
        <div class="row">
            <a href="{{ route('resident.complaints.create') }}" class="btn btn-primary">
                <x-icon name="pin" /> Report a location
            </a>
        </div>
    </div>

    <div class="grid grid-23">
        <div class="stack">
            <div class="card">
                <div class="card-head">
                    <h2 class="card-title"><x-icon name="map" /> Community situation map</h2>
                    <span class="badge badge-cyan"><x-icon name="refresh" size="13" /> Auto-refreshing</span>
                </div>
                <div class="card-body">
                    <div class="map-toolbar">
                        <div class="row" style="gap:.4rem" role="group" aria-label="Map area">
                            @if ($focusBarangay)
                                <button type="button" class="chip active" data-area="barangay" aria-pressed="true">
                                    {{ $focusBarangay['short'] }} only
                                </button>
                                <button type="button" class="chip" data-area="city" aria-pressed="false">
                                    Whole city
                                </button>
                            @endif
                        </div>
                        <button type="button" class="btn btn-sm btn-ghost" id="mapFit">
                            <x-icon name="layers" size="14" /> Fit all pins
                        </button>
                    </div>

                    <div class="map-wrap" id="map"></div>

                    <div class="map-legend">
                        <span><i style="background:#fb7185"></i> Urgent &amp; high priority reports</span>
                        <span><i style="background:#fb923c"></i> Medium priority reports</span>
                        <span><i style="background:#60a5fa"></i> Low priority reports</span>
                        <span><i style="background:#ff5a4f"></i> Barangay centre</span>
                        <span><i style="background:#34d399"></i> Community point</span>
                    </div>
                </div>
            </div>

            <div class="alert alert-info">
                <x-icon name="info" size="16" />
                <div>
                    <strong>Tap a pin</strong>
                    <p class="small mb-0">Each complaint pin opens its reference number, category and current status. The list on the right stays in sync with the map.</p>
                </div>
            </div>
        </div>

        <div class="stack">
            <div class="card">
                <div class="card-head">
                    <h2 class="card-title"><x-icon name="alert" /> Nearby complaints</h2>
                    <span class="badge badge-cyan" id="pinCount">…</span>
                </div>
                <div class="card-body">
                    <div class="stack-sm" id="mapList">
                        <div class="empty">
                            <div class="ico"><x-icon name="pin" size="26" /></div>
                            <h3>Loading pins…</h3>
                            <p>Fetching the latest reports from the barangay map.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h2 class="card-title"><x-icon name="layers" /> Map notes</h2>
                </div>
                <div class="card-body">
                    <div class="detail-list">
                        <div class="d"><dt>Centre</dt><dd>{{ $focusBarangay['label'] ?? 'Santa Rosa City, Laguna' }}</dd></div>
                        <div class="d"><dt>Zoom</dt><dd class="mono" id="mapZoom">{{ (int) $zoom }} &middot; {{ $focusBarangay ? 'barangay view' : 'city view' }}</dd></div>
                        <div class="d"><dt>Refresh</dt><dd>Every 30 seconds</dd></div>
                        <div class="d"><dt>Data source</dt><dd>Resident complaints</dd></div>
                    </div>
                    <hr class="divider">
                    <a href="{{ route('resident.complaints.index') }}" class="btn btn-block">
                        <x-icon name="alert" /> Track my complaints
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
<style>
    #mapList .queue-row { cursor: pointer; }
    #mapList .queue-row.is-active { border-color: var(--primary); background: var(--panel-3); }
</style>
@endpush

@push('scripts')
<script src="{{ asset('vendor/leaflet/leaflet.js') }}" defer></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var host = document.getElementById('map');
        if (!host || typeof L === 'undefined') return;

        var CENTER = [{{ $latitude }}, {{ $longitude }}];
        var HOME_ZOOM = {{ (int) $zoom }};
        var CITY_CENTER = [{{ \App\Models\Barangay::CITY_CENTER[0] }}, {{ \App\Models\Barangay::CITY_CENTER[1] }}];
        var CITY_ZOOM = {{ \App\Models\Barangay::CITY_ZOOM }};
        var FOCUS = @json($focusBarangay);
        var area = FOCUS ? 'barangay' : 'city';

        var esc = function (value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        };

        var statusClass = function (status) {
            var map = {
                received: 'badge-cyan', pending: 'badge-cyan', waiting: 'badge-cyan',
                in_progress: 'badge-amber', under_review: 'badge-amber', confirmed: 'badge-amber',
                serving: 'badge-amber', called: 'badge-amber', ready_for_release: 'badge-amber',
                resolved: 'badge-green', approved: 'badge-green', done: 'badge-green', released: 'badge-green',
                closed: 'badge-rose', rejected: 'badge-rose', cancelled: 'badge-rose', no_show: 'badge-rose', skipped: 'badge-rose',
                on_hold: 'badge-violet', claimed: 'badge-violet'
            };
            return map[status] || 'badge-neutral';
        };

        var priorityColor = function (priority) {
            if (priority === 'urgent' || priority === 'high') return '#fb7185';
            if (priority === 'medium') return '#fb923c';
            return '#60a5fa';
        };

        var map = L.map(host, { scrollWheelZoom: false, fadeAnimation: false }).setView(CENTER, HOME_ZOOM);
        window.mapTiles(map);
        L.control.scale({ imperial: false, position: 'bottomleft' }).addTo(map);

        /* Centre marker: the resident's barangay hall, or the city centre
           when the resident has no barangay on file. */
        var centreLatLng = FOCUS ? [Number(FOCUS.lat), Number(FOCUS.lng)] : CITY_CENTER;
        var centreName = FOCUS ? FOCUS.label + ' Barangay Hall' : 'Santa Rosa City Centre';
        L.circleMarker(centreLatLng, {
            radius: 9,
            color: '#ff5a4f',
            weight: 3,
            fillColor: '#ff5a4f',
            fillOpacity: 0.4
        }).addTo(map).bindPopup('<strong>' + esc(centreName) + '</strong><br><span class="muted">' + (FOCUS ? 'Barangay centre' : 'City centre') + '</span>');

        var complaintLayer = L.layerGroup().addTo(map);
        var placeLayer = L.layerGroup().addTo(map);
        var markersById = {};
        var allRows = [];
        var placePoints = [];
        var lastPinPoints = [];
        var initialFitDone = false;

        var visibleRows = function () {
            if (area === 'barangay' && FOCUS) {
                return allRows.filter(function (row) {
                    return Number(row.barangay_id) === Number(FOCUS.id);
                });
            }
            return allRows.slice();
        };

        var setActiveRow = function (id) {
            var list = document.getElementById('mapList');
            if (!list) return;
            list.querySelectorAll('[data-pin]').forEach(function (node) {
                node.classList.toggle('is-active', node.getAttribute('data-pin') === String(id));
            });
        };

        var updateZoomLabel = function () {
            var label = document.getElementById('mapZoom');
            if (!label) return;
            var view = (area === 'barangay' && FOCUS) ? FOCUS.short + ' view' : 'city view';
            label.textContent = map.getZoom() + ' · ' + view;
        };

        var renderPins = function () {
            complaintLayer.clearLayers();
            markersById = {};
            lastPinPoints = [];

            var rows = visibleRows();
            var list = document.getElementById('mapList');
            var count = document.getElementById('pinCount');
            if (count) count.textContent = rows.length + ' pinned';

            if (!list) return;

            rows.forEach(function (row) {
                if (row.latitude == null || row.longitude == null) return;

                var lat = Number(row.latitude);
                var lng = Number(row.longitude);
                if (!isFinite(lat) || !isFinite(lng)) return;

                var color = priorityColor(row.priority);
                var marker = L.marker([lat, lng], {
                    icon: window.mapPinIcon(color),
                    title: row.title,
                    riseOnHover: true
                });

                marker.bindPopup(
                    '<strong>' + esc(row.title) + '</strong><br>' +
                    '<span class="mono dim">' + esc(row.reference_no) + '</span><br>' +
                    esc(row.location) + '<br>' +
                    '<span class="badge ' + statusClass(row.status) + '">' + esc(String(row.status).replace(/_/g, ' ')) + '</span>'
                );
                marker.on('click', function () { setActiveRow(row.id); });
                marker.addTo(complaintLayer);

                markersById[row.id] = marker;
                lastPinPoints.push([lat, lng]);
            });

            if (!rows.length) {
                list.innerHTML = '<div class="empty">' +
                    '<div class="ico"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg></div>' +
                    '<h3>No pinned complaints</h3>' +
                    '<p>' + (area === 'barangay' && FOCUS
                        ? 'Reports with coordinates in ' + esc(FOCUS.short) + ' appear here as soon as residents file them.'
                        : 'Reports with coordinates appear here as soon as residents file them.') + '</p>' +
                    '</div>';
                return;
            }

            list.innerHTML = rows.map(function (row) {
                return '<div class="queue-row" data-pin="' + esc(row.id) + '">' +
                    '<span class="grow col">' +
                        '<span class="bold small">' + esc(row.title) + '</span>' +
                        '<span class="tiny dim">' + esc(row.reference_no) + ' · ' + esc(row.location) + '</span>' +
                    '</span>' +
                    '<span class="badge ' + statusClass(row.status) + '">' + esc(String(row.status).replace(/_/g, ' ')) + '</span>' +
                    '</div>';
            }).join('');

            list.querySelectorAll('[data-pin]').forEach(function (node) {
                node.addEventListener('click', function () {
                    var marker = markersById[node.getAttribute('data-pin')];
                    if (!marker) return;
                    setActiveRow(node.getAttribute('data-pin'));
                    map.flyTo(marker.getLatLng(), Math.max(map.getZoom(), 16), { duration: 0.55 });
                    marker.openPopup();
                });
            });
        };

        var fitAll = function () {
            var points = lastPinPoints.slice();
            if (area === 'city') {
                points = points.concat(placePoints);
            }
            if (area === 'barangay' && FOCUS) {
                points.push(centreLatLng);
                window.mapFitBounds(map, points, centreLatLng, 15);
            } else {
                window.mapFitBounds(map, points, CITY_CENTER, CITY_ZOOM);
            }
            updateZoomLabel();
        };

        document.querySelectorAll('[data-area]').forEach(function (chip) {
            chip.addEventListener('click', function () {
                var next = chip.getAttribute('data-area');
                if (next === area) return;
                area = next;
                document.querySelectorAll('[data-area]').forEach(function (other) {
                    var on = other === chip;
                    other.classList.toggle('active', on);
                    other.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                renderPins();
                fitAll();
            });
        });

        var fitBtn = document.getElementById('mapFit');
        if (fitBtn) fitBtn.addEventListener('click', fitAll);

        window.pollUrl('{{ url('/api/map/complaints') }}', function (rows) {
            if (!Array.isArray(rows)) return;
            allRows = rows;
            renderPins();
            if (!initialFitDone) {
                initialFitDone = true;
                fitAll();
            }
        }, 30000);

        fetch('{{ url('/api/map/points') }}', { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : []; })
            .then(function (points) {
                if (!Array.isArray(points)) return;

                placeLayer.clearLayers();
                placePoints = [];

                points.forEach(function (point) {
                    if (point.latitude == null || point.longitude == null) return;

                    var lat = Number(point.latitude);
                    var lng = Number(point.longitude);
                    if (!isFinite(lat) || !isFinite(lng)) return;

                    var marker = L.circleMarker([lat, lng], {
                        radius: 6,
                        color: '#0b0907',
                        weight: 2,
                        fillColor: '#34d399',
                        fillOpacity: 0.95
                    });

                    marker.bindPopup('<strong>' + esc(point.label) + '</strong><br><span class="muted">' + esc(point.type || 'community point') + '</span>');
                    marker.addTo(placeLayer);
                    placePoints.push([lat, lng]);
                });
            })
            .catch(function () {});

        map.on('zoomend', updateZoomLabel);

        setTimeout(function () { map.invalidateSize(); }, 300);
    });
</script>
@endpush
