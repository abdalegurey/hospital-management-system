<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Prescription;
use App\Models\Surgery;
use App\Models\LabTest;
use App\Models\Admission;
use Illuminate\Support\Str;

class InvoiceService
{
    /**
     * Generate invoice for prescription
     */
    public function generatePrescriptionInvoice(Prescription $prescription)
    {
        // Calculate total from medicines
        $total = 0;
        foreach ($prescription->medicines as $medicine) {
            $total += ($medicine->unit_price * $medicine->pivot->quantity);
        }

        $invoice = Invoice::create([
            'patient_id' => $prescription->patient_id,
            'appointment_id' => $prescription->appointment_id,
            'invoice_number' => $this->generateInvoiceNumber(),
            'total_amount' => $total,
            'discount' => 0,
            'tax' => $total * 0.05, // 5% tax
            'final_amount' => $total + ($total * 0.05),
            'status' => 'Pending',
            'due_date' => now()->addDays(7),
            'notes' => 'Pharmacy - Prescription #' . $prescription->id,
        ]);

        // Create invoice items
        foreach ($prescription->medicines as $medicine) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'item_type' => 'Medicine',
                'item_name' => $medicine->name,
                'quantity' => $medicine->pivot->quantity,
                'unit_price' => $medicine->unit_price,
                'total_price' => $medicine->unit_price * $medicine->pivot->quantity,
            ]);
        }

        return $invoice;
    }

    /**
     * Generate invoice for surgery
     */
    public function generateSurgeryInvoice(Surgery $surgery)
    {
        $surgeryFee = 50000; // Example: 50,000 units
        
        $invoice = Invoice::create([
            'patient_id' => $surgery->patient_id,
            'appointment_id' => $surgery->appointment_id,
            'invoice_number' => $this->generateInvoiceNumber(),
            'total_amount' => $surgeryFee,
            'discount' => 0,
            'tax' => $surgeryFee * 0.05,
            'final_amount' => $surgeryFee + ($surgeryFee * 0.05),
            'status' => 'Pending',
            'due_date' => now()->addDays(7),
            'notes' => 'Surgery - ' . $surgery->surgery_type . ' #' . $surgery->id,
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'item_type' => 'Surgery',
            'item_name' => $surgery->surgery_type,
            'quantity' => 1,
            'unit_price' => $surgeryFee,
            'total_price' => $surgeryFee,
        ]);

        return $invoice;
    }

    /**
     * Generate invoice for lab test
     */
    public function generateLabTestInvoice(LabTest $labTest)
    {
        $testFee = 5000; // Example: 5,000 units per test
        
        $invoice = Invoice::create([
            'patient_id' => $labTest->patient_id,
            'appointment_id' => $labTest->appointment_id,
            'invoice_number' => $this->generateInvoiceNumber(),
            'total_amount' => $testFee,
            'discount' => 0,
            'tax' => $testFee * 0.05,
            'final_amount' => $testFee + ($testFee * 0.05),
            'status' => 'Pending',
            'due_date' => now()->addDays(7),
            'notes' => 'Lab Test - ' . $labTest->test_name . ' #' . $labTest->id,
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'item_type' => 'Lab Test',
            'item_name' => $labTest->test_name,
            'quantity' => 1,
            'unit_price' => $testFee,
            'total_price' => $testFee,
        ]);

        return $invoice;
    }

    /**
     * Generate invoice for admission
     */
    public function generateAdmissionInvoice(Admission $admission, $daysAdmitted)
    {
        $dailyRate = 10000; // Example: 10,000 units per day
        $total = $dailyRate * $daysAdmitted;
        
        $invoice = Invoice::create([
            'patient_id' => $admission->patient_id,
            'invoice_number' => $this->generateInvoiceNumber(),
            'total_amount' => $total,
            'discount' => 0,
            'tax' => $total * 0.05,
            'final_amount' => $total + ($total * 0.05),
            'status' => 'Pending',
            'due_date' => now()->addDays(7),
            'notes' => 'Ward Admission - ' . $admission->ward->name . ' #' . $admission->id,
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'item_type' => 'Ward Admission',
            'item_name' => $admission->ward->name,
            'quantity' => $daysAdmitted,
            'unit_price' => $dailyRate,
            'total_price' => $total,
        ]);

        return $invoice;
    }

    /**
     * Generate unique invoice number
     */
    public function generateInvoiceNumber()
    {
        $prefix = 'INV-' . date('Y');
        $lastInvoice = Invoice::where('invoice_number', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        if ($lastInvoice) {
            $lastNumber = (int) substr($lastInvoice->invoice_number, -5);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . '-' . str_pad($newNumber, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Create invoice with accounting tracking
     */
    public static function createInvoice(array $data): Invoice
    {
        $invoice = Invoice::create($data);
        
        \App\Services\AccountingService::recordInvoiceCreated($invoice);
        
        return $invoice;
    }
}

