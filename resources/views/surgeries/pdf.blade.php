@extends('layouts.pdf')

@section('title', 'Surgery #' . $surgery->id)

@section('styles')
<style>
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 12px; color:#333; }
        h1 { font-size: 20px; margin-bottom: 10px; }
        .row { display: flex; justify-content: space-between; }
        .box { padding: 10px; border: 1px solid #ddd; margin-bottom: 8px; }
        .label { color:#666; font-size: 11px; }
    </style>
@endsection

@section('content')
    <h1>🩺 Surgery Report</h1>
    <div class="box">
        <div class="row">
            <div>
                <div class="label">Surgery</div>
                <strong>{{ $surgery->surgery_type }}</strong>
            </div>
            <div>
                <div class="label">Date Created</div>
                <strong>{{ $surgery->created_at->format('M d, Y h:i A') }}</strong>
            </div>
        </div>
    </div>
    <div class="box">
        <div class="row">
            <div>
                <div class="label">Patient</div>
                <strong>{{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}</strong>
            </div>
            <div>
                <div class="label">Doctor</div>
                <strong>Dr. {{ $surgery->doctor->first_name ?? '' }} {{ $surgery->doctor->last_name ?? '' }}</strong>
            </div>
        </div>
    </div>
    <div class="box">
        <div class="label">Description</div>
        <div>{{ $surgery->description }}</div>
    </div>
    @php
        $paymentStatus = strtolower($surgery->payment_status ?? 'pending');
        $statusLabel = [
            'paid' => 'Paid',
            'partially_paid' => 'Partial',
            'pending' => 'Unpaid',
        ][$paymentStatus] ?? ucfirst($paymentStatus);
        $finalAmount = $surgery->final_amount;
        $amountPaid = $surgery->amount_paid ?? 0;
        $balance = max(0, $finalAmount - $amountPaid);
    @endphp
    <div class="box">
        <div class="row">
            <div>
                <div class="label">Payment Status</div>
                <strong>{{ $statusLabel }}</strong>
            </div>
            <div>
                <div class="label">Final Amount</div>
                <strong>${{ number_format($finalAmount, 2) }}</strong>
            </div>
        </div>
    </div>
    
    <div class="box" style="background-color: #f0f9ff; border: 2px solid #0ea5e9;">
        <h2 style="margin-top: 0; color: #0369a1;">Payment Details</h2>
        <div class="row">
            <div>
                <div class="label">Original Price</div>
                <strong>${{ number_format($surgery->surgery_cost ?? $surgery->price ?? 0, 2) }}</strong>
            </div>
            <div>
                <div class="label">Discount Applied</div>
                <strong style="color: #dc2626;">-${{ number_format($surgery->discount ?? 0, 2) }}</strong>
            </div>
        </div>
        <div class="row" style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #0ea5e9;">
            <div>
                <div class="label">Amount Paid</div>
                <strong style="color: #16a34a; font-size: 16px;">${{ number_format($amountPaid, 2) }}</strong>
            </div>
            <div>
                <div class="label">Balance Due</div>
                <strong style="color: {{ $balance > 0 ? '#dc2626' : '#16a34a' }};">
                    ${{ number_format($balance, 2) }}
                </strong>
            </div>
        </div>
        <div class="row" style="margin-top: 10px;">
            <div>
                <div class="label">Payment Method</div>
                <strong>{{ ucfirst(str_replace('_', ' ', $surgery->payment_method ?? 'N/A')) }}</strong>
            </div>
            <div>
                <div class="label">Payment Date</div>
                <strong>{{ $surgery->payment_date ? $surgery->payment_date->format('M d, Y h:i A') : 'Pending' }}</strong>
            </div>
        </div>
        <div class="row" style="margin-top: 10px;">
            <div>
                <div class="label">Handled By</div>
                <strong>
                    @if($surgery->paymentReceivedBy)
                        {{ $surgery->paymentReceivedBy->name ?? (($surgery->paymentReceivedBy->first_name ?? '') . ' ' . ($surgery->paymentReceivedBy->last_name ?? '')) }}
                    @else
                        Reception Desk
                    @endif
                </strong>
            </div>
            <div>
                <div class="label">Status Note</div>
                <strong>
                    @if($paymentStatus === 'paid')
                        Fully paid. Surgery cleared for scheduling.
                    @elseif($paymentStatus === 'partially_paid')
                        Partial payment received. Remaining balance is due before surgery.
                    @else
                        Payment pending. Collect payment before confirming surgery.
                    @endif
                </strong>
            </div>
        </div>
    </div>
@endsection

@section('footer')
    <p>Hospital Management System | Generated on {{ now()->format('F d, Y h:i A') }}</p>
@endsection


