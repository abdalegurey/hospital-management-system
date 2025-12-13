<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Admission extends Model
{
    use HasFactory;

	protected $fillable = [
		'patient_id',
		'doctor_id',
		'returned_lab_result_id',
		'returned_radiology_result_id',
		'ward_id',
		'bed_number',
		'admission_date',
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
	];

	protected $casts = [
		'admission_date' => 'datetime',
		'discharge_date' => 'datetime',
		'payment_date' => 'datetime',
		'nightly_rate' => 'decimal:2',
		'discount' => 'decimal:2',
		'total_amount' => 'decimal:2',
		'amount_paid' => 'decimal:2',
	];

	public function patient()
	{
		return $this->belongsTo(Patient::class);
	}

	public function doctor()
	{
		return $this->belongsTo(Doctor::class);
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
			'Discharged' => 'Discharged',
			'Cancelled' => 'Cancelled',
		];
	}

	/**
	 * Calculate the number of nights between admission and discharge (or current date)
	 */
	public function calculateNights(): int
	{
		$endDate = $this->discharge_date ?? now();
		return max(1, $this->admission_date->diffInDays($endDate));
	}

	/**
	 * Calculate the total amount based on nights and nightly rate
	 */
	public function calculateTotalAmount(): float
	{
		$nights = $this->calculateNights();
		$subtotal = $nights * $this->nightly_rate;
		return max(0, $subtotal - $this->discount);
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
