@php $portal = 'admin'; @endphp
@extends('layouts.portal')

@section('title', 'Beneficiary list — '.config('app.name'))
@section('topbar-title', 'Printables & Reports')

@section('content')
    <div class="page-head">
        <div><span class="eyebrow">Reports</span><h1>Beneficiary list</h1></div>
        <div class="page-head-actions">
            <a href="{{ route('admin.reports.export', ['report' => 'beneficiaries'] + request()->query()) }}" class="btn btn-ghost">
                <x-icon name="download" size="16" /> Download CSV
            </a>
            <button onclick="window.print()" class="btn btn-primary">Print / Save PDF</button>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.reports.beneficiaries') }}" class="toolbar">
        <select name="program" class="input">
            <option value="">All programs</option>
            @foreach ($programs as $p)
                <option value="{{ $p->id }}" @selected(optional($program)->id===$p->id)>{{ $p->title }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>

    <section class="card" style="padding: 1.5rem;">
        <div class="table-wrap">
            <table class="table" style="width: 100%;">
                <thead><tr><th scope="col">Resident</th><th scope="col">Barangay</th><th scope="col">Program</th><th scope="col">Reference</th><th scope="col">Status</th><th scope="col">QR</th></tr></thead>
                <tbody>
                    @forelse ($items as $b)
                        <tr>
                            <td>{{ $b->resident?->name }}</td>
                            <td>{{ $b->resident?->barangay?->name }}</td>
                            <td>{{ $b->program?->title }}</td>
                            <td>{{ $b->reference_no }}</td>
                            <td>{{ $b->status }}</td>
                            <td class="tiny">{{ $b->qr_code }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="center" style="padding: 3rem 1.5rem; color: var(--dim);">
                                No beneficiaries found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;" class="small dim">
            <span>Total: {{ $items->count() }} records</span>
            <span>Generated {{ now()->format('M j, Y g:i A') }}</span>
        </div>
    </section>
@endsection