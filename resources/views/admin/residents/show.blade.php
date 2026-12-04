@php $portal = 'admin'; @endphp
@extends('layouts.portal')

@section('title', $resident->name.' — '.config('app.name'))
@section('topbar-title', 'Resident')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Resident record</span>
            <h1>{{ $resident->name }}</h1>
            <p class="sub">
                {{ $resident->barangay?->name ?? 'Barangay not set' }}@if ($resident->purok) &middot; {{ $resident->purok }}@endif
                &middot; on file since {{ $resident->created_at->format('M j, Y') }}
            </p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.users.index', ['q' => $resident->name]) }}" class="btn btn-ghost">Account roster</a>
            <button type="button" class="btn" onclick="window.print()">
                <x-icon name="printer" size="16" /> Print
            </button>
        </div>
    </div>

    <div class="grid grid-23 mb-3">
        <section class="card">
            <div class="card-body lookup-identity">
                <div class="qr-plate">{!! $qrSvg !!}</div>
                <div class="grow">
                    <div class="kv">
                        <div><span class="k">Purok</span><span class="v">{{ $resident->purok ?: '—' }}</span></div>
                        <div><span class="k">Barangay</span><span class="v">{{ $resident->barangay?->name ?? '—' }}</span></div>
                        <div><span class="k">Mobile</span><span class="v">{{ $resident->phone ?: '—' }}</span></div>
                        <div><span class="k">E-mail</span><span class="v">{{ $resident->email }}</span></div>
                        <div><span class="k">QR code</span><span class="v"><code class="qr-code">{{ $resident->qr_code }}</code></span></div>
                        <div>
                            <span class="k">Registered at</span>
                            <span class="v">
                                @if ($resident->latitude && $resident->longitude)
                                    <a href="https://www.google.com/maps?q={{ $resident->latitude }},{{ $resident->longitude }}"
                                       target="_blank" rel="noopener">
                                        {{ number_format($resident->latitude, 5) }}, {{ number_format($resident->longitude, 5) }}
                                    </a>
                                @else
                                    —
                                @endif
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-body">
                <h3 style="margin-top:0">On file</h3>
                <div class="kv">
                    <div><span class="k">Complaints</span><span class="v">{{ $counts['complaints'] }}</span></div>
                    <div><span class="k">Document requests</span><span class="v">{{ $counts['requests'] }}</span></div>
                    <div><span class="k">Appointments</span><span class="v">{{ $counts['appointments'] }}</span></div>
                    <div><span class="k">Queue tickets</span><span class="v">{{ $counts['queue'] }}</span></div>
                    <div><span class="k">Ayuda records</span><span class="v">{{ $counts['assistance'] }}</span></div>
                    <div><span class="k">Event registrations</span><span class="v">{{ $counts['events'] }}</span></div>
                    <div><span class="k">Emergency reports</span><span class="v">{{ $counts['emergency'] }}</span></div>
                </div>
            </div>
        </section>
    </div>

    <div class="grid grid-2 mb-3">
        {{-- ---- complaints ---- --}}
        <section class="card">
            <div class="card-body">
                <h3 style="margin-top:0">Recent complaints</h3>
                @forelse ($complaints as $complaint)
                    <div class="row" style="justify-content:space-between; gap:1rem; padding:.55rem 0; border-bottom:1px solid var(--border)">
                        <div>
                            <a href="{{ route('admin.complaints.show', $complaint) }}">{{ $complaint->title }}</a>
                            <div class="tiny dim">{{ $complaint->created_at->format('M j, Y') }} &middot; {{ \Illuminate\Support\Str::headline($complaint->status) }}</div>
                        </div>
                        <span class="tiny dim nowrap">{{ $complaint->reference_no }}</span>
                    </div>
                @empty
                    <p class="small dim">Nothing filed.</p>
                @endforelse
            </div>
        </section>

        {{-- ---- document requests ---- --}}
        <section class="card">
            <div class="card-body">
                <h3 style="margin-top:0">Recent document requests</h3>
                @forelse ($requests as $document)
                    <div class="row" style="justify-content:space-between; gap:1rem; padding:.55rem 0; border-bottom:1px solid var(--border)">
                        <div>
                            <a href="{{ route('admin.requests.show', $document) }}">{{ $document->doc_type }}</a>
                            <div class="tiny dim">{{ $document->created_at->format('M j, Y') }} &middot; {{ \Illuminate\Support\Str::headline($document->status) }}</div>
                        </div>
                        <span class="tiny dim nowrap">{{ $document->reference_no }}</span>
                    </div>
                @empty
                    <p class="small dim">Nothing requested yet.</p>
                @endforelse
            </div>
        </section>

        {{-- ---- appointments ---- --}}
        <section class="card">
            <div class="card-body">
                <h3 style="margin-top:0">Recent appointments</h3>
                @forelse ($appointments as $appointment)
                    <div class="row" style="justify-content:space-between; gap:1rem; padding:.55rem 0; border-bottom:1px solid var(--border)">
                        <div>
                            <span>{{ $appointment->subject }}</span>
                            <div class="tiny dim">
                                {{ $appointment->appointment_date?->format('M j, Y') ?? 'No date' }}
                                @if ($appointment->time_slot) &middot; {{ $appointment->time_slot }} @endif
                                &middot; {{ \Illuminate\Support\Str::headline($appointment->status) }}
                            </div>
                        </div>
                        <span class="tiny dim nowrap">{{ $appointment->reference_no }}</span>
                    </div>
                @empty
                    <p class="small dim">No appointments.</p>
                @endforelse
            </div>
        </section>

        {{-- ---- assistance ---- --}}
        <section class="card">
            <div class="card-body">
                <h3 style="margin-top:0">Ayuda</h3>
                @forelse ($beneficiaries as $beneficiary)
                    <div class="row" style="justify-content:space-between; gap:1rem; padding:.55rem 0; border-bottom:1px solid var(--border)">
                        <div>
                            <a href="{{ route('admin.assistance.show', $beneficiary->assistance_program_id) }}">{{ $beneficiary->program?->title ?? 'Program' }}</a>
                            <div class="tiny dim">{{ \Illuminate\Support\Str::headline($beneficiary->status) }}@if ($beneficiary->claimed_at) &middot; claimed {{ $beneficiary->claimed_at->format('M j, Y') }}@endif</div>
                        </div>
                        <span class="tiny dim nowrap">{{ $beneficiary->reference_no }}</span>
                    </div>
                @empty
                    <p class="small dim">Not on any assistance list.</p>
                @endforelse
            </div>
        </section>

        {{-- ---- events ---- --}}
        <section class="card">
            <div class="card-body">
                <h3 style="margin-top:0">Events</h3>
                @forelse ($registrations as $registration)
                    <div class="row" style="justify-content:space-between; gap:1rem; padding:.55rem 0; border-bottom:1px solid var(--border)">
                        <div>
                            <a href="{{ route('admin.events.show', $registration->event_id) }}">{{ $registration->event?->title ?? 'Event' }}</a>
                            <div class="tiny dim">{{ \Illuminate\Support\Str::headline($registration->status) }}@if ($registration->attended_at) &middot; attended {{ $registration->attended_at->format('M j, Y') }}@endif</div>
                        </div>
                        <span class="tiny dim nowrap">{{ $registration->reference_no }}</span>
                    </div>
                @empty
                    <p class="small dim">No event registrations.</p>
                @endforelse
            </div>
        </section>

        {{-- ---- emergency ---- --}}
        <section class="card">
            <div class="card-body">
                <h3 style="margin-top:0">Emergency reports</h3>
                @forelse ($emergency as $report)
                    <div class="row" style="justify-content:space-between; gap:1rem; padding:.55rem 0; border-bottom:1px solid var(--border)">
                        <div>
                            <a href="{{ route('admin.emergency.show', $report) }}">{{ \Illuminate\Support\Str::headline($report->category) }}</a>
                            <div class="tiny dim">{{ $report->created_at->format('M j, Y') }} &middot; {{ \Illuminate\Support\Str::headline($report->status) }}</div>
                        </div>
                        <span class="tiny dim nowrap">{{ $report->reference_no }}</span>
                    </div>
                @empty
                    <p class="small dim">No emergency reports.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection

@push('styles')
    <style>
        /* The code is long and must wrap rather than push the card wider. */
        .lookup-identity .qr-code { font-size: .72rem; }
    </style>
@endpush
