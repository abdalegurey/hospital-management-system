@php
  $userRole = strtolower(trim(auth()->user()->role ?? ''));
  $isGuard = in_array($userRole, ['guard', 'security', 'watchman'], true);
@endphp

@if(!$isGuard)
<div id="sidebar-backdrop"
     class="fixed inset-0 z-30 bg-slate-900/60 opacity-0 pointer-events-none transition-opacity duration-300 lg:hidden"
     aria-hidden="true"></div>

<aside id="app-sidebar"
       class="fixed top-16 left-0 bottom-0 z-40 flex w-64 max-w-[85vw] flex-col bg-gray-800 text-white shadow-2xl transition-transform duration-300 ease-in-out -translate-x-full lg:static lg:top-auto lg:bottom-auto lg:z-auto lg:h-screen lg:max-w-none lg:shrink-0 lg:translate-x-0 lg:shadow-none"
       aria-label="Main navigation">
  <div class="flex h-14 shrink-0 items-center justify-between border-b border-gray-700 px-4 lg:h-16">
    <span class="text-xl font-bold tracking-tight">🏥 HMS</span>
    <button type="button"
            id="sidebar-close"
            class="rounded-lg p-2 text-gray-400 hover:bg-gray-700 hover:text-white lg:hidden"
            aria-label="Close menu">
      <i class="fas fa-times text-lg"></i>
    </button>
  </div>
  
  <!-- Sidebar Search -->
  <div class="p-4 border-b border-gray-700">
    <input type="text" 
           id="sidebar-search" 
           placeholder="Search menu..." 
           class="w-full px-3 py-2 bg-gray-700 text-white border border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 placeholder-gray-400">
  </div>
  
  <nav class="min-h-0 flex-1 overflow-y-auto overscroll-contain pb-6">
    <ul class="mt-6">
      <!-- Dashboard (for all roles except Doctor and transplant_hear_doctor - they have it in their own sections) -->
      @if(auth()->user()->role !== 'Doctor' && auth()->user()->role !== 'transplant_hear_doctor')
      <li class="relative" data-menu-text="Dashboard">
        <a href="{{ route('dashboard') }}" class="relative flex items-center rounded-xl bg-gray-900 py-3 pl-4 text-sm text-white hover:bg-gray-700 transition">
          <i class="fas fa-tachometer-alt text-xl mr-4"></i>
          <span>Dashboard</span>
        </a>
      </li>
      @endif

      <!-- Role-based separators and items -->
      @if(auth()->user()->role === 'Admin')
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Admin Panel</li>
        
        <!-- Patients -->
        <li class="relative">
          <a href="{{ route('patients.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-user-injured text-xl mr-4"></i>
            <span>Patients</span>
          </a>
        </li>

        <!-- Doctors -->
        <li class="relative">
          <a href="{{ route('doctors.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-user-doctor text-xl mr-4"></i>
            <span>Doctors</span>
          </a>
        </li>

        <!-- Departments -->
        <li class="relative">
          <a href="{{ route('departments.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-building text-xl mr-4"></i>
            <span>Departments</span>
          </a>
        </li>
      @endif

      @if(in_array(auth()->user()->role, ['Admin', 'HR_Manager', 'Accountant']))
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Emergency Services</li>
        
        <!-- Emergency Services Management -->
        <li class="relative">
          <a href="{{ route('emergency-services.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-tools text-xl mr-4"></i>
            <span>Emergency Services</span>
          </a>
        </li>

        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Transplant Hair Services</li>
        
        <!-- Transplant Hair Services Management -->
        <li class="relative">
          <a href="{{ route('transplant-services.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-user-md text-xl mr-4"></i>
            <span>Services for Transplant Hair</span>
          </a>
        </li>
      @endif

      @if(in_array(auth()->user()->role, ['Admin', 'HR_Manager']))
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">HR Management</li>
        
        <!-- HR Dashboard -->
        <li class="relative">
          <a href="{{ route('hr.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-users text-xl mr-4"></i>
            <span>HR Dashboard</span>
          </a>
        </li>

        <!-- Employers -->
        <li class="relative">
          <a href="{{ route('employers.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-user-tie text-xl mr-4"></i>
            <span>Employers</span>
          </a>
        </li>

        <!-- Employee Approvals (Admin only) -->
        @if(auth()->user()->role === 'Admin')
        <li class="relative">
          <a href="{{ route('hr.approvals.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-user-check text-xl mr-4"></i>
            <span>Employee Approvals</span>
          </a>
        </li>
        @endif

        <!-- Pending Users -->
        <li class="relative">
          <a href="{{ route('hr.pending-users') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-user-clock text-xl mr-4"></i>
            <span>Pending Approvals</span>
          </a>
        </li>

        <!-- Attendance -->
        <li class="relative">
          <a href="{{ route('hr.attendance') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-calendar-check text-xl mr-4"></i>
            <span>Attendance</span>
          </a>
        </li>

        <!-- Salaries -->
        <li class="relative">
          <a href="{{ route('hr.salaries.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-money-bill-wave text-xl mr-4"></i>
            <span>Salaries</span>
          </a>
        </li>

        <!-- Leaves -->
        <li class="relative">
          <a href="{{ route('hr.leaves') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-calendar-times text-xl mr-4"></i>
            <span>Leave Management</span>
          </a>
        </li>

        <!-- Payroll -->
        <li class="relative">
          <a href="{{ route('hr.payroll') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-money-check-alt text-xl mr-4"></i>
            <span>Payroll</span>
          </a>
        </li>

        <!-- HR Reports -->
        <li class="relative">
          <a href="{{ route('hr.reports.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-file-alt text-xl mr-4"></i>
            <span>HR Reports</span>
          </a>
        </li>

        <!-- Performance -->
        <li class="relative">
          <a href="{{ route('hr.performance') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-chart-line text-xl mr-4"></i>
            <span>Performance Reviews</span>
          </a>
        </li>
      @endif

      @if(in_array(auth()->user()->role, ['Admin', 'Finance_Officer', 'Accountant']))
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Finance</li>
        
        <!-- Finance Dashboard -->
        <li class="relative">
          <a href="{{ route('finance.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-chart-line text-xl mr-4"></i>
            <span>Finance Dashboard</span>
          </a>
        </li>

        <!-- Expenses -->
        <li class="relative">
          <a href="{{ route('finance.expenses') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-receipt text-xl mr-4"></i>
            <span>Expenses</span>
          </a>
        </li>

        @if(in_array(auth()->user()->role, ['Admin', 'Accountant']))
        <!-- Expense Types (Master Data) -->
        <li class="relative">
          <a href="{{ route('expense-types.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-tags text-xl mr-4"></i>
            <span>Expense Types</span>
          </a>
        </li>
        @endif
      @endif

      @if(in_array(auth()->user()->role, ['Admin', 'Accountant']))
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Accounting</li>
        
        <!-- Accounting Dashboard -->
        <li class="relative">
          <a href="{{ route('accounting.dashboard') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-calculator text-xl mr-4"></i>
            <span>Accounting Dashboard</span>
          </a>
        </li>

        <!-- Financial Accounts -->
        <li class="relative">
          <a href="{{ route('financial-accounts.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-wallet text-xl mr-4"></i>
            <span>Financial Accounts</span>
          </a>
        </li>

        <!-- Chart of Accounts -->
        <li class="relative">
          <a href="{{ route('accounting.chart-of-accounts') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('accounting.chart-of-accounts*') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-sitemap text-xl mr-4"></i>
            <span>Chart of Accounts</span>
          </a>
        </li>

        <!-- Trial Balance -->
        <li class="relative">
          <a href="{{ route('accounting.trial-balance') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('accounting.trial-balance*') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-columns text-xl mr-4"></i>
            <span>Trial Balance</span>
          </a>
        </li>

        <!-- Account Categories -->
        <li class="relative">
          <a href="{{ route('account-categories.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('account-categories*') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-tags text-xl mr-4"></i>
            <span>Account Categories</span>
          </a>
        </li>

        <!-- Account Transfers -->
        <li class="relative">
          <a href="{{ route('account-transfers.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-arrows-alt text-xl mr-4"></i>
            <span>Account Transfers</span>
          </a>
        </li>

        <!-- Balance Sheet -->
        <li class="relative">
          <a href="{{ route('accounting.balance-sheet') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-balance-scale text-xl mr-4"></i>
            <span>Balance Sheet</span>
          </a>
        </li>

        @if(auth()->user()->role === 'Admin')
        <!-- Assets Management -->
        <li class="relative">
          <a href="{{ route('accounting.assets.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-building text-xl mr-4"></i>
            <span>Assets Management</span>
          </a>
        </li>
        @endif

        <!-- Inventory Valuation Method -->
        <li class="relative">
          <a href="{{ route('accounting.inventory-valuation.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('accounting.inventory-valuation*') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-calculator text-xl mr-4"></i>
            <span>Inventory Valuation</span>
          </a>
        </li>

        <!-- Income Statement -->
        <li class="relative">
          <a href="{{ route('accounting.income-statement') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-file-invoice-dollar text-xl mr-4"></i>
            <span>Income Statement</span>
          </a>
        </li>

        <!-- Cash Flow Statement -->
        <li class="relative">
          <a href="{{ route('accounting.cash-flow') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-water text-xl mr-4"></i>
            <span>Cash Flow Statement</span>
          </a>
        </li>

        <!-- Invoices -->
        <li class="relative">
          <a href="{{ route('accounting.invoices.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-file-invoice text-xl mr-4"></i>
            <span>Invoices</span>
          </a>
        </li>

        <!-- Financial Reports -->
        <li class="relative">
          <a href="{{ route('accounting.reports.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-chart-bar text-xl mr-4"></i>
            <span>Financial Reports</span>
          </a>
        </li>

        <!-- Analytics & Reports -->
        <li class="relative">
          <a href="{{ route('reports.analytics') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('reports.analytics*') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-chart-line text-xl mr-4"></i>
            <span>Analytics & Reports</span>
          </a>
        </li>

        <!-- Advanced Financial Reports -->
        <li class="relative">
          <a href="{{ route('financial-reports.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-chart-pie text-xl mr-4"></i>
            <span>Advanced Reports</span>
          </a>
        </li>

        <!-- Transactions -->
        <li class="relative">
          <a href="{{ route('accounting.transactions.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-exchange-alt text-xl mr-4"></i>
            <span>Transactions</span>
          </a>
        </li>

        <!-- Journal Entries -->
        <li class="relative">
          <a href="{{ route('accounting.journal-entries.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('accounting.journal-entries*') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-book text-xl mr-4"></i>
            <span>Journal Entries</span>
          </a>
        </li>

        <!-- ============================================ -->
        <!-- 💰 SUPPLIER PAYMENTS -->
        <!-- ============================================ -->
        @can('supplier.make_payment')
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">💰 Supplier Payments</li>

        <!-- Supplier List -->
        <li class="relative">
          <a href="{{ route('inventory.suppliers.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('inventory.suppliers.index') && !request()->routeIs('inventory.suppliers.payables') && !request()->routeIs('inventory.suppliers.payment-history') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-truck text-xl mr-4"></i>
            <span>Supplier List</span>
          </a>
        </li>

        <!-- Supplier Payables -->
        <li class="relative">
          <a href="{{ route('inventory.suppliers.payables') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('inventory.suppliers.payables') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-file-invoice-dollar text-xl mr-4"></i>
            <span>Supplier Payables</span>
          </a>
        </li>

        <!-- Pay Supplier -->
        <li class="relative">
          <a href="{{ route('inventory.suppliers.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-money-bill-wave text-xl mr-4"></i>
            <span>Pay Supplier</span>
          </a>
        </li>

        <!-- Payment History -->
        <li class="relative">
          <a href="{{ route('inventory.suppliers.payment-history') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('inventory.suppliers.payment-history') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-history text-xl mr-4"></i>
            <span>Payment History</span>
          </a>
        </li>

        <!-- Return Stock to Supplier (Admin/Accountant only) -->
        @if(in_array(auth()->user()->role, ['Admin', 'Accountant']))
        <li class="relative">
          <a href="{{ route('pharmacist.supplier-returns.create') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('pharmacist.supplier-returns.*') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-undo text-xl mr-4"></i>
            <span>Return Stock to Supplier</span>
            <span class="ml-auto text-xs bg-yellow-500 text-white px-2 py-0.5 rounded">Admin/Accountant</span>
          </a>
        </li>
        <li class="relative">
          <a href="{{ route('pharmacist.supplier-returns.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('pharmacist.supplier-returns.index') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-list text-xl mr-4"></i>
            <span>Return History</span>
          </a>
        </li>
        @endif
        @endcan
      @endif

      @if(in_array(auth()->user()->role, ['Admin', 'Receptionist']))
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Reception</li>
        
        <!-- Patients -->
        <li class="relative">
          <a href="{{ route('patients.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-user-injured text-xl mr-4"></i>
            <span>Patients</span>
          </a>
        </li>

        <!-- Appointments -->
        <li class="relative" data-menu-text="Appointments">
          <a href="{{ route('appointments.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-calendar-check text-xl mr-4"></i>
            <span>Appointments</span>
          </a>
        </li>

        <!-- Appointments For Transplant -->
        <li class="relative" data-menu-text="Appointments For Transplant">
          <a href="{{ route('transplant-appointments.index') }}"
             class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('transplant-appointments.*') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-user-md text-xl mr-4"></i>
            <span>Appointments For Transplant</span>
          </a>
        </li>

        <!-- Lab Test Payments -->
        <li class="relative">
          <a href="{{ route('lab-tests.payments') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-file-invoice-dollar text-xl mr-4"></i>
            <span>Lab Test Payments</span>
          </a>
        </li>

        <!-- Surgery Payments -->
        <li class="relative">
          <a href="{{ route('surgery-payments.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-money-bill-wave text-xl mr-4"></i>
            <span>Surgery Payments</span>
          </a>
        </li>

        <!-- Radiology Payments -->
        <li class="relative">
          <a href="{{ route('radiology.payments.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-x-ray text-xl mr-4"></i>
            <span>Radiology Payments</span>
          </a>
        </li>

        <!-- Transplant Services Payments -->
        <li class="relative">
          <a href="{{ route('transplant-service-records.index', ['payment_status' => 'Unpaid,Partial']) }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-procedures text-xl mr-4"></i>
            <span>Transplant Services Payments</span>
          </a>
        </li>

        <!-- Admission Payments -->
        <li class="relative">
          <a href="{{ route('admissions.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-hospital-user text-xl mr-4"></i>
            <span>Admission Payments</span>
          </a>
        </li>

        <!-- Emergency Billing -->
        <li class="relative">
          <a href="{{ route('emergency-billings.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-ambulance text-xl mr-4"></i>
            <span>Emergency Billing</span>
          </a>
        </li>

        <!-- Radiology Request History -->
        <li class="relative">
          <a href="{{ route('radiology.requests.history') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-history text-xl mr-4"></i>
            <span>Radiology Request History</span>
          </a>
        </li>
        
        <!-- Analytics & Reports (for Admin only) -->
        @if(auth()->user()->role === 'Admin')
        <li class="relative">
          <a href="{{ route('reports.analytics') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-chart-pie text-xl mr-4"></i>
            <span>Analytics & Reports</span>
          </a>
        </li>
        @endif
      @endif

      @if(auth()->user()->role === 'transplant_hear_doctor')
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Transplant Hair Doctor</li>
        
        <!-- Dashboard -->
        <li class="relative" data-menu-text="Dashboard">
          <a href="{{ route('transplant-doctor.dashboard') }}" class="relative flex items-center rounded-xl bg-gray-900 py-3 pl-4 text-sm text-white hover:bg-gray-700 transition">
            <i class="fas fa-tachometer-alt text-xl mr-4"></i>
            <span>Dashboard</span>
          </a>
        </li>
        
        <!-- My Appointments -->
        <li class="relative" data-menu-text="My Appointments">
          <a href="{{ route('transplant-doctor.appointments') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-calendar-check text-xl mr-4"></i>
            <span>My Appointments</span>
          </a>
        </li>

        <!-- My Patients -->
        <li class="relative" data-menu-text="My Patients">
          <a href="{{ route('transplant-doctor.patients') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-users text-xl mr-4"></i>
            <span>My Patients</span>
          </a>
        </li>

        <!-- Prescriptions -->
        <li class="relative" data-menu-text="Prescriptions">
          <a href="{{ route('transplant-doctor.prescriptions') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-prescription text-xl mr-4"></i>
            <span>Prescriptions</span>
          </a>
        </li>

        <!-- Lab Requests -->
        <li class="relative" data-menu-text="Lab Requests">
          <a href="{{ route('transplant-doctor.lab-requests') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-flask text-xl mr-4"></i>
            <span>Lab Requests</span>
          </a>
        </li>

        <!-- Radiology Requests -->
        <li class="relative" data-menu-text="Radiology Requests">
          <a href="{{ route('transplant-doctor.radiology-requests') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-x-ray text-xl mr-4"></i>
            <span>Radiology Requests</span>
          </a>
        </li>

        <!-- Transplant Services -->
        <li class="relative" data-menu-text="Transplant Services">
          <a href="{{ route('transplant-doctor.service-records') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-procedures text-xl mr-4"></i>
            <span>Transplant Services</span>
          </a>
        </li>
      @endif

      @if(auth()->user()->role === 'Doctor')
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Clinical</li>
        
        <!-- Dashboard -->
        <li class="relative" data-menu-text="Dashboard">
          <a href="{{ route('dashboard') }}" class="relative flex items-center rounded-xl bg-gray-900 py-3 pl-4 text-sm text-white hover:bg-gray-700 transition">
            <i class="fas fa-tachometer-alt text-xl mr-4"></i>
            <span>Dashboard</span>
          </a>
        </li>
        
        <!-- My Appointments -->
        <li class="relative">
          <a href="{{ route('doctor.appointments') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-calendar-check text-xl mr-4"></i>
            <span>My Appointments</span>
          </a>
        </li>

        <!-- Prescriptions -->
        <li class="relative">
          <a href="{{ route('prescriptions.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-prescription text-xl mr-4"></i>
            <span>Prescriptions</span>
          </a>
        </li>

        <!-- Type of Medicines -->
        <li class="relative">
          <a href="{{ route('type-of-medicines.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-pills text-xl mr-4"></i>
            <span>Type of Medicines</span>
          </a>
        </li>

        <!-- My Lab Requests -->
        <li class="relative">
          <a href="{{ route('lab-requests.my-requests') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-flask text-xl mr-4"></i>
            <span>My Lab Requests</span>
            @php
              $pendingLabRequests = \App\Models\LabRequest::where('doctor_id', auth()->user()->doctor->id ?? 0)
                  ->where('payment_status', 'Completed')
                  ->whereHas('labResults')
                  ->count();
            @endphp
            @if($pendingLabRequests > 0)
              <span class="ml-auto bg-green-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center">
                {{ $pendingLabRequests }}
              </span>
            @endif
          </a>
        </li>

        <!-- Surgery -->
        <li class="relative">
          <a href="{{ route('surgeries.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-procedures text-xl mr-4"></i>
            <span>Surgery</span>
          </a>
        </li>

        <!-- Radiology Requests -->
        <li class="relative">
          <a href="{{ route('doctor.radiology-requests') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-x-ray text-xl mr-4"></i>
            <span>Radiology Requests</span>
          </a>
        </li>

        <!-- Lab Results & Actions Section -->
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Lab Results & Actions</li>
        
        <!-- All Returned Lab Results -->
        <li class="relative">
          <a href="{{ route('doctor.returned-labs') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-microscope text-xl mr-4"></i>
            <span>All Returned Lab Results</span>
            @php
              // Count only unserved lab results (no actions taken yet)
              $unservedCount = \App\Models\LabRequest::where('doctor_id', auth()->user()->doctor->id ?? 0)
                  ->where('lab_status', 'processed')
                  ->whereDoesntHave('prescriptions')
                  ->whereDoesntHave('surgeries')
                  ->whereDoesntHave('admissions')
                  ->whereDoesntHave('additionalLabRequests')
                  ->when(\Illuminate\Support\Facades\Schema::hasColumn('radiology_requests', 'returned_lab_result_id'), function ($query) {
                      return $query->whereDoesntHave('additionalRadiologyRequests');
                  })
                  ->count();
            @endphp
            @if($unservedCount > 0)
              <span class="ml-auto bg-yellow-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center">
                {{ $unservedCount }}
              </span>
            @endif
          </a>
        </li>

        <!-- Radiology Requests After Lab Result -->
        <li class="relative">
          <a href="{{ route('doctor.radiology-requests-after-lab-result') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-x-ray text-xl mr-4"></i>
            <span>radiologyrequestafterreturnlabresult</span>
            @php
              // Count radiology requests created after lab results
              $radiologyRequestsAfterLabCount = \App\Models\RadiologyRequest::where('doctor_id', auth()->user()->doctor->id ?? 0)
                  ->whereNotNull('returned_lab_result_id')
                  ->whereHas('returnedLabResult', function ($q) {
                      $q->where('lab_status', 'processed');
                  })
                  ->count();
            @endphp
            @if($radiologyRequestsAfterLabCount > 0)
              <span class="ml-auto bg-blue-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center">
                {{ $radiologyRequestsAfterLabCount }}
              </span>
            @endif
          </a>
        </li>

        <!-- Prescribed Medicines -->
        <li class="relative">
          <a href="{{ route('doctor.prescribed-medicines') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-prescription-bottle text-xl mr-4"></i>
            <span>Prescribed Medicines</span>
          </a>
        </li>

        <!-- Surgeries Ordered -->
        <li class="relative">
          <a href="{{ route('doctor.surgeries-ordered') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-procedures text-xl mr-4"></i>
            <span>Surgeries Ordered</span>
          </a>
        </li>

        <!-- Additional Lab Requests -->
        <li class="relative">
          <a href="{{ route('doctor.additional-labs') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-flask text-xl mr-4"></i>
            <span>Additional Lab Requests</span>
          </a>
        </li>

        <!-- Admissions Created -->
        <li class="relative">
          <a href="{{ route('doctor.admissions-created') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-hospital-user text-xl mr-4"></i>
            <span>Admissions Created</span>
          </a>
        </li>

        <!-- Radiology Results & Actions Section -->
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Radiology Results & Actions</li>
        
        <!-- Returned Radiology Results -->
        <li class="relative">
          <a href="{{ route('doctor.returned-radiology-results') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-x-ray text-xl mr-4"></i>
            <span>Returned Radiology Results</span>
            @php
              // Count only unserved returned radiology results (Final and Preliminary) for this doctor
              $returnedRadiologyCount = \App\Models\RadiologyResult::whereHas('request', function($q) {
                  $q->where('doctor_id', auth()->user()->doctor->id ?? 0);
              })
              ->whereIn('report_status', ['Final', 'Preliminary'])
              ->whereDoesntHave('prescriptions')
              ->whereDoesntHave('surgeries')
              ->whereDoesntHave('admissions')
              ->whereDoesntHave('additionalLabRequests')
              ->whereDoesntHave('additionalRadiologyRequests')
              ->count();
            @endphp
            @if($returnedRadiologyCount > 0)
              <span class="ml-auto bg-blue-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center" title="Total returned radiology results">
                {{ $returnedRadiologyCount }}
              </span>
            @endif
          </a>
          <!-- Sub-menu items for actions after returned radiology -->
          <ul class="ml-8 mt-2 space-y-1">
            <!-- Additional Lab Request (after returned radiology) -->
            <li>
              <a href="{{ route('doctor.additional-labs-after-radiology') }}" class="flex items-center py-2 pl-4 text-xs text-gray-400 hover:text-white transition">
                <span class="w-2 h-2 bg-green-500 rounded-full mr-2"></span>
                Additional Lab Request
              </a>
            </li>
            <!-- Surgery (after returned radiology) -->
            <li>
              <a href="{{ route('doctor.surgeries-after-radiology') }}" class="flex items-center py-2 pl-4 text-xs text-gray-400 hover:text-white transition">
                <span class="w-2 h-2 bg-red-500 rounded-full mr-2"></span>
                Surgery
              </a>
            </li>
            <!-- Admission (after returned radiology) -->
            <li>
              <a href="{{ route('doctor.admissions-after-radiology') }}" class="flex items-center py-2 pl-4 text-xs text-gray-400 hover:text-white transition">
                <span class="w-2 h-2 bg-orange-500 rounded-full mr-2"></span>
                Admission
              </a>
            </li>
            <!-- Prescription (after returned radiology) -->
            <li>
              <a href="{{ route('doctor.prescriptions-after-radiology') }}" class="flex items-center py-2 pl-4 text-xs text-gray-400 hover:text-white transition">
                <span class="w-2 h-2 bg-purple-500 rounded-full mr-2"></span>
                Prescription
              </a>
            </li>
            <!-- New Radiology Request (after returned radiology) -->
            <li>
              <a href="{{ route('doctor.new-radiology-after-radiology') }}" class="flex items-center py-2 pl-4 text-xs text-gray-400 hover:text-white transition">
                <span class="w-2 h-2 bg-teal-500 rounded-full mr-2"></span>
                New Radiology Request
              </a>
            </li>
          </ul>
        </li>
      @endif

      @if(auth()->user()->role === 'Admin')
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Laboratory</li>
        
        <!-- Lab Tests -->
        <li class="relative">
          <a href="{{ route('lab-tests.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-flask text-xl mr-4"></i>
            <span>Lab Tests</span>
          </a>
        </li>

        <!-- Radiology Requests -->
        <li class="relative">
          <a href="{{ route('radiology.requests.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-file-medical text-xl mr-4"></i>
            <span>Radiology Requests</span>
          </a>
        </li>

        <!-- Lab Requests -->
        <li class="relative">
          <a href="{{ route('lab-requests.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-clipboard-list text-xl mr-4"></i>
            <span>Lab Requests</span>
          </a>
        </li>

        <!-- Lab Test Data Entry -->
        <li class="relative">
          <a href="{{ route('lab-tests-management.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-database text-xl mr-4"></i>
            <span>Lab Test Data Entry</span>
          </a>
        </li>
      @endif

      @if(in_array(auth()->user()->role, ['Admin', 'HR_Manager', 'Accountant']))
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Radiology</li>

        <li class="relative">
          <a href="{{ route('radiology.radiology-departments.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('radiology.radiology-departments.*') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-hospital text-xl mr-4"></i>
            <span>Radiology Departments</span>
          </a>
        </li>

        <li class="relative">
          <a href="{{ route('radiology.tests.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('radiology.tests.*') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-x-ray text-xl mr-4"></i>
            <span>Radiology Tests</span>
          </a>
        </li>
      @endif

      @if(in_array(auth()->user()->role, ['Admin', 'Pharmacist', 'Accountant']))
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">💊 Pharmacy</li>
        
        <!-- Pharmacist Dashboard -->
        <li class="relative">
          <a href="{{ route('pharmacist.dashboard') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-tachometer-alt text-xl mr-4"></i>
            <span>Pharmacy Dashboard</span>
          </a>
        </li>

        <!-- Customers -->
        <li class="relative">
          <a href="{{ route('pharmacist.customers.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-users text-xl mr-4"></i>
            <span>Customers</span>
          </a>
        </li>

        <!-- Prescriptions (with notification badge) -->
        <li class="relative">
          <a href="{{ route('pharmacist.prescriptions') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-prescription-bottle-alt text-xl mr-4"></i>
            <span>Prescriptions</span>
            @if(($sidebarPendingPrescriptions ?? 0) > 0)
              <span class="ml-auto bg-yellow-500 text-white text-xs font-bold rounded-full px-2 py-1">{{ $sidebarPendingPrescriptions }}</span>
            @endif
          </a>
        </li>

        <!-- Sales Invoices -->
        <li class="relative">
          <a href="{{ route('pharmacist.invoice-sale') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-file-invoice-dollar text-xl mr-4"></i>
            <span>Sales Invoices</span>
          </a>
        </li>

        <!-- Walk-in Sales (Cash) -->
        <li class="relative">
          <a href="{{ route('pharmacist.walk-in-sale') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-shopping-cart text-xl mr-4"></i>
            <span>Walk-in Sales (Cash)</span>
          </a>
        </li>

        <!-- Returns & Refunds -->
        <li class="relative">
          <a href="{{ route('pharmacist.returns') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-undo text-xl mr-4"></i>
            <span>Returns & Refunds</span>
          </a>
        </li>

        <!-- Transactions -->
        <li class="relative">
          <a href="{{ route('pharmacist.transactions') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-exchange-alt text-xl mr-4"></i>
            <span>Transactions</span>
          </a>
        </li>

        <!-- Analytics -->
        <li class="relative">
          <a href="{{ route('pharmacist.analytics') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-chart-line text-xl mr-4"></i>
            <span>Analytics</span>
          </a>
        </li>

        <!-- Invoices -->
        <li class="relative">
          <a href="{{ route('pharmacist.invoices') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-file-invoice text-xl mr-4"></i>
            <span>Invoices</span>
          </a>
        </li>

        <!-- Sales Reports -->
        <li class="relative">
          <a href="{{ route('pharmacist.sales-report') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-file-invoice-dollar text-xl mr-4"></i>
            <span>Sales Reports</span>
          </a>
        </li>

        <!-- Profit Report -->
        <li class="relative">
          <a href="{{ route('pharmacist.profit-report') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-chart-line text-xl mr-4"></i>
            <span>Profit Report</span>
          </a>
        </li>

        <!-- ============================================ -->
        <!-- 📦 INVENTORY MANAGEMENT SECTION -->
        <!-- ============================================ -->
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">📦 Inventory Management</li>

        <!-- STEP 1: View Inventory Stock -->
        <li class="relative">
          <a href="{{ route('pharmacist.inventory') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-boxes text-xl mr-4"></i>
            <span>📋 Step 1: View Inventory Stock</span>
          </a>
        </li>

        <!-- STEP 2: Medicine Purchases -->
        <li class="relative">
          <a href="{{ route('pharmacist.purchases') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('pharmacist.purchases*') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-shopping-cart text-xl mr-4"></i>
            <span>🛒 Step 2: Medicine Purchases</span>
          </a>
          <!-- Sub-menu -->
          <ul class="ml-8 mt-2 space-y-1">
            <li>
              <a href="{{ route('pharmacist.purchases') }}" class="flex items-center py-2 pl-4 text-xs text-gray-400 hover:text-white transition">
                <span class="w-2 h-2 bg-indigo-500 rounded-full mr-2"></span>
                All Purchases
              </a>
            </li>
            <li>
              <a href="{{ route('pharmacist.purchases.create') }}" class="flex items-center py-2 pl-4 text-xs text-gray-400 hover:text-white transition">
                <span class="w-2 h-2 bg-green-500 rounded-full mr-2"></span>
                ➕ New Purchase
              </a>
            </li>
            <li>
              <a href="{{ route('medicine-categories.index') }}" class="flex items-center py-2 pl-4 text-xs text-gray-400 hover:text-white transition {{ request()->routeIs('medicine-categories.*') ? 'text-white' : '' }}">
                <span class="w-2 h-2 bg-yellow-500 rounded-full mr-2"></span>
                🗂️ Add Category
              </a>
            </li>
          </ul>
        </li>

        <!-- STEP 3: Quick Restock -->
        <li class="relative">
          <a href="{{ route('pharmacist.restock') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-plus-circle text-xl mr-4"></i>
            <span>⚡ Step 3: Quick Restock</span>
            <span class="ml-2 text-xs bg-green-500 text-white px-2 py-0.5 rounded">Existing</span>
          </a>
        </li>

        <!-- Inventory Adjustment (Admin/Accountant/Pharmacist) -->
        @if(in_array(auth()->user()->role, ['Admin', 'Accountant', 'Pharmacist']))
        <li class="relative">
          <a href="{{ route('pharmacist.inventory.adjustment') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('pharmacist.inventory.adjustment*') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-balance-scale text-xl mr-4"></i>
            <span>🧮 Inventory Adjustment</span>
          </a>
        </li>
        @endif

        <!-- STEP 4: Restore Inventory -->
        <li class="relative">
          <a href="{{ route('pharmacist.restore-inventory') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-undo text-xl mr-4"></i>
            <span>🔄 Step 4: Restore Inventory</span>
          </a>
        </li>

        <!-- Inventory Valuation Method (Admin/Accountant/Pharmacist) -->
        @if(in_array(auth()->user()->role, ['Admin', 'Accountant', 'Pharmacist']))
        <li class="relative">
          <a href="{{ route('accounting.inventory-valuation.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('accounting.inventory-valuation*') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-calculator text-xl mr-4"></i>
            <span>📊 Inventory Valuation</span>
            @if(in_array(auth()->user()->role, ['Admin', 'Accountant']))
            <span class="ml-auto text-xs bg-blue-500 text-white px-2 py-0.5 rounded">Admin/Accountant</span>
            @endif
          </a>
        </li>
        @endif

        <!-- STEP 5: Suppliers Management -->
        <li class="relative">
          <a href="{{ route('pharmacist.suppliers') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-truck text-xl mr-4"></i>
            <span>🚚 Step 5: Suppliers</span>
          </a>
        </li>

        <!-- ============================================ -->
        <!-- 💰 SUPPLIER PAYMENTS (Admin/Accountant ONLY) -->
        <!-- ============================================ -->
        @can('supplier.make_payment')
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">💰 Supplier Payments</li>

        <!-- Supplier List -->
        <li class="relative">
          <a href="{{ route('inventory.suppliers.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('inventory.suppliers.index') && !request()->routeIs('inventory.suppliers.payables') && !request()->routeIs('inventory.suppliers.payment-history') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-truck text-xl mr-4"></i>
            <span>Supplier List</span>
            <span class="ml-auto text-xs bg-yellow-500 text-white px-2 py-0.5 rounded">Admin/Accountant</span>
          </a>
        </li>

        <!-- Supplier Payables -->
        <li class="relative">
          <a href="{{ route('inventory.suppliers.payables') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('inventory.suppliers.payables') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-file-invoice-dollar text-xl mr-4"></i>
            <span>Supplier Payables</span>
            <span class="ml-auto text-xs bg-yellow-500 text-white px-2 py-0.5 rounded">Admin/Accountant</span>
          </a>
        </li>

        <!-- Pay Supplier -->
        <li class="relative">
          <a href="{{ route('inventory.suppliers.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-money-bill-wave text-xl mr-4"></i>
            <span>Pay Supplier</span>
            <span class="ml-auto text-xs bg-yellow-500 text-white px-2 py-0.5 rounded">Admin/Accountant</span>
          </a>
        </li>

        <!-- Payment History -->
        <li class="relative">
          <a href="{{ route('inventory.suppliers.payment-history') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('inventory.suppliers.payment-history') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-history text-xl mr-4"></i>
            <span>Payment History</span>
            <span class="ml-auto text-xs bg-yellow-500 text-white px-2 py-0.5 rounded">Admin/Accountant</span>
          </a>
        </li>
        @endcan

        <!-- ============================================ -->
        <!-- 📈 REPORTS & ANALYTICS -->
        <!-- ============================================ -->
        @can('inventory.view_reports')
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">📈 Reports & Analytics</li>

        <!-- Full Inventory Management (Admin/Accountant) -->
        <li class="relative">
          <a href="{{ route('inventory.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-chart-bar text-xl mr-4"></i>
            <span>📊 Full Inventory Dashboard</span>
            <span class="ml-auto text-xs bg-blue-500 text-white px-2 py-0.5 rounded">Admin/Accountant</span>
          </a>
        </li>

        <!-- Inventory Reports -->
        <li class="relative">
          <a href="{{ route('inventory.reports') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-file-chart-line text-xl mr-4"></i>
            <span>📈 Inventory Reports</span>
          </a>
        </li>

        <!-- Inventory Sales -->
        <li class="relative">
          <a href="{{ route('inventory.sales.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-shopping-bag text-xl mr-4"></i>
            <span>🛍️ Inventory Sales</span>
          </a>
        </li>

        <!-- Inventory Returns -->
        <li class="relative">
          <a href="{{ route('inventory.returns.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-undo-alt text-xl mr-4"></i>
            <span>↩️ Inventory Returns</span>
          </a>
        </li>

        <!-- Audit Logs -->
        <li class="relative">
          <a href="{{ route('inventory.audit-logs') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-clipboard-list text-xl mr-4"></i>
            <span>📋 Audit Logs</span>
          </a>
        </li>
        @endcan

        <!-- ============================================ -->
        <!-- ⚙️ MASTER DATA -->
        <!-- ============================================ -->
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">⚙️ Master Data</li>
        
        <!-- Type of Medicines -->
        <li class="relative">
          <a href="{{ route('type-of-medicines.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-pills text-xl mr-4"></i>
            <span>💊 Type of Medicines</span>
          </a>
        </li>

        <!-- Medicine Categories -->
        <li class="relative">
          <a href="{{ route('medicine-categories.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('medicine-categories.*') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-tags text-xl mr-4"></i>
            <span>🗂️ Add Category</span>
          </a>
        </li>
      @endif

      @if(in_array(auth()->user()->role, ['Admin', 'HR_Manager']))
        <!-- ============================================ -->
        <!-- 🛠 Equipment Management -->
        <!-- ============================================ -->
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">🛠 Equipment Management</li>

        <!-- Equipment List -->
        <li class="relative">
          <a href="{{ route('equipment.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('equipment.index') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-tools text-xl mr-4"></i>
            <span>Equipment List</span>
          </a>
        </li>

        <!-- Add Equipment -->
        <li class="relative">
          <a href="{{ route('equipment.create') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('equipment.create') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-plus-circle text-xl mr-4"></i>
            <span>Add Equipment</span>
          </a>
        </li>
      @endif

      @php
        $userRole = auth()->user()->role;
      @endphp

      @if($userRole === 'Radiologist')
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">☢️ Radiology</li>
        
        <!-- Radiology Requests Queue -->
        <li class="relative">
          <a href="{{ route('radiology.requests.queue') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-clipboard-list text-xl mr-4"></i>
            <span>Radiology Requests Queue</span>
            @if(($sidebarPendingRadiologyCount ?? 0) > 0)
              <span class="ml-auto bg-yellow-500 text-white text-xs font-bold rounded-full px-2 py-1">{{ $sidebarPendingRadiologyCount }}</span>
            @endif
          </a>
        </li>

        <!-- Radiology Results History -->
        <li class="relative">
          <a href="{{ route('radiology.results.history') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-file-medical-alt text-xl mr-4"></i>
            <span>Results History</span>
          </a>
        </li>
      @endif

      @if(in_array($userRole, ['Admin', 'Lab Technician', 'Lab_Technician']))
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">🔬 Laboratory</li>
        
        <!-- Lab Test Data Entry (Master Data) -->
        <li class="relative">
          <a href="{{ route('lab-tests-management.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-database text-xl mr-4"></i>
            <span>Lab Test Data Entry</span>
          </a>
        </li>
        
        <!-- Lab Requests (Processing Queue) -->
        <li class="relative">
          <a href="{{ route('lab-requests.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-clipboard-list text-xl mr-4"></i>
            <span>Lab Requests Queue</span>
          </a>
        </li>

        <!-- Lab Results History -->
        <li class="relative">
          <a href="{{ route('lab-results.history') }}"
             class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-vials text-xl mr-4"></i>
            <span>Lab Result History</span>
          </a>
        </li>
        
        <!-- Old Lab Tests (if still needed) -->
        <li class="relative">
          <a href="{{ route('lab-tests.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-flask-vial text-xl mr-4"></i>
            <span>Old Lab System</span>
          </a>
        </li>
      @endif

      @if(in_array(auth()->user()->role, ['Admin', 'Nurse', 'Doctor', 'HR_Manager', 'Accountant']))
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Ward Management</li>

        <!-- Wards (Admin, Nurse, Doctor, HR_Manager, Accountant) -->
        <li class="relative" data-menu-text="Wards">
          <a href="{{ route('wards.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('wards.*') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-bed text-xl mr-4"></i>
            <span>Wards</span>
          </a>
        </li>

        <!-- Admissions (clinical roles only) -->
        @if(in_array(auth()->user()->role, ['Admin', 'Nurse', 'Doctor']))
        <li class="relative" data-menu-text="Admissions">
          <a href="{{ route('admissions.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition {{ request()->routeIs('admissions.*') ? 'bg-gray-700' : '' }}">
            <i class="fas fa-hospital text-xl mr-4"></i>
            <span>Admissions</span>
          </a>
        </li>
        @endif
      @endif

      @if(in_array(auth()->user()->role, ['Admin', 'Accountant']))
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Financial</li>
        
        <!-- Expenses -->
        <li class="relative">
          <a href="{{ route('finance.expenses') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-receipt text-xl mr-4"></i>
            <span>Expenses</span>
          </a>
        </li>

        <!-- Reports & Analytics -->
        <li class="relative">
          <a href="{{ route('reports.analytics') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-chart-bar text-xl mr-4"></i>
            <span>Analytics & Reports</span>
          </a>
        </li>
      @endif

      @if(in_array(auth()->user()->role, ['Admin', 'Accountant']))
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Patient Debts</li>
        
        <!-- Patient Debts -->
        <li class="relative">
          <a href="{{ route('patient-debts.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-file-invoice-dollar text-xl mr-4"></i>
            <span>Patient Debts</span>
          </a>
        </li>

        <!-- Unpaid Invoices -->
        <li class="relative">
          <a href="{{ route('patient-debts.unpaid') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-exclamation-circle text-xl mr-4"></i>
            <span>Unpaid Invoices</span>
          </a>
        </li>

        <!-- Partial Payments -->
        <li class="relative">
          <a href="{{ route('patient-debts.partial') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-money-bill-wave text-xl mr-4"></i>
            <span>Partial Payments</span>
          </a>
        </li>

        <!-- Bulk Invoice Printing -->
        <li class="relative">
          <a href="{{ route('patient-debts.bulk-print') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-print text-xl mr-4"></i>
            <span>Bulk Invoice Printing</span>
          </a>
        </li>
      @endif

      @if(in_array(auth()->user()->role, ['Admin', 'Accountant']))
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Hospital Payables</li>
        
        <!-- Hospital Payables -->
        <li class="relative">
          <a href="{{ route('payable-invoices.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-building text-xl mr-4"></i>
            <span>Hospital Payables</span>
          </a>
        </li>

        <!-- Payable Invoices -->
        <li class="relative">
          <a href="{{ route('payable-invoices.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-file-invoice text-xl mr-4"></i>
            <span>Payable Invoices</span>
          </a>
        </li>

        <!-- Create Payable Invoice -->
        <li class="relative">
          <a href="{{ route('payable-invoices.create') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-plus-circle text-xl mr-4"></i>
            <span>Create Payable Invoice</span>
          </a>
        </li>

        <!-- Record Payment -->
        <li class="relative">
          <a href="{{ route('payable-invoices.index') }}?action=record_payment" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-money-check-alt text-xl mr-4"></i>
            <span>Record Payment</span>
          </a>
        </li>

        <!-- Payable Reports -->
        <li class="relative">
          <a href="{{ route('payable-invoices.reports') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-chart-bar text-xl mr-4"></i>
            <span>Payable Reports</span>
          </a>
        </li>
      @endif

      @if(auth()->user()->role === 'Admin')
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">System</li>
        
        <!-- Advanced Analytics for Admin -->
        <li class="relative">
          <a href="{{ route('reports.analytics') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-chart-line text-xl mr-4"></i>
            <span>Advanced Analytics</span>
          </a>
        </li>
      @endif
    </ul>
  </nav>
</aside>
@endif

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('sidebar-search');
    if (!searchInput) return;
    
    const menuItems = document.querySelectorAll('aside nav li');
    
    searchInput.addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase().trim();
        
        menuItems.forEach(function(item) {
            // Get the text content from the link inside the li
            const link = item.querySelector('a');
            if (!link) return;
            
            const text = link.textContent.toLowerCase().trim();
            const span = link.querySelector('span');
            const menuText = span ? span.textContent.toLowerCase().trim() : text;
            
            // Check if this is a separator (has class with 'uppercase' or contains 'Panel', 'Financial', etc.)
            const isSeparator = item.classList.contains('px-4') && item.classList.contains('py-3');
            
            if (isSeparator) {
                // For separators, show them if any following items match
                let hasMatchingSibling = false;
                let nextSibling = item.nextElementSibling;
                let count = 0;
                
                while (nextSibling && count < 50) {
                    if (nextSibling.classList.contains('px-4') && nextSibling.classList.contains('py-3')) {
                        break; // Hit next separator
                    }
                    const nextLink = nextSibling.querySelector('a');
                    if (nextLink) {
                        const nextText = nextLink.textContent.toLowerCase().trim();
                        if (nextText.includes(searchTerm) || searchTerm === '') {
                            hasMatchingSibling = true;
                            break;
                        }
                    }
                    nextSibling = nextSibling.nextElementSibling;
                    count++;
                }
                
                item.style.display = (hasMatchingSibling || searchTerm === '') ? '' : 'none';
            } else {
                // For menu items, check if text matches
                if (menuText.includes(searchTerm) || searchTerm === '') {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }
            }
        });
    });
});
</script>