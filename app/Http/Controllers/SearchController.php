<?php

namespace App\Http\Controllers;

use App\Enums\ComplaintStatus;
use App\Models\Announcement;
use App\Models\Appointment;
use App\Models\AssistanceProgram;
use App\Models\Complaint;
use App\Models\DocumentRequest;
use App\Models\EmergencyReport;
use App\Models\Event;
use App\Models\Job;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SearchController extends Controller
{
    /**
     * One search box for both portals. It looks across the records the signed-in
     * person is allowed to see: a resident finds their own requests plus public
     * listings; an officer finds city records. Results are grouped by type and
     * capped at five per group so the page stays short.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $term = mb_substr(trim((string) $request->query('q', '')), 0, 80);
        $groups = [];
        $total = 0;

        if (mb_strlen($term) >= 2) {
            /* Escape LIKE wildcards so a typed % or _ is matched literally. */
            $like = '%'.addcslashes($term, '\\%_').'%';

            $groups = $user->isOfficial()
                ? $this->officialGroups($like)
                : $this->residentGroups((int) $user->id, $like);

            foreach ($groups as $group) {
                $total += count($group['items']);
            }
        }

        return view('search.index', [
            'query' => $term,
            'groups' => $groups,
            'total' => $total,
        ]);
    }

    /** Groups for a resident: only their own records plus public pages. */
    private function residentGroups(int $userId, string $like): array
    {
        $groups = [];

        $complaints = Complaint::mine($userId)
            ->where(function ($q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('reference_no', 'like', $like)
                    ->orWhere('location', 'like', $like)
                    ->orWhere('description', 'like', $like);
            })
            ->latest()->take(5)->get();

        if ($complaints->isNotEmpty()) {
            $groups[] = [
                'label' => 'My complaints',
                'icon' => 'alert',
                'items' => $complaints->map(fn (Complaint $c) => [
                    'title' => $c->title,
                    'meta' => $c->reference_no.' · filed '.$c->created_at->format('M j, Y'),
                    'status' => ComplaintStatus::options()[$c->status] ?? ucfirst($c->status),
                    'url' => route('resident.complaints.show', $c),
                ])->all(),
            ];
        }

        $documents = DocumentRequest::where('user_id', $userId)
            ->where(function ($q) use ($like) {
                $q->where('reference_no', 'like', $like)
                    ->orWhere('purpose', 'like', $like)
                    ->orWhere('doc_type', 'like', $like);
            })
            ->latest()->take(5)->get();

        if ($documents->isNotEmpty()) {
            $groups[] = [
                'label' => 'My document requests',
                'icon' => 'file',
                'items' => $documents->map(fn (DocumentRequest $d) => [
                    'title' => $d->typeName(),
                    'meta' => $d->reference_no.' · '.$d->purpose,
                    'status' => $d->statusLabel(),
                    'url' => route('resident.documents.show', $d),
                ])->all(),
            ];
        }

        $appointments = Appointment::where('user_id', $userId)
            ->where(function ($q) use ($like) {
                $q->where('reference_no', 'like', $like)
                    ->orWhere('subject', 'like', $like)
                    ->orWhere('office', 'like', $like)
                    ->orWhere('purpose', 'like', $like);
            })
            ->latest()->take(5)->get();

        if ($appointments->isNotEmpty()) {
            $groups[] = [
                'label' => 'My appointments',
                'icon' => 'calendar',
                'items' => $appointments->map(fn (Appointment $a) => [
                    'title' => $a->subject,
                    'meta' => $a->reference_no.' · '.$a->office.' · '.$a->appointment_date->format('M j, Y'),
                    'status' => $a->statusLabel(),
                    'url' => route('resident.appointments.index'),
                ])->all(),
            ];
        }

        $emergencies = EmergencyReport::where('user_id', $userId)
            ->where(function ($q) use ($like) {
                $q->where('reference_no', 'like', $like)
                    ->orWhere('location', 'like', $like)
                    ->orWhere('category', 'like', $like)
                    ->orWhere('description', 'like', $like);
            })
            ->latest()->take(5)->get();

        if ($emergencies->isNotEmpty()) {
            $groups[] = [
                'label' => 'My emergency reports',
                'icon' => 'shield',
                'items' => $emergencies->map(fn (EmergencyReport $e) => [
                    'title' => 'Emergency report: '.$e->categoryName(),
                    'meta' => $e->reference_no.' · '.$e->location,
                    'status' => $e->statusLabel(),
                    'url' => route('resident.emergency.show', $e),
                ])->all(),
            ];
        }

        $announcements = Announcement::published()
            ->where(function ($q) use ($like) {
                $q->where('title', 'like', $like)->orWhere('body', 'like', $like);
            })
            ->latest()->take(5)->get();

        if ($announcements->isNotEmpty()) {
            $groups[] = [
                'label' => 'Announcements',
                'icon' => 'megaphone',
                'items' => $announcements->map(fn (Announcement $a) => [
                    'title' => $a->title,
                    'meta' => 'Announcement · '.($a->published_at?->format('M j, Y') ?? $a->created_at->format('M j, Y')),
                    'status' => null,
                    'url' => route('resident.announcements.show', $a),
                ])->all(),
            ];
        }

        $jobs = Job::where('status', 'open')
            ->where(function ($q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('company', 'like', $like)
                    ->orWhere('location', 'like', $like)
                    ->orWhere('description', 'like', $like);
            })
            ->latest()->take(5)->get();

        if ($jobs->isNotEmpty()) {
            $groups[] = [
                'label' => 'Livelihood & jobs',
                'icon' => 'briefcase',
                'items' => $jobs->map(fn (Job $j) => [
                    'title' => $j->title,
                    'meta' => $j->company.' · '.$j->location,
                    'status' => $j->typeName(),
                    'url' => route('resident.jobs.show', $j),
                ])->all(),
            ];
        }

        $events = Event::where(function ($q) use ($like) {
            $q->where('title', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhere('location', 'like', $like);
        })
            ->orderByDesc('event_date')->take(5)->get();

        if ($events->isNotEmpty()) {
            $groups[] = [
                'label' => 'Events',
                'icon' => 'calendar',
                'items' => $events->map(fn (Event $e) => [
                    'title' => $e->title,
                    'meta' => ($e->event_date?->format('M j, Y') ?? 'Date to be announced')
                        .($e->location ? ' · '.$e->location : ''),
                    'status' => null,
                    'url' => route('resident.events.show', $e),
                ])->all(),
            ];
        }

        $programs = AssistanceProgram::where(function ($q) use ($like) {
            $q->where('title', 'like', $like)->orWhere('description', 'like', $like);
        })->latest()->take(5)->get();

        if ($programs->isNotEmpty()) {
            $groups[] = [
                'label' => 'Assistance & ayuda',
                'icon' => 'gift',
                'items' => $programs->map(fn (AssistanceProgram $p) => [
                    'title' => $p->title,
                    'meta' => 'Assistance program · '.($p->distribution_date?->format('M j, Y') ?? 'Ongoing'),
                    'status' => null,
                    'url' => route('resident.assistance.show', $p),
                ])->all(),
            ];
        }

        return $groups;
    }

    /** Groups for an officer: city records across the console. */
    private function officialGroups(string $like): array
    {
        $groups = [];

        $complaints = Complaint::with('resident:id,name')
            ->where(function ($q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('reference_no', 'like', $like)
                    ->orWhere('location', 'like', $like)
                    ->orWhere('description', 'like', $like);
            })
            ->latest()->take(5)->get();

        if ($complaints->isNotEmpty()) {
            $groups[] = [
                'label' => 'Complaints',
                'icon' => 'alert',
                'items' => $complaints->map(fn (Complaint $c) => [
                    'title' => $c->title,
                    'meta' => $c->reference_no.' · '.($c->resident?->name ?? 'Resident')
                        .' · '.$c->created_at->format('M j, Y'),
                    'status' => ComplaintStatus::options()[$c->status] ?? ucfirst($c->status),
                    'url' => route('admin.complaints.show', $c),
                ])->all(),
            ];
        }

        $residents = User::where('role', 'resident')
            ->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('purok', 'like', $like)
                    ->orWhere('address', 'like', $like)
                    ->orWhere('qr_code', 'like', $like);
            })
            ->orderBy('name')->take(5)->get();

        if ($residents->isNotEmpty()) {
            $groups[] = [
                'label' => 'Residents',
                'icon' => 'users',
                'items' => $residents->map(fn (User $u) => [
                    'title' => $u->name,
                    'meta' => $u->email.($u->purok ? ' · '.$u->purok : ''),
                    'status' => null,
                    'url' => route('admin.residents.show', $u),
                ])->all(),
            ];
        }

        $documents = DocumentRequest::with('resident:id,name')
            ->where(function ($q) use ($like) {
                $q->where('reference_no', 'like', $like)
                    ->orWhere('purpose', 'like', $like)
                    ->orWhere('doc_type', 'like', $like);
            })
            ->latest()->take(5)->get();

        if ($documents->isNotEmpty()) {
            $groups[] = [
                'label' => 'Document requests',
                'icon' => 'file',
                'items' => $documents->map(fn (DocumentRequest $d) => [
                    'title' => $d->typeName(),
                    'meta' => $d->reference_no.' · '.($d->resident?->name ?? 'Resident')
                        .' · '.$d->purpose,
                    'status' => $d->statusLabel(),
                    'url' => route('admin.requests.show', $d),
                ])->all(),
            ];
        }

        $announcements = Announcement::where(function ($q) use ($like) {
            $q->where('title', 'like', $like)->orWhere('body', 'like', $like);
        })->latest()->take(5)->get();

        if ($announcements->isNotEmpty()) {
            $groups[] = [
                'label' => 'Announcements',
                'icon' => 'megaphone',
                'items' => $announcements->map(fn (Announcement $a) => [
                    'title' => $a->title,
                    'meta' => ucfirst($a->category ?? 'general').' · '.$a->created_at->format('M j, Y'),
                    'status' => null,
                    'url' => route('admin.announcements.preview', $a),
                ])->all(),
            ];
        }

        $jobs = Job::where(function ($q) use ($like) {
            $q->where('title', 'like', $like)
                ->orWhere('company', 'like', $like)
                ->orWhere('location', 'like', $like);
        })->latest()->take(5)->get();

        if ($jobs->isNotEmpty()) {
            $groups[] = [
                'label' => 'Livelihood & jobs',
                'icon' => 'briefcase',
                'items' => $jobs->map(fn (Job $j) => [
                    'title' => $j->title,
                    'meta' => $j->company.' · '.$j->location,
                    'status' => ucfirst($j->status),
                    'url' => route('admin.jobs.edit', $j),
                ])->all(),
            ];
        }

        return $groups;
    }
}
