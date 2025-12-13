<aside class="fixed inset-y-0 left-0 z-40 w-64 transform -translate-x-full bg-gray-800 text-white transition-transform duration-300 lg:relative lg:translate-x-0 mt-10">
  <div class="flex items-center justify-center h-16 border-b border-gray-700">
    <span class="text-2xl font-bold">🏥 HMS</span>
  </div>
  
  <nav class="flex-1 overflow-y-auto max-h-screen">
    <ul class="mt-6">
      <!-- Dashboard -->
      <li class="relative">
        <a href="{{ route('dashboard') }}" class="relative flex items-center rounded-xl bg-gray-900 py-3 pl-4 text-sm text-white hover:bg-gray-700 transition">
          <i class="fas fa-tachometer-alt text-xl mr-4"></i>
          <span>Dashboard</span>
        </a>
      </li>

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

      @if(in_array(auth()->user()->role, ['Admin', 'HR_Manager']))
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">HR Management</li>
        
        <!-- HR Dashboard -->
        <li class="relative">
          <a href="{{ route('hr.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-users text-xl mr-4"></i>
            <span>HR Dashboard</span>
          </a>
        </li>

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

        <!-- Reset / Delete All Transactions (Testing) -->
        <li class="relative">
          <a href="{{ route('financial-reset.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-red-300 hover:bg-red-900 transition">
            <i class="fas fa-trash-alt text-xl mr-4"></i>
            <span>Reset / Delete All Transactions (Testing)</span>
          </a>
        </li>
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
        <li class="relative">
          <a href="{{ route('appointments.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-calendar-check text-xl mr-4"></i>
            <span>Appointments</span>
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

        <!-- Admission Payments -->
        <li class="relative">
          <a href="{{ route('admissions.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-hospital-user text-xl mr-4"></i>
            <span>Admission Payments</span>
          </a>
        </li>

        <!-- Radiology Request History -->
        <li class="relative">
          <a href="{{ route('radiology.requests.history') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-history text-xl mr-4"></i>
            <span>Radiology Request History</span>
          </a>
        </li>
        
        <!-- Analytics & Reports (for Admin & Receptionist) -->
        <li class="relative">
          <a href="{{ route('reports.analytics') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-chart-pie text-xl mr-4"></i>
            <span>Analytics & Reports</span>
          </a>
        </li>
      @endif

      @if(auth()->user()->role === 'Doctor')
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Clinical</li>
        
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
                  ->count();
            @endphp
            @if($unservedCount > 0)
              <span class="ml-auto bg-yellow-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center">
                {{ $unservedCount }}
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
              $unservedRadiologyCount = \App\Models\RadiologyResult::whereHas('request', function($q) {
                  $q->where('doctor_id', auth()->user()->doctor->id ?? 0);
              })
              ->where('report_status', 'Final')
              ->whereDoesntHave('prescriptions')
              ->whereDoesntHave('surgeries')
              ->whereDoesntHave('admissions')
              ->whereDoesntHave('additionalLabRequests')
              ->whereDoesntHave('additionalRadiologyRequests')
              ->count();
            @endphp
            @if($unservedRadiologyCount > 0)
              <span class="ml-auto bg-yellow-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center">
                {{ $unservedRadiologyCount }}
              </span>
            @endif
          </a>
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

        <!-- Radiology Section -->
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Radiology</li>
        
        <!-- Radiology Departments Management -->
        <li class="relative">
          <a href="{{ route('radiology.radiology-departments.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-hospital text-xl mr-4"></i>
            <span>Radiology Departments</span>
          </a>
        </li>

        <!-- Radiology Tests Management -->
        <li class="relative">
          <a href="{{ route('radiology.tests.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-x-ray text-xl mr-4"></i>
            <span>Radiology Tests</span>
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

      @if(in_array(auth()->user()->role, ['Admin', 'Pharmacist']))
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">💊 Pharmacy</li>
        
        <!-- Pharmacist Dashboard -->
        <li class="relative">
          <a href="{{ route('pharmacist.dashboard') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-tachometer-alt text-xl mr-4"></i>
            <span>Pharmacy Dashboard</span>
          </a>
        </li>

        <!-- Prescriptions (with notification badge) -->
        <li class="relative">
          <a href="{{ route('pharmacist.prescriptions') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-prescription-bottle-alt text-xl mr-4"></i>
            <span>Prescriptions</span>
            @php
              $pendingCount = \App\Models\Prescription::where('status', 'Pending')->count();
            @endphp
            @if($pendingCount > 0)
              <span class="ml-auto bg-yellow-500 text-white text-xs font-bold rounded-full px-2 py-1">{{ $pendingCount }}</span>
            @endif
          </a>
        </li>

        <!-- Invoice Sales (Hospital/Credit) -->
        <li class="relative">
          <a href="{{ route('pharmacist.invoice-sale') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-file-invoice-dollar text-xl mr-4"></i>
            <span>Invoice Sales</span>
          </a>
        </li>

        <!-- Walk-in Sales (Cash) -->
        <li class="relative">
          <a href="{{ route('pharmacist.walk-in-sale') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-shopping-cart text-xl mr-4"></i>
            <span>Walk-in Sales (Cash)</span>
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

        <!-- Sales Report -->
        <li class="relative">
          <a href="{{ route('pharmacist.sales-report') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-file-invoice-dollar text-xl mr-4"></i>
            <span>Sales Report</span>
          </a>
        </li>

        <!-- Inventory Management Section -->
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">📦 Inventory Management</li>

        <!-- Medicine Stock -->
        <li class="relative">
          <a href="{{ route('pharmacist.inventory') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-boxes text-xl mr-4"></i>
            <span>Medicine Stock</span>
          </a>
        </li>

        <!-- Medicine Purchases (New Orders) -->
        <li class="relative">
          <a href="{{ route('pharmacist.purchases') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-shopping-cart text-xl mr-4"></i>
            <span>Medicine Purchases</span>
            <span class="ml-2 text-xs bg-indigo-500 text-white px-2 py-0.5 rounded">New Orders</span>
          </a>
        </li>

        <!-- Quick Restock -->
        <li class="relative">
          <a href="{{ route('pharmacist.restock') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-plus-circle text-xl mr-4"></i>
            <span>Quick Restock</span>
            <span class="ml-2 text-xs bg-green-500 text-white px-2 py-0.5 rounded">Existing</span>
          </a>
        </li>

        <!-- Suppliers -->
        <li class="relative">
          <a href="{{ route('pharmacist.suppliers') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-truck text-xl mr-4"></i>
            <span>Suppliers</span>
          </a>
        </li>

        <!-- Purchase Reports -->
        <li class="relative">
          <a href="{{ route('pharmacist.purchases') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-file-pdf text-xl mr-4"></i>
            <span>Purchase Reports</span>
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
            @php
              $pendingCount = \App\Models\RadiologyRequest::whereIn('payment_status', ['Paid', 'Partial'])
                ->whereDoesntHave('result')
                ->count();
            @endphp
            @if($pendingCount > 0)
              <span class="ml-auto bg-yellow-500 text-white text-xs font-bold rounded-full px-2 py-1">{{ $pendingCount }}</span>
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

      @if(in_array(auth()->user()->role, ['Admin', 'Nurse', 'Doctor']))
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Ward Management</li>
        
        <!-- Wards -->
        <li class="relative">
          <a href="{{ route('wards.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-bed text-xl mr-4"></i>
            <span>Wards</span>
          </a>
        </li>

        <!-- Admissions -->
        <li class="relative">
          <a href="{{ route('admissions.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-hospital text-xl mr-4"></i>
            <span>Admissions</span>
          </a>
        </li>
      @endif

      @if(in_array(auth()->user()->role, ['Admin', 'Accountant']))
        <li class="px-4 py-3 text-xs font-semibold text-gray-400 uppercase mt-6">Financial</li>
        
        <!-- Billing -->
        <li class="relative">
          <a href="{{ route('billing.index') }}" class="relative flex items-center rounded-xl py-3 pl-4 text-sm text-gray-300 hover:bg-gray-700 transition">
            <i class="fas fa-dollar-sign text-xl mr-4"></i>
            <span>Invoices</span>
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
