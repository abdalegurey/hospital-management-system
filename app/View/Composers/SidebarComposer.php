<?php

namespace App\View\Composers;

use App\Models\LabRequest;
use App\Models\Prescription;
use App\Models\RadiologyRequest;
use App\Models\RadiologyResult;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SidebarComposer
{
  public function compose(View $view): void
  {
    if (! auth()->check()) {
      return;
    }

    $user = auth()->user();
    $role = strtolower(trim((string) ($user->role ?? '')));
    $userId = (int) $user->id;
    $doctorId = (int) ($user->doctor->id ?? 0);

    $view->with('sidebarPendingPrescriptions', $this->cachedCount(
      "sidebar.prescriptions.pending",
      60,
      fn () => Prescription::where('status', 'Pending')->count(),
      in_array($role, ['admin', 'pharmacist'], true)
    ));

    $view->with('sidebarPendingLabRequests', $this->cachedCount(
      "sidebar.lab.pending.doctor.{$doctorId}",
      60,
      fn () => LabRequest::where('doctor_id', $doctorId)
        ->whereIn('status', ['Pending', 'In Progress'])
        ->count(),
      $role === 'doctor' && $doctorId > 0
    ));

    $view->with('sidebarUnservedLabCount', $this->cachedCount(
      "sidebar.lab.unserved.doctor.{$doctorId}",
      60,
      fn () => LabRequest::where('doctor_id', $doctorId)
        ->where('lab_status', 'processed')
        ->whereDoesntHave('prescriptions')
        ->whereDoesntHave('surgeries')
        ->whereDoesntHave('admissions')
        ->whereDoesntHave('additionalLabRequests')
        ->when(Schema::hasColumn('radiology_requests', 'returned_lab_result_id'), function ($query) {
          return $query->whereDoesntHave('additionalRadiologyRequests');
        })
        ->count(),
      $role === 'doctor' && $doctorId > 0
    ));

    $view->with('sidebarRadiologyAfterLabCount', $this->cachedCount(
      "sidebar.radiology.after_lab.doctor.{$doctorId}",
      60,
      fn () => RadiologyRequest::where('doctor_id', $doctorId)
        ->whereNotNull('returned_lab_result_id')
        ->whereHas('returnedLabResult', fn ($q) => $q->where('lab_status', 'processed'))
        ->count(),
      $role === 'doctor' && $doctorId > 0
    ));

    $view->with('sidebarReturnedRadiologyCount', $this->cachedCount(
      "sidebar.radiology.returned.doctor.{$doctorId}",
      60,
      fn () => RadiologyResult::whereHas('request', fn ($q) => $q->where('doctor_id', $doctorId))
        ->whereIn('report_status', ['Final', 'Preliminary'])
        ->whereDoesntHave('prescriptions')
        ->whereDoesntHave('surgeries')
        ->whereDoesntHave('admissions')
        ->whereDoesntHave('additionalLabRequests')
        ->whereDoesntHave('additionalRadiologyRequests')
        ->count(),
      $role === 'doctor' && $doctorId > 0
    ));

    $view->with('sidebarPendingRadiologyCount', $this->cachedCount(
      "sidebar.radiology.queue.pending",
      60,
      fn () => RadiologyRequest::whereIn('payment_status', ['Paid', 'Partial'])
        ->whereDoesntHave('result')
        ->count(),
      in_array($role, ['radiologist', 'admin'], true)
    ));
  }

  protected function cachedCount(string $key, int $seconds, callable $callback, bool $enabled): int
  {
    if (! $enabled) {
      return 0;
    }

    return (int) Cache::remember($key, $seconds, $callback);
  }
}
