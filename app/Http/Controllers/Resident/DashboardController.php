<?php

namespace App\Http\Controllers\Resident;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Appointment;
use App\Models\Complaint;
use App\Models\DocumentRequest;
use App\Models\EmergencyReport;
use App\Models\QueueTicket;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $id = (int) $user->id;

        $openComplaints = Complaint::mine($id)
            ->whereIn('status', ['received', 'in_progress', 'on_hold'])
            ->count();

        $activeDocuments = DocumentRequest::where('user_id', $id)
            ->whereIn('status', ['pending', 'under_review', 'approved', 'ready_for_release'])
            ->count();

        $upcoming = Appointment::where('user_id', $id)
            ->whereDate('appointment_date', '>=', today())
            ->whereIn('status', ['pending', 'confirmed'])
            ->orderBy('appointment_date')
            ->get();

        $myTicket = QueueTicket::forDate()
            ->where('user_id', $id)
            ->whereIn('status', ['waiting', 'called', 'serving'])
            ->first();

        $barangay = [
            'name' => Setting::get('barangay_name', config('app.name')),
            'address' => Setting::get('barangay_address', 'City Hall Complex, Rizal Boulevard'),
            'contact' => Setting::get('barangay_contact', '(02) 8123-4567'),
            'captain' => Setting::get('barangay_capain', Setting::get('barangay_captain', 'Hon. Juan Dela Cruz')),
            'motto' => Setting::get('barangay_motto', 'Malasakit, Serbisyo, Pagkakaisa.'),
        ];

        /* A brand-new resident opens a dashboard where every tile is zero and
           every list is empty. Without a word of orientation that reads as
           "broken" rather than "unused", so the view uses this to lead with
           a short how-to-start card instead of a wall of zeroes. */
        $isFirstVisit = $myTicket === null
            && ! Complaint::mine($id)->exists()
            && ! DocumentRequest::where('user_id', $id)->exists()
            && ! Appointment::where('user_id', $id)->exists();

        /* One short feed of the resident's latest transactions, newest first,
           so they can see what changed without opening each module. */
        $recentActivity = collect()
            ->merge(Complaint::mine($id)->latest()->take(3)->get()->map(fn (Complaint $c) => [
                'icon' => 'alert',
                'title' => 'Complaint: '.$c->title,
                'meta' => $c->reference_no.' · '.(\App\Enums\ComplaintStatus::options()[$c->status] ?? ucfirst($c->status)),
                'time' => $c->created_at,
                'url' => route('resident.complaints.show', $c),
            ]))
            ->merge(DocumentRequest::where('user_id', $id)->latest()->take(3)->get()->map(fn (DocumentRequest $d) => [
                'icon' => 'file',
                'title' => 'Document: '.$d->typeName(),
                'meta' => $d->reference_no.' · '.$d->statusLabel(),
                'time' => $d->created_at,
                'url' => route('resident.documents.show', $d),
            ]))
            ->merge(Appointment::where('user_id', $id)->latest()->take(3)->get()->map(fn (Appointment $a) => [
                'icon' => 'calendar',
                'title' => 'Appointment: '.$a->subject,
                'meta' => $a->reference_no.' · '.$a->statusLabel(),
                'time' => $a->created_at,
                'url' => route('resident.appointments.index'),
            ]))
            ->merge(EmergencyReport::where('user_id', $id)->latest()->take(2)->get()->map(fn (EmergencyReport $e) => [
                'icon' => 'shield',
                'title' => 'Emergency: '.$e->categoryName(),
                'meta' => $e->reference_no.' · '.$e->statusLabel(),
                'time' => $e->created_at,
                'url' => route('resident.emergency.show', $e),
            ]))
            ->sortByDesc('time')
            ->take(6)
            ->values();

        return view('resident.dashboard', [
            'user' => $user,
            'recentActivity' => $recentActivity,
            'openComplaints' => $openComplaints,
            'activeDocuments' => $activeDocuments,
            'upcomingAppointments' => $upcoming,
            'nextAppointment' => $upcoming->first(),
            'myTicket' => $myTicket,
            'isFirstVisit' => $isFirstVisit,
            'announcements' => Announcement::published()->limit(5)->get(),
            'complaints' => Complaint::mine($id)->latest()->limit(3)->get(),
            'statuses' => \App\Enums\ComplaintStatus::options(),
            'categories' => ComplaintController::CATEGORIES,
            'barangay' => $barangay,
        ]);
    }
}
