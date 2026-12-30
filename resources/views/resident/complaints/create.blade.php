@php
    $portal = 'resident';
@endphp
@extends('layouts.portal')

@section('title', 'File a Complaint — '.config('app.name'))
@section('topbar-title', 'File a Complaint')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">New report</span>
            <h1>File a complaint</h1>
            <p class="sub">Describe the concern, drop a pin, and the barangay will take it from there.</p>
        </div>
        <div class="row">
            <a href="{{ route('resident.complaints.index') }}" class="btn btn-ghost">
                <x-icon name="chevron" size="14" /> Back to complaints
            </a>
        </div>
    </div>

    <div class="grid grid-23">
        <form class="card" method="POST" action="{{ route('resident.complaints.store') }}" data-multistep>
            @csrf

            <div class="card-head">
                <h2 class="card-title"><x-icon name="edit" /> Complaint details</h2>
                <span class="badge badge-cyan">Draft</span>
            </div>

            <div class="card-body">
                {{-- Two steps keep the long form to a screenful at a time.
                     With JS off both fieldsets stay visible and the form submits
                     in one go as before. --}}
                <fieldset class="form-step" data-step-title="The concern">
                <div class="form-grid">
                    <div class="field span-2">
                        <label class="label" for="title">Title <span class="req">*</span></label>
                        <input class="input" id="title" name="title" maxlength="160"
                               value="{{ old('title') }}" placeholder="e.g. Uncollected garbage along Mabini Street">
                        @error('title')
                            <div class="error"><x-icon name="alert" size="13" /> {{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="category">Category <span class="req">*</span></label>
                        <select class="select" id="category" name="category">
                            <option value="">Select a category…</option>
                            @foreach ($categories as $key => $label)
                                <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('category')
                            <div class="error"><x-icon name="alert" size="13" /> {{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="priority">Priority <span class="req">*</span></label>
                        <select class="select" id="priority" name="priority">
                            <option value="">Select urgency…</option>
                            @foreach ($priorities as $key => $label)
                                <option value="{{ $key }}" @selected(old('priority') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="help">Urgent reports are escalated to the on-duty tanod immediately.</div>
                        @error('priority')
                            <div class="error"><x-icon name="alert" size="13" /> {{ $message }}</div>
                        @enderror
                    </div>
                </div>
                </fieldset>

                <fieldset class="form-step" data-step-title="Location &amp; details">
                <div class="form-grid">
                    <div class="field span-2">
                        <label class="label" for="location">Where did it happen? <span class="req">*</span></label>
                        <input class="input" id="location" name="location" maxlength="190"
                               value="{{ old('location') }}" placeholder="Street, landmark or purok — e.g. Near the covered court, Purok 3">
                        @error('location')
                            <div class="error"><x-icon name="alert" size="13" /> {{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field span-2">
                        <label class="label" for="description">What happened? <span class="req">*</span></label>
                        <textarea class="textarea" id="description" name="description" rows="6"
                                  placeholder="Give us the details: when it started, how often it happens, who is affected…">{{ old('description') }}</textarea>
                        <div class="help">Minimum 15 characters. Add dates and landmarks so our team can act faster.</div>
                        @error('description')
                            <div class="error"><x-icon name="alert" size="13" /> {{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="latitude">Latitude <span class="dim">(optional)</span></label>
                        <input class="input mono" id="latitude" name="latitude" inputmode="decimal"
                               value="{{ old('latitude') }}" placeholder="14.312700">
                        @error('latitude')
                            <div class="error"><x-icon name="alert" size="13" /> {{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="longitude">Longitude <span class="dim">(optional)</span></label>
                        <input class="input mono" id="longitude" name="longitude" inputmode="decimal"
                               value="{{ old('longitude') }}" placeholder="121.110300">
                        @error('longitude')
                            <div class="error"><x-icon name="alert" size="13" /> {{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field span-2">
                        <label class="label" for="pinPicker">Pin the exact spot on the map <span class="dim">(optional)</span></label>
                        <div class="map-wrap map-picker" id="pinPicker" role="application"
                             aria-label="Map. Click to drop a pin where the complaint happened."></div>
                        <div class="map-pick-hint">
                            <span class="dot"></span>
                            <span>Click the map to drop a pin. Drag the pin to adjust it. The latitude and longitude fields fill in for you.</span>
                        </div>
                    </div>
                </div>

                <div class="row" style="gap:.5rem;flex-wrap:wrap">
                    <button type="button" class="btn btn-info btn-sm" id="geoBtn">
                        <x-icon name="pin" size="14" /> Use my current location
                        <span class="tiny dim" style="font-weight:500">(fills the two fields above)</span>
                    </button>
                    <button type="button" class="btn btn-ghost btn-sm" id="pinClear">
                        <x-icon name="refresh" size="14" /> Clear pin
                    </button>
                </div>
                </fieldset>
            </div>

            <div class="card-foot form-final">
                <div class="row between">
                    <span class="tiny dim">Required fields are marked with an asterisk.</span>
                    <div class="row">
                        <button class="btn btn-primary" type="submit">
                            <x-icon name="send" /> Submit complaint
                        </button>
                    </div>
                </div>
            </div>
        </form>

        <div class="stack">
            <div class="card">
                <div class="card-head">
                    <h2 class="card-title"><x-icon name="clock" /> What happens next</h2>
                </div>
                <div class="card-body">
                    <div class="stack-sm">
                        <div class="queue-row"><span class="qn">1</span><span class="grow">Complaint is logged and you receive a CMP reference number.</span></div>
                        <div class="queue-row"><span class="qn">2</span><span class="grow">The barangay desk assesses and assigns an action officer.</span></div>
                        <div class="queue-row"><span class="qn">3</span><span class="grow">You see every status update on your complaint tracker.</span></div>
                        <div class="queue-row"><span class="qn">4</span><span class="grow">Resolution notes and remarks are posted for your review.</span></div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h2 class="card-title"><x-icon name="info" /> Priority guide</h2>
                </div>
                <div class="card-body">
                    <div class="detail-list">
                        <div class="d"><dt><span class="badge badge-rose">Urgent</span></dt><dd>Immediate threat to life, safety or property</dd></div>
                        <div class="d"><dt><span class="badge badge-amber">High</span></dt><dd>Affecting many households right now</dd></div>
                        <div class="d"><dt><span class="badge badge-blue">Medium</span></dt><dd>Recurring issue that needs scheduling</dd></div>
                        <div class="d"><dt><span class="badge badge-neutral">Low</span></dt><dd>Minor concern, can wait for regular action</dd></div>
                    </div>
                    <hr class="divider">
                    <div class="pin-note"><x-icon name="info" size="14" /> For crimes in progress call 911 or the barangay hotline first.</div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
@endpush

@push('scripts')
<script src="{{ asset('vendor/leaflet/leaflet.js') }}" defer></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var btn = document.getElementById('geoBtn');
        var clearBtn = document.getElementById('pinClear');
        var latIn = document.getElementById('latitude');
        var lngIn = document.getElementById('longitude');
        var host = document.getElementById('pinPicker');

        var HOME = [
            {{ auth()->user()?->barangay?->latitude ?? \App\Models\Barangay::CITY_CENTER[0] }},
            {{ auth()->user()?->barangay?->longitude ?? \App\Models\Barangay::CITY_CENTER[1] }}
        ];
        var HOME_ZOOM = {{ auth()->user()?->barangay ? 14 : \App\Models\Barangay::CITY_ZOOM }};

        var map = null;
        var pin = null;

        function readCoords() {
            if (!latIn || !lngIn) return null;
            var lat = parseFloat(latIn.value);
            var lng = parseFloat(lngIn.value);
            if (!isFinite(lat) || !isFinite(lng)) return null;
            if (lat < -90 || lat > 90 || lng < -180 || lng > 180) return null;
            return [lat, lng];
        }

        function writeCoords(lat, lng) {
            if (latIn) latIn.value = Number(lat).toFixed(6);
            if (lngIn) lngIn.value = Number(lng).toFixed(6);
        }

        function placePin(latlng, pan) {
            if (!map) return;
            if (!pin) {
                pin = L.marker(latlng, {
                    icon: window.mapPinIcon(window.cssVar('--primary', '#ffe600')),
                    draggable: true,
                    title: 'Complaint location pin'
                }).addTo(map);
                pin.on('dragend', function () {
                    var p = pin.getLatLng();
                    writeCoords(p.lat, p.lng);
                });
            } else {
                pin.setLatLng(latlng);
            }
            writeCoords(latlng.lat, latlng.lng);
            if (pan) map.panTo(latlng, { animate: true });
        }

        /* Build the map only when its container has a real size. The fieldset
           starts hidden inside the multi-step form, so the map waits until
           the form shows this step instead of starting in a zero-height box. */
        function initMap() {
            if (map || !host || typeof L === 'undefined') return;
            if (!host.getBoundingClientRect().height) return;

            var start = readCoords();
            map = L.map(host, { scrollWheelZoom: false, fadeAnimation: false }).setView(start || HOME, start ? 16 : HOME_ZOOM);
            window.mapTiles(map);
            L.control.scale({ imperial: false, position: 'bottomleft' }).addTo(map);

            map.on('click', function (e) {
                placePin(e.latlng, false);
            });

            if (start) placePin(L.latLng(start[0], start[1]), false);
        }

        if (host && typeof L !== 'undefined') {
            initMap();

            [latIn, lngIn].forEach(function (input) {
                if (!input) return;
                input.addEventListener('input', function () {
                    var coords = readCoords();
                    if (coords && map) placePin(L.latLng(coords[0], coords[1]), false);
                });
            });

            if (window.ResizeObserver) {
                new ResizeObserver(function () {
                    if (!map) initMap();
                    else map.invalidateSize();
                }).observe(host);
            }

            var form = host.closest('form');
            if (form) {
                form.addEventListener('step:shown', function () {
                    if (!map) initMap();
                    else map.invalidateSize();
                });
            }
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                if (latIn) latIn.value = '';
                if (lngIn) lngIn.value = '';
                if (map && pin) {
                    map.removeLayer(pin);
                    pin = null;
                    map.setView(HOME, HOME_ZOOM);
                }
                window.toast && window.toast('Pin cleared.', 'info');
            });
        }

        if (!btn) return;

        btn.addEventListener('click', function () {
            if (!navigator.geolocation) {
                window.toast && window.toast('Your browser does not support location capture.', 'error');
                return;
            }

            btn.disabled = true;

            navigator.geolocation.getCurrentPosition(function (pos) {
                var lat = pos.coords.latitude;
                var lng = pos.coords.longitude;
                writeCoords(lat, lng);
                if (map) {
                    var here = L.latLng(lat, lng);
                    placePin(here, true);
                    map.setView(here, Math.max(map.getZoom(), 16));
                }
                btn.disabled = false;
                window.toast && window.toast('Location captured and pinned on the map.', 'success');
            }, function () {
                btn.disabled = false;
                window.toast && window.toast('Location unavailable — click the map or type the coordinates.', 'error');
            }, { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 });
        });
    });
</script>
@endpush
