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
		'status',
		'admission_notes',
		'discharge_notes',
		'admitted_by',
		'discharged_by',
	];

	protected $casts = [
		'admission_date' => 'datetime',
		'discharge_date' => 'datetime',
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
}
