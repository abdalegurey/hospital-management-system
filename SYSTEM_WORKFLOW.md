# 🏥 Hospital Management System - Complete Workflow Guide

## 📋 Table of Contents
1. [Inventory Management Workflow](#inventory-management-workflow)
2. [Supplier Payment Workflow](#supplier-payment-workflow)
3. [Pharmacy Sales Workflow](#pharmacy-sales-workflow)
4. [Financial Management Workflow](#financial-management-workflow)
5. [Role-Based Access](#role-based-access)

---

## 📦 INVENTORY MANAGEMENT WORKFLOW

### **STEP 1: View Inventory Stock**
**Location:** `📋 Step 1: View Inventory Stock` in sidebar  
**Route:** `/pharmacy/inventory`  
**Access:** Admin, Accountant, Pharmacist

**What to do:**
1. Click "📋 Step 1: View Inventory Stock" in sidebar
2. View all inventory items (Pharmacy & Supermarket)
3. See stock quantities, prices, and categories
4. Click on any item to view detailed information
5. Edit item details (Admin/Accountant only)

**Features:**
- Filter by category (Pharmacy/Supermarket)
- Search by name, SKU, or generic name
- View stock status (In Stock, Low Stock, Out of Stock)
- See purchase price, selling price, and profit (Admin/Accountant only)

---

### **STEP 2: Medicine Purchases**
**Location:** `🛒 Step 2: Medicine Purchases` in sidebar  
**Routes:** 
- All Purchases: `/pharmacy/purchases`
- New Purchase: `/pharmacy/purchases/create`
**Access:** Admin, Accountant, Pharmacist

**Workflow:**
1. **View All Purchases**
   - Click "🛒 Step 2: Medicine Purchases" → "All Purchases"
   - See purchase history with filters
   - View purchase details, edit, or delete

2. **Create New Purchase**
   - Click "🛒 Step 2: Medicine Purchases" → "➕ New Purchase"
   - Select category: **Pharmacy** or **Supermarket**
   - Fill in purchase details:
     - Medicine/Product name
     - Supplier (required)
     - Quantity
     - Purchase price
     - Expiry date (Pharmacy only)
   - System automatically:
     - Updates inventory stock
     - Calculates total cost
     - Links item to supplier
     - Creates purchase record

**Important:** Each purchase links the inventory item to a supplier for payment tracking.

---

### **STEP 3: Quick Restock**
**Location:** `⚡ Step 3: Quick Restock` in sidebar  
**Route:** `/pharmacy/restock`  
**Access:** Admin, Accountant, Pharmacist

**What to do:**
1. Click "⚡ Step 3: Quick Restock"
2. Select existing medicine from dropdown
3. Enter quantity to add
4. Enter unit price
5. Select supplier
6. Add batch number and notes (optional)
7. Submit

**System Actions:**
- Increases stock quantity
- Updates quantity purchased
- Creates purchase record
- Links to supplier

---

### **STEP 4: Restore Inventory**
**Location:** `🔄 Step 4: Restore Inventory` in sidebar  
**Route:** `/pharmacy/restore-inventory`  
**Access:** Admin, Accountant, Pharmacist

**What to do:**
1. Click "🔄 Step 4: Restore Inventory"
2. View all restore history
3. Filter by medicine, type, or date
4. See quantity changes and cost updates

**Use Cases:**
- Track manual inventory adjustments
- View restore history per item
- Monitor cost changes

---

### **STEP 5: Suppliers**
**Location:** `🚚 Step 5: Suppliers` in sidebar  
**Route:** `/pharmacy/suppliers`  
**Access:** Admin, Accountant, Pharmacist

**What to do:**
1. Click "🚚 Step 5: Suppliers"
2. View all suppliers
3. See supplier details and purchase history
4. Create new supplier (Admin/Accountant only)
5. Edit supplier information (Admin/Accountant only)

**Features:**
- Supplier contact information
- Purchase history per supplier
- Total purchases and amounts

---

## 💰 SUPPLIER PAYMENT WORKFLOW (Admin/Accountant Only)

### **STEP 6: View Supplier Payables**
**Location:** `📊 Step 6: Supplier Payables` in sidebar  
**Route:** `/inventory/suppliers/payables/list`  
**Access:** Admin, Accountant

**What to do:**
1. Click "📊 Step 6: Supplier Payables"
2. View all suppliers with outstanding balances
3. See **TOTAL AMOUNT OWED** (large display)
4. Expand supplier to see item-by-item breakdown:
   - Inventory item name
   - Category (Pharmacy/Supermarket)
   - Quantity purchased
   - Purchase price
   - Total cost per item
   - Amount paid per item
   - Remaining balance per item
   - Payment status
5. See visible addition: `TOTAL = Item 1 + Item 2 + Item 3 + ...`

**Key Information:**
- Total Payable (sum of all items)
- Total Paid
- Remaining Balance
- Number of unpaid items

---

### **STEP 7: Make Supplier Payments**
**Location:** `💳 Step 7: Make Payments` in sidebar  
**Routes:**
- Supplier List: `/inventory/suppliers`
- Pay from Item: `/inventory/{medicine}/payment`
- Pay from Supplier: `/inventory/suppliers/{supplier}/payment`
**Access:** Admin, Accountant

**Payment Options:**

#### **Option A: Pay Single Inventory Item**
1. Go to Inventory Item Detail page (`/inventory/{medicine}`)
2. Click "Pay Supplier for This Item" button
3. Fill payment form:
   - Inventory item (read-only)
   - Supplier (read-only)
   - Total payable, amount paid, remaining balance (read-only)
   - Payment amount (partial or full)
   - Select account (Cash, Sahal, EVC, Bank, etc.)
   - Payment method
   - Payment date
4. Submit payment

#### **Option B: Pay Total Balance (Multiple Items)**
1. Go to Supplier Detail page (`/inventory/suppliers/{supplier}`)
2. Click "Make Payment" button
3. Select payment type:
   - **Pay Total Balance** (distributed across all items)
   - **Pay Single Inventory Item** (select specific item)
4. Fill payment form
5. Submit payment

**System Actions:**
- Deducts payment from selected account
- Updates per-item balances
- Updates supplier total balance
- Creates payment record
- Logs audit trail

---

### **STEP 8: Payment History**
**Location:** `📜 Step 8: Payment History` in sidebar  
**Route:** `/inventory/suppliers/payments/history`  
**Access:** Admin, Accountant

**What to do:**
1. Click "📜 Step 8: Payment History"
2. View all supplier payments
3. Filter by supplier, date range, or account
4. See payment details:
   - Date and time
   - Inventory item (if specific item payment)
   - Payment amount
   - Account used
   - Payment method
   - User who made payment
   - Previous and new balances

---

## 🛍️ PHARMACY SALES WORKFLOW

### **Walk-in Sales**
**Location:** Pharmacy Dashboard → Walk-in Sales  
**Access:** Admin, Accountant, Pharmacist

**Workflow:**
1. Go to Pharmacy Dashboard
2. Click "New Walk-in Sale"
3. Select medicine from inventory
4. Enter quantity
5. Apply discount (optional)
6. Select payment account (Cash, Sahal, EVC, Bank, etc.)
7. Complete sale

**System Actions:**
- Reduces inventory stock
- Increases quantity sold
- Records sale with profit calculation
- Updates account balance
- Creates financial transaction

---

### **Invoice Sales**
**Location:** Pharmacy Dashboard → Invoice Sales  
**Access:** Admin, Accountant, Pharmacist

**Workflow:**
1. Go to Pharmacy Dashboard
2. Click "New Invoice Sale"
3. Enter customer information
4. Add items to invoice
5. Set payment terms (Cash/Partial/Invoice)
6. Save invoice

**System Actions:**
- Creates invoice record
- Tracks payment status
- Allows partial payments
- Updates inventory on payment

---

### **Returns & Refunds**
**Location:** Pharmacy Dashboard → Returns & Refunds  
**Access:** Admin, Accountant, Pharmacist

**Workflow:**
1. Go to "Returns & Refunds" page
2. Select sale to return
3. Choose return type: Full or Partial
4. Enter return quantity
5. System automatically:
   - Increases inventory stock
   - Decreases quantity sold
   - Refunds from same account
   - Updates profit calculations
   - Creates return record

---

## 📊 FINANCIAL MANAGEMENT WORKFLOW

### **Inventory Financial Dashboard**
**Location:** `📊 Full Inventory Dashboard` in sidebar  
**Route:** `/inventory`  
**Access:** Admin, Accountant

**Features:**
- Total inventory cost
- Total paid to suppliers
- Total outstanding balances
- Total sales revenue
- Total profit
- Total refunds
- Net profit (after returns)

---

### **Inventory Reports**
**Location:** `📈 Inventory Reports` in sidebar  
**Route:** `/inventory/reports/analytics`  
**Access:** Admin, Accountant

**Features:**
- Date range filtering
- Category filtering (Pharmacy/Supermarket)
- Financial summaries
- Top selling items
- Low stock alerts
- Profit analysis
- PDF export

---

### **Inventory Sales**
**Location:** `🛍️ Inventory Sales` in sidebar  
**Route:** `/inventory/sales`  
**Access:** Admin, Accountant

**Features:**
- View all sales records
- Filter by date, category, type
- See sale source (Pharmacy/Supermarket)
- View profit per sale
- Account used for payment
- Quantity sold and revenue

---

### **Inventory Returns**
**Location:** `↩️ Inventory Returns` in sidebar  
**Route:** `/inventory/returns`  
**Access:** Admin, Accountant, Pharmacist

**Features:**
- Customer returns (from sales)
- Manual inventory returns (Admin/Accountant only)
- Return history
- Financial impact tracking
- Account refund tracking

---

### **Audit Logs**
**Location:** `📋 Audit Logs` in sidebar  
**Route:** `/inventory/audit/logs`  
**Access:** Admin, Accountant

**Features:**
- All inventory actions logged
- Price changes
- Quantity adjustments
- Sales transactions
- Supplier payments
- Returns and refunds
- User, date, and old/new values

---

## 🔐 ROLE-BASED ACCESS

### **Admin & Accountant**
**Full Access:**
- ✅ View all inventory data
- ✅ See purchase prices
- ✅ See selling prices
- ✅ See profit calculations
- ✅ See supplier balances
- ✅ Make supplier payments
- ✅ View financial reports
- ✅ Handle returns
- ✅ Edit inventory items
- ✅ Create/Edit suppliers

### **Pharmacist / Store Staff**
**Limited Access:**
- ✅ View inventory stock
- ✅ See selling prices
- ✅ See quantities
- ✅ Create purchases
- ✅ Process sales
- ✅ Handle returns
- ❌ Cannot see purchase prices
- ❌ Cannot see profits
- ❌ Cannot see supplier balances
- ❌ Cannot make supplier payments
- ❌ Cannot edit financial data

---

## 📝 QUICK REFERENCE

### **Common Tasks:**

1. **Add New Inventory Item:**
   - Go to "🛒 Step 2: Medicine Purchases" → "➕ New Purchase"
   - Select category and fill details

2. **Restock Existing Item:**
   - Go to "⚡ Step 3: Quick Restock"
   - Select item and enter quantity

3. **Pay Supplier:**
   - Admin/Accountant: Go to "💳 Step 7: Make Payments"
   - Select supplier or item
   - Enter payment details

4. **View Financial Summary:**
   - Admin/Accountant: Go to "📊 Full Inventory Dashboard"
   - See all financial metrics

5. **Process Return:**
   - Go to "Returns & Refunds"
   - Select sale and process return

---

## 🎯 WORKFLOW SUMMARY

```
1. View Inventory → 2. Create Purchase → 3. Restock → 4. Restore → 5. Suppliers
                                                              ↓
6. View Payables → 7. Make Payments → 8. Payment History
                                                              ↓
                    Reports & Analytics → Sales → Returns → Audit Logs
```

---

**Last Updated:** December 19, 2025  
**Version:** 2.0








