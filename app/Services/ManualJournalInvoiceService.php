<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Manual journal entries (Customer Sale on Account) shown on service payment screens.
 */
class ManualJournalInvoiceService
{
    public function __construct(
        protected PatientDebtService $patientDebtService
    ) {}

    public function forServiceType(string $serviceType, array $filters = []): Collection
    {
        return $this->patientDebtService
            ->getManualJournalInvoices($filters)
            ->filter(fn (array $row) => ($row['service_type'] ?? '') === $serviceType)
            ->values();
    }

    public function filtersFromRequest(Request $request): array
    {
        $filters = [];

        $dateFrom = $request->input('from_date')
            ?? $request->input('start_date')
            ?? $request->input('date_from');

        $dateTo = $request->input('to_date')
            ?? $request->input('end_date')
            ?? $request->input('date_to');

        if ($dateFrom) {
            $filters['date_from'] = $dateFrom;
        }

        if ($dateTo) {
            $filters['date_to'] = $dateTo;
        }

        if ($request->filled('payment_status')) {
            $status = strtolower((string) $request->payment_status);
            if (in_array($status, ['unpaid', 'partial', 'partially_paid', 'pending'], true)) {
                $filters['payment_status'] = $status === 'partially_paid' ? 'partial' : $status;
            }
        }

        return $filters;
    }

    public function indexRouteForServiceType(?string $serviceType): string
    {
        return match ($serviceType) {
            'Lab' => 'lab-requests.index',
            'Surgery' => 'surgery-payments.index',
            'Radiology' => 'radiology.payments.index',
            'Emergency' => 'emergency-billings.index',
            'Appointment' => 'appointments.index',
            'Admission' => 'admissions.index',
            'Appointment for Transplant Hair' => 'transplant-appointments.index',
            'Services for Transplant Hair' => 'transplant-service-records.index',
            default => 'accounting.journal-entries.index',
        };
    }
}
