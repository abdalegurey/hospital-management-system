<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'user_id',
        'lab_test_id',
        'title',
        'message',
        'data',
        'is_read',
        'read_at',
        'action_url',
        'priority',
    ];

    protected $casts = [
        'data' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function labTest()
    {
        return $this->belongsTo(LabTest::class);
    }

    // Scopes
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeRead($query)
    {
        return $query->where('is_read', true);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeRecent($query, $limit = 10)
    {
        return $query->orderBy('created_at', 'desc')->limit($limit);
    }

    public function scopeHighPriority($query)
    {
        return $query->whereIn('priority', ['high', 'urgent']);
    }

    // Methods
    public function markAsRead()
    {
        $this->update([
            'is_read' => true,
            'read_at' => now(),
        ]);
    }

    public function markAsUnread()
    {
        $this->update([
            'is_read' => false,
            'read_at' => null,
        ]);
    }

    // Static methods
    public static function unreadCount($userId)
    {
        return self::where('user_id', $userId)
            ->where('is_read', false)
            ->count();
    }

    public static function createNotification($userId, $type, $title, $message, $data = [], $labTestId = null, $actionUrl = null, $priority = 'normal')
    {
        return self::create([
            'user_id' => $userId,
            'type' => $type,
            'lab_test_id' => $labTestId,
            'title' => $title,
            'message' => $message,
            'data' => $data,
            'action_url' => $actionUrl,
            'priority' => $priority,
            'is_read' => false,
        ]);
    }

    // Notification types
    const TYPE_LAB_REQUEST_CREATED = 'lab_request_created';
    const TYPE_LAB_REQUEST_PAID = 'lab_request_paid';
    const TYPE_LAB_TEST_COMPLETED = 'lab_test_completed';
    const TYPE_LAB_RESULT_READY = 'lab_result_ready';
    const TYPE_APPOINTMENT = 'appointment';
    const TYPE_APPOINTMENT_SCHEDULED = 'appointment_scheduled';
    const TYPE_PRESCRIPTION = 'prescription';
    const TYPE_ADMISSION = 'admission';
    const TYPE_SURGERY = 'surgery';
    const TYPE_PAYMENT = 'payment';
}
