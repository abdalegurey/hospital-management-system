<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ward extends Model
{
    use HasFactory;

	protected $fillable = [
		'name',
		'type',
		'capacity',
		'price_per_day',
		'occupied_beds',
		'location',
		'description',
		'is_active',
	];

	protected $casts = [
		'price_per_day' => 'decimal:2',
	];

	public function admissions()
	{
		return $this->hasMany(Admission::class);
	}

	public function activeAdmissions()
	{
		return $this->hasMany(Admission::class)->whereIn('status', ['Admitted', 'Under Observation', 'Recovering']);
	}

	public function getAvailableBedsAttribute(): int
	{
		return max(0, (int) $this->capacity - (int) $this->occupied_beds);
	}

	public function getOccupancyPercentageAttribute(): float
	{
		if ($this->capacity == 0) return 0;
		return ($this->occupied_beds / $this->capacity) * 100;
	}

	public function hasAvailableBeds(): bool
	{
		return $this->available_beds > 0;
	}

	public function isFull(): bool
	{
		return $this->occupied_beds >= $this->capacity;
	}

	/**
	 * Occupy a bed in this ward
	 */
	public function occupyBed(): bool
	{
		if ($this->isFull()) {
			return false;
		}
		$this->increment('occupied_beds');
		return true;
	}

	/**
	 * Release a bed in this ward
	 */
	public function releaseBed(): bool
	{
		if ($this->occupied_beds > 0) {
			$this->decrement('occupied_beds');
			return true;
		}
		return false;
	}
}
