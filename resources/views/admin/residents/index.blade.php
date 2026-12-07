@php $portal = 'admin'; @endphp
@extends('layouts.portal')

@section('title', 'Resident lookup — '.config('app.name'))
@section('topbar-title', 'Resident')

@section('content')
    @php
        $currentPage = $residents->currentPage();
        $lastPage = $residents->lastPage();
        $windowStart = max(1, $currentPage - 2);
        $windowEnd = min($lastPage, $currentPage + 2);
    @endphp

    <div class="page-head">
        <div>
            <span class="eyebrow">Records</span>
            <h1>Resident lookup</h1>
            <p class="sub">One resident, everything on file: identity, QR code and every desk they have touched.</p>
        </div>
        <span class="badge badge-neutral">{{ $scopeLabel }}</span>
    </div>

    <section class="card">
        <form method="GET" data-filter-ajax action="{{ route('admin.residents.index') }}">
            <div class="toolbar">
                <div class="search-box grow">
                    <input id="q" type="search" name="q" class="input"
                        placeholder="Name, e-mail, mobile number or RES-… code"
                        value="{{ $term }}" autofocus>
                </div>

                <button type="submit" class="btn btn-primary"><x-icon name="search" size="15" /> Search</button>

                @if ($term !== '')
                    <a href="{{ route('admin.residents.index') }}" class="btn btn-ghost">Reset</a>
                @endif

                <span class="small dim grow right" data-result-count>{{ $residents->total() }} resident(s)</span>
            </div>

            {{-- A scanned code jumps straight to the profile, so on this page
                 the camera is a shortcut rather than a verification step. --}}
            @include('partials.qr-scanner', ['input' => 'q', 'submit' => true])
        </form>

        @if ($residents->isEmpty())
            <div class="empty">
                <div class="ico"><x-icon name="users" size="22" /></div>
                <h3>No resident found</h3>
                <p>
                    @if ($term !== '')
                        Nothing matches “{{ $term }}”. Check the spelling, or scan the QR code on their ID.
                    @else
                        No residents are on file for this barangay yet.
                    @endif
                </p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Resident</th>
                            <th scope="col">Barangay</th>
                            <th scope="col">Contact</th>
                            <th scope="col">On file</th>
                            <th scope="col"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($residents as $resident)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.residents.show', $resident) }}" class="user-pill" style="text-decoration:none">
                                        <span class="avatar neutral">{{ $resident->initials }}</span>
                                        <span>
                                            <span class="nm">{{ $resident->name }}</span>
                                            <span class="rl">{{ $resident->purok ?: 'No purok on file' }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td class="small">{{ $resident->barangay?->name ?? '—' }}</td>
                                <td class="small dim">{{ $resident->phone ?: $resident->email }}</td>
                                <td class="nowrap">
                                    <div class="row" style="gap:.4rem">
                                        <span class="badge badge-rose" title="Complaints filed">{{ $resident->complaints_count }} reports</span>
                                        <span class="badge badge-violet" title="Document requests">{{ $resident->requests_count }} docs</span>
                                        <span class="badge badge-blue" title="Appointments">{{ $resident->appointments_count }} appts</span>
                                    </div>
                                </td>
                                <td class="right nowrap">
                                    <a href="{{ route('admin.residents.show', $resident) }}" class="btn btn-sm btn-info">
                                        <x-icon name="eye" size="14" /> Open
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($residents->hasPages())
                <div class="card-foot">
                    <nav class="pagination mt-0">
                        @if ($residents->onFirstPage())
                            <span class="dim">&lsaquo;</span>
                        @else
                            <a href="{{ $residents->previousPageUrl() }}">&lsaquo;</a>
                        @endif

                        @if ($windowStart > 1)
                            <a href="{{ $residents->url(1) }}">1</a>
                            @if ($windowStart > 2)<span class="dim">…</span>@endif
                        @endif

                        @for ($i = $windowStart; $i <= $windowEnd; $i++)
                            @if ($i === $currentPage)
                                <span class="active">{{ $i }}</span>
                            @else
                                <a href="{{ $residents->url($i) }}">{{ $i }}</a>
                            @endif
                        @endfor

                        @if ($windowEnd < $lastPage)
                            @if ($windowEnd < $lastPage - 1)<span class="dim">…</span>@endif
                            <a href="{{ $residents->url($lastPage) }}">{{ $lastPage }}</a>
                        @endif

                        @if ($residents->hasMorePages())
                            <a href="{{ $residents->nextPageUrl() }}">&rsaquo;</a>
                        @else
                            <span class="dim">&rsaquo;</span>
                        @endif
                    </nav>
                </div>
            @endif
        @endif
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/qr-scan.js') }}?v={{ @filemtime(public_path('js/qr-scan.js')) }}"></script>
@endpush
