<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use App\Models\LabTest;
use App\Models\Surgery;

class NotificationService
{
    /**
     * Notify receptionist about new lab request (Payment Required)
     */
    public static function notifyReceptionistLabRequest(LabTest $labTest)
    {
        // Get all receptionists (multiple role name variations)
        $receptionists = User::whereIn('role', [
            'Receptionist', 'receptionist', 'Receptionalist', 'receptionalist', 'Reception'
        ])->get();
        
        $patientName = $labTest->patient->full_name ?? ($labTest->patient->name ?? 'N/A');
        $doctorName = ($labTest->doctor->first_name ?? '') . ' ' . ($labTest->doctor->last_name ?? '');
        $amount = number_format($labTest->test_fee ?? 0, 2);
        
        foreach ($receptionists as $receptionist) {
            Notification::createNotification(
                userId: $receptionist->id,
                type: Notification::TYPE_LAB_REQUEST_CREATED, // Receptionist sees this
                title: '🧪 New Lab Request - Payment Required',
                message: "Lab test requested for {$patientName} by Dr. {$doctorName}. Amount: \${$amount}. Please collect payment from patient.",
                data: [
                    'patient_id' => $labTest->patient_id,
                    'patient_name' => $patientName,
                    'doctor_id' => $labTest->doctor_id,
                    'doctor_name' => $doctorName,
                    'test_name' => $labTest->test_name,
                    'amount' => $labTest->test_fee,
                    'payment_status' => $labTest->payment_status,
                ],
                labTestId: $labTest->id,
                actionUrl: route('receptionist.lab-requests.pending'),
                priority: 'high'
            );
        }
    }

    /**
     * Notify lab technician when payment is completed
     * Lab technicians ONLY see notifications AFTER payment is confirmed
     */
    public static function notifyLabTechnicianPaymentComplete(LabTest $labTest)
    {
        // Get all lab technicians (multiple role name variations)
        $labTechnicians = User::whereIn('role', [
            'Lab_Technician', // Database enum value
            'Lab Technician', 
            'lab_technician', 
            'LabTechnician', 
            'lab technician'
        ])->get();
        
        $patientName = $labTest->patient->full_name ?? ($labTest->patient->name ?? 'N/A');
        $doctorName = ($labTest->doctor->first_name ?? '') . ' ' . ($labTest->doctor->last_name ?? '');
        
        foreach ($labTechnicians as $technician) {
            Notification::createNotification(
                userId: $technician->id,
                type: Notification::TYPE_LAB_REQUEST_PAID, // Lab Technician sees this ONLY after payment
                title: '✅ Lab Test Paid - Ready for Processing',
                message: "Payment confirmed for {$patientName}'s {$labTest->test_name}. You can now start working on this test.",
                data: [
                    'patient_id' => $labTest->patient_id,
                    'patient_name' => $patientName,
                    'doctor_id' => $labTest->doctor_id,
                    'doctor_name' => $doctorName,
                    'test_name' => $labTest->test_name,
                    'lab_test_id' => $labTest->id,
                    'requested_at' => $labTest->requested_at,
                ],
                labTestId: $labTest->id,
                actionUrl: route('lab-technician.tests.pending'),
                priority: 'urgent'
            );
        }
    }

    /**
     * Notify doctor when lab results are ready
     */
    public static function notifyDoctorLabResultReady(LabTest $labTest)
    {
        $patientName = $labTest->patient->full_name ?? ($labTest->patient->name ?? 'N/A');
        
        // Find the doctor's user account
        $doctorUser = User::where('role', 'Doctor')
            ->whereHas('doctor', function($q) use ($labTest) {
                $q->where('id', $labTest->doctor_id);
            })
            ->first();
        
        if ($doctorUser) {
            Notification::createNotification(
                userId: $doctorUser->id,
                type: Notification::TYPE_LAB_RESULT_READY,
                title: '📊 Lab Results Ready',
                message: "Lab results for {$patientName} - {$labTest->test_name} are now available.",
                data: [
                    'patient_id' => $labTest->patient_id,
                    'patient_name' => $patientName,
                    'test_name' => $labTest->test_name,
                    'status' => $labTest->status,
                    'completed_at' => $labTest->completed_at,
                ],
                labTestId: $labTest->id,
                actionUrl: route('lab-tests.show', $labTest->id),
                priority: 'normal'
            );
        }
    }

    /**
     * Get unread notifications for a user
     */
    public static function getUnreadNotifications($userId, $limit = 10)
    {
        return Notification::forUser($userId)
            ->unread()
            ->recent($limit)
            ->with('labTest')
            ->get();
    }

    /**
     * Get all notifications for a user
     */
    public static function getAllNotifications($userId, $limit = 50)
    {
        return Notification::forUser($userId)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->with('labTest')
            ->get();
    }

    /**
     * Mark notification as read
     */
    public static function markAsRead($notificationId)
    {
        $notification = Notification::find($notificationId);
        if ($notification) {
            $notification->markAsRead();
        }
    }

    /**
     * Mark all notifications as read for a user
     */
    public static function markAllAsRead($userId)
    {
        Notification::forUser($userId)
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
    }

    /**
     * Delete notification
     */
    public static function deleteNotification($notificationId)
    {
        $notification = Notification::find($notificationId);
        if ($notification) {
            $notification->delete();
        }
    }

    /**
     * Get unread count for a user
     */
    public static function getUnreadCount($userId)
    {
        return Notification::unreadCount($userId);
    }

    /**
     * Notify receptionists that a surgery requires payment
     */
    public static function notifyReceptionistSurgeryAwaitingPayment(Surgery $surgery)
    {
        // Load patient relationship if not already loaded
        if (!$surgery->relationLoaded('patient')) {
            $surgery->load('patient');
        }
        
        // Include both plain role column and Spatie roles if available
        $receptionists = User::whereIn('role', [
                'Receptionist', 'receptionist', 'Receptionalist', 'receptionalist', 'Reception',
            ])->get();
        if (class_exists(\Spatie\Permission\Models\Role::class)) {
            $spatieReceptionists = User::whereHas('roles', function ($q) {
                $q->whereIn('name', ['Receptionist', 'receptionist', 'Receptionalist']);
            })->get();
            $receptionists = $receptionists->merge($spatieReceptionists)->unique('id');
        }
        $patientName = $surgery->patient ? ($surgery->patient->first_name . ' ' . $surgery->patient->last_name) : 'Unknown Patient';
        $amount = $surgery->surgery_cost ?? $surgery->price ?? 0;
        foreach ($receptionists as $receptionist) {
            Notification::createNotification(
                userId: $receptionist->id,
                type: Notification::TYPE_SURGERY_PAYMENT, // Receptionist sees this
                title: '🩺 New Surgery - Payment Required',
                message: "Collect payment for surgery {$surgery->surgery_type} (Patient: {$patientName}). Amount: $" . number_format($amount, 2) . ". Please collect payment from patient.",
                data: [
                    'surgery_id' => $surgery->id,
                    'patient_id' => $surgery->patient_id,
                    'doctor_id' => $surgery->doctor_id,
                    'amount' => $amount,
                    'status' => $surgery->status,
                ],
                labTestId: null,
                actionUrl: route('surgery-payments.index'),
                priority: 'high'
            );
        }
    }

    /**
     * Notify the doctor that surgery payment is completed
     */
    public static function notifyDoctorSurgeryPaid(Surgery $surgery)
    {
        $doctorUser = User::where('role', 'Doctor')
            ->whereHas('doctor', function($q) use ($surgery) {
                $q->where('id', $surgery->doctor_id);
            })->first();
        if ($doctorUser) {
            $patientName = $surgery->patient->first_name . ' ' . $surgery->patient->last_name;
            Notification::createNotification(
                userId: $doctorUser->id,
                type: Notification::TYPE_SURGERY, // Use surgery type, not lab request
                title: '✅ Surgery Payment Completed',
                message: "Payment confirmed for surgery {$surgery->surgery_type}. You can now proceed with the operation.",
                data: [
                    'surgery_id' => $surgery->id,
                    'patient_id' => $surgery->patient_id,
                    'price' => $surgery->price,
                    'amount_paid' => $surgery->amount_paid,
                    'status' => $surgery->status,
                ],
                labTestId: null,
                actionUrl: route('surgeries.show', $surgery),
                priority: 'urgent'
            );
        }
    }

    /**
     * Notify receptionist that surgery payment was successfully recorded
     */
    public static function notifyReceptionistSurgeryPaymentConfirmed(Surgery $surgery, $receptionist)
    {
        $patientName = $surgery->patient->first_name . ' ' . $surgery->patient->last_name;
        Notification::createNotification(
            userId: $receptionist->id,
            type: Notification::TYPE_SURGERY_PAYMENT, // Use surgery payment type for receptionist
            title: '✅ Surgery Payment Recorded',
            message: "Surgery payment successfully recorded and revenue updated for {$patientName} - {$surgery->surgery_type}. Amount: $" . number_format($surgery->amount_paid ?? 0, 2),
            data: [
                'surgery_id' => $surgery->id,
                'patient_id' => $surgery->patient_id,
                'amount_paid' => $surgery->amount_paid,
                'payment_method' => $surgery->payment_method,
            ],
            labTestId: null,
            actionUrl: route('surgery-payments.history'),
            priority: 'normal'
        );
    }

    /**
     * Notify surgery team members when payment is confirmed
     */
    public static function notifySurgeryTeamPaymentConfirmed(Surgery $surgery)
    {
        $roles = ['Surgery Team', 'surgery team', 'Surgery', 'surgery', 'Surgery Coordinator', 'surgery_coordinator'];
        $teamMembers = User::whereIn('role', $roles)->get();

        if (class_exists(\Spatie\Permission\Models\Role::class)) {
            $spatieMembers = User::whereHas('roles', function ($query) {
                $query->whereIn('name', ['Surgery Team', 'Surgery', 'Surgery Coordinator']);
            })->get();
            $teamMembers = $teamMembers->merge($spatieMembers)->unique('id');
        }

        if ($teamMembers->isEmpty()) {
            return;
        }

        $patientName = $surgery->patient->first_name . ' ' . $surgery->patient->last_name;
        foreach ($teamMembers as $member) {
            Notification::createNotification(
                userId: $member->id,
                type: Notification::TYPE_SURGERY_PAYMENT,
                title: '🛠️ Surgery Payment Received',
                message: "Payment confirmed for {$patientName}'s {$surgery->surgery_type}. Please prepare scheduling and theatre setup.",
                data: [
                    'surgery_id' => $surgery->id,
                    'patient_id' => $surgery->patient_id,
                    'amount_paid' => $surgery->amount_paid,
                    'payment_status' => $surgery->payment_status,
                ],
                labTestId: null,
                actionUrl: route('surgeries.show', $surgery),
                priority: 'high'
            );
        }
    }
}

