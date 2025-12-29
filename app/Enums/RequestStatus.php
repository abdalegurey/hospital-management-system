<?php

namespace App\Enums;

enum RequestStatus: string
{
    case SCHEDULED = 'Scheduled';
    case PENDING_PAYMENT = 'Pending Payment';
    case IN_PROGRESS = 'In Progress';
    case COMPLETED = 'Completed';
    case CANCELLED = 'Cancelled';

    /**
     * Get all status options as array
     */
    public static function options(): array
    {
        return [
            self::SCHEDULED->value,
            self::PENDING_PAYMENT->value,
            self::IN_PROGRESS->value,
            self::COMPLETED->value,
            self::CANCELLED->value,
        ];
    }

    /**
     * Get status badge color classes
     */
    public function badgeClass(): string
    {
        return match($this) {
            self::PENDING_PAYMENT => 'bg-orange-100 text-orange-800',
            self::IN_PROGRESS => 'bg-blue-100 text-blue-800',
            self::COMPLETED => 'bg-green-100 text-green-800',
            self::CANCELLED => 'bg-red-100 text-red-800',
            self::SCHEDULED => 'bg-gray-100 text-gray-800',
        };
    }

    /**
     * Check if status allows cancellation
     */
    public function canBeCancelled(): bool
    {
        return in_array($this, [self::PENDING_PAYMENT, self::SCHEDULED]);
    }
}






