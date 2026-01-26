# PHARMACY CUSTOMER MANAGEMENT & PROFIT REPORTING SYSTEM

## OVERVIEW
Implement a complete customer management system for the Pharmacist role with profit calculation and reporting. This system will allow pharmacists to manage customers, link them to invoices, and track profit margins.

---

## PART 1: CUSTOMER MANAGEMENT SYSTEM

### 1.1 Database Migration - Create `pharmacy_customers` Table

Create a new migration file: `database/migrations/YYYY_MM_DD_HHMMSS_create_pharmacy_customers_table.php`

**Table Structure:**
- `id` (bigint, primary key, auto increment)
- `name` (string, nullable) - Customer full name
- `phone` (string, nullable) - Phone number
- `address` (text, nullable) - Customer address
- `guarantee` (text, nullable) - Guarantee/warranty information
- `created_by` (bigint, foreign key to users.id) - Pharmacist who created the customer
- `created_at` (timestamp)
- `updated_at` (timestamp)
- `deleted_at` (timestamp, nullable) - Soft deletes

**All fields (name, phone, address, guarantee) should be OPTIONAL (nullable).**

### 1.2 Create PharmacyCustomer Model

**File:** `app/Models/PharmacyCustomer.php`

**Relationships:**
- `belongsTo(User::class, 'created_by')` - Creator relationship
- `hasMany(PharmacyInvoice::class, 'customer_id')` - Invoices relationship

**Fillable fields:** `name`, `phone`, `address`, `guarantee`, `created_by`

### 1.3 Update PharmacyInvoice Model

**Add to fillable:**
- `customer_id` (foreign key to pharmacy_customers.id, nullable)

**Add relationship:**
- `belongsTo(PharmacyCustomer::class, 'customer_id')`

**Update migration for pharmacy_invoices table:**
- Add column: `customer_id` (bigint, nullable, foreign key to pharmacy_customers.id)

---

## PART 2: SIDEBAR INTEGRATION

### 2.1 Add "Customers" Menu Item to Pharmacist Sidebar

**File:** `resources/views/layouts/admin-sidebar.blade.php`

**Location:** Inside the `@if(in_array(auth()->user()->role, ['Admin', 'Pharmacist']))` section, under the Pharmacy section.

**Add this menu item:**
```blade
<!-- Customers -->
<li class="relative">
  <a href="{{ route('pharmacist.customers.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
    <i class="fas fa-users text-xl mr-4"></i>
    <span>Customers</span>
  </a>
</li>
```

**Place it after "Pharmacy Dashboard" and before "Prescriptions".**

---

## PART 3: CUSTOMER MANAGEMENT CRUD

### 3.1 Routes

**File:** `routes/web.php`

Add these routes inside the pharmacist middleware group:

```php
// Pharmacy Customers
Route::prefix('pharmacist')->name('pharmacist.')->middleware(['auth', 'role:Pharmacist|Admin'])->group(function () {
    Route::resource('customers', PharmacistCustomerController::class);
});
```

### 3.2 Controller

**File:** `app/Http/Controllers/PharmacistCustomerController.php`

**Methods needed:**
- `index()` - List all customers with search and pagination
- `create()` - Show create form
- `store(Request $request)` - Save new customer
- `edit(PharmacyCustomer $customer)` - Show edit form
- `update(Request $request, PharmacyCustomer $customer)` - Update customer
- `destroy(PharmacyCustomer $customer)` - Soft delete customer

**Validation Rules:**
- All fields (name, phone, address, guarantee) are **optional** (nullable)
- If name is provided, it should be string, max:255
- If phone is provided, it should be string, max:20
- If address is provided, it should be text
- If guarantee is provided, it should be text

### 3.3 Views

**Files to create:**
- `resources/views/pharmacist/customers/index.blade.php` - List all customers
- `resources/views/pharmacist/customers/create.blade.php` - Create customer form
- `resources/views/pharmacist/customers/edit.blade.php` - Edit customer form

**Index page should include:**
- Search functionality (by name, phone)
- Table showing: Name, Phone, Address, Guarantee, Created By, Created At, Actions
- Create button
- Edit and Delete actions for each customer

**Create/Edit forms should have:**
- Name input (optional)
- Phone input (optional)
- Address textarea (optional)
- Guarantee textarea (optional)
- All fields clearly marked as optional

---

## PART 4: UPDATE INVOICE CREATION & EDITING

### 4.1 Update Invoice Create Form

**File:** `resources/views/pharmacist/invoice-sale-create.blade.php`

**Changes:**
1. Replace the manual customer name and phone inputs with a **Customer Select Dropdown**
2. Add a "Create New Customer" button next to the dropdown
3. When a customer is selected, auto-fill name and phone fields (but keep them editable)
4. If no customer is selected, allow manual entry (backward compatibility)

**New Structure:**
```blade
<div class="mb-6">
    <h3 class="text-lg font-semibold text-gray-900 mb-4">Customer Information</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Select Customer (Optional)</label>
            <select name="customer_id" id="customer-select" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                <option value="">-- Select Existing Customer --</option>
                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}" 
                            data-name="{{ $customer->name ?? '' }}"
                            data-phone="{{ $customer->phone ?? '' }}"
                            data-address="{{ $customer->address ?? '' }}">
                        {{ $customer->name ?? 'Unnamed' }} - {{ $customer->phone ?? 'No Phone' }}
                    </option>
                @endforeach
            </select>
            <a href="{{ route('pharmacist.customers.create') }}" target="_blank" class="mt-2 text-sm text-blue-600 hover:underline">
                + Create New Customer
            </a>
        </div>
        <div>
            <!-- Keep manual entry option -->
        </div>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Customer Name</label>
            <input type="text" name="customer_name" id="customer-name" value="{{ old('customer_name') }}"
                   class="w-full px-4 py-2 border border-gray-300 rounded-md">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
            <input type="text" name="customer_phone" id="customer-phone" value="{{ old('customer_phone') }}"
                   class="w-full px-4 py-2 border border-gray-300 rounded-md">
        </div>
    </div>
</div>
```

**JavaScript to auto-fill:**
```javascript
document.getElementById('customer-select').addEventListener('change', function() {
    const option = this.options[this.selectedIndex];
    if (option.value) {
        document.getElementById('customer-name').value = option.getAttribute('data-name') || '';
        document.getElementById('customer-phone').value = option.getAttribute('data-phone') || '';
    }
});
```

### 4.2 Update Controller - Create Invoice Method

**File:** `app/Http/Controllers/PharmacistController.php`

**Method:** `createInvoiceSale()`

**Add:**
```php
$customers = \App\Models\PharmacyCustomer::orderBy('name')->get();
return view('pharmacist.invoice-sale-create', compact('medicines', 'customers'));
```

**Method:** `processInvoiceSale(Request $request)`

**Update validation:**
- Add `customer_id` as nullable
- Keep `customer_name` and `customer_phone` as required (for backward compatibility)

**Update invoice creation:**
```php
$invoice = PharmacyInvoice::create([
    // ... existing fields ...
    'customer_id' => $validated['customer_id'] ?? null,
    'customer_name' => $validated['customer_name'],
    'customer_phone' => $validated['customer_phone'],
    // ... rest of fields ...
]);
```

### 4.3 Update Invoice Edit Form

**File:** `resources/views/pharmacist/invoice-sale-edit.blade.php` (or similar)

Apply the same changes as in section 4.1:
- Add customer dropdown
- Pre-select current customer if `$invoice->customer_id` exists
- Auto-fill name and phone when customer is selected

**Update controller method:** `editInvoiceSale(PharmacyInvoice $invoice)`
- Load customers: `$customers = \App\Models\PharmacyCustomer::orderBy('name')->get();`
- Pass to view: `compact('invoice', 'medicines', 'customers')`

**Update controller method:** `updateInvoiceSale(Request $request, PharmacyInvoice $invoice)`
- Add `customer_id` to validation (nullable)
- Update invoice with `customer_id`

### 4.4 Update Invoices Table/List

**File:** `resources/views/pharmacist/invoice-sales-list.blade.php` (or similar invoice listing)

**Add a "Customer" column** that displays:
- If `customer_id` exists: Show customer name from relationship
- If `customer_id` is null: Show `customer_name` from invoice (backward compatibility)

**Example:**
```blade
<td class="px-6 py-4 whitespace-nowrap text-sm">
    @if($invoice->customer_id && $invoice->customer)
        <span class="font-semibold">{{ $invoice->customer->name ?? 'N/A' }}</span>
        @if($invoice->customer->phone)
            <br><span class="text-gray-500 text-xs">{{ $invoice->customer->phone }}</span>
        @endif
    @else
        {{ $invoice->customer_name ?? 'N/A' }}
    @endif
</td>
```

---

## PART 5: PROFIT CALCULATION & SALES REPORT

### 5.1 Update PharmacySale Model

**Ensure these fields exist:**
- `purchase_price` (decimal) - The cost price when medicine was purchased
- `unit_price` (decimal) - The selling price
- `quantity` (integer)
- `total_amount` (decimal) - Total sale amount
- `total_cost` (decimal) - Total cost (purchase_price * quantity)
- `profit` (decimal) - Calculated profit (total_amount - total_cost)

**Add accessor method:**
```php
public function getProfitAttribute()
{
    if ($this->purchase_price && $this->unit_price && $this->quantity) {
        $totalCost = $this->purchase_price * $this->quantity;
        $totalSale = $this->unit_price * $this->quantity;
        return $totalSale - $totalCost;
    }
    return 0;
}
```

### 5.2 Update Invoice Processing to Store Purchase Price

**File:** `app/Http/Controllers/PharmacistController.php`

**Method:** `processInvoiceSale()`

When creating `PharmacySale` records, store the purchase price:

```php
foreach ($items as $item) {
    $medicine = Medicine::findOrFail($item['medicine_id']);
    
    // Get purchase price from medicine
    $purchasePrice = $medicine->average_purchase_price ?? $medicine->cost ?? 0;
    $sellingPrice = $item['unit_price'];
    $quantity = $item['quantity'];
    $totalCost = $purchasePrice * $quantity;
    $totalSale = $sellingPrice * $quantity;
    $profit = $totalSale - $totalCost;
    
    PharmacySale::create([
        // ... existing fields ...
        'purchase_price' => $purchasePrice,
        'unit_price' => $sellingPrice,
        'quantity' => $quantity,
        'total_amount' => $totalSale,
        'total_cost' => $totalCost,
        'profit' => $profit,
        // ... rest of fields ...
    ]);
}
```

**Apply the same logic to:**
- `processWalkInSale()` method
- `processPrescriptionSale()` method
- `updateInvoiceSale()` method
- Any other sale creation methods

### 5.3 Create Sales Report with Profit

**File:** `app/Http/Controllers/PharmacistController.php`

**Method:** `salesReport()` (or create new method)

**Logic:**
```php
public function salesReport(Request $request)
{
    $query = PharmacySale::with(['medicine', 'customer', 'invoice', 'pharmacist']);
    
    // Date filters
    if ($request->has('date_from') && $request->date_from) {
        $query->whereDate('sold_at', '>=', $request->date_from);
    }
    if ($request->has('date_to') && $request->date_to) {
        $query->whereDate('sold_at', '<=', $request->date_to);
    }
    
    $sales = $query->orderByDesc('sold_at')->paginate(50);
    
    // Calculate totals
    $totalSales = $sales->sum('total_amount');
    $totalCost = $sales->sum('total_cost');
    $totalProfit = $sales->sum('profit');
    
    // Profit margin percentage
    $profitMargin = $totalSales > 0 ? ($totalProfit / $totalSales) * 100 : 0;
    
    return view('pharmacist.sales-report', compact('sales', 'totalSales', 'totalCost', 'totalProfit', 'profitMargin'));
}
```

### 5.4 Create Sales Report View

**File:** `resources/views/pharmacist/sales-report.blade.php`

**Display:**
1. **Summary Cards:**
   - Total Sales Amount
   - Total Cost
   - Total Profit
   - Profit Margin %

2. **Sales Table with columns:**
   - Date
   - Invoice #
   - Customer Name
   - Medicine Name
   - Quantity
   - Purchase Price (Cost)
   - Selling Price
   - Total Cost
   - Total Sale
   - Profit
   - Profit %

3. **Profit Calculation Example Display:**
   - Show example: "10 qty × $20 (cost) = $200 cost, sold at $45 each = $450 sale, Profit = $250"

4. **Filters:**
   - Date range (from/to)
   - Customer filter
   - Medicine filter

### 5.5 Add Profit Summary to Sidebar

**File:** `resources/views/layouts/admin-sidebar.blade.php`

**Add a profit summary widget in the sidebar** (optional, or add to dashboard):

Inside the Pharmacy section, add:
```blade
@php
    $todayProfit = \App\Models\PharmacySale::whereDate('sold_at', today())
        ->sum(\DB::raw('(unit_price * quantity) - (purchase_price * quantity)'));
    $monthProfit = \App\Models\PharmacySale::whereMonth('sold_at', now()->month)
        ->whereYear('sold_at', now()->year)
        ->sum(\DB::raw('(unit_price * quantity) - (purchase_price * quantity)'));
@endphp

<li class="px-4 py-3 mt-4 border-t border-gray-700">
    <div class="text-xs text-gray-400 mb-2">Profit Summary</div>
    <div class="text-sm text-green-400 font-semibold">Today: ${{ number_format($todayProfit, 2) }}</div>
    <div class="text-sm text-green-400 font-semibold">This Month: ${{ number_format($monthProfit, 2) }}</div>
</li>
```

**OR add to Pharmacist Dashboard instead of sidebar.**

---

## PART 6: DATABASE MIGRATIONS SUMMARY

### Migration 1: Create pharmacy_customers table
### Migration 2: Add customer_id to pharmacy_invoices table
### Migration 3: Ensure pharmacy_sales has purchase_price, total_cost, profit columns

---

## IMPLEMENTATION NOTES

1. **Backward Compatibility:** 
   - Existing invoices without `customer_id` should still work
   - Display `customer_name` from invoice if `customer_id` is null

2. **Optional Fields:**
   - All customer fields (name, phone, address, guarantee) are optional
   - Users can create customers with minimal information

3. **Profit Calculation:**
   - Profit = (Selling Price × Quantity) - (Purchase Price × Quantity)
   - Example: Buy 10 qty at $20 each = $200 cost, Sell at $45 each = $450 sale, Profit = $250

4. **Purchase Price Source:**
   - Use `medicine->average_purchase_price` if available
   - Fallback to `medicine->cost` if average_purchase_price is null
   - Default to 0 if both are null

5. **Sales Report:**
   - Should show detailed breakdown of each sale
   - Include profit per item and total profit
   - Allow filtering by date range, customer, medicine

---

## TESTING CHECKLIST

- [ ] Create new customer with all fields
- [ ] Create new customer with only name
- [ ] Create invoice with selected customer
- [ ] Create invoice without customer (manual entry)
- [ ] Edit invoice and change customer
- [ ] View invoices table - customer name displays correctly
- [ ] Sales report shows profit calculations
- [ ] Profit summary in sidebar/dashboard displays correctly
- [ ] Profit calculation: 10 qty × $20 cost = $200, sold at $45 = $450, profit = $250

---

## FINAL VALIDATION

✅ Customers can be created with optional fields
✅ Customer dropdown appears in invoice create/edit forms
✅ Invoices table shows customer name
✅ Sales report displays profit calculations correctly
✅ Profit is calculated as: (Selling Price × Qty) - (Purchase Price × Qty)
✅ Sidebar shows profit summary (or dashboard shows it)




























