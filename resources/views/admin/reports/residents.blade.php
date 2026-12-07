@php $portal = 'admin'; @endphp
@extends('layouts.portal')

@section('title', 'Resident list — '.config('app.name'))
@section('topbar-title', 'Printables & Reports')

@section('content')
    <div class="page-head">
        <div><span class="eyebrow">Reports</span><h1>Resident registration list</h1></div>
        <div class="page-head-actions">
            <a href="{{ route('admin.reports.export', ['report' => 'residents'] + request()->query()) }}" class="btn btn-ghost">
                <x-icon name="download" size="16" /> Download CSV
            </a>
            <button onclick="window.print()" class="btn btn-primary">Print / Save PDF</button>
        </div>
    </div>

    <section class="card" style="padding: 1.5rem;">
        <div class="table-wrap">
            <table class="table" style="width: 100%;">
                <thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Phone</th><th scope="col">Barangay</th><th scope="col">Purok</th><th scope="col">Registered</th></tr></thead>
                <tbody>
                    @forelse ($residents as $u)
                        <tr>
                            <td>{{ $u->name }}</td>
                            <td>{{ $u->email }}</td>
                            <td>{{ $u->phone }}</td>
                            <td>{{ $u->barangay?->name ?? '—' }}</td>
                            <td>{{ $u->purok }}</td>
                            <td>{{ $u->created_at->format('M j, Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="center" style="padding: 3rem 1.5rem; color: var(--dim);">
                                No residents found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;" class="small dim">
            <span>Total: {{ $residents->count() }} records</span>
            <span>Generated {{ now()->format('M j, Y g:i A') }}</span>
        </div>
    </section>
@endsection