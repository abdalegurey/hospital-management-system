<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait Searchable
{
    /**
     * Apply search filters to a query
     *
     * @param Builder $query
     * @param array $filters
     * @param array $searchableFields
     * @return Builder
     */
    public function scopeSearch(Builder $query, array $filters = [], array $searchableFields = [])
    {
        // Search by keyword in specified fields
        if ($filters['search'] ?? null) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm, $searchableFields) {
                foreach ($searchableFields as $field) {
                    $q->orWhere($field, 'like', "%{$searchTerm}%");
                }
            });
        }

        // Filter by status
        if ($filters['status'] ?? null) {
            $query->where('status', $filters['status']);
        }

        // Date range filtering
        if ($filters['start_date'] ?? null) {
            $query->whereDate('created_at', '>=', $filters['start_date']);
        }

        if ($filters['end_date'] ?? null) {
            $query->whereDate('created_at', '<=', $filters['end_date']);
        }

        // Sort order
        if ($filters['sort_by'] ?? null) {
            $sortDirection = $filters['sort_direction'] ?? 'desc';
            $query->orderBy($filters['sort_by'], $sortDirection);
        }

        return $query;
    }

    /**
     * Get available status options for this model
     *
     * @return array
     */
    public static function getStatusOptions(): array
    {
        return [
            'Pending' => 'Pending',
            'Active' => 'Active',
            'Completed' => 'Completed',
            'Cancelled' => 'Cancelled',
        ];
    }
}

















