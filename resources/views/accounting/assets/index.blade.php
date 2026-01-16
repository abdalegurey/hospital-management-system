@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Assets Management</h1>
                <p class="text-sm text-gray-500">Manage hospital fixed assets for accounting and depreciation.</p>
            </div>
            <a href="{{ route('accounting.assets.create') }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-semibold">
                <i class="fas fa-plus mr-2"></i>New Asset
            </a>
        </div>

        <div class="bg-white shadow rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Purchase Date</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Purchase Cost</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Useful Life</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200 text-sm">
                    @forelse($assets as $asset)
                        <tr>
                            <td class="px-4 py-2 text-gray-800">{{ $asset->name }}</td>
                            <td class="px-4 py-2 text-gray-600">{{ $asset->category }}</td>
                            <td class="px-4 py-2 text-gray-600">{{ optional($asset->purchase_date)->format('Y-m-d') }}</td>
                            <td class="px-4 py-2 text-right font-mono">${{ number_format($asset->purchase_cost, 2) }}</td>
                            <td class="px-4 py-2 text-right text-gray-600">{{ $asset->useful_life_years }} yrs</td>
                            <td class="px-4 py-2 text-right">
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold {{ $asset->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                                    {{ ucfirst($asset->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-2 text-right space-x-2">
                                <a href="{{ route('accounting.assets.show', $asset) }}" class="text-xs text-blue-600 hover:underline">View</a>
                                <a href="{{ route('accounting.assets.edit', $asset) }}" class="text-xs text-indigo-600 hover:underline">Edit</a>
                                <form action="{{ route('accounting.assets.destroy', $asset) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this asset?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-red-600 hover:underline">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-gray-500 text-sm">No assets found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="px-4 py-3 border-t border-gray-200 bg-gray-50">
                {{ $assets->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

{
  "cells": [],
  "metadata": {
    "language_info": {
      "name": "python"
    }
  },
  "nbformat": 4,
  "nbformat_minor": 2
}