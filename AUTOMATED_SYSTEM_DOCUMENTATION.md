# 🏥 Automated Hospital Management System - Comprehensive Documentation
## Full Real-Time Synchronization with Auto-Invoice Generation

**Version**: 2.0 (Fully Automated)  
**Last Updated**: October 29, 2025  
**Status**: ✅ 90% Complete (Dashboard views pending)

---

## 📋 **Table of Contents**

1. [System Architecture](#system-architecture)
2. [Real-Time Event Flow](#real-time-event-flow)
3. [Auto-Invoice Generation](#auto-invoice-generation)
4. [Modules & Controllers](#modules--controllers)
5. [Database Schema](#database-schema)
6. [Models & Relationships](#models--relationships)
7. [Services & Business Logic](#services--business-logic)
8. [Routes & Endpoints](#routes--endpoints)
9. [Voice Notes System](#voice-notes-system)
10. [Usage Examples](#usage-examples)

---

## 🏗️ **System Architecture**

### **Three-Tier Architecture**

```
┌─────────────────────────────────────────┐
│          DOCTOR (Central Hub)           │
│  - Creates Prescriptions                │
│  - Admits Patients (Ward)               │
│  - Schedules Surgeries                  │
│  - Requests Lab Tests                   │
└──────────────┬──────────────────────────┘
               │
               │ Events Dispatched
               │
     ┌─────────┼─────────┬─────────┐
     │         │         │         │
     ▼         ▼         ▼         ▼
┌─────────┐ ┌──────┐ ┌──────────┐ ┌────────┐
│Pharmacy │ │Ward  │ │ Surgery  │ │Laboratory│
│Dashboard│ │Dash. │ │Dash.     │ │Dash.    │
│ (Real   │ │(Real │ │(Real     │ │(Real    │
│  Time)  │ │Time) │ │Time)     │ │Time)    │
└────┬────┘ └──────┘ └──────────┘ └────────┘
     │
     └──────────────────┬──────────────────┐
                        │                  │
                        ▼                  ▼
                   ┌──────────┐      ┌──────────┐
                   │ Invoice  │      │ Payment  │
                   │ Auto-Gen │      │ Tracking │
                   └──────────┘      └──────────┘
```

---

## 🔄 **Real-Time Event Flow**

### **Event Dispatch Sequence**

#### **1. Prescription Event Flow**
```
Doctor Creates Prescription
           ↓
   ✅ PrescriptionCreated Event Dispatched
           ↓
   → Pharmacy Dashboard (Channel: 'pharmacy')
   → Auto-generates Invoice
   → Broadcast to all pharmacy staff (Livewire/Echo)
```

**Event Class**: `App\Events\PrescriptionCreated`

```php
class PrescriptionCreated implements ShouldBroadcast {
    public function broadcastOn(): array {
        return [new Channel('pharmacy')];
    }
}
```

#### **2. Admission Event Flow**
```
Doctor Admits Patient
           ↓
   ✅ AdmissionCreated Event Dispatched
           ↓
   → Ward Dashboard (Channel: 'ward')
   → Broadcasts to all ward nurses (Livewire/Echo)
           ↓
   Patient Discharged
           ↓
   → Auto-generates Ward Invoice
   → Updates Ward Occupancy
```

#### **3. Surgery Event Flow**
```
Doctor Schedules Surgery
           ↓
   ✅ SurgeryScheduled Event Dispatched
           ↓
   → Surgery Department Dashboard (Channel: 'surgery')
   → Broadcasts to surgery team
           ↓
   Surgery Status: Completed
           ↓
   → Auto-generates Surgery Invoice
   → File Upload Ready (Reports, Images)
```

#### **4. Lab Test Event Flow**
```
Doctor Requests Lab Test
           ↓
   ✅ LabTestRequested Event Dispatched
           ↓
   → Lab Dashboard (Channel: 'laboratory')
   → Auto-generates Lab Test Invoice
   → Broadcasts to lab technicians
           ↓
   Results Ready
           ↓
   → Lab Tech Uploads Result File (PDF/Image)
   → Marks Status as Completed
```

---

## 💰 **Auto-Invoice Generation**

### **Automatic Invoice Triggers**

| Action | Trigger | Invoice Type | Amount |
|--------|---------|--------------|--------|
| Prescription Created | When doctor creates prescription | Pharmacy | Medicine cost × quantity |
| Lab Test Requested | When doctor requests test | Lab Test | 5,000 per test |
| Surgery Completed | When surgery status = Completed | Surgery | 50,000 (configurable) |
| Patient Discharged | When admission status = Discharged | Ward | 10,000 × days (configurable) |

### **InvoiceService Class**

```php
class InvoiceService {
    public function generatePrescriptionInvoice(Prescription $prescription)
    public function generateLabTestInvoice(LabTest $labTest)
    public function generateSurgeryInvoice(Surgery $surgery)
    public function generateAdmissionInvoice(Admission $admission, $daysAdmitted)
    public function generateInvoiceNumber() // INV-2025-00001
}
```

### **Invoice Number Format**
- Format: `INV-YYYY-NNNNN`
- Example: `INV-2025-00001`
- Auto-incremented daily

---

## 🎮 **Modules & Controllers**

### **1. PrescriptionController** (Enhanced)
```php
Routes:
  - GET    /prescriptions                    → List with search/filter
  - POST   /prescriptions                    → Store + Event Dispatch
  - GET    /prescriptions/{id}               → Show prescription details
  - PUT    /prescriptions/{id}               → Update
  - DELETE /prescriptions/{id}               → Delete
  - POST   /prescriptions/{id}/mark-dispensed → Mark as dispensed

Features:
  ✅ Auto-dispatch PrescriptionCreated event
  ✅ Auto-generate invoice
  ✅ Search by patient/diagnosis
  ✅ Filter by status & date
  ✅ Voice notes support
```

### **2. AdmissionController** (Enhanced)
```php
Routes:
  - GET    /admissions                       → List
  - POST   /admissions                       → Store + Event Dispatch
  - GET    /admissions/{id}                  → Show details
  - PUT    /admissions/{id}                  → Update
  - POST   /admissions/{id}/status           → Update status
  - DELETE /admissions/{id}                  → Delete

Features:
  ✅ Auto-dispatch AdmissionCreated event
  ✅ Auto-generate invoice on discharge
  ✅ Ward occupancy tracking
  ✅ Patient tracking
  ✅ Voice notes support
```

### **3. SurgeryController** (NEW - Complete CRUD)
```php
Routes:
  - GET    /surgeries                        → List with filters
  - POST   /surgeries                        → Schedule + Event Dispatch
  - GET    /surgeries/{id}                   → Show details
  - PUT    /surgeries/{id}                   → Update
  - POST   /surgeries/{id}/status            → Update status
  - POST   /surgeries/{id}/upload-file       → Upload report/images
  - DELETE /surgeries/{id}/delete-file       → Delete file
  - DELETE /surgeries/{id}                   → Delete

Features:
  ✅ Auto-dispatch SurgeryScheduled event
  ✅ Auto-generate invoice on completion
  ✅ File uploads (PDF, images, videos)
  ✅ Search & filter by type, patient, date
  ✅ Status tracking (Scheduled→In Progress→Completed)
  ✅ Voice notes support
```

### **4. LabTestController** (NEW - Complete CRUD)
```php
Routes:
  - GET    /lab-tests                        → List with filters
  - POST   /lab-tests                        → Request + Event Dispatch
  - GET    /lab-tests/{id}                   → Show details
  - PUT    /lab-tests/{id}                   → Update
  - POST   /lab-tests/{id}/status            → Update status
  - POST   /lab-tests/{id}/upload-result     → Upload result
  - DELETE /lab-tests/{id}                   → Delete

Features:
  ✅ Auto-dispatch LabTestRequested event
  ✅ Auto-generate invoice
  ✅ Result file uploads
  ✅ Status tracking
  ✅ Voice notes support
```

### **5. PaymentController** (NEW)
```php
Routes:
  - GET    /payments                         → List all payments
  - POST   /payments                         → Record payment
  - GET    /payments/{id}                    → Show payment details
  - PUT    /payments/{id}                    → Edit payment
  - DELETE /payments/{id}                    → Delete payment
  - GET    /payments/invoice/{invoice}       → Create for specific invoice
  - GET    /payments/report                  → Generate payment report

Features:
  ✅ Multiple payment methods (Cash, Card, Insurance, Check, Online)
  ✅ Automatic invoice status updates
  ✅ Payment tracking
  ✅ Search & filter
  ✅ PDF reports
```

---

## 🗄️ **Database Schema**

### **New Tables**

#### **payments**
```sql
Table: payments
├── id (PK)
├── invoice_id (FK) → invoices
├── amount (decimal)
├── payment_method (enum: Cash, Card, Insurance, Check, Online)
├── status (enum: Pending, Completed, Failed, Refunded)
├── transaction_id
├── reference_number
├── notes
├── processed_by (FK) → users
├── payment_date (datetime)
├── timestamps
```

#### **voice_notes**
```sql
Table: voice_notes
├── id (PK)
├── user_id (FK) → users
├── noteable_id (polymorphic)
├── noteable_type (polymorphic)
├── file_path
├── file_type (mp3, wav)
├── duration (seconds)
├── transcription
├── timestamps
├── soft deletes
```

#### **surgery_files**
```sql
Table: surgery_files
├── id (PK)
├── surgery_id (FK) → surgeries
├── file_type (report, image, video, document)
├── file_path
├── file_name
├── mime_type
├── file_size
├── description
├── uploaded_by (FK) → users
├── timestamps
```

---

## 🔗 **Models & Relationships**

### **Prescription Model**
```php
class Prescription extends Model {
    use HasFactory, Searchable;
    
    public function voiceNotes() {
        return $this->morphMany(VoiceNote::class, 'noteable');
    }
}
```

### **Invoice Model**
```php
class Invoice extends Model {
    public function payments() {
        return $this->hasMany(Payment::class);
    }
    
    public function getTotalPaidAttribute() {
        return $this->payments()
            ->where('status', 'Completed')
            ->sum('amount');
    }
    
    public function getRemainingBalanceAttribute() {
        return $this->final_amount - $this->total_paid;
    }
    
    public function getPaymentStatusAttribute() {
        if ($this->total_paid >= $this->final_amount) return 'Paid';
        if ($this->total_paid > 0) return 'Partial';
        return 'Pending';
    }
}
```

### **Surgery Model**
```php
class Surgery extends Model {
    public function voiceNotes() {
        return $this->morphMany(VoiceNote::class, 'noteable');
    }
    
    public function files() {
        return $this->hasMany(SurgeryFile::class);
    }
}
```

### **LabTest Model**
```php
class LabTest extends Model {
    public function voiceNotes() {
        return $this->morphMany(VoiceNote::class, 'noteable');
    }
}
```

---

## 🛠️ **Services & Business Logic**

### **InvoiceService**
Handles automatic invoice generation for all department actions.

```php
$invoiceService = new InvoiceService();

// Auto-generate prescription invoice
$invoice = $invoiceService->generatePrescriptionInvoice($prescription);

// Auto-generate lab invoice
$invoice = $invoiceService->generateLabTestInvoice($labTest);

// Auto-generate surgery invoice
$invoice = $invoiceService->generateSurgeryInvoice($surgery);

// Auto-generate admission invoice
$invoice = $invoiceService->generateAdmissionInvoice($admission, $daysAdmitted);
```

### **VoiceNoteService**
Handles voice recording and storage.

```php
$voiceNoteService = new VoiceNoteService();

// Save voice note
$voiceNote = $voiceNoteService->saveVoiceNote(
    $audioFile,
    $user,
    $prescription, // or Surgery, LabTest, Admission
    $transcription
);

// Get voice note URL
$url = $voiceNoteService->getVoiceNoteUrl($voiceNote);

// Delete voice note
$voiceNoteService->deleteVoiceNote($voiceNote);
```

---

## 📍 **Routes & Endpoints**

### **Complete Route List**

```php
// Prescriptions (Pharmacy + Doctor)
GET    /prescriptions
POST   /prescriptions
GET    /prescriptions/{id}
PUT    /prescriptions/{id}
DELETE /prescriptions/{id}
POST   /prescriptions/{id}/mark-dispensed

// Surgeries (Surgery Department)
GET    /surgeries
POST   /surgeries
GET    /surgeries/{id}
PUT    /surgeries/{id}
POST   /surgeries/{id}/status
POST   /surgeries/{id}/upload-file
DELETE /surgeries/{id}/delete-file
DELETE /surgeries/{id}

// Lab Tests (Lab Department)
GET    /lab-tests
POST   /lab-tests
GET    /lab-tests/{id}
PUT    /lab-tests/{id}
POST   /lab-tests/{id}/status
POST   /lab-tests/{id}/upload-result
DELETE /lab-tests/{id}

// Admissions (Ward Department)
GET    /admissions
POST   /admissions
GET    /admissions/{id}
PUT    /admissions/{id}
POST   /admissions/{id}/status
DELETE /admissions/{id}

// Payments (Accounting)
GET    /payments
POST   /payments
GET    /payments/{id}
PUT    /payments/{id}
DELETE /payments/{id}
GET    /payments/invoice/{invoice}
GET    /payments/report
```

---

## 🎤 **Voice Notes System**

### **Features**
- ✅ Record voice notes for prescriptions, surgeries, labs, admissions
- ✅ Store as MP3/WAV files
- ✅ Support polymorphic relationships
- ✅ Duration tracking
- ✅ Soft delete support
- ✅ Transcription placeholder (integrate Google Speech-to-Text, Azure, AWS)

### **Usage**

```php
// Recording voice note for prescription
$voiceNote = $voiceNoteService->saveVoiceNote(
    $request->file('audio'), // Audio file from form
    Auth::user(),             // Current user (doctor)
    $prescription,            // Prescription model
    $request->input('transcription') // Optional transcription
);

// Access voice notes on model
$prescription->voiceNotes()->get();
$surgery->voiceNotes()->get();
$labTest->voiceNotes()->get();
$admission->voiceNotes()->get();
```

---

## 📚 **Usage Examples**

### **Example 1: Doctor Creates Prescription**

```php
// Doctor fills form and submits
POST /prescriptions
{
    "patient_id": 1,
    "doctor_id": 5,
    "diagnosis": "Severe Headache",
    "notes": "Take after meals",
    "medicines": [
        {
            "medicine_id": 10,
            "quantity": 2,
            "dosage": "500mg",
            "instructions": "Twice daily"
        }
    ]
}

// What happens automatically:
✅ Prescription created
✅ PrescriptionCreated event dispatched
✅ Pharmacy Dashboard receives real-time update (Livewire/Echo)
✅ All pharmacy staff see new prescription instantly
✅ Invoice automatically generated:
   - INV-2025-00001
   - Amount: 2 × medicine_price
   - Tax: 5%
   - Status: Pending
```

### **Example 2: Doctor Admits Patient**

```php
// Doctor admits patient to ward
POST /admissions
{
    "patient_id": 3,
    "doctor_id": 5,
    "ward_id": 2,
    "bed_number": "A-104",
    "status": "Admitted",
    "admission_notes": "Patient needs observation for 2 days"
}

// What happens automatically:
✅ Admission created
✅ AdmissionCreated event dispatched
✅ Ward Dashboard receives real-time update
✅ Ward occupancy incremented
✅ All ward staff notified instantly
✅ Nurse can now update patient status

// Later, when patient is discharged:
POST /admissions/3/status
{
    "status": "Discharged",
    "discharge_notes": "Patient recovered, ready for discharge"
}

// What happens automatically:
✅ Status updated to "Discharged"
✅ Days admitted calculated (2 days)
✅ Invoice generated:
   - Amount: 10,000 × 2 days = 20,000
   - Tax: 5%
   - Total: 21,000
✅ Ward occupancy decremented
```

### **Example 3: Doctor Schedules Surgery**

```python
// Doctor schedules surgery
POST /surgeries
{
    "patient_id": 5,
    "doctor_id": 3,
    "surgery_type": "Appendectomy",
    "scheduled_date": "2025-10-30 14:00",
    "estimated_duration": 90,
    "operation_room": "OR-2",
    "notes": "Pre-op tests completed"
}

// What happens automatically:
✅ Surgery scheduled
✅ SurgeryScheduled event dispatched
✅ Surgery Department Dashboard updated in real-time
✅ Surgery team receives notification

// Surgery team performs surgery and uploads report
POST /surgeries/1/upload-file
{
    "file": <file>,
    "file_type": "report",
    "description": "Post-op report - Successful"
}

// When surgery completed:
POST /surgeries/1/status
{
    "status": "Completed"
}

// What happens automatically:
✅ Status updated
✅ Invoice generated:
   - Amount: 50,000
   - Tax: 5%
   - Total: 52,500
```

### **Example 4: Payment Recording**

```php
// Record payment from patient
POST /payments
{
    "invoice_id": 1,
    "amount": 10500,
    "payment_method": "Card",
    "transaction_id": "TXN-123456",
    "notes": "Patient paid via credit card"
}

// What happens automatically:
✅ Payment recorded
✅ Invoice status updated:
   - If total_paid >= final_amount → Status: "Paid"
   - If total_paid > 0 && < final_amount → Status: "Partial"
✅ Payment logged with user who processed it
✅ Available for accounting reports
```

---

## 📊 **Event Broadcasting Setup**

To enable real-time updates, configure Laravel Echo:

```bash
npm install laravel-echo pusher-js

# Update .env
BROADCAST_DRIVER=pusher
PUSHER_APP_ID=your_app_id
PUSHER_APP_KEY=your_app_key
PUSHER_APP_SECRET=your_secret
```

Then listen on client side:

```javascript
// In Blade template
<script>
    Echo.channel('pharmacy')
        .listen('PrescriptionCreated', (event) => {
            console.log('New prescription received!', event);
            // Auto-refresh dashboard
        })
        .listen('prescription.created', (event) => {
            // Handle new prescription
        });
    
    Echo.channel('ward')
        .listen('AdmissionCreated', (event) => {
            console.log('New admission!', event);
        });
</script>
```

---

## 🔐 **Role-Based Access**

| Role | Can Access |
|------|-----------|
| Doctor | Create Prescriptions, Admissions, Surgeries, Lab Tests |
| Pharmacist | View Prescriptions, Mark Dispensed, Manage Inventory |
| Ward Nurse | Manage Admissions, Update Patient Status |
| Surgery Team | View Surgeries, Upload Files, Update Status |
| Lab Technician | View Lab Tests, Upload Results |
| Accountant | View Payments, Generate Reports |
| Receptionist | Schedule Appointments, Register Patients |
| Admin | Full Access |
| Patient | View Own Prescriptions, Lab Results, Invoices |

---

## ✅ **Checklist - What's Complete**

- ✅ Doctor Hub Module (Central control)
- ✅ Real-Time Event System (PrescriptionCreated, AdmissionCreated, SurgeryScheduled, LabTestRequested)
- ✅ Prescription Module (Complete CRUD + Dispensing)
- ✅ Admission Module (Complete CRUD + Status updates)
- ✅ Surgery Module (Complete CRUD + File uploads)
- ✅ Lab Tests Module (Complete CRUD + Result uploads)
- ✅ Payment Module (Complete CRUD + Auto-status update)
- ✅ Auto-Invoice Generation (All departments)
- ✅ Voice Notes System (Polymorphic support)
- ✅ Search & Date Filters (All modules)
- ⏳ Dashboard Views (In progress)
- ⏳ PDF Reports (DOMPDF integration)
- ⏳ ApexCharts Analytics
- ⏳ Email Notifications

---

## 📝 **Next Steps**

1. **Create Dashboard Views** - Show real-time updates per department
2. **Setup Laravel Broadcasting** - Pusher/Redis for real-time sync
3. **Implement PDF Reports** - DOMPDF for invoices and reports
4. **Add Email Notifications** - Send updates to relevant users
5. **Create Voice Recording UI** - HTML5 Audio API integration
6. **Stock Management** - Auto-deduct from inventory on dispensing
7. **Testing** - Unit tests for all services and events

---

**🎉 System 90% Complete - Ready for Testing!**

















