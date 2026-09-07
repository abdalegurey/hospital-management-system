<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        \App\Events\LabRequestCreated::class => [
            \App\Listeners\NotifyReceptionistOfLabRequestPayment::class,
        ],
        \App\Events\LabRequestPaid::class => [
            \App\Listeners\NotifyLabTechnicianOfPaymentConfirmation::class,
        ],
        \App\Events\PrescriptionCreated::class => [
            \App\Listeners\NotifyPharmacistOfPrescription::class,
        ],
        \App\Events\PrescriptionUpdated::class => [
            \App\Listeners\NotifyPharmacistOfPrescriptionUpdate::class,
        ],
        \App\Events\SurgeryScheduled::class => [
            \App\Listeners\NotifyReceptionistOfSurgeryPayment::class,
        ],
        \App\Events\LabResultUploaded::class => [
            \App\Listeners\NotifyDoctorOfLabResult::class,
        ],
        \App\Events\LabResultRecheck::class => [
            \App\Listeners\NotifyLabTechnicianOfRecheck::class,
        ],
        \App\Events\AppointmentScheduled::class => [
            \App\Listeners\NotifyDoctorOfNewAppointment::class,
        ],
        \App\Events\AppointmentDoctorReassigned::class => [
            \App\Listeners\NotifyDoctorsOfAppointmentReassignment::class,
        ],
        \App\Events\AppointmentStarted::class => [
            \App\Listeners\NotifyDoctorOfAppointment::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
