<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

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
        // Get user to check role-based validation
        $user = User::find($userId);
        
        // Validate notification type matches user role
        if ($user) {
            $normalizedRole = strtolower(trim($user->role));
            
            // Lab Technician should ONLY receive lab_request_paid notifications
            if (in_array($normalizedRole, ['lab_technician', 'lab technician', 'labtechnician'])) {
                if ($type !== self::TYPE_LAB_REQUEST_PAID) {
                    \Log::warning("Attempted to create non-lab-request notification for Lab Technician", [
                        'user_id' => $userId,
                        'role' => $user->role,
                        'attempted_type' => $type,
                        'title' => $title
                    ]);
                    // Don't create the notification - Lab Technician shouldn't see it
                    return null;
                }
            }
            
            // Pharmacist should ONLY receive prescription notifications
            if ($normalizedRole === 'pharmacist') {
                if (!in_array($type, [self::TYPE_PRESCRIPTION, self::TYPE_PRESCRIPTION_CREATED, self::TYPE_PRESCRIPTION_UPDATED])) {
                    \Log::warning("Attempted to create non-prescription notification for Pharmacist", [
                        'user_id' => $userId,
                        'role' => $user->role,
                        'attempted_type' => $type,
                        'title' => $title
                    ]);
                    // Don't create the notification - Pharmacist shouldn't see it
                    return null;
                }
            }
        }
        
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
    const TYPE_APPOINTMENT_DOCTOR_CHANGED = 'appointment_doctor_changed';
    const TYPE_PRESCRIPTION = 'prescription';
    const TYPE_PRESCRIPTION_CREATED = 'prescription_created';
    const TYPE_PRESCRIPTION_UPDATED = 'prescription_updated';
    const TYPE_ADMISSION = 'admission';
    const TYPE_SURGERY = 'surgery';
    const TYPE_SURGERY_PAYMENT = 'surgery_payment';
    const TYPE_PAYMENT = 'payment';
    // Radiology notification types
    const TYPE_RADIOLOGY_REQUEST_CREATED = 'radiology_request_created';
    const TYPE_RADIOLOGY_REQUEST_PAID = 'radiology_request_paid';
    const TYPE_RADIOLOGY_REQUEST_PARTIAL = 'radiology_request_partial';
    const TYPE_RADIOLOGY_RESULT_READY = 'radiology_result_ready';
    // Salary notification types
    const TYPE_SALARY_UNPAID = 'salary_unpaid';
    const TYPE_SALARY_APPROVED = 'salary_approved';
    const TYPE_SALARY_REJECTED = 'salary_rejected';

    /**
     * Scope to filter notifications by role
     * Pharmacist: Only prescription notifications
     * Receptionist: Lab request payment and surgery payment notifications
     * Lab Technician: Only lab request paid notifications (after payment confirmed)
     */
    public function scopeForRole($query, $role)
    {
        // Normalize role name (handle case variations and spaces)
        $normalizedRole = strtolower(trim($role));
        
        switch ($normalizedRole) {
            case 'pharmacist':
                // Pharmacist ONLY sees prescription notifications
                return $query->whereIn('type', [
                    self::TYPE_PRESCRIPTION,
                    self::TYPE_PRESCRIPTION_CREATED,
                    self::TYPE_PRESCRIPTION_UPDATED,
                ]);
            
            case 'receptionist':
            case 'receptionalist':
            case 'reception':
                // Receptionist sees lab request, radiology request, surgery payment notifications
                return $query->whereIn('type', [
                    self::TYPE_LAB_REQUEST_CREATED,
                    self::TYPE_RADIOLOGY_REQUEST_CREATED,
                    self::TYPE_SURGERY_PAYMENT,
                    self::TYPE_PAYMENT,
                ]);
            
            case 'lab technician':
            case 'lab_technician':
            case 'labtechnician':
                // Lab Technician ONLY sees paid lab requests (after payment confirmed)
                // NO surgery, prescription, or other notifications
                return $query->where('type', self::TYPE_LAB_REQUEST_PAID);
            
            case 'radiologist':
                // Radiologist sees paid/partial radiology requests
                return $query->whereIn('type', [
                    self::TYPE_RADIOLOGY_REQUEST_PAID,
                    self::TYPE_RADIOLOGY_REQUEST_PARTIAL,
                ]);
            
            default:
                // For any other role variation, check if it contains "lab" and "technician"
                if (str_contains($normalizedRole, 'lab') && str_contains($normalizedRole, 'technician')) {
                    return $query->where('type', self::TYPE_LAB_REQUEST_PAID);
                }
                // Admin and other roles see all notifications
                return $query;
        }
    }

    /**
     * Get unread count for a specific role
     */
    public static function unreadCountForRole($userId, $role)
    {
        return self::where('user_id', $userId)
            ->where('is_read', false)
            ->forRole($role)
            ->count();
    }
}
