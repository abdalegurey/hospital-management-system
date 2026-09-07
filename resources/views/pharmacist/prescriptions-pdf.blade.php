@extends('layouts.pdf')

@section('title', 'Prescriptions List')

@section('styles')
<style>
    body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 10px; color: #333; }
    .header { text-align: center; margin-bottom: 14px; border-bottom: 2px solid #2563eb; padding-bottom: 8px; }
    .header h1 { font-size: 18px; margin: 0 0 4px 0; color: #111827; }
    .header p { margin: 2px 0; font-size: 10px; color: #6b7280; }
    .summary { background: #eff6ff; border: 1px solid #bfdbfe; padding: 8px 10px; margin-bottom: 12px; border-radius: 4px; }
    .summary strong { color: #1d4ed8; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #2563eb; color: #fff; padding: 6px 5px; font-size: 9px; text-align: left; }
    td { padding: 5px; border: 1px solid #e5e7eb; font-size: 9px; vertical-align: top; }
    tr:nth-child(even) td { background: #f9fafb; }
    .status-pending { color: #b45309; font-weight: bold; }
    .status-completed { color: #15803d; font-weight: bold; }
    .footer { margin-top: 12px; font-size: 8px; color: #9ca3af; text-align: center; }
</style>
@endsection

@section('content')
<div class="header">
    <h1>Prescriptions List</h1>
    <p>Hospital Pharmacy — Generated {{ now()->format('M d, Y h:i A') }}</p>
    @if(!empty($filters['status']) || !empty($filters['search']) || !empty($filters['from_date']) || !empty($filters['to_date']))
        <p>
            Filters:
            @if(!empty($filters['status']))
                Status: {{ $statusOptions[$filters['status']] ?? $filters['status'] }}
            @endif
            @if(!empty($filters['search']))
                | Search: {{ $filters['search'] }}
            @endif
            @if(!empty($filters['from_date']) || !empty($filters['to_date']))
                | Date:
                {{ $filters['from_date'] ?: '...' }}
                to
                {{ $filters['to_date'] ?: '...' }}
            @endif
        </p>
    @endif
</div>

<div class="summary">
    <strong>{{ $statusSummary['total'] }}</strong> prescription(s) —
    Pending: <strong>{{ $statusSummary['pending'] }}</strong>,
    Completed: <strong>{{ $statusSummary['completed'] }}</strong>
</div>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Date</th>
            <th>Patient</th>
            <th>Doctor</th>
            <th>Diagnosis</th>
            <th>Medicines</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse($prescriptions as $prescription)
            <tr>
                <td>#{{ $prescription->id }}</td>
                <td>{{ $prescription->created_at->format('M d, Y') }}</td>
                <td>{{ $prescription->patient?->first_name }} {{ $prescription->patient?->last_name }}</td>
                <td>Dr. {{ $prescription->doctor?->first_name }} {{ $prescription->doctor?->last_name }}</td>
                <td>{{ $prescription->diagnosis }}</td>
                <td>
                    @if($prescription->medicines_data)
                        {{ count($prescription->medicines_data) }} medicine(s)
                    @else
                        —
                    @endif
                </td>
                <td class="{{ $prescription->status === 'Pending' ? 'status-pending' : ($prescription->status === 'Completed' ? 'status-completed' : '') }}">
                    {{ $prescription->status }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" style="text-align: center; padding: 16px; color: #6b7280;">No prescriptions found for the selected filters.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="footer">
    Prescriptions report — {{ config('app.name') }}
</div>
@endsection
