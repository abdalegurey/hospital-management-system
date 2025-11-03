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
		'occupied_beds',
		'location',
		'description',
		'is_active',
	];

	public function admissions()
	{
		return $this->hasMany(Admission::class);
	}

	public function getAvailableBedsAttribute(): int
	{
		return max(0, (int) $this->capacity - (int) $this->occupied_beds);
	}
}
