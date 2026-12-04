<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ScopesAdminQueries;
use App\Models\AssistanceBeneficiary;
use App\Models\AssistanceProgram;
use App\Models\CensusRecord;
use App\Models\EmergencyReport;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    use ScopesAdminQueries;

    public function index()
    {
        return view('admin.reports.index');
    }

    public function census(Request $request)
    {
        $records = $this->censusQuery($request)->get();

        return view('admin.reports.census', compact('records'));
    }

    public function residents(Request $request)
    {
        $residents = $this->residentsQuery($request)->get();

        return view('admin.reports.residents', compact('residents'));
    }

    public function beneficiaries(Request $request)
    {
        $program = $this->programFilter($request);
        $items = $this->beneficiariesQuery($program)->get();
        $programs = AssistanceProgram::orderBy('title')->get();

        return view('admin.reports.beneficiaries', compact('items', 'programs', 'program'));
    }

    public function attendance(Request $request)
    {
        $event = $this->eventFilter($request);
        $items = $this->attendanceQuery($event)->get();
        $events = Event::orderBy('title')->get();

        return view('admin.reports.attendance', compact('items', 'events', 'event'));
    }

    public function emergency(Request $request)
    {
        $items = $this->emergencyQuery($request)->get();

        return view('admin.reports.emergency', compact('items'));
    }

    /**
     * The same five reports as a spreadsheet.
     *
     * Printing a wide table to PDF is fine for a wall, and useless for a
     * spreadsheet someone actually wants to sort or hand to the city. The
     * filters in the URL are honoured here too, so what downloads matches
     * exactly what is on screen when the button is pressed.
     */
    public function export(Request $request, string $type)
    {
        $rows = match ($type) {
            'census' => $this->censusRows($request),
            'residents' => $this->residentsRows($request),
            'beneficiaries' => $this->beneficiariesRows($request),
            'attendance' => $this->attendanceRows($request),
            'emergency' => $this->emergencyRows($request),
            default => abort(404),
        };

        $filename = 'barangay-'.$type.'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');

            /* Excel assumes the machine's ANSI code page for a CSV without a
               byte-order mark, which is how "Peña" becomes "PeÃ±a" in the
               first column. Three bytes prevent the whole class of report. */
            fwrite($out, "\xEF\xBB\xBF");

            foreach ($rows as $row) {
                fputcsv($out, array_map([$this, 'csvCell'], $row), ',', '"', '', "\r\n");
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * A cell a spreadsheet will not execute.
     *
     * A resident can name a complaint "=HYPERLINK(...)", and Excel happily
     * runs it when the officer opens the file. Leading those values with an
     * apostrophe keeps the text and disarms the formula.
     */
    private function csvCell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'".$value;
        }

        return $value;
    }

    /* ---------------------------------------------------------------------
       One query per report, shared by the page and the download, so the two
       can never drift apart.
       --------------------------------------------------------------------- */

    private function censusQuery(Request $request): Builder
    {
        $q = CensusRecord::with('barangay');

        if ($bid = $this->effectiveBarangayId()) {
            $q->where('barangay_id', $bid);
        } elseif ($request->filled('barangay') && $request->barangay !== 'all') {
            $q->where('barangay_id', $request->barangay);
        }

        return $q->orderBy('barangay_id')->orderBy('full_name');
    }

    private function residentsQuery(Request $request): Builder
    {
        $q = User::where('role', 'resident')->with('barangay');

        if ($bid = $this->effectiveBarangayId()) {
            $q->where('barangay_id', $bid);
        } elseif ($request->filled('barangay') && $request->barangay !== 'all') {
            $q->where('barangay_id', $request->barangay);
        }

        return $q->orderBy('name');
    }

    private function programFilter(Request $request): ?AssistanceProgram
    {
        $id = $request->get('program');

        return $id ? AssistanceProgram::findOrFail($id) : null;
    }

    private function beneficiariesQuery(?AssistanceProgram $program): Builder
    {
        $q = AssistanceBeneficiary::with(['resident.barangay', 'program']);

        if ($program) {
            $q->where('assistance_program_id', $program->id);
        }

        return $q->orderBy('reference_no');
    }

    private function eventFilter(Request $request): ?Event
    {
        $id = $request->get('event');

        return $id ? Event::findOrFail($id) : null;
    }

    private function attendanceQuery(?Event $event): Builder
    {
        $q = EventRegistration::with(['resident.barangay', 'event']);

        if ($event) {
            $q->where('event_id', $event->id);
        }

        return $q->orderBy('reference_no');
    }

    private function emergencyQuery(Request $request): Builder
    {
        $q = EmergencyReport::with(['reporter', 'barangay']);

        if ($bid = $this->effectiveBarangayId()) {
            $q->where('barangay_id', $bid);
        }

        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }

        return $q->orderByDesc('id');
    }

    /* ---------------------------------------------------------------------
       Rows for the download. The first row is the header a person reads.
       --------------------------------------------------------------------- */

    private function censusRows(Request $request): array
    {
        $rows = [['Name', 'Sex', 'Age', 'Barangay', 'Purok', 'Household']];

        foreach ($this->censusQuery($request)->get() as $r) {
            $rows[] = [$r->full_name, $r->sex, $r->age, $r->barangay?->name, $r->purok, $r->household_no];
        }

        return $rows;
    }

    private function residentsRows(Request $request): array
    {
        $rows = [['Name', 'E-mail', 'Mobile', 'Barangay', 'Purok', 'Registered']];

        foreach ($this->residentsQuery($request)->get() as $r) {
            $rows[] = [
                $r->name, $r->email, $r->phone, $r->barangay?->name, $r->purok,
                $r->created_at?->format('Y-m-d'),
            ];
        }

        return $rows;
    }

    private function beneficiariesRows(Request $request): array
    {
        $rows = [['Resident', 'Barangay', 'Program', 'Reference', 'Status', 'Claimed']];

        foreach ($this->beneficiariesQuery($this->programFilter($request))->get() as $r) {
            $rows[] = [
                $r->resident?->name, $r->resident?->barangay?->name, $r->program?->title,
                $r->reference_no, $r->status, $r->claimed_at?->format('Y-m-d H:i'),
            ];
        }

        return $rows;
    }

    private function attendanceRows(Request $request): array
    {
        $rows = [['Resident', 'Barangay', 'Event', 'Reference', 'Status', 'Attended']];

        foreach ($this->attendanceQuery($this->eventFilter($request))->get() as $r) {
            $rows[] = [
                $r->resident?->name, $r->resident?->barangay?->name, $r->event?->title,
                $r->reference_no, $r->status, $r->attended_at?->format('Y-m-d H:i'),
            ];
        }

        return $rows;
    }

    private function emergencyRows(Request $request): array
    {
        $rows = [['Reference', 'Reporter', 'Category', 'Barangay', 'Priority', 'Status', 'Filed']];

        foreach ($this->emergencyQuery($request)->get() as $r) {
            $rows[] = [
                $r->reference_no, $r->reporter?->name, $r->category, $r->barangay?->name,
                $r->priority, $r->status, $r->created_at?->format('Y-m-d H:i'),
            ];
        }

        return $rows;
    }
}
