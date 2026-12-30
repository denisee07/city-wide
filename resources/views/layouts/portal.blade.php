@php
    $portal = $portal ?? 'resident';

    /* Breadcrumb trail: portal > the sidebar group that holds this page > the
       page itself. The group map mirrors the sidebar so the two never disagree. */
    $dashboardRoute = $portal === 'admin' ? 'admin.dashboard' : 'resident.dashboard';
    $portalLabel = $portal === 'admin' ? 'City Administrator' : 'Resident Portal';
    $crumbMap = $portal === 'admin'
        ? [
            'Cases & Requests' => ['admin.complaints.*', 'admin.requests.*', 'admin.appointments.*'],
            'Publishing' => ['admin.announcements.*', 'admin.textblast.*', 'admin.events.*', 'admin.jobs.*', 'admin.assistance.*', 'admin.lost-found.*'],
            'City Management' => ['admin.barangays.*', 'admin.users.*', 'admin.census.*', 'admin.emergency.*', 'admin.residents.*'],
        ]
        : [
            'My requests' => ['resident.complaints.*', 'resident.documents.*', 'resident.appointments.*', 'resident.queue.*', 'resident.emergency.*', 'resident.qr.*'],
            'Community & programs' => ['resident.announcements.*', 'resident.freedom-wall.*', 'resident.lost-found.*', 'resident.jobs.*', 'resident.events.*', 'resident.assistance.*'],
        ];
    $crumbGroup = null;
    foreach ($crumbMap as $groupLabel => $groupPatterns) {
        if (request()->routeIs(...$groupPatterns)) {
            $crumbGroup = $groupLabel;
            break;
        }
    }
    $pageTitle = trim($__env->yieldContent('topbar-title')) ?: 'Dashboard';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    @include('layouts.partials.head')
</head>
<body data-portal="{{ $portal }}" data-tour-auto="{{ request()->routeIs('*.dashboard') ? '1' : '0' }}">

{{-- Keyboard users land here first: the console has twenty-odd sidebar rows
     before the page itself, so skipping them is the difference between two
     tabs and thirty. It is only visible while focused. --}}
<a class="skip-link" href="#main">Skip to content</a>

<div class="shell">

    {{-- ============ sidebar ============ --}}
    <aside class="sidebar" id="primaryNav" aria-label="Primary navigation">
        <div class="brand">
            <x-brand-mark />
            <div>
                <div class="brand-name">{{ config('app.name') }}</div>
                <div class="brand-sub">{{ $portal === 'admin' ? 'City Administrator' : 'Resident Portal' }}</div>
            </div>
        </div>

        @include('layouts.nav.'.$portal)
    </aside>
    <div class="sidebar-backdrop"></div>

    {{-- ============ main ============ --}}
    <div class="main">
        <header class="topbar">
            {{-- Present at every width now: on a phone it opens the drawer, on
                 a desktop it gets the panel out of the way while working. --}}
            <button class="hamburger" data-sidebar-toggle aria-controls="primaryNav"
                    aria-expanded="false" aria-label="Show or hide the navigation"
                    data-tip="Show or hide the menu" data-tip-pos="right">
                <x-icon name="menu" size="20" />
            </button>

            {{-- One back control for every screen. It returns to the page the
                 person came from when that is a real page on this site, and
                 otherwise falls back to the portal dashboard, so it never
                 dead-ends on a deep link. --}}
            @unless (request()->routeIs('*.dashboard'))
                @php
                    $previous = url()->previous();
                    $previousHost = parse_url($previous, PHP_URL_HOST);
                    $previousPath = parse_url($previous, PHP_URL_PATH) ?: '/';
                    $backHref = ($previousHost === request()->getHost()
                        && $previous !== url()->current()
                        && $previousPath !== '/')
                        ? $previous
                        : route($portal === 'admin' ? 'admin.dashboard' : 'resident.dashboard');
                @endphp
                <a class="topbar-back" href="{{ $backHref }}" title="Go back" aria-label="Go back"
                   data-tip="Back to the previous page" data-tip-pos="right">
                    <x-icon name="arrow-left" size="18" />
                </a>
            @endunless

            <div class="relative grow">
                <nav class="crumbs" aria-label="Breadcrumb">
                    <a href="{{ route($dashboardRoute) }}">{{ $portalLabel }}</a>
                    @if ($crumbGroup)
                        <span class="crumb-sep" aria-hidden="true">/</span>
                        <span>{{ $crumbGroup }}</span>
                    @endif
                    <span class="crumb-sep" aria-hidden="true">/</span>
                    <span aria-current="page">{!! $pageTitle !!}</span>
                </nav>
                <div class="topbar-title">{!! $pageTitle !!}</div>
            </div>

            {{-- Global search: one box for services and records, on every portal page. --}}
            <form class="topbar-search" method="GET" action="{{ route('search') }}" role="search" data-tour="search">
                <input class="input" type="search" name="q" value="{{ request()->routeIs('search') ? request('q') : '' }}"
                       placeholder="Search services…" aria-label="Search all services and records">
                <button type="submit" aria-label="Search" title="Search">
                    <x-icon name="search" size="15" />
                </button>
            </form>
            <a href="{{ route('search') }}" class="topbar-icon-btn topbar-search-btn"
               aria-label="Search" data-tour="search" data-tip="Search all services and records">
                <x-icon name="search" size="18" />
            </a>

            {{-- An officer should never have to guess whose records are on
                 screen, so the scope travels with them on every page. It is a
                 view they chose, not a permission: anyone can widen it. --}}
            @if ($portal === 'admin')
                @php
                    /* Read the resolved scope, never re-derive it: this block
                       used to look the barangay up a second time and fall
                       back to a different string than BarangayFilter::label(),
                       so the pill and the page subtitle could disagree. */
                    $scopeName = \App\Support\BarangayFilter::label();
                    $scopeChosen = \App\Support\BarangayFilter::params() !== [];
                @endphp
                <span class="badge badge-violet scope-pill shrink-0"
                      title="Every list on this console is showing {{ $scopeName }}">
                    {{ $scopeName }}
                    {{-- Only when the officer actually narrowed the console; on
                         their own home barangay "clear" would link to the page
                         they are already on. --}}
                    @if ($scopeChosen)
                        <a href="{{ url()->current() }}"
                           class="tiny"
                           style="margin-left:.4rem;opacity:.75"
                           title="Show all barangays again">clear &times;</a>
                    @endif
                </span>
            @endif

            {{-- ============ notification bell ============ --}}
            {{-- Top-right, where every UI puts notifications: the badge shows
                 unread count, and the dropdown lists the newest items without
                 leaving the page. <details> keeps it working with no script. --}}
            @php
                $unread = \App\Models\Notification::where('user_id', auth()->id())->whereNull('read_at')->count();
                $recent = \App\Models\Notification::where('user_id', auth()->id())->latest()->take(5)->get();
            @endphp
            <details class="notif-menu shrink-0">
                <summary class="notif-bell" aria-label="Notifications{{ $unread ? " ({$unread} unread)" : '' }}"
                         data-tip="Notifications">
                    <x-icon name="bell" size="18" />
                    @if ($unread)
                        <span class="notif-badge">{{ $unread > 99 ? '99+' : $unread }}</span>
                    @endif
                </summary>
                <div class="notif-panel">
                    <div class="notif-head">
                        <strong>Notifications</strong>
                        <form method="POST" action="{{ route(($portal === 'admin' ? 'admin' : 'resident').'.notifications.read-all') }}">
                            @csrf
                            <button type="submit" class="tiny notif-markall">Mark all read</button>
                        </form>
                    </div>
                    @if ($recent->isEmpty())
                        <div class="notif-empty tiny dim">Nothing yet — updates will land here.</div>
                    @else
                        <div class="notif-list">
                            @foreach ($recent as $n)
                                <a href="{{ route(($portal === 'admin' ? 'admin' : 'resident').'.notifications.read', ['notification' => $n]) }}"
                                   class="notif-item {{ $n->isUnread() ? 'unread' : '' }}">
                                    <span class="notif-title">{{ $n->title }}</span>
                                    @if ($n->body)
                                        <span class="notif-body tiny dim">{{ \Illuminate\Support\Str::limit($n->body, 60) }}</span>
                                    @endif
                                    <span class="notif-time tiny dim">{{ $n->created_at->diffForHumans() }}</span>
                                </a>
                            @endforeach
                        </div>
                        <a href="{{ route(($portal === 'admin' ? 'admin' : 'resident').'.notifications.index') }}"
                           class="notif-all tiny">View all notifications</a>
                    @endif
                </div>
            </details>

            {{-- Guided tour: starts on its own the first time a person opens a
                 dashboard, and this button replays it at any time. --}}
            <button type="button" class="topbar-icon-btn tour-btn" data-tour-start
                    aria-label="Take the guided tour" data-tip="Take a short guided tour">
                <x-icon name="compass" size="18" />
            </button>

            {{-- One identity readout, not a second way into the same screens.
                 The avatar used to be a sign-out button, then a profile link;
                 the profile is a sidebar row now, so this only says who is
                 signed in, and signing out stays its own labelled control. --}}
            <span class="user-pill shrink-0" title="{{ auth()->user()->name }} — {{ auth()->user()->role_label }}">
                <span class="avatar sm">{{ auth()->user()->initials }}</span>
                <span class="user-pill-name">{{ auth()->user()->name }}</span>
            </span>

            <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                @csrf
                <button type="submit" class="btn btn-ghost btn-sm" title="Sign out of this account">
                    <x-icon name="logout" size="15" /> <span class="signout-label">Sign out</span>
                </button>
            </form>
        </header>

        <main class="content" id="main" tabindex="-1">
            @if (session('success'))
                <div data-flash="{{ session('success') }}" data-flash-type="success" hidden></div>
            @endif
            @if (session('error'))
                <div data-flash="{{ session('error') }}" data-flash-type="error" hidden></div>
            @endif
            @if ($errors->any())
                <div data-flash="{{ $errors->first() }}" data-flash-type="error" hidden></div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<div id="toasts" role="status" aria-live="polite"></div>
@stack('modals')
</body>
</html>
