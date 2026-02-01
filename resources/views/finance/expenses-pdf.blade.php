@extends('layouts.pdf')

@section('title', 'Expense Receipt - ' . $expense->id)

@section('styles')
<style>
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 12px;
            color: #333;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
            color: #1a202c;
        }
        .header p {
            margin: 5px 0;
            color: #666;
        }
        .details {
            margin-bottom: 30px;
        }
        .details-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .details-row:last-child {
            border-bottom: 2px solid #333;
        }
        .label {
            font-weight: bold;
            color: #666;
            width: 40%;
        }
        .value {
            color: #1a202c;
            width: 60%;
            text-align: right;
        }
        .amount {
            font-size: 20px;
            font-weight: bold;
            color: #dc2626;
        }
        .status {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 5px;
            font-weight: bold;
            font-size: 12px;
        }
        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }
        .status-approved {
            background-color: #d1fae5;
            color: #065f46;
        }
        .status-rejected {
            background-color: #fee2e2;
            color: #991b1b;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            color: #666;
            font-size: 10px;
            border-top: 1px solid #e5e7eb;
            padding-top: 20px;
        }
    </style>
@endsection

@section('content')
    <div class="header">
        <h1>Expense Receipt</h1>
        <p>Hospital Management System</p>
        <p>Expense ID: #{{ $expense->id }}</p>
    </div>

    <div class="details">
        <div class="details-row">
            <span class="label">Description:</span>
            <span class="value">{{ $expense->description }}</span>
        </div>
        <div class="details-row">
            <span class="label">Financial Account:</span>
            <span class="value">{{ $expense->financialAccount->account_name ?? 'N/A' }}</span>
        </div>
        <div class="details-row">
            <span class="label">Expense Type:</span>
            <span class="value">{{ $expense->expenseType->expense_name ?? $expense->expense_type_label }}</span>
        </div>
        <div class="details-row">
            <span class="label">Amount:</span>
            <span class="value amount">-${{ number_format($expense->amount, 2) }}</span>
        </div>
        <div class="details-row">
            <span class="label">Date:</span>
            <span class="value">{{ $expense->expense_date->format('M d, Y') }}</span>
        </div>
        <div class="details-row">
            <span class="label">Status:</span>
            <span class="value">
                <span class="status status-{{ $expense->status }}">{{ ucfirst($expense->status) }}</span>
            </span>
        </div>
        <div class="details-row">
            <span class="label">Created By:</span>
            <span class="value">{{ $expense->createdBy->name ?? 'N/A' }}</span>
        </div>
        <div class="details-row">
            <span class="label">Created At:</span>
            <span class="value">{{ $expense->created_at->format('M d, Y h:i A') }}</span>
        </div>
        @if($expense->approvedBy)
            <div class="details-row">
                <span class="label">Approved/Rejected By:</span>
                <span class="value">{{ $expense->approvedBy->name }}</span>
            </div>
            @if($expense->updated_at)
                <div class="details-row">
                    <span class="label">Updated At:</span>
                    <span class="value">{{ $expense->updated_at->format('M d, Y h:i A') }}</span>
                </div>
            @endif
        @endif
    </div>

    <div class="footer">
        <p>This is a computer-generated document. No signature required.</p>
        <p>Generated on {{ now()->format('M d, Y h:i A') }}</p>
    </div>
@endsection

@section('footer')
    <p>Hospital Management System | Generated on {{ now()->format('F d, Y h:i A') }}</p>
@endsection







