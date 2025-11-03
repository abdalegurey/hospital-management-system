<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'sender_id',
        'type',
        'message',
        'data',
        'status',
        'read_at',
    ];

    protected $casts = [
        'data' => 'array',
        'read_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    // Scopes
    public function scopeUnread($query)
    {
        return $query->where('status', 'unread');
    }

    public function scopeRead($query)
    {
        return $query->where('status', 'read');
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    // Methods
    public function markAsRead()
    {
        $this->update([
            'status' => 'read',
            'read_at' => now(),
        ]);
    }

    public function markAsUnread()
    {
        $this->update([
            'status' => 'unread',
            'read_at' => null,
        ]);
    }

    // Static methods
    public static function unreadCount($userId)
    {
        return self::where('user_id', $userId)
            ->where('status', 'unread')
            ->count();
    }

    public static function createNotification($userId, $type, $message, $data = [], $senderId = null)
    {
        return self::create([
            'user_id' => $userId,
            'sender_id' => $senderId,
            'type' => $type,
            'message' => $message,
            'data' => $data,
            'status' => 'unread',
        ]);
    }

    // Notification types
    const TYPE_APPOINTMENT = 'appointment';
    const TYPE_APPOINTMENT_SCHEDULED = 'appointment_scheduled';
    const TYPE_LAB_REQUEST = 'lab_request';
    const TYPE_LAB_RESULT = 'lab_result';
    const TYPE_LAB_RESULT_RECHECK = 'lab_result_recheck';
    const TYPE_PRESCRIPTION = 'prescription';
}
