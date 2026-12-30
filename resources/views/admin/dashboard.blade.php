@php
    $portal = 'admin';
@endphp
@extends('layouts.portal')

@section('title', 'Dashboard — '.config('app.name'))
@section('topbar-title', 'Dashboard')

@section('content')
    @php
        $statusBadge = \App\Enums\ComplaintStatus::badges();
        $statusLabels = \App\Enums\ComplaintStatus::options();
        $priorityBadge = \App\Http\Controllers\Admin\ComplaintController::PRIORITY_BADGES;
        $priorityLabels = \App\Http\Controllers\Admin\ComplaintController::PRIORITIES;
        $peakBar = $peakBar ?? collect($bars)->sortByDesc('count')->first() ?? [
            'key' => 'received',
            'label' => $statusLabels['received'] ?? 'Received',
            'count' => 0,
        ];

        /* The city office runs 18 barangays, so its dashboard leads with the
           city; a barangay official leads with their own barangay. */
        $cityPulse = $cityPulse ?? null;
        $isCityWide = $cityPulse !== null;
    @endphp

    <div class="page-head">
        <div>
            <span class="eyebrow">Command centre</span>
            <h1>{{ $isCityWide ? 'City overview' : 'Barangay overview' }}</h1>
            <p class="sub">
                @if ($isCityWide)
                    All 18 barangays at a glance — {{ now()->format('l, F j, Y') }}.
                @else
                    Live snapshot of cases, transactions and the queue — {{ now()->format('l, F j, Y') }}.
                @endif
            </p>
        </div>
        <div class="row">
            <a href="{{ route('admin.queue.index') }}" class="btn">
                <x-icon name="ticket" size="16" /> Queue board
            </a>
            @if ($isCityWide)
                <a href="{{ route('admin.barangays.index') }}" class="btn">
                    <x-icon name="map" size="16" /> All barangays
                </a>
            @endif
            <a href="{{ route('admin.announcements.create') }}" class="btn btn-primary">
                <x-icon name="plus" size="16" /> New announcement
            </a>
        </div>
    </div>

    {{-- ============ start here: a short guide for a new officer ============ --}}
    <section class="welcome" data-dismiss="brgy:admin-welcome">
        <button type="button" class="dismiss-x" data-dismiss-btn aria-label="Dismiss this guide" title="Dismiss this guide">&times;</button>
        <span class="eyebrow">Start here</span>
        <h2>Three things to check first.</h2>
        <p>
            The console follows the order of the work: review cases, serve the counter, then publish updates.
            Close this card when you know your way around.
        </p>

        <div class="welcome-track">
            <div class="welcome-step">
                <span class="n">STEP 01</span>
                <strong>Review new cases</strong>
                <span>Complaints, document requests and appointments that need a first look.</span>
            </div>
            <div class="welcome-step">
                <span class="n">STEP 02</span>
                <strong>Serve the counter</strong>
                <span>Call the next ticket on the queue board and update its status.</span>
            </div>
            <div class="welcome-step">
                <span class="n">STEP 03</span>
                <strong>Publish updates</strong>
                <span>Send an announcement so residents see the change on their dashboard.</span>
            </div>
        </div>

        <div class="welcome-actions">
            <button type="button" class="btn btn-primary" data-tour-start>
                <x-icon name="compass" size="16" /> Take the guided tour
            </button>
            <a href="{{ route('admin.complaints.index', ['status' => 'received']) }}" class="btn btn-ghost">Open new complaints</a>
            <a href="{{ route('admin.queue.index') }}" class="btn btn-ghost">Open the queue board</a>
        </div>
    </section>

    {{-- ============ start here: the one card a newcomer reads first ============ --}}
    @php
        $pendingWork = collect($attention)->filter(fn (array $a) => $a['count'] > 0);
    @endphp

    @if ($pendingWork->isEmpty())
        <div class="attn peace">
            <span class="attn-title"><x-icon name="check-circle" size="17" /> All clear</span>
            <span class="small muted" style="margin:0">
                Nothing is waiting on you. Anything residents file shows up here straight away.
            </span>
        </div>
    @else
        <div class="attn">
            <span class="attn-title"><x-icon name="flag" size="17" /> Needs your attention</span>
            <div class="attn-links">
                @foreach ($pendingWork as $item)
                    <a href="{{ $item['href'] }}" class="attn-link {{ ($item['hot'] ?? false) ? 'hot' : '' }}">
                        <b>{{ $item['count'] }}</b>
                        {{ $item['label'] }}
                        @if (! empty($item['hint']))
                            <span style="color:var(--danger)">&middot; {{ $item['hint'] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ============ headline numbers ============
         The four numbers an officer acts on lead. The other six measures stay
         one click away under "More city numbers", so the top of the dashboard
         is not a wall of ten equal tiles. --}}
    @php
        $primaryStats = array_slice($stats, 0, 4);
        $moreStats = array_slice($stats, 4);
    @endphp

    <div class="stats mb-3" data-tour="dashboard">
        @foreach ($primaryStats as $stat)
            <a href="{{ $stat['href'] }}" class="stat tone-{{ $stat['tone'] }}">
                <div class="row between items-center">
                    <span class="stat-label">{{ $stat['label'] }}</span>
                    <x-icon name="{{ $stat['icon'] }}" size="16" class="dim" />
                </div>
                <div class="stat-value" data-count-up>{{ $stat['value'] }}</div>
                <div class="stat-meta">{{ $stat['meta'] }}</div>
            </a>
        @endforeach
    </div>

    @if (count($moreStats))
        <details class="more-stats mb-3">
            <summary>
                <x-icon name="layers" size="15" />
                <span>More city numbers</span>
                <span class="tiny dim">{{ count($moreStats) }} other measures</span>
                <x-icon name="chevron" size="14" class="ms-chev" />
            </summary>
            <div class="stats">
                @foreach ($moreStats as $stat)
                    <a href="{{ $stat['href'] }}" class="stat tone-{{ $stat['tone'] }}">
                        <div class="row between items-center">
                            <span class="stat-label">{{ $stat['label'] }}</span>
                            <x-icon name="{{ $stat['icon'] }}" size="16" class="dim" />
                        </div>
                        <div class="stat-value" data-count-up>{{ $stat['value'] }}</div>
                        <div class="stat-meta">{{ $stat['meta'] }}</div>
                    </a>
                @endforeach
            </div>
        </details>
    @endif

    {{-- ============ breakdown + queue ============ --}}
    <div class="grid grid-23 mb-3">
        <section class="card">
            <div class="card-head">
                <h2 class="card-title"><x-icon name="chart" /> Complaints by status</h2>
                <span class="badge badge-neutral">{{ $total }} total</span>
            </div>
            <div class="card-body">
                @if ($total === 0)
                    <div class="empty">
                        <div class="ico"><x-icon name="chart" size="22" /></div>
                        <h3>Nothing charted yet</h3>
                        <p>As soon as residents file a report, the breakdown appears here.</p>
                        <a href="{{ route('admin.complaints.index') }}" class="btn btn-ghost btn-sm">Open complaints</a>
                    </div>
                @else
                    <div class="bars">
                        @foreach ($bars as $bar)
                            <div class="bar-row">
                                <span class="lbl">{{ $bar['label'] }}</span>
                                <div class="progress">
                                    <i style="width: {{ max($bar['pct'], $bar['count'] > 0 ? 6 : 0) }}%"></i>
                                </div>
                                <span class="val">{{ $bar['count'] }}</span>
                            </div>
                        @endforeach
                    </div>

                    <hr class="divider">

                    <div class="between row">
                        <span class="small muted">Heaviest stage</span>
                        <span class="badge {{ $statusBadge[$peakBar['key']] ?? 'badge-neutral' }}">
                            {{ $peakBar['label'] ?? 'No data' }} · {{ $peakBar['count'] ?? 0 }}
                        </span>
                    </div>
                @endif
            </div>
        </section>

        <section class="card tone-cyan">
            <div class="card-head">
                <h2 class="card-title"><x-icon name="ticket" /> Today&rsquo;s queue</h2>
                <a href="{{ route('admin.queue.index') }}" class="btn btn-sm btn-ghost">Control board</a>
            </div>
            <div class="card-body stack">
                <div class="board">
                    <div class="now-label">Now serving</div>
                    <div class="now-num">{{ $nowServing?->ticket_no ?? '—' }}</div>
                    {{-- Never claim "no ticket called yet" underneath a ticket
                         that is on screen - that pair is what made the board
                         look broken to a first-time viewer. --}}
                    <div class="now-win">
                        @if (! $nowServing)
                            No ticket called yet
                        @elseif ($nowServing->window)
                            {{ $nowServing->window }} &middot; {{ $nowServing->serviceName() }}
                        @else
                            {{ $nowServing->serviceName() }} &middot; window not assigned
                        @endif
                    </div>
                    <div class="split">
                        <div><span>Waiting</span><b data-count-up>{{ $waiting }}</b></div>
                        <div><span>Served</span><b data-count-up>{{ $servedToday }}</b></div>
                        <div><span>Skipped</span><b data-count-up>{{ $skippedToday }}</b></div>
                    </div>
                </div>

                <div class="stack-sm">
                    @forelse ($queueLine as $ticket)
                        <div class="queue-row">
                            <span class="qn">{{ $ticket->ticket_no }}</span>
                            <span class="grow">
                                {{ $ticket->name_on_ticket }}
                                <span class="tiny dim"> · {{ $ticket->serviceName() }}</span>
                            </span>
                            <span class="tiny dim nowrap">~{{ $queueLineMetrics[$ticket->id]['wait'] ?? 0 }} min</span>
                        </div>
                    @empty
                        <p class="small dim mb-0">Nobody is in line right now.</p>
                    @endforelse
                </div>
            </div>
        </section>
    </div>

    {{-- ============ city pulse (city admin only) ============ --}}
    {{-- Deliberately below the headline numbers and the queue: eighteen rows
         of per-barangay bars used to sit between a newcomer and their own
         numbers, so the first screen was the whole city's workload before it
         was theirs. Capped at six rows, with a link to the rest. --}}
    @if ($isCityWide)
        @php
            $pulseRows = collect($cityPulse['rows'])->filter(
                fn (array $row) => $row['open'] > 0 || $row['docs'] > 0 || $row['waiting'] > 0
            );
        @endphp
        <section class="card mb-3">
            <div class="card-head">
                <h2 class="card-title"><x-icon name="chart" /> Where the work is</h2>
                <a href="{{ route('admin.barangays.index') }}" class="tiny">View all 18 &rarr;</a>
            </div>
            <div class="card-body">
                @php
                    $busiest = $cityPulse['rows']->first();
                @endphp
                @if (($cityPulse['totals']['open'] ?? 0) === 0)
                    <p class="dim mb-0">No open cases in any barangay right now.</p>
                @else
                    <p class="small dim">
                        <strong style="color:var(--text)">{{ $busiest['name'] }}</strong>
                        carries the most with {{ $busiest['open'] }} open {{ \Illuminate\Support\Str::plural('case', $busiest['open']) }}.
                    </p>

                    <div class="stack" style="gap:.55rem">
                        @foreach ($pulseRows->take(6) as $pulse)
                            <a href="{{ route('admin.complaints.index', ['barangay' => $pulse['id']]) }}"
                               class="row between items-center"
                               style="text-decoration:none;padding:.3rem 0">
                                <span class="row gap-1" style="min-width:8.5rem">
                                    <span class="tiny bold" style="color:var(--text)">{{ $pulse['name'] }}</span>
                                    @if ($pulse['urgent'] > 0)
                                        <span class="badge badge-rose">{{ $pulse['urgent'] }} urgent</span>
                                    @endif
                                </span>
                                <span class="grow" style="display:flex;align-items:center;gap:.6rem;margin-left:.6rem">
                                    <span style="flex:1;height:7px;border-radius:99px;background:var(--border);overflow:hidden">
                                        <span style="display:block;height:100%;width:{{ (int) round($pulse['open'] / $cityPulse['maxOpen'] * 100) }}%;background:var(--accent)"></span>
                                    </span>
                                    <span class="tiny mono dim" style="width:10.5rem;text-align:right;white-space:nowrap">
                                        {{ $pulse['open'] }} open &middot; {{ $pulse['docs'] }} docs &middot; {{ $pulse['waiting'] }} queue
                                    </span>
                                </span>
                            </a>
                        @endforeach
                    </div>

                    @if ($pulseRows->count() > 6)
                        <p class="tiny dim mb-0 mt-2">
                            &plus; {{ $pulseRows->count() - 6 }} more
                            {{ \Illuminate\Support\Str::plural('barangay', $pulseRows->count() - 6) }} with work.
                            <a href="{{ route('admin.barangays.index') }}">View all 18 &rarr;</a>
                        </p>
                    @endif
                @endif
            </div>
        </section>
    @endif

    {{-- ============ latest activity ============ --}}
    <div class="grid grid-23">
        <section class="card">
            <div class="card-head">
                <h2 class="card-title"><x-icon name="alert" /> Latest complaints</h2>
                <a href="{{ route('admin.complaints.index') }}" class="btn btn-sm btn-ghost">View all</a>
            </div>

            @if ($latestComplaints->isEmpty())
                <div class="empty">
                    <div class="ico"><x-icon name="check-circle" size="22" /></div>
                    <h3>No complaints on record</h3>
                    <p>The barangay is at peace — new reports will land here.</p>
                </div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">Reference</th>
                                <th scope="col">Complaint</th>
                                <th scope="col">Priority</th>
                                <th scope="col">Status</th>
                                <th scope="col"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($latestComplaints as $complaint)
                                <tr>
                                    <td class="mono tiny nowrap">{{ $complaint->reference_no }}</td>
                                    <td class="strong">
                                        {{ $complaint->title }}
                                        <div class="tiny dim">{{ $complaint->resident?->name ?? 'Resident' }} · {{ $complaint->purok ?: 'No purok' }}</div>
                                    </td>
                                    <td><span class="badge {{ $priorityBadge[$complaint->priority] ?? 'badge-neutral' }}">{{ $priorityLabels[$complaint->priority] ?? $complaint->priority }}</span></td>
                                    <td><span class="badge {{ $statusBadge[$complaint->status] ?? 'badge-neutral' }}">{{ $statusLabels[$complaint->status] ?? $complaint->status }}</span></td>
                                    <td class="right nowrap">
                                        <a href="{{ route('admin.complaints.show', $complaint) }}" class="btn btn-sm btn-ghost">Open</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card">
            <div class="card-head">
                <h2 class="card-title"><x-icon name="megaphone" /> Latest announcements</h2>
                <a href="{{ route('admin.announcements.index') }}" class="btn btn-sm btn-ghost">Manage</a>
            </div>

            @if ($announcements->isEmpty())
                <div class="empty">
                    <div class="ico"><x-icon name="megaphone" size="22" /></div>
                    <h3>Nothing published</h3>
                    <p>Bulletins you publish are shown to residents here.</p>
                    <a href="{{ route('admin.announcements.create') }}" class="btn btn-primary btn-sm">Write one</a>
                </div>
            @else
                <div class="list">
                    @foreach ($announcements as $announcement)
                        <div class="list-item">
                            <span class="avatar sm {{ $announcement->is_pinned ? 'amber' : 'neutral' }}">
                                <x-icon name="{{ $announcement->is_pinned ? 'pin' : 'megaphone' }}" size="14" />
                            </span>
                            <div class="grow">
                                <div class="bold small">{{ $announcement->title }}</div>
                                <div class="tiny dim">
                                    {{ \Illuminate\Support\Str::limit($announcement->body, 90) }}
                                </div>
                                <div class="row gap-1 mt-1">
                                    <span class="badge badge-green">Published</span>
                                    @if ($announcement->event_date)
                                        <span class="tiny dim"><x-icon name="calendar" size="12" /> {{ $announcement->event_date }}</span>
                                    @endif
                                    <span class="tiny dim">{{ $announcement->published_at?->diffForHumans() ?? $announcement->created_at->diffForHumans() }}</span>
                                </div>
                            </div>
                            <a href="{{ route('admin.announcements.preview', $announcement) }}" class="btn btn-sm btn-icon btn-ghost" title="Preview">
                                <x-icon name="eye" size="15" />
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
