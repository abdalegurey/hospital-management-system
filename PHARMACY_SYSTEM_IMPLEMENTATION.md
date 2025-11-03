# 🏥 Comprehensive Pharmacy Management System - Implementation Guide

**Date:** November 1, 2025  
**Status:** ⚠️ In Progress - Database Schema Complete

---

## 📋 Overview

This document outlines the implementation of a complete Pharmacy Management System with:

1. **Independent Walk-in Sales** (Non-prescription)
2. **IN/OUT Inventory Tracking**
3. **Analytics & Reports Dashboard**
4. **Professional Invoice System**
5. **Low Stock Alerts**

---

## ✅ Completed: Database Schema

### **1. `pharmacy_transactions` Table**

Tracks all inventory movements (IN/OUT):

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `medicine_id` | bigint | Foreign key to medicines |
| `transaction_type` | enum('IN', 'OUT') | IN = restock, OUT = sale |
| `batch_number` | string | Batch/lot number |
| `quantity` | integer | Number of units |
| `unit_price` | decimal(10,2) | Price per unit |
| `total_amount` | decimal(10,2) | quantity × unit_price |
| `created_by` | bigint | Foreign key to users (pharmacist) |
| `notes` | text | Additional notes |
| `transaction_date` | timestamp | When transaction occurred |
| `created_at` | timestamp | Record creation time |
| `updated_at` | timestamp | Record update time |

**Indexes:**
- `(medicine_id, transaction_type)`
- `transaction_date`

---

### **2. `pharmacy_invoices` Table**

Stores invoice information for all sales:

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `invoice_number` | string (unique) | Auto-generated invoice number |
| `sale_type` | enum('prescription', 'walk-in') | Type of sale |
| `prescription_id` | bigint (nullable) | Link to prescription (if applicable) |
| `patient_id` | bigint (nullable) | Link to patient (if hospital patient) |
| `customer_name` | string | Name of customer/patient |
| `customer_phone` | string (nullable) | Contact number |
| `items` | json | Array of sold items |
| `subtotal` | decimal(10,2) | Sum of all items |
| `tax` | decimal(10,2) | Tax amount |
| `discount` | decimal(10,2) | Discount applied |
| `grand_total` | decimal(10,2) | Final amount |
| `payment_status` | enum('paid', 'unpaid') | Payment status |
| `payment_method` | enum('cash', 'card', 'insurance', 'other') | How payment was made |
| `pharmacist_id` | bigint | Who processed the sale |
| `invoice_date` | timestamp | Invoice date/time |
| `created_at` | timestamp | Record creation |
| `updated_at` | timestamp | Record update |

**Items JSON Structure:**
```json
[
  {
    "medicine_id": 1,
    "medicine_name": "Paracetamol 500mg",
    "quantity": 10,
    "unit_price": 5.00,
    "total": 50.00
  }
]
```

---

### **3. Updated `pharmacy_sales` Table**

Added columns to support walk-in customers:

| New Column | Type | Description |
|------------|------|-------------|
| `sale_type` | enum('prescription', 'walk-in') | Type of sale |
| `customer_name` | string (nullable) | For walk-in customers |
| `customer_phone` | string (nullable) | Contact info |
| `invoice_id` | bigint (nullable) | Link to invoice |

**Modified:**
- `prescription_id` - Now nullable
- `patient_id` - Now nullable

---

## 🔄 Workflow Diagrams

### **Walk-in Sale Workflow:**

```
┌─────────────────────────────────────────────────────────────┐
│                    WALK-IN SALE PROCESS                     │
└─────────────────────────────────────────────────────────────┘

1. Customer arrives at pharmacy
   ↓
2. Pharmacist selects "Walk-in Sale"
   ↓
3. Enter customer details (name, phone)
   ↓
4. Select medicines from inventory
   ↓
5. Enter quantities
   ↓
6. System calculates total
   ↓
7. Apply discount (if any)
   ↓
8. Process payment
   ↓
9. System automatically:
   - Creates PharmacySale record
   - Creates OUT transaction for each medicine
   - Reduces medicine stock
   - Generates invoice
   - Creates PharmacyInvoice record
   ↓
10. Print/Download invoice
```

---

### **Prescription Sale Workflow:**

```
┌─────────────────────────────────────────────────────────────┐
│                  PRESCRIPTION SALE PROCESS                  │
└─────────────────────────────────────────────────────────────┘

1. Doctor creates prescription
   ↓
2. Pharmacist receives notification
   ↓
3. Pharmacist opens prescription
   ↓
4. Select medicines from inventory
   ↓
5. Enter quantities & prices
   ↓
6. System calculates total
   ↓
7. Process payment
   ↓
8. System automatically:
   - Creates PharmacySale record
   - Creates OUT transaction for each medicine
   - Reduces medicine stock
   - Generates invoice
   - Creates PharmacyInvoice record
   - Marks prescription as "Completed"
   ↓
9. Print/Download invoice
```

---

### **Inventory Restock (IN) Workflow:**

```
┌─────────────────────────────────────────────────────────────┐
│                  INVENTORY RESTOCK PROCESS                  │
└─────────────────────────────────────────────────────────────┘

1. Pharmacist receives new stock
   ↓
2. Navigate to "Restock Inventory"
   ↓
3. Select medicine
   ↓
4. Enter:
   - Batch number
   - Quantity received
   - Unit price
   - Supplier info (in notes)
   ↓
5. Submit
   ↓
6. System automatically:
   - Creates IN transaction
   - Increases medicine stock
   - Updates inventory balance
   ↓
7. Confirmation message displayed
```

---

## 📊 Analytics Dashboard Metrics

### **Revenue Metrics:**

1. **Daily Sales Revenue**
   - Today's total sales
   - Prescription vs Walk-in breakdown
   - Comparison with yesterday

2. **Monthly Sales Revenue**
   - Current month total
   - Prescription vs Walk-in breakdown
   - Month-over-month growth %

3. **Yearly Sales Revenue**
   - Year-to-date total
   - Monthly trend chart
   - Year-over-year comparison

### **Inventory Metrics:**

1. **Total IN Quantity** (This Month)
   - Total units restocked
   - By medicine category
   - Top 5 restocked items

2. **Total OUT Quantity** (This Month)
   - Total units sold
   - By medicine category
   - Top 5 sold items

3. **Current Stock Levels**
   - Total medicines in stock
   - Low stock items (≤ threshold)
   - Out of stock items

### **Sales Analysis:**

1. **Top Selling Medicines**
   - By quantity sold
   - By revenue generated
   - Time period filter

2. **Sales by Type**
   - Hospital patients (prescription)
   - Walk-in customers
   - Percentage breakdown

3. **Payment Methods**
   - Cash vs Card vs Insurance
   - Pie chart visualization

---

## 🎨 UI Components Needed

### **1. Walk-in Sale Form**

**Location:** `/pharmacy/walk-in-sale`

**Fields:**
- Sale Type: Radio buttons (Prescription | Walk-in)
- Customer Name: Text input (required)
- Customer Phone: Text input (optional)
- Medicine Selection: Searchable dropdown with autocomplete
- Quantity: Number input
- Unit Price: Auto-filled from medicine, editable
- Subtotal: Auto-calculated
- Tax: Number input (%)
- Discount: Number input
- Grand Total: Auto-calculated
- Payment Method: Dropdown (Cash, Card, Insurance, Other)
- Notes: Textarea

**Actions:**
- Add Medicine (add row)
- Remove Medicine (remove row)
- Calculate Total
- Process Sale & Generate Invoice

---

### **2. Inventory Management Page**

**Location:** `/pharmacy/inventory`

**Tabs:**
- **Stock Overview** - Current stock levels
- **Restock (IN)** - Add new inventory
- **Transaction History** - View all IN/OUT transactions

**Stock Overview Table:**
| Medicine | Category | Current Stock | Unit Price | Total Value | Status | Actions |
|----------|----------|---------------|------------|-------------|--------|---------|
| Paracetamol 500mg | Analgesic | 150 | $5.00 | $750.00 | ✅ In Stock | Restock |
| Amoxicillin 250mg | Antibiotic | 8 | $12.00 | $96.00 | ⚠️ Low Stock | Restock |

**Restock Form:**
- Medicine: Dropdown
- Batch Number: Text input
- Quantity: Number input
- Unit Price: Number input
- Total Amount: Auto-calculated
- Supplier: Text input (in notes)
- Notes: Textarea

---

### **3. Analytics Dashboard**

**Location:** `/pharmacy/analytics`

**Layout:**

```
┌─────────────────────────────────────────────────────────────┐
│  Date Range Filter: [From Date] → [To Date] [Apply]        │
└─────────────────────────────────────────────────────────────┘

┌──────────────┬──────────────┬──────────────┬──────────────┐
│ Daily Sales  │ Monthly Sales│ Yearly Sales │ Total Revenue│
│   $1,250     │   $35,400    │  $425,000    │  $425,000    │
│ +15% vs yest │ +8% vs last  │ +12% vs last │              │
└──────────────┴──────────────┴──────────────┴──────────────┘

┌─────────────────────────────┬─────────────────────────────┐
│  Revenue Breakdown (Chart)  │  Inventory IN/OUT (Chart)   │
│                             │                             │
│  [Bar Chart]                │  [Line Chart]               │
│  Prescription: 70%          │  IN: 500 units              │
│  Walk-in: 30%               │  OUT: 450 units             │
└─────────────────────────────┴─────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│  Top Selling Medicines                                      │
│  1. Paracetamol 500mg - 250 units - $1,250                 │
│  2. Amoxicillin 250mg - 180 units - $2,160                 │
│  3. Ibuprofen 400mg - 150 units - $1,500                   │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│  Low Stock Alerts                                           │
│  ⚠️ Amoxicillin 250mg - Only 8 units left                  │
│  ⚠️ Aspirin 100mg - Only 5 units left                      │
└─────────────────────────────────────────────────────────────┘
```

---

### **4. Invoice Template**

**PDF Layout:**

```
┌─────────────────────────────────────────────────────────────┐
│                    HOSPITAL PHARMACY                        │
│                      TAX INVOICE                            │
│                                                             │
│  Invoice #: INV-2025-001234                                 │
│  Date: Nov 1, 2025 14:30                                    │
│  Type: Walk-in Sale                                         │
│                                                             │
│  Customer: John Doe                                         │
│  Phone: +1234567890                                         │
│  Pharmacist: Jane Smith                                     │
│                                                             │
│  ─────────────────────────────────────────────────────────  │
│                                                             │
│  Item                    Qty    Unit Price    Total         │
│  ───────────────────────────────────────────────────────    │
│  Paracetamol 500mg       10     $5.00         $50.00       │
│  Amoxicillin 250mg       5      $12.00        $60.00       │
│                                                             │
│  ─────────────────────────────────────────────────────────  │
│                                                             │
│                                  Subtotal:    $110.00       │
│                                  Tax (5%):    $5.50         │
│                                  Discount:    $0.00         │
│                                  ─────────────────────      │
│                                  GRAND TOTAL: $115.50       │
│                                                             │
│  Payment Method: Cash                                       │
│  Payment Status: PAID                                       │
│                                                             │
│  ─────────────────────────────────────────────────────────  │
│  Thank you for your business!                               │
└─────────────────────────────────────────────────────────────┘
```

---

## 🚀 Implementation Status

### ✅ Completed:
- [x] Database migrations
- [x] `pharmacy_transactions` table
- [x] `pharmacy_invoices` table
- [x] Updated `pharmacy_sales` table

### ⏳ In Progress:
- [ ] PharmacyTransaction model
- [ ] PharmacyInvoice model
- [ ] Update PharmacySale model
- [ ] PharmacistController methods
- [ ] Analytics calculations
- [ ] Invoice PDF generation
- [ ] UI views

### 📝 To Do:
- [ ] Walk-in sale form view
- [ ] Inventory management view
- [ ] Analytics dashboard view
- [ ] Invoice template view
- [ ] Low stock alert system
- [ ] Chart.js integration
- [ ] PDF export functionality
- [ ] Testing

---

## 📞 Next Steps

1. **Create Models** - PharmacyTransaction, PharmacyInvoice
2. **Update Controllers** - Add new methods to PharmacistController
3. **Create Views** - Walk-in sale, inventory, analytics, invoices
4. **Add Routes** - Register all new routes
5. **Implement Logic** - Sales processing, inventory updates, invoice generation
6. **Add Charts** - Integrate Chart.js for visualizations
7. **Test Workflow** - End-to-end testing

---

**Status:** Database schema complete. Ready for model and controller implementation.  
**Next:** Create models and update controllers.




