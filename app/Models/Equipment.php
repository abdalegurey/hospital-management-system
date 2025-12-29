<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Equipment extends Model
{
    use HasFactory;

    public const PRICE_TYPE_PER_DAY = 'per_day';
    public const PRICE_TYPE_PER_HOUR = 'per_hour';

    public const STATUS_AVAILABLE = 'Available';
    public const STATUS_IN_USE = 'In Use';
    public const STATUS_MAINTENANCE = 'Maintenance';

    protected $fillable = [
        'name',
        'category',
        'rental_price_type',
        'rental_price',
        'status',
        'notes',
    ];

    protected $casts = [
        'rental_price' => 'decimal:2',
    ];

    public static function priceTypeOptions(): array
    {
        return [
            self::PRICE_TYPE_PER_DAY => 'Per Day',
            self::PRICE_TYPE_PER_HOUR => 'Per Hour',
        ];
    }

    public static function statusOptions(): array
    {
        return [
            self::STATUS_AVAILABLE,
            self::STATUS_IN_USE,
            self::STATUS_MAINTENANCE,
        ];
    }
}





