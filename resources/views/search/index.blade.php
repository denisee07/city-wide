@php
    $portal = auth()->user()->isOfficial() ? 'admin' : 'resident';
@endphp
@extends('layouts.portal')

@section('title', 'Search — '.config('app.name'))
@section('topbar-title', 'Search')

@section('content')
    @php
        $isOfficial = $portal === 'admin';

        /* Quick links: the pages people look for most, so a search that
           finds nothing still has somewhere to go. */
        $shortcuts = $isOfficial
            ? [
                ['label' => 'Open complaints', 'icon' => 'alert', 'url' => route('admin.complaints.index')],
                ['label' => 'Document requests', 'icon' => 'file', 'url' => route('admin.requests.index')],
                ['label' => 'Queue board', 'icon' => 'ticket', 'url' => route('admin.queue.index')],
                ['label' => 'Accounts', 'icon' => 'users', 'url' => route('admin.users.index')],
                ['label' => 'Announcements', 'icon' => 'megaphone', 'url' => route('admin.announcements.index')],
                ['label' => 'All barangays', 'icon' => 'map', 'url' => route('admin.barangays.index')],
            ]
            : [
                ['label' => 'File a complaint', 'icon' => 'plus', 'url' => route('resident.complaints.create')],
                ['label' => 'Request a certificate', 'icon' => 'file', 'url' => route('resident.documents.create')],
                ['label' => 'Book an appointment', 'icon' => 'calendar', 'url' => route('resident.appointments.create')],
                ['label' => 'Take a number', 'icon' => 'ticket', 'url' => route('resident.queue.index')],
                ['label' => 'Announcements', 'icon' => 'megaphone', 'url' => route('resident.announcements.index')],
                ['label' => 'My profile', 'icon' => 'user', 'url' => route('resident.profile.edit')],
            ];
    @endphp

    <div class="page-head">
        <div>
            <span class="eyebrow">Global search</span>
            <h1>Find anything</h1>
            <p class="sub">
                @if ($isOfficial)
                    Search complaints, residents, document requests, announcements and job posts in one place.
                @else
                    Search your requests, appointments and public services in one place.
                @endif
            </p>

            <form class="search-hero" method="GET" action="{{ route('search') }}" role="search">
                <div class="search-box">
                    <input type="search" name="q" class="input" value="{{ $query }}"
                           placeholder="Try a reference number, a name or a service…"
                           aria-label="Search services and records" autofocus>
                </div>
                <button type="submit" class="btn btn-primary">
                    <x-icon name="search" size="15" /> Search
                </button>
                @if ($query !== '')
                    <a href="{{ route('search') }}" class="btn btn-ghost">Clear</a>
                @endif
            </form>
        </div>
    </div>

    @if ($query === '')
        <section class="card mb-3">
            <div class="card-head">
                <h2 class="card-title"><x-icon name="compass" /> Where do you want to start?</h2>
            </div>
            <div class="card-body">
                <p class="small muted">Type at least two letters above, or open one of the common pages below.</p>
                <div class="quick-links">
                    @foreach ($shortcuts as $shortcut)
                        <a href="{{ $shortcut['url'] }}" class="chip">
                            <x-icon name="{{ $shortcut['icon'] }}" size="14" /> {{ $shortcut['label'] }}
                        </a>
                    @endforeach
                </div>
                <hr class="divider">
                <p class="tiny dim mb-0">
                    Tip: a reference number such as CMP-2026-0001 finds one exact request.
                </p>
            </div>
        </section>
    @elseif (mb_strlen($query) < 2)
        <div class="alert alert-info">
            <x-icon name="info" size="16" />
            <div>
                <strong>Type one more letter.</strong>
                <p class="small mb-0">Search needs at least two letters to find matches.</p>
            </div>
        </div>
    @elseif ($total === 0)
        <section class="card">
            <div class="empty">
                <div class="ico"><x-icon name="search" size="22" /></div>
                <h3>No match for “{{ $query }}”</h3>
                <p>
                    Check the spelling, or try a shorter word. You can also open one of the common pages below.
                </p>
                <div class="quick-links" style="justify-content:center">
                    @foreach ($shortcuts as $shortcut)
                        <a href="{{ $shortcut['url'] }}" class="chip">
                            <x-icon name="{{ $shortcut['icon'] }}" size="14" /> {{ $shortcut['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @else
        <p class="small muted mb-2" role="status">
            {{ $total }} {{ \Illuminate\Support\Str::plural('result', $total) }} for “{{ $query }}”
        </p>

        @foreach ($groups as $group)
            <section class="card mb-3">
                <div class="card-head">
                    <h2 class="card-title">
                        <x-icon name="{{ $group['icon'] }}" />
                        {{ $group['label'] }}
                    </h2>
                    <span class="badge badge-neutral">{{ count($group['items']) }}</span>
                </div>
                <div class="list">
                    @foreach ($group['items'] as $item)
                        <a class="list-item search-hit" href="{{ $item['url'] }}">
                            <div class="grow">
                                <div class="bold small">{{ $item['title'] }}</div>
                                <div class="tiny dim">{{ \Illuminate\Support\Str::limit($item['meta'], 110) }}</div>
                            </div>
                            @if (! empty($item['status']))
                                <span class="badge badge-neutral">{{ $item['status'] }}</span>
                            @endif
                            <x-icon name="chevron" size="15" class="dim" />
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
    @endif
@endsection
