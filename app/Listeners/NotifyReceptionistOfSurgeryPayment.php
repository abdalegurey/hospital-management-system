<?php

namespace App\Listeners;

use App\Events\SurgeryScheduled;
use App\Models\Surgery;
use App\Services\NotificationService;

class NotifyReceptionistOfSurgeryPayment
{
    /**
     * Handle the event.
     */
    public function handle(SurgeryScheduled $event): void
    {
        $surgery = $event->surgery;
        
        // Only notify if surgery requires payment
        if ($surgery && ($surgery->surgery_cost || $surgery->price)) {
            NotificationService::notifyReceptionistSurgeryAwaitingPayment($surgery);
        }
    }
}








































