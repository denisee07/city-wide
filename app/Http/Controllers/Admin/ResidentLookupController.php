<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ScopesAdminQueries;
use App\Http\Controllers\Controller;
use App\Models\AssistanceBeneficiary;
use App\Models\EmergencyReport;
use App\Models\EventRegistration;
use App\Models\User;
use App\Support\QrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * One resident, seen whole: identity, QR, and every desk they have touched.
 *
 * The scan screens answer "is this person on the ayuda list?" or "are they
 * registered for this event?". This page answers the other question a window
 * clerk asks all day - "who is this?" - when somebody arrives without their
 * reference number and the paper in their hand is not enough.
 */
class ResidentLookupController extends Controller
{
    use ScopesAdminQueries;

    public function index(Request $request): View|RedirectResponse
    {
        $term = trim($request->string('q')->toString());

        /* A scanned code is an identity, not a search term. Sending it to the
           profile spares the officer one extra click every single time. */
        if (str_starts_with(strtoupper($term), 'RES-')) {
            $match = User::where('role', 'resident')->where('qr_code', $term)->first();

            if ($match) {
                return redirect()->route('admin.residents.show', $match);
            }
        }

        $query = $this->scopedUsers(User::query())->where('role', 'resident');

        if ($term !== '') {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$term.'%')
                ->orWhere('email', 'like', '%'.$term.'%')
                ->orWhere('phone', 'like', '%'.$term.'%')
                ->orWhere('qr_code', 'like', '%'.$term.'%'));
        }

        $residents = $query
            ->with('barangay')
            ->withCount([
                'complaints',
                'documentRequests as requests_count',
                'appointments as appointments_count',
            ])
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.residents.index', [
            'residents' => $residents,
            'term' => $term,
            'scopeLabel' => $this->scopeLabel(),
        ]);
    }

    public function show(User $resident): View
    {
        abort_unless($resident->role === 'resident', 404);

        $resident->load('barangay');
        $id = $resident->id;

        return view('admin.residents.show', [
            'resident' => $resident,
            'qrSvg' => QrCode::svg($resident->ensureQrCode()),
            'counts' => [
                'complaints' => $resident->complaints()->count(),
                'requests' => $resident->documentRequests()->count(),
                'appointments' => $resident->appointments()->count(),
                'queue' => $resident->queueTickets()->count(),
                'assistance' => AssistanceBeneficiary::where('user_id', $id)->count(),
                'events' => EventRegistration::where('user_id', $id)->count(),
                'emergency' => EmergencyReport::where('user_id', $id)->count(),
            ],
            'complaints' => $resident->complaints()->latest()->limit(5)->get(),
            'requests' => $resident->documentRequests()->latest()->limit(5)->get(),
            'appointments' => $resident->appointments()->latest()->limit(5)->get(),
            'beneficiaries' => AssistanceBeneficiary::with('program')->where('user_id', $id)->latest()->limit(5)->get(),
            'registrations' => EventRegistration::with('event')->where('user_id', $id)->latest()->limit(5)->get(),
            'emergency' => EmergencyReport::where('user_id', $id)->latest()->limit(5)->get(),
        ]);
    }
}
