<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Admission extends Model
{
    use HasFactory, \App\Traits\HasServiceAccountingLinks;

	protected $fillable = [
		'journal_entry_id',
		'patient_id',
		'doctor_id',
		'appointment_id',
		'global_appointment_code',
		'returned_lab_result_id',
		'returned_radiology_result_id',
		'ward_id',
		'bed_number',
		'admission_date',
		'expected_discharge_date',
		'discharge_date',
		'nightly_rate',
		'discount',
		'total_amount',
		'amount_paid',
		'payment_status',
		'payment_date',
		'payment_received_by',
		'status',
		'admission_notes',
		'discharge_notes',
		'admitted_by',
		'discharged_by',
		'financial_account_id',
	];

	protected $casts = [
		'admission_date' => 'datetime',
		'expected_discharge_date' => 'datetime',
		'discharge_date' => 'datetime',
		'payment_date' => 'datetime',
		'nightly_rate' => 'decimal:2',
		'discount' => 'decimal:2',
		'total_amount' => 'decimal:2',
		'amount_paid' => 'decimal:2',
	];

	protected static function boot()
	{
		parent::boot();

		// Auto-generate or copy global_appointment_code from appointment, lab result, or radiology result
		static::creating(function ($admission) {
			if (empty($admission->global_appointment_code)) {
				// Try from appointment first
				if ($admission->appointment_id) {
					$appointment = Appointment::find($admission->appointment_id);
					if ($appointment && $appointment->global_appointment_code) {
						$admission->global_appointment_code = $appointment->global_appointment_code;
						return;
					}
				}
				
				// Try from lab result
				if ($admission->returned_lab_result_id) {
					$labRequest = LabRequest::find($admission->returned_lab_result_id);
					if ($labRequest && $labRequest->global_appointment_code) {
						$admission->global_appointment_code = $labRequest->global_appointment_code;
						return;
					}
				}
				
				// Try from radiology result
				if ($admission->returned_radiology_result_id) {
					$radiologyResult = RadiologyResult::find($admission->returned_radiology_result_id);
					if ($radiologyResult && $radiologyResult->radiologyRequest && $radiologyResult->radiologyRequest->global_appointment_code) {
						$admission->global_appointment_code = $radiologyResult->radiologyRequest->global_appointment_code;
						return;
					}
				}
				
				// If none of the above, generate an admission specific code
				$globalCodeService = app(\App\Services\GlobalAppointmentCodeService::class);
				$admission->global_appointment_code = $globalCodeService->generateAdmissionCode();
			}
		});

		static::updating(function ($admission) {
			if (empty($admission->global_appointment_code)) {
				// Try from appointment first
				if ($admission->appointment_id) {
					$appointment = Appointment::find($admission->appointment_id);
					if ($appointment && $appointment->global_appointment_code) {
						$admission->global_appointment_code = $appointment->global_appointment_code;
						return;
					}
				}
				
				// Try from lab result
				if ($admission->returned_lab_result_id) {
					$labRequest = LabRequest::find($admission->returned_lab_result_id);
					if ($labRequest && $labRequest->global_appointment_code) {
						$admission->global_appointment_code = $labRequest->global_appointment_code;
						return;
					}
				}
				
				// Try from radiology result
				if ($admission->returned_radiology_result_id) {
					$radiologyResult = RadiologyResult::find($admission->returned_radiology_result_id);
					if ($radiologyResult && $radiologyResult->radiologyRequest && $radiologyResult->radiologyRequest->global_appointment_code) {
						$admission->global_appointment_code = $radiologyResult->radiologyRequest->global_appointment_code;
						return;
					}
				}
				
				// If none of the above, generate an admission specific code
				$globalCodeService = app(\App\Services\GlobalAppointmentCodeService::class);
				$admission->global_appointment_code = $globalCodeService->generateAdmissionCode();
			}
		});
	}

	public function patient()
	{
		return $this->belongsTo(Patient::class);
	}

	public function doctor()
	{
		return $this->belongsTo(Doctor::class);
	}

	public function appointment()
	{
		return $this->belongsTo(Appointment::class);
	}

	/**
	 * Get the returned lab result that triggered this admission
	 */
	public function returnedLabResult()
	{
		return $this->belongsTo(LabRequest::class, 'returned_lab_result_id');
	}

	public function returnedRadiologyResult()
	{
		return $this->belongsTo(RadiologyResult::class, 'returned_radiology_result_id');
	}

	public function ward()
	{
		return $this->belongsTo(Ward::class);
	}

	public function financialAccount()
	{
		return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
	}

	public function admittedBy()
	{
		return $this->belongsTo(User::class, 'admitted_by');
	}

	public function dischargedBy()
	{
		return $this->belongsTo(User::class, 'discharged_by');
	}

	public function paymentReceivedBy()
	{
		return $this->belongsTo(User::class, 'payment_received_by');
	}

	public function payments()
	{
		return $this->hasMany(AdmissionPayment::class);
	}

	public function equipmentUsages()
	{
		return $this->hasMany(AdmissionEquipment::class);
	}

	/**
	 * Get the follow-up record for this admission (polymorphic).
	 */
	public function followUp()
	{
		return $this->morphOne(FollowUp::class, 'followupable');
	}

	public function voiceNotes()
	{
		return $this->morphMany(VoiceNote::class, 'noteable');
	}

	public static function getStatusOptions(): array
	{
		return [
			'Admitted' => 'Admitted',
			'Under Observation' => 'Under Observation',
			'Recovering' => 'Recovering',
			'Ready for Discharge' => 'Ready for Discharge',
			'Discharged' => 'Discharged',
			'Early Discharge' => 'Early Discharge',
			'Transferred' => 'Transferred',
			'Cancelled' => 'Cancelled',
		];
	}

	/**
	 * Check if admission is currently active (not discharged)
	 */
	public function isActive(): bool
	{
		return !in_array($this->status, ['Discharged', 'Early Discharge', 'Cancelled']);
	}

	/**
	 * Check if expected discharge date has been reached
	 */
	public function isDischargeDateReached(): bool
	{
		if (!$this->expected_discharge_date) {
			return false;
		}
		return now()->greaterThanOrEqualTo($this->expected_discharge_date);
	}

	/**
	 * Check if this is an early discharge (discharged before expected date)
	 */
	public function isEarlyDischarge(): bool
	{
		if (!$this->expected_discharge_date || !$this->discharge_date) {
			return false;
		}
		return $this->discharge_date->lessThan($this->expected_discharge_date);
	}

	/**
	 * Automatically discharge admission when expected discharge date is reached
	 */
	public function autoDischarge(): bool
	{
		if (!$this->isActive() || !$this->isDischargeDateReached()) {
			return false;
		}

		DB::beginTransaction();
		try {
			$this->status = 'Discharged';
			$this->discharge_date = $this->expected_discharge_date;
			
			// Recalculate billing based on actual discharge date
			// Calculate days: discharge_date - admission_date (nights stayed)
			$days = max(1, $this->admission_date->copy()->startOfDay()->diffInDays($this->discharge_date->copy()->startOfDay()));
			$pricePerDay = $this->ward->price_per_day ?? $this->nightly_rate ?? 5.00;
			$wardTotal = $days * $pricePerDay;
			
			// Recalculate equipment costs based on actual days
			$equipmentTotal = 0;
			$this->load('equipmentUsages.equipment');
			foreach ($this->equipmentUsages as $usage) {
				$equipment = $usage->equipment;
				if ($equipment) {
					if ($usage->usage_type === 'per_day') {
						$equipmentTotal += $equipment->rental_price * $days;
					} else {
						$equipmentTotal += $equipment->rental_price * ($days * 24);
					}
				}
			}
			$this->total_amount = $wardTotal + $equipmentTotal;
			if ($this->discount) {
				$this->total_amount = max(0, $this->total_amount - $this->discount);
			}
			
			$this->save();

			// Free ward capacity (remaining capacity increases by 1)
			if ($this->ward) {
				$this->ward->releaseBed();
			}

			DB::commit();
			return true;
		} catch (\Exception $e) {
			DB::rollBack();
			return false;
		}
	}

	/**
	 * Discharge patient early (before expected discharge date)
	 */
	public function earlyDischarge($dischargedBy = null): bool
	{
		if (!$this->isActive()) {
			return false;
		}

		DB::beginTransaction();
		try {
			$this->status = 'Early Discharge';
			$this->discharge_date = now();
			if ($dischargedBy) {
				$this->discharged_by = $dischargedBy;
			}
			
			// Recalculate billing based on actual discharge date
			// Calculate days: discharge_date - admission_date (nights stayed)
			$days = max(1, $this->admission_date->copy()->startOfDay()->diffInDays($this->discharge_date->copy()->startOfDay()));
			$pricePerDay = $this->ward->price_per_day ?? $this->nightly_rate ?? 5.00;
			$wardTotal = $days * $pricePerDay;
			
			// Recalculate equipment costs based on actual days
			$equipmentTotal = 0;
			$this->load('equipmentUsages.equipment');
			foreach ($this->equipmentUsages as $usage) {
				$equipment = $usage->equipment;
				if ($equipment) {
					if ($usage->usage_type === 'per_day') {
						$equipmentTotal += $equipment->rental_price * $days;
					} else {
						$equipmentTotal += $equipment->rental_price * ($days * 24);
					}
				}
			}
			$this->total_amount = $wardTotal + $equipmentTotal;
			if ($this->discount) {
				$this->total_amount = max(0, $this->total_amount - $this->discount);
			}
			
			$this->save();

			// Free ward capacity immediately (remaining capacity increases by 1)
			if ($this->ward) {
				$this->ward->releaseBed();
			}

			DB::commit();
			return true;
		} catch (\Exception $e) {
			DB::rollBack();
			return false;
		}
	}

	/**
	 * Update status and handle capacity changes
	 */
	public function updateStatusWithCapacity(string $newStatus, $dischargedBy = null): bool
	{
		$oldStatus = $this->status;
		$wasActive = $this->isActive();
		$isNowDischarged = in_array($newStatus, ['Discharged', 'Early Discharge']);

		DB::beginTransaction();
		try {
			$this->status = $newStatus;

			if ($isNowDischarged && !$this->discharge_date) {
				$this->discharge_date = now();
				if ($dischargedBy) {
					$this->discharged_by = $dischargedBy;
				}
			}

			// Recalculate billing when patient is discharged
			if ($isNowDischarged && $this->discharge_date) {
				// Calculate days: discharge_date - admission_date
				$days = max(1, $this->admission_date->diffInDays($this->discharge_date));
				$pricePerDay = $this->ward->price_per_day ?? $this->nightly_rate ?? 5.00;
				$wardTotal = $days * $pricePerDay;
				
				// Add equipment costs
				$equipmentTotal = $this->equipmentUsages()->sum('total_cost');
				$this->total_amount = $wardTotal + $equipmentTotal;
			}

			// If moving from active to discharged, free capacity (remaining capacity increases by 1)
			if ($wasActive && $isNowDischarged && $this->ward) {
				$this->ward->releaseBed();
			}

			// If moving from discharged back to active, occupy capacity
			if (!$wasActive && !$isNowDischarged && $this->ward) {
				if (!$this->ward->occupyBed()) {
					DB::rollBack();
					return false; // Ward is full
				}
			}

			$this->save();
			DB::commit();
			return true;
		} catch (\Exception $e) {
			DB::rollBack();
			return false;
		}
	}

	/**
	 * Calculate the number of days between admission and discharge (or expected discharge date)
	 * Counts calendar days (e.g., Dec 22 to Dec 23 = 2 days)
	 */
	public function calculateDays(): int
	{
		if (!$this->admission_date) {
			return 1;
		}
		
		$endDate = $this->discharge_date ?? $this->expected_discharge_date ?? now();
		
		// Count nights stayed: if admitted Jan 13 and discharged Jan 17, that's 4 nights
		// Use startOfDay() to normalize times and count calendar days (nights)
		// Example: Jan 13 to Jan 17 = 4 days (nights: 13-14, 14-15, 15-16, 16-17)
		$start = $this->admission_date->copy()->startOfDay();
		$end = $endDate->copy()->startOfDay();
		
		// Calculate difference in calendar days (nights stayed)
		// diffInDays already gives correct count: Jan 13 to Jan 17 = 4 days
		$days = $start->diffInDays($end);
		
		// Ensure minimum 1 day
		return max(1, $days);
	}

	/**
	 * Calculate the number of nights between admission and discharge (or current date)
	 * @deprecated Use calculateDays() instead
	 */
	public function calculateNights(): int
	{
		return $this->calculateDays();
	}

	/**
	 * Calculate total admission cost based on ward price per day and duration
	 */
	public function calculateAdmissionCost(): float
	{
		if (!$this->ward || !$this->ward->price_per_day) {
			// Fallback to nightly_rate if ward price not set
			$days = $this->calculateDays();
			$subtotal = $days * ($this->nightly_rate ?? 0);
			return max(0, $subtotal - ($this->discount ?? 0));
		}

		$days = $this->calculateDays();
		$pricePerDay = $this->ward->price_per_day;
		$subtotal = $days * $pricePerDay;
		
		return max(0, $subtotal - ($this->discount ?? 0));
	}

	/**
	 * Calculate the total amount based on nights and nightly rate
	 * @deprecated Use calculateAdmissionCost() instead
	 */
	public function calculateTotalAmount(): float
	{
		return $this->calculateAdmissionCost();
	}

	/**
	 * Auto-update total amount when admission dates change
	 */
	public function updateTotalAmount(): void
	{
		$this->total_amount = $this->calculateAdmissionCost();
		$this->save();
	}

	/**
	 * Calculate the remaining balance
	 */
	public function calculateBalance(): float
	{
		return max(0, $this->total_amount - $this->amount_paid);
	}

	/**
	 * Check if admission is fully paid
	 */
	public function isFullyPaid(): bool
	{
		return $this->amount_paid >= ($this->total_amount - 0.01); // Allow for rounding differences
	}

	/**
	 * Update payment status based on amount paid
	 */
	public function updatePaymentStatus(): void
	{
		if ($this->isFullyPaid()) {
			$this->payment_status = 'Paid';
		} elseif ($this->amount_paid > 0) {
			$this->payment_status = 'Partial';
		} else {
			$this->payment_status = 'Unpaid';
		}
		$this->save();
	}
}
