# 🏥 Complete Admissions Module Architecture

## ✅ Module Status: IN PROGRESS

## 📊 Database Structure

### Tables Created/Updated:

1. **`admissions`** - Extended with billing fields:
   - `nightly_rate` (decimal, default: 10.00)
   - `discount` (decimal)
   - `total_amount` (decimal) - calculated: nights × nightly_rate - discount
   - `amount_paid` (decimal)
   - `payment_status` (enum: Unpaid, Paid, Partial)
   - `payment_date` (datetime)
   - `payment_received_by` (FK to users)

2. **`admission_payments`** - Track individual payment transactions:
   - `admission_id` (FK to admissions)
   - `amount` (decimal)
   - `payment_for_date` (date) - which night this payment covers
   - `payment_date` (datetime)
   - `received_by` (FK to users)
   - `payment_method` (string)
   - `notes` (text)

3. **`appointments`** - Extended with follow-up functionality:
   - `follow_up_date` (datetime) - when patient should return
   - `follow_up_instructions` (text) - doctor's instructions
   - `is_follow_up` (boolean) - marks follow-up appointments
   - `parent_appointment_id` (FK to appointments) - links to original

---

## 🔗 Model Relationships

### Admission Model
- `belongsTo` Patient, Doctor, Ward, User (admitted_by, discharged_by, payment_received_by)
- `hasMany` AdmissionPayment
- **Methods**:
  - `calculateNights()` - returns nights stayed
  - `calculateTotalAmount()` - returns total bill
  - `calculateBalance()` - returns remaining balance
  - `isFullyPaid()` - returns bool
  - `updatePaymentStatus()` - auto-updates payment status

### AdmissionPayment Model
- `belongsTo` Admission, User (received_by)

### Appointment Model
- `belongsTo` Appointment (parent_appointment_id)
- `hasMany` Appointment (followUpAppointments)
- **Methods**:
  - `isFollowUpValid()` - checks if before follow_up_date
  - `isFollowUpExpired()` - checks if after follow_up_date
  - `getFollowUpStatus()` - returns status text

---

## 💰 Billing Logic

### Billing Formula:
```
Nights = discharge_date - admission_date (or current date if not discharged)
Subtotal = Nights × Nightly Rate
Total Amount = Subtotal - Discount
Balance = Total Amount - Amount Paid
```

### Payment Methods:
1. **Daily Payments**: Pay for individual nights
2. **Partial Payments**: Pay any amount toward total
3. **Full Payment**: Pay entire bill at once

### Payment Status Rules:
- **Paid**: `amount_paid >= total_amount - 0.01`
- **Partial**: `amount_paid > 0 AND amount_paid < total_amount`
- **Unpaid**: `amount_paid == 0`

---

## 🏥 Services

### AdmissionBillingService
- `calculateBill(admission)` - returns billing breakdown
- `processPayment(admission, amount, userId, ...)` - records payment
- `getUnpaidNights(admission)` - returns list of unpaid nights
- `calculateDailyIncome(date)` - admission income for date
- `calculateMonthlyIncome(month, year)` - admission income for month
- `calculateYearlyIncome(year)` - admission income for year
- `getActiveAdmissionsWithBilling()` - active admissions + billing
- `getTotalOutstandingBalance()` - total unpaid across all admissions

---

## 🔄 Workflow

### Admission Billing Flow:
1. **Admission Created**:
   - Set `nightly_rate` (default: $10)
   - Status: 'Admitted'
   - Payment Status: 'Unpaid'

2. **Patient Stays**:
   - Bill accumulates daily: `total_amount = nights × nightly_rate`
   - Receptionist can receive payments (daily or partial)

3. **Payment Received**:
   - Create `AdmissionPayment` record
   - Update `amount_paid` in admission
   - Auto-update `payment_status`

4. **Discharge**:
   - Set `discharge_date`
   - Final bill calculated
   - Outstanding balance displayed
   - Can apply discount

---

## 📅 Follow-Up Appointment Logic

### Workflow:
1. **Doctor Creates Appointment** during consultation:
   - Sets `follow_up_date` (e.g., today + 10 days)
   - Adds `follow_up_instructions`

2. **Patient Returns**:
   - **Before `follow_up_date`**:
     - Same case (no new consultation fee)
     - Appointment marked as `is_follow_up = true`
     - Linked via `parent_appointment_id`
   
   - **After `follow_up_date`**:
     - New case (new consultation fee charged)
     - Creates new appointment

3. **Receptionist Search**:
   - Shows last appointment
   - Shows follow-up due date
   - Shows status: VALID or EXPIRED
   - Shows follow-up instructions

---

## 🎯 Expected Implementation

### Controllers:
- [✅] `AdmissionBillingService` - Core billing logic
- [PENDING] `AdmissionPaymentController` - Payment processing
- [PENDING] Update `AdmissionController` - Include billing
- [PENDING] Update `AppointmentController` - Follow-up logic
- [PENDING] Update `ReceptionistController` - Admission dashboard

### Views:
- [PENDING] `admissions/billing.blade.php` - Billing details
- [PENDING] `admissions/payment.blade.php` - Payment form
- [PENDING] `receptionist/admissions.blade.php` - Admission dashboard
- [PENDING] `appointments/follow_up.blade.php` - Follow-up display

### Reports & Analytics:
- [PENDING] Update `DashboardController` - Add admission income
- [PENDING] Update `ReportController` - Add admission reports
- [PENDING] Update analytics dashboard - Add admission cards

---

## 📈 Dashboard Requirements

### Receptionist Dashboard:
- **Admission Income Cards**:
  - Daily admission income
  - Monthly admission income
  - Yearly admission income

- **Patient IN/OUT Tracking**:
  - Currently admitted patients (IN)
  - Discharged patients (OUT)
  - Duration of stay
  - Total bill, amount paid, balance

- **Outstanding Balances**:
  - Total outstanding across all admissions
  - List of patients with unpaid balances

### Analytics Section:
- Monthly breakdown with admission income column
- Transaction table for admission payments
- Charts showing admission revenue trends

---

## 🔑 Key Features

### 1. Flexible Payment System:
- Accept daily, partial, or full payments
- Track each payment transaction
- Automatic status updates

### 2. Dynamic Billing:
- Bill automatically increases with each night stayed
- Apply discounts
- Real-time balance calculation

### 3. Follow-Up Management:
- Doctor sets follow-up date during consultation
- System validates if within follow-up period
- Free consultation if valid, new fee if expired

### 4. Receptionist Tools:
- Search patients by name, phone, date
- View all admission history
- Process payments easily
- See follow-up status instantly

### 5. Financial Reporting:
- Admission income tracking
- Outstanding balance reports
- Payment history per admission
- Monthly/yearly revenue summaries

---

## 🚀 Next Steps

1. Create `AdmissionPaymentController` with payment processing
2. Update `AdmissionController@store` to initialize billing
3. Create receptionist admission billing views
4. Update `AppointmentController` for follow-up logic
5. Update `DashboardController` to include admission income
6. Update `ReportController` to include admission reports
7. Create receptionist patient search with follow-up status
8. Add admission income to analytics dashboard

---

## 💡 Business Rules

### Admission Billing:
- Default nightly rate: $10
- Minimum 1 night charged
- Discount applied to total (not per night)
- Payments can exceed bill (credit balance shown)

### Follow-Up Appointments:
- Valid period determined by doctor
- No fee charged if within period
- New case fee if expired
- Original instructions preserved

### Payment Processing:
- All payments timestamped
- Receptionist recorded for each payment
- Payment method tracked
- Notes field for special cases

---

## 📝 Notes

- System automatically calculates nights even while patient is admitted
- Discharge date is optional until patient discharged
- Follow-up logic only applies to completed appointments
- Receptionist can apply discount at discharge time
- All financial data uses decimal(10,2) for precision















