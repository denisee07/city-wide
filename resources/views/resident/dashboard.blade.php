@php
    $portal = 'resident';
@endphp
@extends('layouts.portal')

@section('title', 'Dashboard — '.config('app.name'))
@section('topbar-title', 'Dashboard')

@php($badge = fn (string $s) => match ($s) { 'received', 'pending', 'waiting' => 'badge-cyan', 'in_progress', 'under_review', 'confirmed', 'called', 'serving', 'ready_for_release' => 'badge-amber', 'approved', 'resolved', 'done', 'released', 'completed', 'found', 'open' => 'badge-green', 'rejected', 'closed', 'cancelled', 'no_show', 'skipped' => 'badge-rose', 'on_hold', 'claimed' => 'badge-violet', default => 'badge-neutral' })
@php($categoryLabel = fn (string $c) => ucwords(str_replace('_', ' ', $c)))

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Resident portal</span>
            <h1>Kumusta, {{ explode(' ', $user->name)[0] }}!</h1>
            <p class="sub">{{ now()->format('l, F j, Y') }} · {{ $barangay['name'] }}</p>
        </div>
        {{-- The first-visit welcome panel below already offers "File a
             complaint" and "Book a slot". Showing both sets at once gave a new
             resident two buttons for the same two jobs. --}}
        @unless ($isFirstVisit ?? false)
            <div class="row">
                <a href="{{ route('resident.emergency.create') }}" class="btn btn-danger">
                    <x-icon name="alert" /> Emergency assistance
                </a>
                <a href="{{ route('resident.appointments.create') }}" class="btn">
                    <x-icon name="calendar" /> Book appointment
                </a>
                <a href="{{ route('resident.complaints.create') }}" class="btn btn-primary">
                    <x-icon name="plus" /> File a complaint
                </a>
            </div>
        @endunless
    </div>

    {{-- ============ at a glance ============ --}}
    {{-- ============ first visit: say where to start before showing zeroes ============ --}}
    @if ($isFirstVisit ?? false)
        <section class="welcome">
            <span class="eyebrow">First time here</span>
            <h2>Three steps, and you are done.</h2>
            <p>
                Your dashboard is empty because you have not filed anything yet — not because
                something is wrong. Start with whatever brought you to the barangay today.
            </p>

            <div class="welcome-track">
                <div class="welcome-step">
                    <span class="n">STEP 01</span>
                    <strong>Send your request</strong>
                    <span>File a complaint, ask for a certificate or book a slot. You get a reference number the moment you submit.</span>
                </div>
                <div class="welcome-step">
                    <span class="n">STEP 02</span>
                    <strong>Watch it move</strong>
                    <span>Every status change appears on your tracker here, so there is no need to call or line up to follow up.</span>
                </div>
                <div class="welcome-step">
                    <span class="n">STEP 03</span>
                    <strong>Come in when it is ready</strong>
                    <span>Take a queue number from home and arrive only when your turn is close.</span>
                </div>
            </div>

            <div class="welcome-actions">
                <a href="{{ route('resident.emergency.create') }}" class="btn btn-danger">
                    <x-icon name="alert" /> Report an emergency
                </a>
                <a href="{{ route('resident.complaints.create') }}" class="btn btn-primary">
                    <x-icon name="plus" /> File a complaint
                </a>
                <a href="{{ route('resident.documents.create') }}" class="btn btn-ghost">
                    <x-icon name="file" /> Request a certificate
                </a>
                <a href="{{ route('resident.appointments.create') }}" class="btn btn-ghost">
                    <x-icon name="calendar" /> Book a slot
                </a>
                <button type="button" class="btn btn-ghost" data-tour-start>
                    <x-icon name="compass" /> Take the tour
                </button>
            </div>
        </section>
    @endif

    <div class="stats" data-tour="dashboard">
        <div class="stat tone-cyan">
            <div class="stat-label">Open complaints</div>
            <div class="stat-value" data-count-up>{{ $openComplaints }}</div>
            <div class="stat-meta">{{ $openComplaints > 0 ? 'Being tracked by the barangay' : 'No active reports' }}</div>
        </div>

        <div class="stat tone-violet">
            <div class="stat-label">Document requests</div>
            <div class="stat-value" data-count-up>{{ $activeDocuments }}</div>
            <div class="stat-meta">{{ $activeDocuments > 0 ? 'In the records pipeline' : 'Nothing in the pipeline' }}</div>
        </div>

        <div class="stat tone-green">
            <div class="stat-label">Upcoming appointments</div>
            <div class="stat-value" data-count-up>{{ $upcomingAppointments->count() }}</div>
            <div class="stat-meta">
                @if ($nextAppointment)
                    Next: {{ $nextAppointment->appointment_date->format('M d') }} · {{ $nextAppointment->time_slot }}
                @else
                    No booking on the calendar
                @endif
            </div>
        </div>

        <div class="stat tone-amber">
            <div class="stat-label">Queue today</div>
            <div class="stat-value">{{ $myTicket?->ticket_no ?? '—' }}</div>
            <div class="stat-meta">
                @if ($myTicket && $myTicket->status === 'waiting')
                    {{ $myTicket->serviceName() }} · #{{ $myTicket->positionInLine() }} in line · ~{{ $myTicket->waitMinutes() }} min
                @elseif ($myTicket)
                    {{ $myTicket->statusLabel() }} · {{ $myTicket->serviceName() }}
                @else
                    Take a number when you arrive
                @endif
            </div>
        </div>
    </div>

    <div class="grid grid-23 mt-3">
        {{-- ============ left column ============ --}}
        <div class="stack">
            <div class="card">
                <div class="card-head">
                    <h2 class="card-title"><x-icon name="alert" /> My latest complaints</h2>
                    <a href="{{ route('resident.complaints.index') }}" class="btn btn-sm">View all</a>
                </div>

                @if ($complaints->isEmpty())
                    <div class="empty">
                        <div class="ico"><x-icon name="shield" size="26" /></div>
                        <h3>No complaints filed yet</h3>
                        <p>Spotted a broken streetlight, a sanitation issue or a peace-and-order concern? Report it and track it here.</p>
                        <a href="{{ route('resident.complaints.create') }}" class="btn btn-primary">
                            <x-icon name="plus" /> File your first complaint
                        </a>
                    </div>
                @else
                    <div class="list">
                        @foreach ($complaints as $complaint)
                            <div class="list-item">
                                <div class="grow">
                                    <div class="row between">
                                        <a href="{{ route('resident.complaints.show', $complaint) }}" class="bold">{{ $complaint->title }}</a>
                                        <span class="badge {{ $badge($complaint->status) }}">
                                            {{ $statuses[$complaint->status] ?? $complaint->status }}
                                        </span>
                                    </div>

                                    <div class="row tiny dim mt-1">
                                        <span class="mono">{{ $complaint->reference_no }}</span>
                                        <span>&middot;</span>
                                        <span>{{ $categories[$complaint->category] ?? $categoryLabel($complaint->category) }}</span>
                                        <span>&middot;</span>
                                        <span>Filed {{ $complaint->created_at->diffForHumans() }}</span>
                                    </div>

                                    <div class="steps mt-2">
                                        @php($stepsOn = \App\Enums\ComplaintStatus::stepFor($complaint->status))
                                        @for ($i = 1; $i <= 4; $i++)
                                            <span class="st {{ $i <= $stepsOn ? 'on' : '' }}"></span>
                                        @endfor
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="card-head">
                    <h2 class="card-title"><x-icon name="megaphone" /> Latest announcements</h2>
                    <a href="{{ route('resident.announcements.index') }}" class="btn btn-sm">View all</a>
                </div>

                @if ($announcements->isEmpty())
                    <div class="empty">
                        <div class="ico"><x-icon name="megaphone" size="26" /></div>
                        <h3>Nothing new on the board</h3>
                        <p>Barangay advisories, events and public notices will appear here once published.</p>
                    </div>
                @else
                    <div class="list">
                        @foreach ($announcements as $announcement)
                            <div class="list-item">
                                <span class="avatar sm {{ $announcement->is_pinned ? 'amber' : 'neutral' }}">
                                    <x-icon name="megaphone" size="14" />
                                </span>
                                <div class="grow">
                                    <div class="row between">
                                        <a class="bold" href="{{ route('resident.announcements.show', $announcement) }}">
                                            {{ $announcement->title }}
                                        </a>
                                        @if ($announcement->is_pinned)
                                            <span class="badge badge-amber">Pinned</span>
                                        @endif
                                    </div>
                                    <div class="row tiny dim mt-1">
                                        <span class="badge badge-blue badge-plain">{{ $categoryLabel($announcement->category ?? 'general') }}</span>
                                        <span>{{ $announcement->published_at?->diffForHumans() ?? $announcement->created_at->diffForHumans() }}</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- ============ right column ============ --}}
        <div class="stack">
            {{-- The "Quick actions" panel that sat here was six buttons, and
                 four of them were the sidebar rows repeated (Lost & found,
                 Livelihood, Freedom wall, Barangay map), one was the queue
                 card's own "Take a number" underneath it, and one (Request a
                 document) is the first button on the Documents page. A link
                 farm beside a navigation menu is how a panel starts to look
                 untrustworthy, so the panel is gone and the sidebar is the
                 single source of destinations. --}}
            <div class="card tone-cyan">
                <div class="card-head">
                    <h2 class="card-title"><x-icon name="ticket" /> Today at the hall</h2>
                    <span class="badge badge-neutral"><span data-clock>--:--:--</span></span>
                </div>
                <div class="card-body">
                    @if ($myTicket)
                        <div class="queue-row">
                            <span class="qn">{{ $myTicket->ticket_no }}</span>
                            <span class="grow">{{ $myTicket->serviceName() }}</span>
                            <span class="badge {{ $badge($myTicket->status) }}">{{ $myTicket->statusLabel() }}</span>
                        </div>
                        <div class="row mt-2">
                            <span class="small muted">
                                @if ($myTicket->status === 'waiting')
                                    Position #{{ $myTicket->positionInLine() }} &middot; estimated wait ~{{ $myTicket->waitMinutes() }} minutes
                                @else
                                    Please proceed to the assigned window
                                @endif
                            </span>
                        </div>
                        <a href="{{ route('resident.queue.index') }}" class="btn btn-sm btn-block mt-2">Open queue board</a>
                    @else
                        <p class="small muted">You are not in today's queue. Taking a number online saves you a trip to the window.</p>
                        <a href="{{ route('resident.queue.index') }}" class="btn btn-block">
                            <x-icon name="ticket" /> Take a number
                        </a>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h2 class="card-title"><x-icon name="calendar" /> Next appointment</h2>
                </div>
                <div class="card-body">
                    @if ($nextAppointment)
                        <div class="stack-sm">
                            <div class="row between">
                                <strong>{{ $nextAppointment->subject }}</strong>
                                <span class="badge {{ $badge($nextAppointment->status) }}">{{ $nextAppointment->statusLabel() }}</span>
                            </div>
                            <div class="small muted">{{ $nextAppointment->office }}</div>
                            <div class="row tiny dim">
                                <span class="mono">{{ $nextAppointment->appointment_date->format('D, M d, Y') }}</span>
                                <span>&middot;</span>
                                <span>{{ $nextAppointment->time_slot }}</span>
                            </div>
                        </div>
                        <a href="{{ route('resident.appointments.index') }}" class="btn btn-sm btn-block mt-2">Manage appointments</a>
                    @else
                        <p class="small muted">No upcoming appointment. Reserve a time slot with the barangay hall, health center or SK office.</p>
                        <a href="{{ route('resident.appointments.create') }}" class="btn btn-block">
                            <x-icon name="calendar" /> Book a time slot
                        </a>
                    @endif
                </div>
            </div>

            {{-- ============ recent activity ============ --}}
            <div class="card">
                <div class="card-head">
                    <h2 class="card-title"><x-icon name="clock" /> Recent activity</h2>
                    @if ($recentActivity->isNotEmpty())
                        <span class="badge badge-neutral">{{ $recentActivity->count() }} latest</span>
                    @endif
                </div>

                @if ($recentActivity->isEmpty())
                    <div class="empty">
                        <div class="ico"><x-icon name="clock" size="24" /></div>
                        <h3>Nothing here yet</h3>
                        <p>File a complaint, request a document or book an appointment. Your latest transactions will show here.</p>
                        <a href="{{ route('resident.complaints.create') }}" class="btn btn-primary btn-sm">
                            <x-icon name="plus" size="15" /> File a complaint
                        </a>
                    </div>
                @else
                    <div class="list">
                        @foreach ($recentActivity as $item)
                            <a href="{{ $item['url'] }}" class="list-item recent-item">
                                <span class="avatar sm neutral r-ico"><x-icon name="{{ $item['icon'] }}" size="14" /></span>
                                <div class="grow">
                                    <div class="bold small">{{ \Illuminate\Support\Str::limit($item['title'], 52) }}</div>
                                    <div class="tiny dim">{{ $item['meta'] }}</div>
                                </div>
                                <span class="r-time">{{ $item['time']->diffForHumans(null, true) }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="card-head">
                    <h2 class="card-title"><x-icon name="building" /> Barangay desk</h2>
                </div>
                <div class="card-body">
                    <div class="detail-list">
                        <div class="d"><dt>Punong Barangay</dt><dd>{{ $barangay['captain'] }}</dd></div>
                        <div class="d"><dt>Office</dt><dd>{{ $barangay['name'] }}</dd></div>
                        <div class="d"><dt>Address</dt><dd>{{ $barangay['address'] }}</dd></div>
                        <div class="d"><dt>Hotline</dt><dd class="mono">{{ $barangay['contact'] }}</dd></div>
                    </div>
                    <hr class="divider">
                    <p class="small muted mb-0">{{ $barangay['motto'] }}</p>
                </div>
            </div>
        </div>
    </div>
@endsection

