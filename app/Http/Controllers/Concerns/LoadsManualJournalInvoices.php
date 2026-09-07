<?php

namespace App\Http\Controllers\Concerns;

use App\Services\ManualJournalInvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

trait LoadsManualJournalInvoices
{
    protected function manualJournalInvoices(Request $request, string $serviceType): Collection
    {
        $service = app(ManualJournalInvoiceService::class);

        return $service->forServiceType($serviceType, $service->filtersFromRequest($request));
    }
}
