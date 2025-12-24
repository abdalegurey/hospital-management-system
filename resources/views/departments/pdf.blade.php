@extends('layouts.pdf')

@section('title', 'Departments')

@section('styles')
<style>
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 12px; color: #333; }
        h1 { font-size: 20px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 8px; }
        th { background: #f3f4f6; text-align: left; }
    </style>
@endsection

@section('content')
    <h1>Hospital Departments</h1>
    <table>
        <thead>
            <tr>
                <th style="width:8%">#</th>
                <th style="width:25%">Name</th>
                <th>Description</th>
                <th style="width:18%">Created</th>
            </tr>
        </thead>
        <tbody>
            @foreach($departments as $dept)
            <tr>
                <td>{{ $dept->id }}</td>
                <td>{{ $dept->name }}</td>
                <td>{{ $dept->description }}</td>
                <td>{{ optional($dept->created_at)->format('M d, Y') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
@endsection

@section('footer')
    <p>Hospital Management System | Generated on {{ now()->format('F d, Y h:i A') }}</p>
@endsection



