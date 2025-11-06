<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Surgery #{{ $surgery->id }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color:#333; }
        h1 { font-size: 20px; margin-bottom: 10px; }
        .row { display: flex; justify-content: space-between; }
        .box { padding: 10px; border: 1px solid #ddd; margin-bottom: 8px; }
        .label { color:#666; font-size: 11px; }
    </style>
    </head>
<body>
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
    <div class="box">
        <div class="row">
            <div>
                <div class="label">Original Price</div>
                <strong>${{ number_format($surgery->price ?? 0, 2) }}</strong>
            </div>
            <div>
                <div class="label">Payment Status</div>
                <strong>{{ ucfirst(str_replace('_',' ', $surgery->status)) }}</strong>
            </div>
        </div>
    </div>
    
    @if($surgery->status === 'completed' && $surgery->amount_paid > 0)
    <div class="box" style="background-color: #f0f9ff; border: 2px solid #0ea5e9;">
        <h2 style="margin-top: 0; color: #0369a1;">Payment Details</h2>
        <div class="row">
            <div>
                <div class="label">Original Price</div>
                <strong>${{ number_format($surgery->price ?? 0, 2) }}</strong>
            </div>
            <div>
                <div class="label">Discount Applied</div>
                <strong style="color: #dc2626;">-${{ number_format($surgery->discount ?? 0, 2) }}</strong>
            </div>
        </div>
        <div class="row" style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #0ea5e9;">
            <div>
                <div class="label">Final Amount Paid</div>
                <strong style="color: #16a34a; font-size: 16px;">${{ number_format($surgery->amount_paid ?? 0, 2) }}</strong>
            </div>
            <div>
                <div class="label">Payment Method</div>
                <strong>{{ ucfirst(str_replace('_', ' ', $surgery->payment_method ?? 'N/A')) }}</strong>
            </div>
        </div>
        <div class="row" style="margin-top: 10px;">
            <div>
                <div class="label">Payment Date</div>
                <strong>{{ $surgery->payment_date ? $surgery->payment_date->format('M d, Y h:i A') : 'N/A' }}</strong>
            </div>
            <div>
                <div class="label">Handled By</div>
                <strong>
                    @if($surgery->paymentReceivedBy)
                        {{ $surgery->paymentReceivedBy->name ?? ($surgery->paymentReceivedBy->first_name ?? '') . ' ' . ($surgery->paymentReceivedBy->last_name ?? '') }}
                    @else
                        N/A
                    @endif
                </strong>
            </div>
        </div>
    </div>
    @endif
</body>
</html>


