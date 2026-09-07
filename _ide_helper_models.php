<?php

// @formatter:off
// phpcs:ignoreFile
/**
 * A helper file for your Eloquent Models
 * Copy the phpDocs from this file to the correct Model,
 * And remove them from this file, to prevent double declarations.
 *
 * @author Barry vd. Heuvel <barryvdh@gmail.com>
 */


namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string|null $code
 * @property string|null $description
 * @property string $type
 * @property bool $is_active
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\FinancialAccount> $accounts
 * @property-read int|null $accounts_count
 * @property-read \App\Models\User|null $creator
 * @property-read \App\Models\User|null $updater
 * @method static \Illuminate\Database\Eloquent\Builder|AccountCategory active()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountCategory byType($type)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountCategory newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountCategory newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountCategory onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountCategory query()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountCategory whereCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountCategory whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountCategory whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountCategory whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountCategory whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountCategory whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountCategory whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountCategory whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountCategory whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountCategory whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountCategory whereUpdatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountCategory withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountCategory withoutTrashed()
 */
	class AccountCategory extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $transfer_number
 * @property int $from_account_id
 * @property int $to_account_id
 * @property string $amount
 * @property string|null $reason
 * @property string|null $notes
 * @property int $transferred_by
 * @property int|null $approved_by
 * @property int|null $debit_transaction_id
 * @property int|null $credit_transaction_id
 * @property string $status
 * @property \Illuminate\Support\Carbon $transfer_date
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \App\Models\User|null $approvedBy
 * @property-read \App\Models\FinancialTransaction|null $creditTransaction
 * @property-read \App\Models\FinancialTransaction|null $debitTransaction
 * @property-read \App\Models\FinancialAccount $fromAccount
 * @property-read \App\Models\FinancialAccount $toAccount
 * @property-read \App\Models\User $transferredBy
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer completed()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer pending()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer query()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer whereApprovedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer whereCreditTransactionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer whereDebitTransactionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer whereFromAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer whereReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer whereToAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer whereTransferDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer whereTransferNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer whereTransferredBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountTransfer withoutTrashed()
 */
	class AccountTransfer extends \Eloquent {}
}

namespace App\Models{
/**
 * @property-read \App\Models\User|null $createdBy
 * @property string|null $reference_type
 * @property int|string|null $reference_id
 * @property string|null $entry_type
 * @property float|string|null $amount
 * @property float|string|null $balance
 * @property \Illuminate\Support\Carbon|null $entry_date
 * @property int $id
 * @property string $entry_number
 * @property string $account_type
 * @property string $account_name
 * @property string $description
 * @property int $created_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger byAccountType($accountType)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger byDateRange($startDate, $endDate)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger byReference($referenceType, $referenceId)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger credits()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger debits()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger query()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger whereAccountName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger whereAccountType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger whereBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger whereEntryDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger whereEntryNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger whereEntryType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger whereReferenceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger whereReferenceType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingLedger whereUpdatedAt($value)
 */
	class AccountingLedger extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $report_number
 * @property string $report_type
 * @property \Illuminate\Support\Carbon $period_start
 * @property \Illuminate\Support\Carbon $period_end
 * @property string $total_revenue
 * @property string $total_expenses
 * @property string $net_profit
 * @property int $total_invoices
 * @property int $paid_invoices
 * @property int $unpaid_invoices
 * @property int $partial_invoices
 * @property string $outstanding_balance
 * @property array|null $breakdown
 * @property array|null $categories
 * @property string|null $pdf_path
 * @property int $generated_by
 * @property \Illuminate\Support\Carbon $generated_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User $generatedBy
 * @method static \Database\Factories\AccountingReportFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport query()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport whereBreakdown($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport whereCategories($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport whereGeneratedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport whereGeneratedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport whereNetProfit($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport whereOutstandingBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport wherePaidInvoices($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport wherePartialInvoices($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport wherePdfPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport wherePeriodEnd($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport wherePeriodStart($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport whereReportNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport whereReportType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport whereTotalExpenses($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport whereTotalInvoices($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport whereTotalRevenue($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport whereUnpaidInvoices($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingReport whereUpdatedAt($value)
 */
	class AccountingReport extends \Eloquent {}
}

namespace App\Models{
/**
 * @property-read \App\Models\User|null $creator
 * @property-read \App\Models\User|null $approver
 * @property string|null $source_type
 * @property int|string|null $source_id
 * @property string|null $transaction_number
 * @property string|null $reference
 * @property \Illuminate\Support\Carbon|null $transaction_date
 * @property int $id
 * @property string $description
 * @property string $total_amount
 * @property int|null $journal_entry_id
 * @property int $created_by
 * @property int|null $approved_by
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read float $total_credit
 * @property-read float $total_debit
 * @property-read \App\Models\JournalEntry|null $journalEntry
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AccountingTransactionLine> $lines
 * @property-read int|null $lines_count
 * @property-read \Illuminate\Database\Eloquent\Model|\Eloquent|null $source
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction byDateRange($startDate, $endDate)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction draft()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction posted()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction query()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction whereApprovedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction whereJournalEntryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction whereReference($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction whereSourceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction whereSourceType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction whereTransactionDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction whereTransactionNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransaction withoutTrashed()
 */
	class AccountingTransaction extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int|null $account_id
 * @property-read AccountingTransaction|null $transaction
 * @property int $id
 * @property int $transaction_id
 * @property string $debit
 * @property string $credit
 * @property string|null $description
 * @property int $line_number
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\FinancialAccount $account
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransactionLine newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransactionLine newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransactionLine query()
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransactionLine whereAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransactionLine whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransactionLine whereCredit($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransactionLine whereDebit($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransactionLine whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransactionLine whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransactionLine whereLineNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransactionLine whereTransactionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AccountingTransactionLine whereUpdatedAt($value)
 */
	class AccountingTransactionLine extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $journal_entry_id
 * @property int $patient_id
 * @property int $doctor_id
 * @property int|null $appointment_id
 * @property string|null $global_appointment_code
 * @property int|null $returned_lab_result_id
 * @property int|null $returned_radiology_result_id
 * @property int $ward_id
 * @property string|null $bed_number
 * @property \Illuminate\Support\Carbon $admission_date
 * @property \Illuminate\Support\Carbon|null $expected_discharge_date
 * @property \Illuminate\Support\Carbon|null $discharge_date
 * @property string $nightly_rate
 * @property string $discount
 * @property string $total_amount
 * @property string $amount_paid
 * @property string $payment_status
 * @property \Illuminate\Support\Carbon|null $payment_date
 * @property int|null $payment_received_by
 * @property int|null $financial_account_id
 * @property string $status
 * @property string|null $admission_notes
 * @property string|null $discharge_notes
 * @property int|null $admitted_by
 * @property int|null $discharged_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AccountingTransaction> $accountingTransactionsViaLinks
 * @property-read int|null $accounting_transactions_via_links_count
 * @property-read \App\Models\User|null $admittedBy
 * @property-read \App\Models\Appointment|null $appointment
 * @property-read \App\Models\User|null $dischargedBy
 * @property-read \App\Models\Doctor $doctor
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AdmissionEquipment> $equipmentUsages
 * @property-read int|null $equipment_usages_count
 * @property-read \App\Models\FinancialAccount|null $financialAccount
 * @property-read \App\Models\FollowUp|null $followUp
 * @property-read \App\Models\JournalEntry|null $journalEntry
 * @property-read \App\Models\Patient $patient
 * @property-read \App\Models\User|null $paymentReceivedBy
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AdmissionPayment> $payments
 * @property-read int|null $payments_count
 * @property-read \App\Models\LabRequest|null $returnedLabResult
 * @property-read \App\Models\RadiologyResult|null $returnedRadiologyResult
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ServiceAccountingLink> $serviceAccountingLinks
 * @property-read int|null $service_accounting_links_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\VoiceNote> $voiceNotes
 * @property-read int|null $voice_notes_count
 * @property-read \App\Models\Ward $ward
 * @method static \Database\Factories\AdmissionFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Admission newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Admission newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Admission query()
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereAdmissionDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereAdmissionNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereAdmittedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereAmountPaid($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereAppointmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereBedNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereDischargeDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereDischargeNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereDischargedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereDiscount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereDoctorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereExpectedDischargeDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereFinancialAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereGlobalAppointmentCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereJournalEntryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereNightlyRate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission wherePatientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission wherePaymentReceivedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission wherePaymentStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereReturnedLabResultId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereReturnedRadiologyResultId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Admission whereWardId($value)
 */
	class Admission extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $admission_id
 * @property int $equipment_id
 * @property string $usage_type
 * @property int $quantity
 * @property string $unit_price
 * @property string $total_cost
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Admission $admission
 * @property-read \App\Models\Equipment $equipment
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionEquipment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionEquipment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionEquipment query()
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionEquipment whereAdmissionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionEquipment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionEquipment whereEquipmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionEquipment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionEquipment whereQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionEquipment whereTotalCost($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionEquipment whereUnitPrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionEquipment whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionEquipment whereUsageType($value)
 */
	class AdmissionEquipment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $admission_id
 * @property string $amount
 * @property \Illuminate\Support\Carbon $payment_for_date
 * @property \Illuminate\Support\Carbon $payment_date
 * @property int|null $received_by
 * @property string|null $payment_method
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Admission $admission
 * @property-read \App\Models\User|null $receivedBy
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionPayment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionPayment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionPayment query()
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionPayment whereAdmissionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionPayment whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionPayment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionPayment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionPayment whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionPayment wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionPayment wherePaymentForDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionPayment wherePaymentMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionPayment whereReceivedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AdmissionPayment whereUpdatedAt($value)
 */
	class AdmissionPayment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $journal_entry_id
 * @property int $patient_id
 * @property int $doctor_id
 * @property int|null $daily_appointment_number
 * @property string|null $global_appointment_code
 * @property int|null $department_id
 * @property \Illuminate\Support\Carbon $appointment_date
 * @property \Illuminate\Support\Carbon|null $completed_at
 * @property string $status
 * @property string $appointment_type
 * @property string|null $reason
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $follow_up_date
 * @property string|null $follow_up_instructions
 * @property string|null $follow_up_status
 * @property bool $is_follow_up
 * @property int|null $parent_appointment_id
 * @property bool $is_emergency
 * @property bool $is_free
 * @property string $consultation_fee
 * @property string $discount
 * @property string $payment_status
 * @property string $amount_paid
 * @property string|null $payment_method
 * @property \Illuminate\Support\Carbon|null $payment_date
 * @property int|null $payment_received_by
 * @property int|null $financial_account_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property int|null $created_by
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AccountingTransaction> $accountingTransactionsViaLinks
 * @property-read int|null $accounting_transactions_via_links_count
 * @property-read \App\Models\User|null $creator
 * @property-read \App\Models\Department|null $department
 * @property-read \App\Models\Doctor $doctor
 * @property-read \App\Models\FinancialAccount|null $financialAccount
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Appointment> $followUpAppointments
 * @property-read int|null $follow_up_appointments_count
 * @property-read float $discount_amount
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Invoice> $invoices
 * @property-read int|null $invoices_count
 * @property-read \App\Models\JournalEntry|null $journalEntry
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\LabRequest> $labRequests
 * @property-read int|null $lab_requests_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\LabTest> $labTests
 * @property-read int|null $lab_tests_count
 * @property-read Appointment|null $parentAppointment
 * @property-read \App\Models\Patient $patient
 * @property-read \App\Models\User|null $paymentReceiver
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Prescription> $prescriptions
 * @property-read int|null $prescriptions_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RadiologyRequest> $radiologyRequests
 * @property-read int|null $radiology_requests_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ServiceAccountingLink> $serviceAccountingLinks
 * @property-read int|null $service_accounting_links_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\StatusChangeLog> $statusChangeLogs
 * @property-read int|null $status_change_logs_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Surgery> $surgeries
 * @property-read int|null $surgeries_count
 * @method static \Database\Factories\AppointmentFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment query()
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment search(array $filters = [], array $searchableFields = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereAmountPaid($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereAppointmentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereAppointmentType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereCompletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereConsultationFee($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereDailyAppointmentNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereDepartmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereDiscount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereDoctorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereFinancialAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereFollowUpDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereFollowUpInstructions($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereFollowUpStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereGlobalAppointmentCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereIsEmergency($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereIsFollowUp($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereIsFree($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereJournalEntryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereParentAppointmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment wherePatientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment wherePaymentMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment wherePaymentReceivedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment wherePaymentStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Appointment whereUpdatedAt($value)
 */
	class Appointment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string $category
 * @property string $asset_type opening_asset = pre-system asset, purchased_asset = asset purchased after system
 * @property \Illuminate\Support\Carbon|null $purchase_date
 * @property \Illuminate\Support\Carbon|null $acquisition_date Original acquisition date (for opening assets)
 * @property string $purchase_cost
 * @property int $useful_life_years
 * @property string $depreciation_method
 * @property string|null $salvage_value
 * @property string $status
 * @property string|null $notes
 * @property int|null $financial_account_id
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User|null $creator
 * @property-read \App\Models\FinancialAccount|null $financialAccount
 * @property-read \App\Models\User|null $updater
 * @method static \Illuminate\Database\Eloquent\Builder|Asset newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Asset newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Asset query()
 * @method static \Illuminate\Database\Eloquent\Builder|Asset whereAcquisitionDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Asset whereAssetType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Asset whereCategory($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Asset whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Asset whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Asset whereDepreciationMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Asset whereFinancialAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Asset whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Asset whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Asset whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Asset wherePurchaseCost($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Asset wherePurchaseDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Asset whereSalvageValue($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Asset whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Asset whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Asset whereUpdatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Asset whereUsefulLifeYears($value)
 */
	class Asset extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $user_id
 * @property string $action_type
 * @property string|null $auditable_type
 * @property int|null $auditable_id
 * @property array|null $old_values
 * @property array|null $new_values
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Model|\Eloquent|null $auditable
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder|AuditLog actionType($type)
 * @method static \Illuminate\Database\Eloquent\Builder|AuditLog byDateRange($startDate, $endDate)
 * @method static \Illuminate\Database\Eloquent\Builder|AuditLog newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AuditLog newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AuditLog query()
 * @method static \Illuminate\Database\Eloquent\Builder|AuditLog whereActionType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AuditLog whereAuditableId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AuditLog whereAuditableType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AuditLog whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AuditLog whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AuditLog whereNewValues($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AuditLog whereOldValues($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AuditLog whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AuditLog whereUserId($value)
 */
	class AuditLog extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $uuid
 * @property string $name
 * @property string|null $description
 * @property int|null $created_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Appointment> $appointments
 * @property-read int|null $appointments_count
 * @property-read \App\Models\User|null $createdBy
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Doctor> $doctors
 * @property-read int|null $doctors_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\HRStaff> $staff
 * @property-read int|null $staff_count
 * @method static \Database\Factories\DepartmentFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Department newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Department newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Department query()
 * @method static \Illuminate\Database\Eloquent\Builder|Department whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Department whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Department whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Department whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Department whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Department whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Department whereUuid($value)
 */
	class Department extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $user_id
 * @property int $department_id
 * @property string $first_name
 * @property string $last_name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $specialization
 * @property string|null $qualification
 * @property string|null $license_number
 * @property string|null $bio
 * @property int $is_available
 * @property string $consultation_fee
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Appointment> $appointments
 * @property-read int|null $appointments_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Surgery> $assistingSurgeries
 * @property-read int|null $assisting_surgeries_count
 * @property-read \App\Models\Department $department
 * @property-read mixed $full_name
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\LabTest> $labTests
 * @property-read int|null $lab_tests_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Prescription> $prescriptions
 * @property-read int|null $prescriptions_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RadiologyRequest> $radiologyRequests
 * @property-read int|null $radiology_requests_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RadiologyResult> $radiologyResults
 * @property-read int|null $radiology_results_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Surgery> $surgeries
 * @property-read int|null $surgeries_count
 * @property-read \App\Models\User $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RadiologyResult> $verifiedRadiologyResults
 * @property-read int|null $verified_radiology_results_count
 * @method static \Database\Factories\DoctorFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Doctor newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Doctor newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Doctor query()
 * @method static \Illuminate\Database\Eloquent\Builder|Doctor whereBio($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Doctor whereConsultationFee($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Doctor whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Doctor whereDepartmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Doctor whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Doctor whereFirstName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Doctor whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Doctor whereIsAvailable($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Doctor whereLastName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Doctor whereLicenseNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Doctor wherePhone($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Doctor whereQualification($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Doctor whereSpecialization($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Doctor whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Doctor whereUserId($value)
 */
	class Doctor extends \Eloquent {}
}

namespace App\Models{
/**
 * @method static Builder<static> query()
 * @method static Builder<static> where($column, $operator = null, $value = null, $boolean = 'and')
 * @method static Builder<static> whereBetween($column, iterable $values, $boolean = 'and', $not = false)
 * @property int $id
 * @property int $patient_id
 * @property string $subtotal
 * @property string $discount
 * @property string $total_amount
 * @property string $amount_paid
 * @property string $remaining_balance
 * @property string $payment_status
 * @property int|null $financial_account_id
 * @property \Illuminate\Support\Carbon|null $payment_date
 * @property int|null $collected_by
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \App\Models\User|null $collectedBy
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\EmergencyBillingEditLog> $editLogs
 * @property-read int|null $edit_logs_count
 * @property-read \App\Models\FinancialAccount|null $financialAccount
 * @property-read float $recognized_revenue
 * @property-read \App\Models\Patient $patient
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\EmergencyService> $services
 * @property-read int|null $services_count
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling paid()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling paidInDateRange(\Carbon\Carbon $start, \Carbon\Carbon $end)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling partial()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling unpaid()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling whereAmountPaid($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling whereCollectedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling whereDiscount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling whereFinancialAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling wherePatientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling wherePaymentStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling whereRemainingBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling whereSubtotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBilling withoutTrashed()
 */
	class EmergencyBilling extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $emergency_billing_id
 * @property string $old_amount
 * @property string $new_amount
 * @property int $user_id
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon $edited_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\EmergencyBilling $emergencyBilling
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingEditLog newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingEditLog newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingEditLog query()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingEditLog whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingEditLog whereEditedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingEditLog whereEmergencyBillingId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingEditLog whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingEditLog whereNewAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingEditLog whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingEditLog whereOldAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingEditLog whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingEditLog whereUserId($value)
 */
	class EmergencyBillingEditLog extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $emergency_billing_id
 * @property int $emergency_service_id
 * @property string $service_price
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\EmergencyBilling $emergencyBilling
 * @property-read \App\Models\EmergencyService $emergencyService
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingService newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingService newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingService query()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingService whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingService whereEmergencyBillingId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingService whereEmergencyServiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingService whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingService whereServicePrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyBillingService whereUpdatedAt($value)
 */
	class EmergencyBillingService extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $service_name
 * @property string $price
 * @property string $status
 * @property int $created_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \App\Models\User $creator
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\EmergencyBilling> $emergencyBillings
 * @property-read int|null $emergency_billings_count
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyService active()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyService inactive()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyService newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyService newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyService onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyService query()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyService whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyService whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyService whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyService whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyService wherePrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyService whereServiceName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyService whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyService whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyService withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|EmergencyService withoutTrashed()
 */
	class EmergencyService extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $user_id
 * @property string|null $hr_staff_id
 * @property \Illuminate\Support\Carbon $attendance_date
 * @property \Illuminate\Support\Carbon|null $check_in
 * @property \Illuminate\Support\Carbon|null $check_out
 * @property string $hours_worked
 * @property string $status
 * @property string|null $notes
 * @property string|null $check_in_location
 * @property string|null $check_out_location
 * @property int|null $marked_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\HRStaff|null $hrStaff
 * @property-read \App\Models\User|null $markedBy
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance absent()
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance byDateRange($startDate, $endDate)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance byMonth($year, $month)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance present()
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance query()
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance whereAttendanceDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance whereCheckIn($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance whereCheckInLocation($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance whereCheckOut($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance whereCheckOutLocation($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance whereHoursWorked($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance whereHrStaffId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance whereMarkedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeAttendance whereUserId($value)
 */
	class EmployeeAttendance extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $user_id
 * @property string|null $hr_staff_id
 * @property string $leave_type
 * @property \Illuminate\Support\Carbon $start_date
 * @property \Illuminate\Support\Carbon $end_date
 * @property int $total_days
 * @property string $reason
 * @property string $status
 * @property string|null $rejection_reason
 * @property int|null $approved_by
 * @property \Illuminate\Support\Carbon|null $approved_at
 * @property int|null $applied_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User|null $appliedBy
 * @property-read \App\Models\User|null $approvedBy
 * @property-read \App\Models\HRStaff|null $hrStaff
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave approved()
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave byDateRange($startDate, $endDate)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave byType($type)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave pending()
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave query()
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave whereAppliedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave whereApprovedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave whereApprovedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave whereEndDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave whereHrStaffId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave whereLeaveType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave whereReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave whereRejectionReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave whereStartDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave whereTotalDays($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeeLeave whereUserId($value)
 */
	class EmployeeLeave extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $user_id
 * @property string|null $hr_staff_id
 * @property string $review_period
 * @property \Illuminate\Support\Carbon $review_date
 * @property \Illuminate\Support\Carbon $period_start
 * @property \Illuminate\Support\Carbon $period_end
 * @property int|null $quality_of_work
 * @property int|null $productivity
 * @property int|null $communication
 * @property int|null $teamwork
 * @property int|null $punctuality
 * @property int|null $problem_solving
 * @property int|null $initiative
 * @property int|null $adaptability
 * @property string|null $overall_rating
 * @property string|null $strengths
 * @property string|null $areas_for_improvement
 * @property string|null $goals
 * @property string|null $comments
 * @property int|null $reviewed_by
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\HRStaff|null $hrStaff
 * @property-read \App\Models\User|null $reviewedBy
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance byPeriod($startDate, $endDate)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance completed()
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance query()
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereAdaptability($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereAreasForImprovement($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereComments($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereCommunication($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereGoals($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereHrStaffId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereInitiative($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereOverallRating($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance wherePeriodEnd($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance wherePeriodStart($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereProblemSolving($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereProductivity($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance wherePunctuality($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereQualityOfWork($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereReviewDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereReviewPeriod($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereReviewedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereStrengths($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereTeamwork($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|EmployeePerformance whereUserId($value)
 */
	class EmployeePerformance extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string|null $category
 * @property string $rental_price_type
 * @property string $rental_price
 * @property string $status
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @method static \Illuminate\Database\Eloquent\Builder|Equipment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Equipment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Equipment query()
 * @method static \Illuminate\Database\Eloquent\Builder|Equipment whereCategory($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Equipment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Equipment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Equipment whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Equipment whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Equipment whereRentalPrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Equipment whereRentalPriceType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Equipment whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Equipment whereUpdatedAt($value)
 */
	class Equipment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property-read ExpenseType|null $expenseType
 * @property string $id
 * @property int|null $journal_entry_id
 * @property string|null $expense_number
 * @property int|null $expense_category_id
 * @property string|null $finance_id
 * @property int|null $financial_account_id
 * @property int|null $expense_type_id
 * @property int|null $employee_id
 * @property string|null $salary_month
 * @property string|null $salary_decrease
 * @property string|null $salary_increase
 * @property int|null $professional_id
 * @property string|null $expense_type
 * @property string $description
 * @property string|null $receipt_file
 * @property string $amount
 * @property string $tax_amount
 * @property string $total_amount
 * @property string|null $vendor_name
 * @property string|null $invoice_number
 * @property string|null $payment_method
 * @property string|null $payment_reference
 * @property \Illuminate\Support\Carbon $expense_date
 * @property int|null $approved_by
 * @property \Illuminate\Support\Carbon|null $approved_at
 * @property \Illuminate\Support\Carbon|null $rejected_at
 * @property string|null $rejection_reason
 * @property string $status
 * @property int|null $created_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User|null $approvedBy
 * @property-read \App\Models\User|null $createdBy
 * @property-read \App\Models\User|null $employee
 * @property-read \App\Models\ExpenseCategory|null $expenseCategory
 * @property-read \App\Models\Finance|null $finance
 * @property-read \App\Models\FinancialAccount|null $financialAccount
 * @property-read mixed $expense_type_label
 * @property-read mixed $formatted_amount
 * @property-read \App\Models\JournalEntry|null $journalEntry
 * @property-read \App\Models\User|null $professional
 * @method static \Illuminate\Database\Eloquent\Builder|Expense approved()
 * @method static \Illuminate\Database\Eloquent\Builder|Expense byDateRange($startDate, $endDate)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense byType($type)
 * @method static \Database\Factories\ExpenseFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Expense newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Expense newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Expense pending()
 * @method static \Illuminate\Database\Eloquent\Builder|Expense query()
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereApprovedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereApprovedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereEmployeeId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereExpenseCategoryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereExpenseDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereExpenseNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereExpenseType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereExpenseTypeId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereFinanceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereFinancialAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereInvoiceNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereJournalEntryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense wherePaymentMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense wherePaymentReference($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereProfessionalId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereReceiptFile($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereRejectedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereRejectionReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereSalaryDecrease($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereSalaryIncrease($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereSalaryMonth($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereTaxAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Expense whereVendorName($value)
 */
	class Expense extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string|null $description
 * @property bool $is_active
 * @property int|null $created_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User|null $createdBy
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Expense> $expenses
 * @property-read int|null $expenses_count
 * @property-read mixed $total_expenses
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseCategory active()
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseCategory newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseCategory newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseCategory query()
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseCategory whereCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseCategory whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseCategory whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseCategory whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseCategory whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseCategory whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseCategory whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseCategory whereUpdatedAt($value)
 */
	class ExpenseCategory extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $expense_name
 * @property int|null $affected_account_id
 * @property string|null $category
 * @property string $status
 * @property int|null $created_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\FinancialAccount|null $affectedAccount
 * @property-read \App\Models\User|null $creator
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Expense> $expenses
 * @property-read int|null $expenses_count
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseType active()
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseType inactive()
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseType newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseType newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseType query()
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseType whereAffectedAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseType whereCategory($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseType whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseType whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseType whereExpenseName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseType whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseType whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ExpenseType whereUpdatedAt($value)
 */
	class ExpenseType extends \Eloquent {}
}

namespace App\Models{
/**
 * @property string $id
 * @property string $transaction_type
 * @property string|null $reference_id
 * @property string|null $reference_type
 * @property string|null $description
 * @property string $amount
 * @property \Illuminate\Support\Carbon $transaction_date
 * @property int|null $handled_by
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Expense|null $expense
 * @property-read mixed $formatted_amount
 * @property-read \App\Models\User|null $handledBy
 * @property-read \Illuminate\Database\Eloquent\Model|\Eloquent|null $reference
 * @method static \Illuminate\Database\Eloquent\Builder|Finance byDateRange($startDate, $endDate)
 * @method static \Illuminate\Database\Eloquent\Builder|Finance completed()
 * @method static \Illuminate\Database\Eloquent\Builder|Finance expense()
 * @method static \Database\Factories\FinanceFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Finance newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Finance newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Finance pending()
 * @method static \Illuminate\Database\Eloquent\Builder|Finance query()
 * @method static \Illuminate\Database\Eloquent\Builder|Finance revenue()
 * @method static \Illuminate\Database\Eloquent\Builder|Finance salaryPayment()
 * @method static \Illuminate\Database\Eloquent\Builder|Finance whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Finance whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Finance whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Finance whereHandledBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Finance whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Finance whereReferenceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Finance whereReferenceType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Finance whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Finance whereTransactionDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Finance whereTransactionType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Finance whereUpdatedAt($value)
 */
	class Finance extends \Eloquent {}
}

namespace App\Models{
/**
 * @property-read \App\Models\User|null $creator
 * @property-read \App\Models\User|null $updater
 * @property float|string|null $current_balance
 * @property int $id
 * @property string $account_name
 * @property string|null $account_number
 * @property string $account_type
 * @property string $account_category
 * @property string $opening_balance
 * @property string $currency
 * @property string $status
 * @property string|null $description
 * @property int $created_by
 * @property int|null $updated_by
 * @property bool $is_default
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AccountingTransactionLine> $transactionLines
 * @property-read int|null $transaction_lines_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\FinancialTransaction> $transactions
 * @property-read int|null $transactions_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AccountTransfer> $transfersFrom
 * @property-read int|null $transfers_from_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AccountTransfer> $transfersTo
 * @property-read int|null $transfers_to_count
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount active()
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount default()
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount liquidPaymentSources()
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount query()
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount whereAccountCategory($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount whereAccountName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount whereAccountNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount whereAccountType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount whereCurrency($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount whereCurrentBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount whereIsDefault($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount whereOpeningBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount whereUpdatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialAccount withoutTrashed()
 */
	class FinancialAccount extends \Eloquent {}
}

namespace App\Models{
/**
 * @property-read FinancialAccount|null $account
 * @property-read \Illuminate\Database\Eloquent\Model|null $source
 * @property string|null $source_type
 * @property int|string|null $source_id
 * @property int|null $financial_account_id
 * @property \Illuminate\Support\Carbon|null $transaction_date
 * @property int $id
 * @property string $transaction_number
 * @property string $transaction_type
 * @property int|null $accounting_transaction_id
 * @property string $amount
 * @property string|null $original_amount
 * @property string $previous_balance
 * @property string $new_balance
 * @property string|null $payment_method
 * @property string|null $description
 * @property string|null $notes
 * @property int|null $patient_id
 * @property int|null $doctor_id
 * @property int $created_by
 * @property int|null $approved_by
 * @property int|null $related_transfer_id
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property int|null $edited_by
 * @property \Illuminate\Support\Carbon|null $edited_at
 * @property-read \App\Models\AccountingTransaction|null $accountingTransaction
 * @property-read \App\Models\User|null $approver
 * @property-read \App\Models\User $creator
 * @property-read \App\Models\Doctor|null $doctor
 * @property-read \App\Models\User|null $editor
 * @property-read mixed $source_name
 * @property-read \App\Models\Patient|null $patient
 * @property-read FinancialTransaction|null $relatedTransfer
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction bySource($sourceType)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction completed()
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction expense()
 * @method static \Database\Factories\FinancialTransactionFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction forAccount($accountId)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction inDateRange($startDate, $endDate)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction income()
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction query()
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereAccountingTransactionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereApprovedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereDoctorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereEditedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereEditedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereFinancialAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereNewBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereOriginalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction wherePatientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction wherePaymentMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction wherePreviousBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereRelatedTransferId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereSourceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereSourceType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereTransactionDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereTransactionNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereTransactionType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|FinancialTransaction withoutTrashed()
 */
	class FinancialTransaction extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $patient_id
 * @property int $doctor_id
 * @property string $followupable_type
 * @property int $followupable_id
 * @property int|null $follow_up_days
 * @property \Illuminate\Support\Carbon|null $follow_up_date
 * @property string|null $follow_up_instructions
 * @property string $status
 * @property int|null $created_by
 * @property \Illuminate\Support\Carbon $action_date
 * @property \Illuminate\Support\Carbon|null $used_at
 * @property int|null $follow_up_appointment_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User|null $createdBy
 * @property-read \App\Models\Doctor $doctor
 * @property-read \App\Models\Appointment|null $followUpAppointment
 * @property-read \Illuminate\Database\Eloquent\Model|\Eloquent $followupable
 * @property-read string $action_type
 * @property-read \App\Models\Patient $patient
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp expired()
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp forPatient($patientId)
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp latestForPatient($patientId)
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp query()
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp uncompleted()
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp valid()
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp whereActionDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp whereDoctorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp whereFollowUpAppointmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp whereFollowUpDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp whereFollowUpDays($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp whereFollowUpInstructions($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp whereFollowupableId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp whereFollowupableType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp wherePatientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|FollowUp whereUsedAt($value)
 */
	class FollowUp extends \Eloquent {}
}

namespace App\Models{
/**
 * @property string $id
 * @property string|null $employee_id
 * @property int $user_id
 * @property string $full_name
 * @property string|null $phone
 * @property string|null $email
 * @property \Illuminate\Support\Carbon|null $date_of_birth
 * @property string|null $gender
 * @property string|null $address
 * @property string|null $emergency_contact_name
 * @property string|null $emergency_contact_phone
 * @property string $role
 * @property int|null $department_id
 * @property string $salary
 * @property int $annual_leave_balance
 * @property int $sick_leave_balance
 * @property int $casual_leave_balance
 * @property string $employment_type
 * @property string|null $volunteer_amount
 * @property \Illuminate\Support\Carbon|null $hire_date
 * @property \Illuminate\Support\Carbon|null $termination_date
 * @property string|null $termination_reason
 * @property string|null $status
 * @property int|null $approved_by
 * @property \Illuminate\Support\Carbon|null $approved_at
 * @property int|null $created_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User|null $approvedBy
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\EmployeeAttendance> $attendance
 * @property-read int|null $attendance_count
 * @property-read \App\Models\User|null $createdBy
 * @property-read \App\Models\Department|null $department
 * @property-read mixed $formatted_salary
 * @property-read mixed $formatted_volunteer_amount
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\EmployeeLeave> $leaves
 * @property-read int|null $leaves_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PayrollRecord> $payrollRecords
 * @property-read int|null $payroll_records_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\EmployeePerformance> $performanceReviews
 * @property-read int|null $performance_reviews_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\SalaryRecord> $salaryRecords
 * @property-read int|null $salary_records_count
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff active()
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff activeOrApproved()
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff approved()
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff byDepartment($departmentId)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff byRole($role)
 * @method static \Database\Factories\HRStaffFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff pending()
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff query()
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereAnnualLeaveBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereApprovedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereApprovedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereCasualLeaveBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereDateOfBirth($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereDepartmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereEmergencyContactName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereEmergencyContactPhone($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereEmployeeId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereEmploymentType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereFullName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereGender($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereHireDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff wherePhone($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereRole($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereSalary($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereSickLeaveBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereTerminationDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereTerminationReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|HRStaff whereVolunteerAmount($value)
 */
	class HRStaff extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $medicine_id
 * @property int $restored_quantity
 * @property string $restore_type
 * @property string|null $reason
 * @property int $previous_quantity
 * @property int $new_quantity
 * @property string $previous_total_cost
 * @property string $new_total_cost
 * @property int $performed_by
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Medicine $medicine
 * @property-read \App\Models\User $performedBy
 * @method static \Illuminate\Database\Eloquent\Builder|InventoryRestore newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|InventoryRestore newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|InventoryRestore query()
 * @method static \Illuminate\Database\Eloquent\Builder|InventoryRestore whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InventoryRestore whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InventoryRestore whereMedicineId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InventoryRestore whereNewQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InventoryRestore whereNewTotalCost($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InventoryRestore whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InventoryRestore wherePerformedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InventoryRestore wherePreviousQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InventoryRestore wherePreviousTotalCost($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InventoryRestore whereReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InventoryRestore whereRestoreType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InventoryRestore whereRestoredQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InventoryRestore whereUpdatedAt($value)
 */
	class InventoryRestore extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $patient_id
 * @property int|null $appointment_id
 * @property string|null $global_appointment_code
 * @property string $invoice_number
 * @property string $total_amount
 * @property string $discount
 * @property string $tax
 * @property string $final_amount
 * @property string $amount_paid
 * @property string $remaining_balance
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $due_date
 * @property \Illuminate\Support\Carbon|null $issued_at
 * @property \Illuminate\Support\Carbon|null $paid_at
 * @property \Illuminate\Support\Carbon|null $cancelled_at
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $cancelled_by
 * @property string|null $cancellation_reason
 * @property-read \App\Models\Appointment|null $appointment
 * @property-read \App\Models\User|null $cancelledBy
 * @property-read \App\Models\User|null $createdBy
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\FinancialTransaction> $financialTransactions
 * @property-read int|null $financial_transactions_count
 * @property-read mixed $outstanding_balance
 * @property-read mixed $total_paid
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InvoiceItem> $items
 * @property-read int|null $items_count
 * @property-read \App\Models\Patient $patient
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Payment> $payments
 * @property-read int|null $payments_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RadiologyRequest> $radiologyRequests
 * @property-read int|null $radiology_requests_count
 * @method static \Database\Factories\InvoiceFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice query()
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereAmountPaid($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereAppointmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereCancellationReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereCancelledAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereCancelledBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereDiscount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereDueDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereFinalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereGlobalAppointmentCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereInvoiceNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereIssuedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice wherePaidAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice wherePatientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereRemainingBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereTax($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Invoice whereUpdatedAt($value)
 */
	class Invoice extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $invoice_id
 * @property string|null $item_type
 * @property string $item_name
 * @property int $quantity
 * @property string $unit_price
 * @property string $total_price
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Invoice $invoice
 * @method static \Database\Factories\InvoiceItemFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|InvoiceItem newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|InvoiceItem newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|InvoiceItem query()
 * @method static \Illuminate\Database\Eloquent\Builder|InvoiceItem whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InvoiceItem whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InvoiceItem whereInvoiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InvoiceItem whereItemName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InvoiceItem whereItemType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InvoiceItem whereQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InvoiceItem whereTotalPrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InvoiceItem whereUnitPrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InvoiceItem whereUpdatedAt($value)
 */
	class InvoiceItem extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $invoice_id
 * @property string $amount_paid
 * @property string $discount
 * @property string $remaining_balance
 * @property string $payment_method
 * @property string|null $notes
 * @property int|null $received_by
 * @property \Illuminate\Support\Carbon $payment_date
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read mixed $payment_method_name
 * @property-read \App\Models\PharmacyInvoice $invoice
 * @property-read \App\Models\User|null $receivedBy
 * @method static \Database\Factories\InvoicePaymentFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|InvoicePayment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|InvoicePayment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|InvoicePayment query()
 * @method static \Illuminate\Database\Eloquent\Builder|InvoicePayment whereAmountPaid($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InvoicePayment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InvoicePayment whereDiscount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InvoicePayment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InvoicePayment whereInvoiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InvoicePayment whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InvoicePayment wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InvoicePayment wherePaymentMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InvoicePayment whereReceivedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InvoicePayment whereRemainingBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|InvoicePayment whereUpdatedAt($value)
 */
	class InvoicePayment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property-read Collection<int, JournalEntryItem> $items
 * @property int $id
 * @property string $entry_number
 * @property string|null $reference
 * @property \Illuminate\Support\Carbon $accounting_date
 * @property string $journal_type
 * @property string $status
 * @property string $total_debit
 * @property string $total_credit
 * @property string|null $notes
 * @property int $created_by
 * @property int|null $posted_by
 * @property \Illuminate\Support\Carbon|null $posted_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \App\Models\User $creator
 * @property-read int|null $items_count
 * @property-read \App\Models\User|null $poster
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry draft()
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry posted()
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry query()
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry whereAccountingDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry whereEntryNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry whereJournalType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry wherePostedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry wherePostedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry whereReference($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry whereTotalCredit($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry whereTotalDebit($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntry withoutTrashed()
 */
	class JournalEntry extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $journal_entry_id
 * @property int $financial_account_id
 * @property string|null $partner
 * @property string|null $label
 * @property string $debit
 * @property string $credit
 * @property string|null $notes
 * @property int $sequence
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\FinancialAccount $account
 * @property-read \App\Models\JournalEntry $journalEntry
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntryItem newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntryItem newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntryItem query()
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntryItem whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntryItem whereCredit($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntryItem whereDebit($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntryItem whereFinancialAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntryItem whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntryItem whereJournalEntryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntryItem whereLabel($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntryItem whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntryItem wherePartner($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntryItem whereSequence($value)
 * @method static \Illuminate\Database\Eloquent\Builder|JournalEntryItem whereUpdatedAt($value)
 */
	class JournalEntryItem extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $journal_entry_id
 * @property int $patient_id
 * @property int|null $appointment_id
 * @property int|null $transplant_appointment_id
 * @property string|null $global_appointment_code
 * @property int|null $doctor_id
 * @property int|null $returned_lab_result_id
 * @property int|null $returned_radiology_result_id
 * @property string|null $doctor_name
 * @property string|null $doctor_role
 * @property int|null $receptionist_id
 * @property string|null $receptionist_name
 * @property int|null $created_by
 * @property array|null $selected_tests
 * @property string|null $custom_test_name
 * @property string $total_amount
 * @property string $discount
 * @property string $paid_amount
 * @property string $payment_status
 * @property bool $approved_unpaid
 * @property string|null $approval_status
 * @property string|null $payment_method
 * @property string|null $payment_notes
 * @property string $status
 * @property string|null $cancellation_reason
 * @property \Illuminate\Support\Carbon|null $cancelled_at
 * @property int|null $cancelled_by
 * @property string $recheck_status
 * @property string|null $recheck_notes
 * @property string|null $recheck_requested_at
 * @property string|null $result_status
 * @property string $lab_status
 * @property int|null $lab_technician_id
 * @property \Illuminate\Support\Carbon|null $processed_date
 * @property string|null $result_summary
 * @property string|null $result_file_path
 * @property \Illuminate\Support\Carbon|null $result_uploaded_at
 * @property string|null $doctor_notes
 * @property string|null $request_description
 * @property \Illuminate\Support\Carbon|null $requested_at
 * @property \Illuminate\Support\Carbon|null $submitted_at
 * @property \Illuminate\Support\Carbon|null $paid_at
 * @property \Illuminate\Support\Carbon|null $payment_date
 * @property \Illuminate\Support\Carbon|null $completed_at
 * @property int|null $payment_received_by
 * @property int|null $financial_account_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property int|null $approved_by
 * @property \Illuminate\Support\Carbon|null $approved_at
 * @property string|null $approval_notes
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AccountingTransaction> $accountingTransactionsViaLinks
 * @property-read int|null $accounting_transactions_via_links_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, LabRequest> $additionalLabRequests
 * @property-read int|null $additional_lab_requests_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RadiologyRequest> $additionalRadiologyRequests
 * @property-read int|null $additional_radiology_requests_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Admission> $admissions
 * @property-read int|null $admissions_count
 * @property-read \App\Models\Appointment|null $appointment
 * @property-read \App\Models\User|null $approvedBy
 * @property-read \App\Models\User|null $cancelledBy
 * @property-read \App\Models\User|null $creator
 * @property-read \App\Models\Doctor|null $doctor
 * @property-read \App\Models\FinancialAccount|null $financialAccount
 * @property-read \App\Models\FollowUp|null $followUp
 * @property-read mixed $cancelled_by_user
 * @property-read string|null $creator_name
 * @property-read string|null $creator_role
 * @property-read mixed $test_details
 * @property-read mixed $tests
 * @property-read \App\Models\JournalEntry|null $journalEntry
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\LabResult> $labResults
 * @property-read int|null $lab_results_count
 * @property-read \App\Models\User|null $labTechnician
 * @property-read \App\Models\Patient $patient
 * @property-read \App\Models\User|null $paymentReceiver
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Prescription> $prescriptions
 * @property-read int|null $prescriptions_count
 * @property-read \App\Models\User|null $receptionist
 * @property-read LabRequest|null $returnedLabResult
 * @property-read \App\Models\RadiologyResult|null $returnedRadiologyResult
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ServiceAccountingLink> $serviceAccountingLinks
 * @property-read int|null $service_accounting_links_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\StatusChangeLog> $statusChangeLogs
 * @property-read int|null $status_change_logs_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Surgery> $surgeries
 * @property-read int|null $surgeries_count
 * @property-read \App\Models\TransplantAppointment|null $transplantAppointment
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest completed()
 * @method static \Database\Factories\LabRequestFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest ownedBy($doctorId)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest pendingPayment()
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest processing()
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest query()
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereAppointmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereApprovalNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereApprovalStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereApprovedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereApprovedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereApprovedUnpaid($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereCancellationReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereCancelledAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereCancelledBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereCompletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereCustomTestName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereDiscount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereDoctorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereDoctorName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereDoctorNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereDoctorRole($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereFinancialAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereGlobalAppointmentCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereJournalEntryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereLabStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereLabTechnicianId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest wherePaidAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest wherePaidAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest wherePatientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest wherePaymentMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest wherePaymentNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest wherePaymentReceivedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest wherePaymentStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereProcessedDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereReceptionistId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereReceptionistName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereRecheckNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereRecheckRequestedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereRecheckStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereRequestDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereRequestedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereResultFilePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereResultStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereResultSummary($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereResultUploadedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereReturnedLabResultId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereReturnedRadiologyResultId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereSelectedTests($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereSubmittedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereTransplantAppointmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabRequest whereUpdatedAt($value)
 */
	class LabRequest extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $lab_request_id
 * @property int|null $lab_test_id
 * @property string|null $result_value
 * @property string|null $notes
 * @property string|null $normal_range
 * @property string|null $status
 * @property int|null $technician_id
 * @property \Illuminate\Support\Carbon|null $completed_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\LabRequest $labRequest
 * @property-read \App\Models\LabTestManagement|null $labTest
 * @property-read \App\Models\User|null $technician
 * @method static \Database\Factories\LabResultFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|LabResult newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LabResult newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LabResult query()
 * @method static \Illuminate\Database\Eloquent\Builder|LabResult whereCompletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabResult whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabResult whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabResult whereLabRequestId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabResult whereLabTestId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabResult whereNormalRange($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabResult whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabResult whereResultValue($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabResult whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabResult whereTechnicianId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabResult whereUpdatedAt($value)
 */
	class LabResult extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $appointment_id
 * @property int $patient_id
 * @property int $doctor_id
 * @property int|null $technician_user_id
 * @property string $test_name
 * @property string|null $test_description
 * @property string $status
 * @property string $payment_status
 * @property string $test_fee
 * @property string|null $results
 * @property string|null $result_notes
 * @property string|null $result_file
 * @property \Illuminate\Support\Carbon $requested_at
 * @property \Illuminate\Support\Carbon|null $completed_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Appointment|null $appointment
 * @property-read \App\Models\Doctor $doctor
 * @property-read \App\Models\Patient $patient
 * @property-read \App\Models\LabTestPayment|null $payment
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\LabTestRequestItem> $requestItems
 * @property-read int|null $request_items_count
 * @property-read \App\Models\User|null $technicianUser
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\LabTestCategory> $testCategories
 * @property-read int|null $test_categories_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\VoiceNote> $voiceNotes
 * @property-read int|null $voice_notes_count
 * @method static \Database\Factories\LabTestFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest query()
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest whereAppointmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest whereCompletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest whereDoctorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest wherePatientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest wherePaymentStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest whereRequestedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest whereResultFile($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest whereResultNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest whereResults($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest whereTechnicianUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest whereTestDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest whereTestFee($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest whereTestName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTest whereUpdatedAt($value)
 */
	class LabTest extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $category_name
 * @property string $test_name
 * @property string|null $test_code
 * @property string $default_price
 * @property string|null $description
 * @property bool $is_active
 * @property int $sort_order
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\LabTest> $labTests
 * @property-read int|null $lab_tests_count
 * @method static \Database\Factories\LabTestCategoryFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestCategory newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestCategory newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestCategory query()
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestCategory whereCategoryName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestCategory whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestCategory whereDefaultPrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestCategory whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestCategory whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestCategory whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestCategory whereSortOrder($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestCategory whereTestCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestCategory whereTestName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestCategory whereUpdatedAt($value)
 */
	class LabTestCategory extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $test_name
 * @property string $category
 * @property string|null $description
 * @property string $price
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\LabResult> $labResults
 * @property-read int|null $lab_results_count
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestManagement active()
 * @method static \Database\Factories\LabTestManagementFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestManagement newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestManagement newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestManagement query()
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestManagement whereCategory($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestManagement whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestManagement whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestManagement whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestManagement whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestManagement wherePrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestManagement whereTestName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestManagement whereUpdatedAt($value)
 */
	class LabTestManagement extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $lab_test_id
 * @property int $patient_id
 * @property int|null $receptionist_id
 * @property string $amount
 * @property string|null $payment_method
 * @property string|null $transaction_id
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $paid_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\LabTest $labTest
 * @property-read \App\Models\Patient $patient
 * @property-read \App\Models\User|null $receptionist
 * @method static \Database\Factories\LabTestPaymentFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestPayment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestPayment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestPayment query()
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestPayment whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestPayment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestPayment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestPayment whereLabTestId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestPayment whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestPayment wherePaidAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestPayment wherePatientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestPayment wherePaymentMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestPayment whereReceptionistId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestPayment whereTransactionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestPayment whereUpdatedAt($value)
 */
	class LabTestPayment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $lab_test_id
 * @property int|null $lab_test_category_id
 * @property string $test_price
 * @property string|null $test_result
 * @property string|null $result_status
 * @property \Illuminate\Support\Carbon|null $completed_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\LabTest $labTest
 * @property-read \App\Models\LabTestCategory|null $testCategory
 * @method static \Database\Factories\LabTestRequestItemFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestRequestItem newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestRequestItem newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestRequestItem query()
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestRequestItem whereCompletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestRequestItem whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestRequestItem whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestRequestItem whereLabTestCategoryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestRequestItem whereLabTestId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestRequestItem whereResultStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestRequestItem whereTestPrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestRequestItem whereTestResult($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LabTestRequestItem whereUpdatedAt($value)
 */
	class LabTestRequestItem extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $category_id
 * @property int|null $supplier_id
 * @property string $name
 * @property string|null $sku
 * @property string|null $generic_name
 * @property string|null $medicine_type Dosage form/type: syrup, injection, iv_fluid, tablet, etc.
 * @property int|null $type_of_medicine_id
 * @property string|null $batch_no
 * @property string|null $manufacturer
 * @property int $stock_quantity
 * @property int $quantity_purchased
 * @property int $quantity_sold
 * @property string $unit_price
 * @property string|null $selling_price
 * @property string $cost
 * @property string|null $average_purchase_price
 * @property string $total_cost
 * @property int $min_stock_level
 * @property int $reorder_level
 * @property \Illuminate\Support\Carbon|null $expiry_date
 * @property string|null $location
 * @property string|null $description
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\MedicineCategory|null $category
 * @property-read mixed $potential_profit
 * @property-read mixed $primary_supplier
 * @property-read mixed $profit_margin
 * @property-read mixed $profit_per_item
 * @property-read mixed $quantity_remaining
 * @property-read mixed $supplier_balance
 * @property-read mixed $supplier_paid
 * @property-read mixed $supplier_payable
 * @property-read mixed $supplier_payment_status
 * @property-read mixed $total_purchase_value
 * @property-read mixed $total_selling_value
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InventoryRestore> $inventoryRestores
 * @property-read int|null $inventory_restores_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PharmacySale> $pharmacySales
 * @property-read int|null $pharmacy_sales_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PharmacyTransaction> $pharmacyTransactions
 * @property-read int|null $pharmacy_transactions_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Prescription> $prescriptions
 * @property-read int|null $prescriptions_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\MedicinePurchase> $purchases
 * @property-read int|null $purchases_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\StockMovement> $stockMovements
 * @property-read int|null $stock_movements_count
 * @property-read \App\Models\Supplier|null $supplier
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\SupplierPayment> $supplierPayments
 * @property-read int|null $supplier_payments_count
 * @property-read \App\Models\TypeOfMedicine|null $typeOfMedicine
 * @method static \Database\Factories\MedicineFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine query()
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereAveragePurchasePrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereBatchNo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereCategoryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereCost($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereExpiryDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereGenericName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereLocation($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereManufacturer($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereMedicineType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereMinStockLevel($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereQuantityPurchased($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereQuantitySold($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereReorderLevel($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereSellingPrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereSku($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereStockQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereSupplierId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereTotalCost($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereTypeOfMedicineId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereUnitPrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Medicine whereUpdatedAt($value)
 */
	class Medicine extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Medicine> $medicines
 * @property-read int|null $medicines_count
 * @method static \Database\Factories\MedicineCategoryFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineCategory newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineCategory newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineCategory query()
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineCategory whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineCategory whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineCategory whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineCategory whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicineCategory whereUpdatedAt($value)
 */
	class MedicineCategory extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $invoice_number
 * @property int $medicine_id
 * @property int|null $supplier_id
 * @property string $stock_type
 * @property string|null $category
 * @property int $quantity
 * @property int $returned_quantity
 * @property string $returned_amount
 * @property string $purchase_price
 * @property string $gross_total Purchase price × Quantity
 * @property string $discount_type
 * @property string|null $discount_value Discount amount or percentage
 * @property string $discount_amount Calculated discount amount
 * @property string $net_cost Gross Total - Discount Amount
 * @property string $total_cost
 * @property \Illuminate\Support\Carbon $purchase_date
 * @property string|null $batch_number
 * @property \Illuminate\Support\Carbon|null $expiry_date
 * @property string|null $notes
 * @property int|null $added_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User|null $addedBy
 * @property-read mixed $net_amount
 * @property-read mixed $net_quantity
 * @property-read mixed $original_quantity
 * @property-read \App\Models\Medicine $medicine
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PurchaseReturn> $returns
 * @property-read int|null $returns_count
 * @property-read \App\Models\Supplier|null $supplier
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase byDateRange($startDate, $endDate)
 * @method static \Database\Factories\MedicinePurchaseFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase query()
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereAddedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereBatchNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereCategory($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereDiscountAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereDiscountType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereDiscountValue($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereExpiryDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereGrossTotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereInvoiceNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereMedicineId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereNetCost($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase wherePurchaseDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase wherePurchasePrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereReturnedAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereReturnedQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereStockType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereSupplierId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereTotalCost($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MedicinePurchase whereUpdatedAt($value)
 */
	class MedicinePurchase extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $type
 * @property int $user_id
 * @property int|null $lab_test_id
 * @property int|null $sender_id
 * @property string $title
 * @property string $message
 * @property array|null $data
 * @property bool $is_read
 * @property \Illuminate\Support\Carbon|null $read_at
 * @property string|null $action_url
 * @property string $priority
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\LabTest|null $labTest
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder|Notification byType($type)
 * @method static \Database\Factories\NotificationFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Notification forRole($role)
 * @method static \Illuminate\Database\Eloquent\Builder|Notification forUser($userId)
 * @method static \Illuminate\Database\Eloquent\Builder|Notification highPriority()
 * @method static \Illuminate\Database\Eloquent\Builder|Notification newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Notification newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Notification query()
 * @method static \Illuminate\Database\Eloquent\Builder|Notification read()
 * @method static \Illuminate\Database\Eloquent\Builder|Notification recent($limit = 10)
 * @method static \Illuminate\Database\Eloquent\Builder|Notification unread()
 * @method static \Illuminate\Database\Eloquent\Builder|Notification whereActionUrl($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Notification whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Notification whereData($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Notification whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Notification whereIsRead($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Notification whereLabTestId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Notification whereMessage($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Notification wherePriority($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Notification whereReadAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Notification whereSenderId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Notification whereTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Notification whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Notification whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Notification whereUserId($value)
 */
	class Notification extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string $type
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @method static \Illuminate\Database\Eloquent\Builder|Partner newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Partner newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Partner query()
 * @method static \Illuminate\Database\Eloquent\Builder|Partner whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Partner whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Partner whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Partner whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Partner whereUpdatedAt($value)
 */
	class Partner extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string $first_name
 * @property string|null $last_name
 * @property string|null $email
 * @property string|null $phone
 * @property \Illuminate\Support\Carbon|null $date_of_birth
 * @property int|null $age
 * @property string|null $gender
 * @property string|null $address
 * @property string|null $emergency_contact_name
 * @property string|null $emergency_contact_phone
 * @property string|null $blood_group
 * @property string|null $medical_history
 * @property string|null $price
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Admission> $admissions
 * @property-read int|null $admissions_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Appointment> $appointments
 * @property-read int|null $appointments_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\EmergencyBilling> $emergencyBillings
 * @property-read int|null $emergency_billings_count
 * @property-read int|null $calculated_age
 * @property-read mixed $full_name
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Invoice> $invoices
 * @property-read int|null $invoices_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\LabRequest> $labRequests
 * @property-read int|null $lab_requests_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\LabTest> $labTests
 * @property-read int|null $lab_tests_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Prescription> $prescriptions
 * @property-read int|null $prescriptions_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RadiologyRequest> $radiologyRequests
 * @property-read int|null $radiology_requests_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Surgery> $surgeries
 * @property-read int|null $surgeries_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\TransplantAppointment> $transplantAppointments
 * @property-read int|null $transplant_appointments_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\TransplantServiceRecord> $transplantServiceRecords
 * @property-read int|null $transplant_service_records_count
 * @method static \Database\Factories\PatientFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Patient filterDateRange(?string $startDate, ?string $endDate)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient keyword(?string $search)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Patient newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Patient onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|Patient query()
 * @method static \Illuminate\Database\Eloquent\Builder|Patient search(array $filters = [], array $searchableFields = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Patient whereAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient whereAge($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient whereBloodGroup($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient whereDateOfBirth($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient whereEmergencyContactName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient whereEmergencyContactPhone($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient whereFirstName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient whereGender($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient whereLastName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient whereMedicalHistory($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient wherePhone($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient wherePrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Patient withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|Patient withoutTrashed()
 */
	class Patient extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $payable_invoice_id
 * @property int|null $payable_payment_id
 * @property string $action_type
 * @property int $user_id
 * @property array|null $old_values
 * @property array|null $new_values
 * @property string|null $description
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\PayableInvoice|null $payableInvoice
 * @property-read \App\Models\PayablePayment|null $payablePayment
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder|PayableAuditLog newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PayableAuditLog newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PayableAuditLog query()
 * @method static \Illuminate\Database\Eloquent\Builder|PayableAuditLog whereActionType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableAuditLog whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableAuditLog whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableAuditLog whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableAuditLog whereNewValues($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableAuditLog whereOldValues($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableAuditLog wherePayableInvoiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableAuditLog wherePayablePaymentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableAuditLog whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableAuditLog whereUserId($value)
 */
	class PayableAuditLog extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $journal_entry_id
 * @property string $invoice_number
 * @property string $company_supplier_name
 * @property string $service_description
 * @property \Illuminate\Support\Carbon $invoice_date
 * @property \Illuminate\Support\Carbon $due_date
 * @property string $total_amount
 * @property string $amount_paid
 * @property string $remaining_balance
 * @property string $payment_status
 * @property string|null $notes
 * @property int $created_by
 * @property int|null $updated_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PayableAuditLog> $auditLogs
 * @property-read int|null $audit_logs_count
 * @property-read \App\Models\User $creator
 * @property-read \App\Models\JournalEntry|null $journalEntry
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PayablePayment> $payments
 * @property-read int|null $payments_count
 * @property-read \App\Models\User|null $updater
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice byDateRange($startDate, $endDate)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice paid()
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice partial()
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice query()
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice unpaid()
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice whereAmountPaid($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice whereCompanySupplierName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice whereDueDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice whereInvoiceDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice whereInvoiceNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice whereJournalEntryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice wherePaymentStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice whereRemainingBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice whereServiceDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayableInvoice whereUpdatedBy($value)
 */
	class PayableInvoice extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $payable_invoice_id
 * @property int $financial_account_id
 * @property string $payment_amount
 * @property \Illuminate\Support\Carbon $payment_date
 * @property string $balance_before
 * @property string $balance_after
 * @property string|null $notes
 * @property int $recorded_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\FinancialAccount $financialAccount
 * @property-read \App\Models\PayableInvoice $payableInvoice
 * @property-read \App\Models\User $recordedBy
 * @method static \Illuminate\Database\Eloquent\Builder|PayablePayment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PayablePayment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PayablePayment query()
 * @method static \Illuminate\Database\Eloquent\Builder|PayablePayment whereBalanceAfter($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayablePayment whereBalanceBefore($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayablePayment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayablePayment whereFinancialAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayablePayment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayablePayment whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayablePayment wherePayableInvoiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayablePayment wherePaymentAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayablePayment wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayablePayment whereRecordedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayablePayment whereUpdatedAt($value)
 */
	class PayablePayment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $invoice_id
 * @property string $amount
 * @property string $currency
 * @property string $exchange_rate
 * @property string $payment_method
 * @property string $status
 * @property string|null $transaction_id
 * @property string|null $reference_number
 * @property string|null $receipt_number
 * @property string|null $notes
 * @property int|null $processed_by
 * @property \Illuminate\Support\Carbon|null $payment_date
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Invoice $invoice
 * @property-read \App\Models\User|null $processedBy
 * @property-read \App\Models\User|null $refundedBy
 * @method static \Database\Factories\PaymentFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Payment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Payment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Payment query()
 * @method static \Illuminate\Database\Eloquent\Builder|Payment whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Payment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Payment whereCurrency($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Payment whereExchangeRate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Payment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Payment whereInvoiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Payment whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Payment wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Payment wherePaymentMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Payment whereProcessedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Payment whereReceiptNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Payment whereReferenceNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Payment whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Payment whereTransactionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Payment whereUpdatedAt($value)
 */
	class Payment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $payroll_number
 * @property int $user_id
 * @property string|null $hr_staff_id
 * @property \Illuminate\Support\Carbon $pay_period_start
 * @property \Illuminate\Support\Carbon $pay_period_end
 * @property int $days_worked
 * @property int $days_present
 * @property int $days_absent
 * @property int $leaves_taken
 * @property string $base_salary
 * @property string $overtime_hours
 * @property string $overtime_pay
 * @property string $allowances
 * @property string $bonuses
 * @property string $incentives
 * @property string $tax_deduction
 * @property string $insurance_deduction
 * @property string $loan_deduction
 * @property string $leave_deduction
 * @property string $other_deductions
 * @property string $gross_salary
 * @property string $total_deductions
 * @property string $net_salary
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $payment_date
 * @property string|null $payment_method
 * @property string|null $payment_reference
 * @property int|null $processed_by
 * @property int|null $approved_by
 * @property \Illuminate\Support\Carbon|null $approved_at
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User|null $approvedBy
 * @property-read \App\Models\HRStaff|null $hrStaff
 * @property-read \App\Models\User|null $processedBy
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord approved()
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord byPeriod($startDate, $endDate)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord paid()
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord pending()
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord query()
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereAllowances($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereApprovedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereApprovedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereBaseSalary($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereBonuses($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereDaysAbsent($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereDaysPresent($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereDaysWorked($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereGrossSalary($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereHrStaffId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereIncentives($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereInsuranceDeduction($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereLeaveDeduction($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereLeavesTaken($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereLoanDeduction($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereNetSalary($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereOtherDeductions($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereOvertimeHours($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereOvertimePay($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord wherePayPeriodEnd($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord wherePayPeriodStart($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord wherePaymentMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord wherePaymentReference($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord wherePayrollNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereProcessedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereTaxDeduction($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereTotalDeductions($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PayrollRecord whereUserId($value)
 */
	class PayrollRecord extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string $phone
 * @property string|null $address
 * @property string|null $guarantor
 * @property int $created_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \App\Models\User $creator
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PharmacyInvoice> $invoices
 * @property-read int|null $invoices_count
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyCustomer newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyCustomer newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyCustomer onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyCustomer query()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyCustomer whereAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyCustomer whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyCustomer whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyCustomer whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyCustomer whereGuarantor($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyCustomer whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyCustomer whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyCustomer wherePhone($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyCustomer whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyCustomer withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyCustomer withoutTrashed()
 */
	class PharmacyCustomer extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $journal_entry_id
 * @property string $invoice_number
 * @property string $sale_type
 * @property int|null $prescription_id
 * @property int|null $patient_id
 * @property int|null $customer_id
 * @property string|null $customer_name
 * @property string|null $customer_phone
 * @property array|null $items
 * @property string $subtotal
 * @property string $tax
 * @property string $discount
 * @property string $grand_total
 * @property string $amount_paid
 * @property string $balance
 * @property string $payment_status
 * @property string|null $payment_method
 * @property int|null $pharmacist_id
 * @property int|null $financial_account_id
 * @property \Illuminate\Support\Carbon $invoice_date
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AccountingTransaction> $accountingTransactionsViaLinks
 * @property-read int|null $accounting_transactions_via_links_count
 * @property-read \App\Models\PharmacyCustomer|null $customer
 * @property-read \App\Models\FinancialAccount|null $financialAccount
 * @property-read mixed $payment_progress
 * @property-read \App\Models\JournalEntry|null $journalEntry
 * @property-read \App\Models\Patient|null $patient
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InvoicePayment> $payments
 * @property-read int|null $payments_count
 * @property-read \App\Models\User|null $pharmacist
 * @property-read \App\Models\Prescription|null $prescription
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PharmacySale> $sales
 * @property-read int|null $sales_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ServiceAccountingLink> $serviceAccountingLinks
 * @property-read int|null $service_accounting_links_count
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice byDateRange($startDate, $endDate)
 * @method static \Database\Factories\PharmacyInvoiceFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice invoiceSales()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice paid()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice partiallyPaid()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice prescriptionSales()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice query()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice unpaid()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice walkInSales()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice whereAmountPaid($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice whereBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice whereCustomerId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice whereCustomerName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice whereCustomerPhone($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice whereDiscount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice whereFinancialAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice whereGrandTotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice whereInvoiceDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice whereInvoiceNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice whereItems($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice whereJournalEntryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice wherePatientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice wherePaymentMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice wherePaymentStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice wherePharmacistId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice wherePrescriptionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice whereSaleType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice whereSubtotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice whereTax($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyInvoice whereUpdatedAt($value)
 */
	class PharmacyInvoice extends \Eloquent {}
}

namespace App\Models{
/**
 * @property-read PharmacySale|null $sale
 * @property float|string|null $total_cost
 * @property float|string|null $purchase_price
 * @property int|null $quantity
 * @property int|null $medicine_id
 * @property int $id
 * @property string $return_number
 * @property int|null $pharmacy_sale_id
 * @property int|null $pharmacy_invoice_id
 * @property int|null $prescription_id
 * @property int|null $patient_id
 * @property int|null $type_of_medicine_id
 * @property string $medicine_name
 * @property string $return_type Full or partial return
 * @property string $unit_price
 * @property array|null $cogs_breakdown Return COGS breakdown - proportionally reversed from original sale breakdown
 * @property string|null $profit Profit being reversed (total_amount - total_cost)
 * @property string $total_amount
 * @property int|null $financial_account_id
 * @property string|null $reason
 * @property string|null $notes
 * @property int $processed_by
 * @property \Illuminate\Support\Carbon $returned_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\FinancialAccount|null $financialAccount
 * @property-read \App\Models\PharmacyInvoice|null $invoice
 * @property-read \App\Models\Medicine|null $medicine
 * @property-read \App\Models\Patient|null $patient
 * @property-read \App\Models\Prescription|null $prescription
 * @property-read \App\Models\User $processedBy
 * @property-read \App\Models\TypeOfMedicine|null $typeOfMedicine
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn query()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn whereCogsBreakdown($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn whereFinancialAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn whereMedicineId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn whereMedicineName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn wherePatientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn wherePharmacyInvoiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn wherePharmacySaleId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn wherePrescriptionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn whereProcessedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn whereProfit($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn wherePurchasePrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn whereQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn whereReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn whereReturnNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn whereReturnType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn whereReturnedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn whereTotalCost($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn whereTypeOfMedicineId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn whereUnitPrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyReturn whereUpdatedAt($value)
 */
	class PharmacyReturn extends \Eloquent {}
}

namespace App\Models{
/**
 * @property-read Patient|null $patient
 * @property-read Medicine|null $medicine
 * @property float|string|null $total_cost
 * @property float|string|null $purchase_price
 * @property int|null $quantity
 * @property string|null $customer_name
 * @property int $id
 * @property int|null $journal_entry_id
 * @property string $sale_type
 * @property int|null $prescription_id
 * @property int|null $patient_id
 * @property string|null $customer_phone
 * @property int|null $invoice_id
 * @property int|null $pharmacist_id
 * @property int|null $financial_account_id
 * @property string $return_status
 * @property int|null $medicine_id
 * @property int|null $type_of_medicine_id
 * @property string $medicine_name
 * @property string $unit_price
 * @property array|null $cogs_breakdown Detailed batch breakdown for FIFO/LIFO: purchase_date, quantity, unit_cost, subtotal per batch
 * @property string|null $profit Profit = total_amount - total_cost
 * @property string|null $profit_percentage Profit percentage
 * @property string $total_amount
 * @property string $discount
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon $sold_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AccountingTransaction> $accountingTransactionsViaLinks
 * @property-read int|null $accounting_transactions_via_links_count
 * @property-read \App\Models\FinancialAccount|null $financialAccount
 * @property-read mixed $net_profit
 * @property-read mixed $net_revenue
 * @property-read mixed $return_status_badge
 * @property-read mixed $total_refunded_amount
 * @property-read mixed $total_returned_quantity
 * @property-read \App\Models\PharmacyInvoice|null $invoice
 * @property-read \App\Models\JournalEntry|null $journalEntry
 * @property-read \App\Models\User|null $pharmacist
 * @property-read \App\Models\Prescription|null $prescription
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PharmacyReturn> $returns
 * @property-read int|null $returns_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ServiceAccountingLink> $serviceAccountingLinks
 * @property-read int|null $service_accounting_links_count
 * @property-read \App\Models\TypeOfMedicine|null $typeOfMedicine
 * @method static \Database\Factories\PharmacySaleFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale prescriptionSales()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale query()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale walkInSales()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereCogsBreakdown($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereCustomerName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereCustomerPhone($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereDiscount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereFinancialAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereInvoiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereJournalEntryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereMedicineId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereMedicineName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale wherePatientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale wherePharmacistId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale wherePrescriptionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereProfit($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereProfitPercentage($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale wherePurchasePrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereReturnStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereSaleType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereSoldAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereTotalCost($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereTypeOfMedicineId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereUnitPrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacySale whereUpdatedAt($value)
 */
	class PharmacySale extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $medicine_id
 * @property string $transaction_type
 * @property string|null $batch_number
 * @property int $quantity
 * @property string $unit_price
 * @property string $total_amount
 * @property int|null $created_by
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon $transaction_date
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Medicine $medicine
 * @property-read \App\Models\User|null $pharmacist
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyTransaction byDateRange($startDate, $endDate)
 * @method static \Database\Factories\PharmacyTransactionFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyTransaction inTransactions()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyTransaction newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyTransaction newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyTransaction outTransactions()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyTransaction query()
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyTransaction whereBatchNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyTransaction whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyTransaction whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyTransaction whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyTransaction whereMedicineId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyTransaction whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyTransaction whereQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyTransaction whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyTransaction whereTransactionDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyTransaction whereTransactionType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyTransaction whereUnitPrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PharmacyTransaction whereUpdatedAt($value)
 */
	class PharmacyTransaction extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $appointment_id
 * @property int|null $transplant_appointment_id
 * @property string|null $global_appointment_code
 * @property int $patient_id
 * @property int $doctor_id
 * @property int|null $financial_account_id
 * @property int|null $returned_lab_result_id
 * @property int|null $returned_radiology_result_id
 * @property string|null $diagnosis
 * @property array|null $medicines_data
 * @property string|null $notes
 * @property string $status
 * @property int|null $completed_by
 * @property \Illuminate\Support\Carbon|null $completed_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Appointment|null $appointment
 * @property-read \App\Models\User|null $completedBy
 * @property-read \App\Models\Doctor $doctor
 * @property-read \App\Models\FollowUp|null $followUp
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Medicine> $medicines
 * @property-read int|null $medicines_count
 * @property-read \App\Models\Patient $patient
 * @property-read \App\Models\PharmacyInvoice|null $pharmacyInvoice
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PharmacySale> $pharmacySales
 * @property-read int|null $pharmacy_sales_count
 * @property-read \App\Models\LabRequest|null $returnedLabResult
 * @property-read \App\Models\RadiologyResult|null $returnedRadiologyResult
 * @property-read \App\Models\TransplantAppointment|null $transplantAppointment
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\VoiceNote> $voiceNotes
 * @property-read int|null $voice_notes_count
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription completed()
 * @method static \Database\Factories\PrescriptionFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription pending()
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription query()
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription search(array $filters = [], array $searchableFields = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription whereAppointmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription whereCompletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription whereCompletedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription whereDiagnosis($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription whereDoctorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription whereFinancialAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription whereGlobalAppointmentCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription whereMedicinesData($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription wherePatientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription whereReturnedLabResultId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription whereReturnedRadiologyResultId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription whereTransplantAppointmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Prescription whereUpdatedAt($value)
 */
	class Prescription extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $return_number
 * @property int $purchase_id
 * @property int $medicine_id
 * @property int|null $supplier_id
 * @property int $returned_quantity
 * @property string $unit_price
 * @property string $returned_amount
 * @property int $purchase_quantity_before
 * @property string $purchase_amount_before
 * @property int $purchase_quantity_after
 * @property string $purchase_amount_after
 * @property int $inventory_quantity_before
 * @property string $inventory_value_before
 * @property int $inventory_quantity_after
 * @property string $inventory_value_after
 * @property string $supplier_payable_before
 * @property string $supplier_payable_after
 * @property string|null $reason
 * @property string|null $notes
 * @property int $processed_by
 * @property \Illuminate\Support\Carbon $return_date
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Medicine $medicine
 * @property-read \App\Models\User $processedBy
 * @property-read \App\Models\MedicinePurchase $purchase
 * @property-read \App\Models\Supplier|null $supplier
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn query()
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn whereInventoryQuantityAfter($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn whereInventoryQuantityBefore($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn whereInventoryValueAfter($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn whereInventoryValueBefore($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn whereMedicineId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn whereProcessedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn wherePurchaseAmountAfter($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn wherePurchaseAmountBefore($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn wherePurchaseId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn wherePurchaseQuantityAfter($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn wherePurchaseQuantityBefore($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn whereReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn whereReturnDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn whereReturnNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn whereReturnedAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn whereReturnedQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn whereSupplierId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn whereSupplierPayableAfter($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn whereSupplierPayableBefore($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn whereUnitPrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PurchaseReturn whereUpdatedAt($value)
 */
	class PurchaseReturn extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string|null $description
 * @property bool $is_active
 * @property int $sort_order
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RadiologyEquipment> $equipment
 * @property-read int|null $equipment_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RadiologyTest> $radiologyTests
 * @property-read int|null $radiology_tests_count
 * @method static \Database\Factories\RadiologyDepartmentFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyDepartment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyDepartment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyDepartment query()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyDepartment whereCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyDepartment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyDepartment whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyDepartment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyDepartment whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyDepartment whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyDepartment whereSortOrder($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyDepartment whereUpdatedAt($value)
 */
	class RadiologyDepartment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string|null $model_number
 * @property string|null $manufacturer
 * @property int $radiology_department_id
 * @property string $equipment_type
 * @property \Illuminate\Support\Carbon|null $purchase_date
 * @property \Illuminate\Support\Carbon|null $last_maintenance
 * @property \Illuminate\Support\Carbon|null $next_maintenance
 * @property string $status
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\RadiologyDepartment $department
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RadiologyRequest> $requests
 * @property-read int|null $requests_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RadiologyResult> $results
 * @property-read int|null $results_count
 * @method static \Database\Factories\RadiologyEquipmentFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyEquipment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyEquipment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyEquipment query()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyEquipment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyEquipment whereEquipmentType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyEquipment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyEquipment whereLastMaintenance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyEquipment whereManufacturer($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyEquipment whereModelNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyEquipment whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyEquipment whereNextMaintenance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyEquipment whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyEquipment wherePurchaseDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyEquipment whereRadiologyDepartmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyEquipment whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyEquipment whereUpdatedAt($value)
 */
	class RadiologyEquipment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $radiology_result_id
 * @property string $image_path
 * @property string|null $original_filename
 * @property string|null $file_type
 * @property int|null $file_size
 * @property string|null $dicom_uid
 * @property string|null $series_description
 * @property int|null $instance_number
 * @property int|null $slice_thickness
 * @property int|null $window_width
 * @property int|null $window_center
 * @property string|null $view_projection
 * @property string|null $thumbnail_path
 * @property bool $is_primary
 * @property int $sort_order
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read mixed $image_url
 * @property-read mixed $thumbnail_url
 * @property-read \App\Models\RadiologyResult $result
 * @method static \Database\Factories\RadiologyImageFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage query()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage whereDicomUid($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage whereFileSize($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage whereFileType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage whereImagePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage whereInstanceNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage whereIsPrimary($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage whereOriginalFilename($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage whereRadiologyResultId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage whereSeriesDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage whereSliceThickness($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage whereSortOrder($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage whereThumbnailPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage whereViewProjection($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage whereWindowCenter($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyImage whereWindowWidth($value)
 */
	class RadiologyImage extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $radiology_result_id
 * @property string $report_number
 * @property string|null $clinical_information
 * @property string|null $technique
 * @property string|null $findings
 * @property string|null $impression
 * @property string|null $recommendation
 * @property string $report_type
 * @property int $created_by
 * @property int|null $approved_by
 * @property \Illuminate\Support\Carbon|null $approved_at
 * @property string|null $pdf_path
 * @property bool $is_signed
 * @property \Illuminate\Support\Carbon|null $signed_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Doctor|null $approvedBy
 * @property-read \App\Models\User $createdBy
 * @property-read mixed $pdf_url
 * @property-read \App\Models\RadiologyResult $result
 * @method static \Database\Factories\RadiologyReportFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport query()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport whereApprovedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport whereApprovedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport whereClinicalInformation($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport whereFindings($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport whereImpression($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport whereIsSigned($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport wherePdfPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport whereRadiologyResultId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport whereRecommendation($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport whereReportNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport whereReportType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport whereSignedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport whereTechnique($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyReport whereUpdatedAt($value)
 */
	class RadiologyReport extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $journal_entry_id
 * @property string $request_number
 * @property int|null $appointment_id
 * @property int|null $transplant_appointment_id
 * @property string|null $global_appointment_code
 * @property int $patient_id
 * @property int|null $doctor_id
 * @property int|null $returned_radiology_result_id
 * @property int|null $receptionist_id
 * @property int|null $radiology_test_id
 * @property int|null $radiology_equipment_id
 * @property int|null $returned_lab_result_id
 * @property string|null $clinical_history
 * @property string|null $indication
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon $requested_at
 * @property \Illuminate\Support\Carbon|null $scheduled_at
 * @property \Illuminate\Support\Carbon|null $performed_at
 * @property string $test_price
 * @property string $discount
 * @property string $total_amount
 * @property string $payment_status
 * @property string $approval_status
 * @property bool $approved
 * @property string $amount_paid
 * @property \Illuminate\Support\Carbon|null $payment_date
 * @property int|null $payment_received_by
 * @property int|null $financial_account_id
 * @property string|null $status
 * @property string|null $cancellation_reason
 * @property \Illuminate\Support\Carbon|null $cancelled_at
 * @property string $priority
 * @property bool $is_stat
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property int|null $cancelled_by
 * @property int|null $approved_by
 * @property \Illuminate\Support\Carbon|null $approved_at
 * @property string|null $approval_notes
 * @property int|null $invoice_id
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AccountingTransaction> $accountingTransactionsViaLinks
 * @property-read int|null $accounting_transactions_via_links_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, RadiologyRequest> $additionalRadiologyRequests
 * @property-read int|null $additional_radiology_requests_count
 * @property-read \App\Models\Appointment|null $appointment
 * @property-read \App\Models\User|null $approvedBy
 * @property-read \App\Models\User|null $cancelledBy
 * @property-read \App\Models\Doctor|null $doctor
 * @property-read \App\Models\RadiologyEquipment|null $equipment
 * @property-read \App\Models\FinancialAccount|null $financialAccount
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\FinancialTransaction> $financialTransactions
 * @property-read int|null $financial_transactions_count
 * @property-read \App\Models\FollowUp|null $followUp
 * @property-read int $tests_count
 * @property-read float $total_amount_from_tests
 * @property-read \App\Models\Invoice|null $invoice
 * @property-read \App\Models\JournalEntry|null $journalEntry
 * @property-read \App\Models\Patient $patient
 * @property-read \App\Models\User|null $paymentReceivedBy
 * @property-read \App\Models\RadiologyTest|null $radiologyTest
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RadiologyTest> $radiologyTests
 * @property-read int|null $radiology_tests_count
 * @property-read \App\Models\User|null $receptionist
 * @property-read \App\Models\RadiologyResult|null $result
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RadiologyResult> $results
 * @property-read int|null $results_count
 * @property-read \App\Models\LabRequest|null $returnedLabResult
 * @property-read \App\Models\RadiologyResult|null $returnedRadiologyResult
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ServiceAccountingLink> $serviceAccountingLinks
 * @property-read int|null $service_accounting_links_count
 * @property-read \App\Models\TransplantAppointment|null $transplantAppointment
 * @method static \Database\Factories\RadiologyRequestFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest query()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereAmountPaid($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereAppointmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereApprovalNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereApprovalStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereApproved($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereApprovedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereApprovedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereCancellationReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereCancelledAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereCancelledBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereClinicalHistory($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereDiscount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereDoctorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereFinancialAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereGlobalAppointmentCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereIndication($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereInvoiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereIsStat($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereJournalEntryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest wherePatientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest wherePaymentReceivedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest wherePaymentStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest wherePerformedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest wherePriority($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereRadiologyEquipmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereRadiologyTestId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereReceptionistId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereRequestNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereRequestedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereReturnedLabResultId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereReturnedRadiologyResultId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereScheduledAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereTestPrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereTransplantAppointmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyRequest whereUpdatedAt($value)
 */
	class RadiologyRequest extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $radiology_request_id
 * @property int|null $radiology_test_id
 * @property int|null $radiologist_id
 * @property int|null $technician_id
 * @property int|null $equipment_id
 * @property string|null $findings
 * @property string|null $impression
 * @property string|null $recommendation
 * @property string|null $technical_notes
 * @property string|null $study_uid
 * @property string|null $series_uid
 * @property \Illuminate\Support\Carbon|null $study_date
 * @property \Illuminate\Support\Carbon|null $study_time
 * @property string $report_status
 * @property \Illuminate\Support\Carbon|null $reported_at
 * @property \Illuminate\Support\Carbon|null $verified_at
 * @property int|null $verified_by
 * @property string|null $image_quality
 * @property bool $contrast_used
 * @property string|null $contrast_type
 * @property string|null $radiation_dose
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\LabRequest> $additionalLabRequests
 * @property-read int|null $additional_lab_requests_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RadiologyRequest> $additionalRadiologyRequests
 * @property-read int|null $additional_radiology_requests_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Admission> $admissions
 * @property-read int|null $admissions_count
 * @property-read \App\Models\RadiologyEquipment|null $equipment
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RadiologyImage> $images
 * @property-read int|null $images_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Prescription> $prescriptions
 * @property-read int|null $prescriptions_count
 * @property-read \App\Models\Doctor|null $radiologist
 * @property-read \App\Models\RadiologyTest|null $radiologyTest
 * @property-read \App\Models\RadiologyReport|null $report
 * @property-read \App\Models\RadiologyRequest $request
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Surgery> $surgeries
 * @property-read int|null $surgeries_count
 * @property-read \App\Models\User|null $technician
 * @property-read \App\Models\Doctor|null $verifiedBy
 * @method static \Database\Factories\RadiologyResultFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult query()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereContrastType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereContrastUsed($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereEquipmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereFindings($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereImageQuality($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereImpression($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereRadiationDose($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereRadiologistId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereRadiologyRequestId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereRadiologyTestId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereRecommendation($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereReportStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereReportedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereSeriesUid($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereStudyDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereStudyTime($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereStudyUid($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereTechnicalNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereTechnicianId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereVerifiedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyResult whereVerifiedBy($value)
 */
	class RadiologyResult extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $radiology_department_id
 * @property string $name
 * @property string|null $test_name
 * @property string $code
 * @property string|null $description
 * @property string|null $preparation_instructions
 * @property int $duration_minutes
 * @property string $standard_price
 * @property string|null $price
 * @property string|null $price_category
 * @property bool $requires_contrast
 * @property string|null $body_part
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\RadiologyDepartment $department
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RadiologyRequest> $radiologyRequests
 * @property-read int|null $radiology_requests_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RadiologyRequest> $requests
 * @property-read int|null $requests_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RadiologyResult> $results
 * @property-read int|null $results_count
 * @method static \Database\Factories\RadiologyTestFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyTest newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyTest newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyTest query()
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyTest whereBodyPart($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyTest whereCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyTest whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyTest whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyTest whereDurationMinutes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyTest whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyTest whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyTest whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyTest wherePreparationInstructions($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyTest wherePrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyTest wherePriceCategory($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyTest whereRadiologyDepartmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyTest whereRequiresContrast($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyTest whereStandardPrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyTest whereTestName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RadiologyTest whereUpdatedAt($value)
 */
	class RadiologyTest extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $receipt_number
 * @property int|null $payment_id
 * @property int|null $invoice_id
 * @property string|null $payer_type
 * @property int|null $payer_id
 * @property string $amount
 * @property string $payment_method
 * @property string|null $reference_number
 * @property \Illuminate\Support\Carbon $receipt_date
 * @property string|null $notes
 * @property string|null $pdf_path
 * @property int $issued_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Invoice|null $invoice
 * @property-read \App\Models\User $issuedBy
 * @property-read \Illuminate\Database\Eloquent\Model|\Eloquent|null $payer
 * @property-read \App\Models\Payment|null $payment
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt byDateRange($startDate, $endDate)
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt byPaymentMethod($method)
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt query()
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt whereInvoiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt whereIssuedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt wherePayerId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt wherePayerType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt wherePaymentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt wherePaymentMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt wherePdfPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt whereReceiptDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt whereReceiptNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt whereReferenceNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Receipt whereUpdatedAt($value)
 */
	class Receipt extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $receptionist_id
 * @property string|null $source_type
 * @property string $amount
 * @property \Illuminate\Support\Carbon $date
 * @property string|null $reference_type
 * @property int|null $reference_id
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User|null $receptionist
 * @method static \Illuminate\Database\Eloquent\Builder|Revenue byDate($date)
 * @method static \Illuminate\Database\Eloquent\Builder|Revenue byReceptionist($receptionistId)
 * @method static \Illuminate\Database\Eloquent\Builder|Revenue bySourceType($sourceType)
 * @method static \Database\Factories\RevenueFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Revenue newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Revenue newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Revenue query()
 * @method static \Illuminate\Database\Eloquent\Builder|Revenue thisMonth()
 * @method static \Illuminate\Database\Eloquent\Builder|Revenue today()
 * @method static \Illuminate\Database\Eloquent\Builder|Revenue whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Revenue whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Revenue whereDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Revenue whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Revenue whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Revenue whereReceptionistId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Revenue whereReferenceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Revenue whereReferenceType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Revenue whereSourceType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Revenue whereUpdatedAt($value)
 */
	class Revenue extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $employee_id
 * @property int $user_id
 * @property int $month
 * @property int $year
 * @property string|null $salary_amount
 * @property string|null $volunteer_amount
 * @property string $payment_status
 * @property string $approval_status
 * @property \Illuminate\Support\Carbon|null $payment_date
 * @property int|null $paid_by
 * @property int|null $financial_account_id
 * @property int|null $financial_transaction_id
 * @property int|null $created_by
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property int|null $approved_by
 * @property string|null $approved_at
 * @property-read \App\Models\User|null $approvedBy
 * @property-read \App\Models\User|null $createdBy
 * @property-read \App\Models\HRStaff $employee
 * @property-read \App\Models\FinancialAccount|null $financialAccount
 * @property-read \App\Models\FinancialTransaction|null $financialTransaction
 * @property-read mixed $amount
 * @property-read mixed $month_name
 * @property-read \App\Models\User|null $paidBy
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord byMonth($month, $year)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord byYear($year)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord paid()
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord query()
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord unpaid()
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord whereApprovalStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord whereApprovedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord whereApprovedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord whereEmployeeId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord whereFinancialAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord whereFinancialTransactionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord whereMonth($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord wherePaidBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord wherePaymentStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord whereSalaryAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord whereVolunteerAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SalaryRecord whereYear($value)
 */
	class SalaryRecord extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $customer_name
 * @property string $subtotal
 * @property string $discount
 * @property string $tax
 * @property string $total
 * @property int|null $user_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\SaleItem> $items
 * @property-read int|null $items_count
 * @property-read \App\Models\User|null $user
 * @method static \Database\Factories\SaleFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Sale newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Sale newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Sale query()
 * @method static \Illuminate\Database\Eloquent\Builder|Sale whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Sale whereCustomerName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Sale whereDiscount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Sale whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Sale whereSubtotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Sale whereTax($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Sale whereTotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Sale whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Sale whereUserId($value)
 */
	class Sale extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $sale_id
 * @property int $medicine_id
 * @property int $quantity
 * @property string $unit_price
 * @property string $total_price
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Medicine $medicine
 * @property-read \App\Models\Sale $sale
 * @method static \Database\Factories\SaleItemFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|SaleItem newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SaleItem newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SaleItem query()
 * @method static \Illuminate\Database\Eloquent\Builder|SaleItem whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SaleItem whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SaleItem whereMedicineId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SaleItem whereQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SaleItem whereSaleId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SaleItem whereTotalPrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SaleItem whereUnitPrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SaleItem whereUpdatedAt($value)
 */
	class SaleItem extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $source_type
 * @property string $source_id
 * @property int $accounting_transaction_id
 * @property int|null $journal_entry_id
 * @property string $link_type
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\AccountingTransaction $accountingTransaction
 * @property-read \App\Models\JournalEntry|null $journalEntry
 * @property-read \Illuminate\Database\Eloquent\Model|\Eloquent $source
 * @method static \Illuminate\Database\Eloquent\Builder|ServiceAccountingLink newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ServiceAccountingLink newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ServiceAccountingLink query()
 * @method static \Illuminate\Database\Eloquent\Builder|ServiceAccountingLink whereAccountingTransactionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ServiceAccountingLink whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ServiceAccountingLink whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ServiceAccountingLink whereJournalEntryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ServiceAccountingLink whereLinkType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ServiceAccountingLink whereSourceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ServiceAccountingLink whereSourceType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ServiceAccountingLink whereUpdatedAt($value)
 */
	class ServiceAccountingLink extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $key
 * @property string|null $value
 * @property string|null $description
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @method static \Illuminate\Database\Eloquent\Builder|Setting newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Setting newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Setting query()
 * @method static \Illuminate\Database\Eloquent\Builder|Setting whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Setting whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Setting whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Setting whereKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Setting whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Setting whereValue($value)
 */
	class Setting extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $receptionist_id
 * @property int|null $appointment_id
 * @property int|null $lab_request_id
 * @property string $new_status
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Appointment|null $appointment
 * @property-read \App\Models\LabRequest|null $labRequest
 * @property-read \App\Models\User|null $receptionist
 * @method static \Database\Factories\StatusChangeLogFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|StatusChangeLog newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|StatusChangeLog newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|StatusChangeLog query()
 * @method static \Illuminate\Database\Eloquent\Builder|StatusChangeLog whereAppointmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StatusChangeLog whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StatusChangeLog whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StatusChangeLog whereLabRequestId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StatusChangeLog whereNewStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StatusChangeLog whereReceptionistId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StatusChangeLog whereUpdatedAt($value)
 */
	class StatusChangeLog extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $medicine_id
 * @property string $movement_type
 * @property int $quantity
 * @property string|null $reference_type
 * @property int|null $reference_id
 * @property string|null $notes
 * @property int|null $user_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Medicine $medicine
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder|StockMovement adjustment()
 * @method static \Database\Factories\StockMovementFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|StockMovement newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|StockMovement newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|StockMovement query()
 * @method static \Illuminate\Database\Eloquent\Builder|StockMovement stockIn()
 * @method static \Illuminate\Database\Eloquent\Builder|StockMovement stockOut()
 * @method static \Illuminate\Database\Eloquent\Builder|StockMovement whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StockMovement whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StockMovement whereMedicineId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StockMovement whereMovementType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StockMovement whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StockMovement whereQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StockMovement whereReferenceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StockMovement whereReferenceType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StockMovement whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StockMovement whereUserId($value)
 */
	class StockMovement extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string|null $company_name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $address
 * @property string|null $city
 * @property string|null $country
 * @property string|null $notes
 * @property string $status
 * @property string $total_balance Current outstanding balance
 * @property \Illuminate\Support\Carbon|null $last_payment_date
 * @property \Illuminate\Support\Carbon|null $last_purchase_date
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read mixed $balance
 * @property-read float $payable_invoice_balance
 * @property-read float $payable_invoice_paid
 * @property-read float $payable_invoice_total
 * @property-read string $payment_status
 * @property-read float $pharmacy_paid
 * @property-read float $pharmacy_payable
 * @property-read mixed $total_paid
 * @property-read mixed $total_payable
 * @property-read mixed $total_purchase_amount
 * @property-read mixed $total_purchases
 * @property-read float $unledgered_supplier_balance
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Medicine> $medicines
 * @property-read int|null $medicines_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\SupplierPayment> $payments
 * @property-read int|null $payments_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\MedicinePurchase> $purchases
 * @property-read int|null $purchases_count
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier active()
 * @method static \Database\Factories\SupplierFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier inactive()
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier query()
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier whereAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier whereCity($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier whereCompanyName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier whereCountry($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier whereLastPaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier whereLastPurchaseDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier wherePhone($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier whereTotalBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier whereUpdatedAt($value)
 */
	class Supplier extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $journal_entry_id
 * @property int $supplier_id
 * @property int|null $parent_supplier_payment_id
 * @property int|null $medicine_id
 * @property int|null $financial_account_id
 * @property string $amount
 * @property string|null $original_amount Amount before discount
 * @property string $discount_type
 * @property string|null $discount_value Discount amount or percentage
 * @property string $discount_amount Calculated discount amount
 * @property string $previous_balance
 * @property string $new_balance
 * @property string|null $payment_method
 * @property string|null $notes
 * @property int|null $created_by
 * @property \Illuminate\Support\Carbon|null $payment_date
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, SupplierPayment> $allocationChildren
 * @property-read int|null $allocation_children_count
 * @property-read \App\Models\User|null $createdBy
 * @property-read \App\Models\FinancialAccount|null $financialAccount
 * @property-read \App\Models\JournalEntry|null $journalEntry
 * @property-read \App\Models\Medicine|null $medicine
 * @property-read SupplierPayment|null $parentPayment
 * @property-read \App\Models\Supplier $supplier
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment byDateRange($startDate, $endDate)
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment query()
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment whereDiscountAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment whereDiscountType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment whereDiscountValue($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment whereFinancialAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment whereJournalEntryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment whereMedicineId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment whereNewBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment whereOriginalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment whereParentSupplierPaymentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment wherePaymentMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment wherePreviousBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment whereSupplierId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SupplierPayment whereUpdatedAt($value)
 */
	class SupplierPayment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $journal_entry_id
 * @property string $uuid
 * @property int|null $appointment_id
 * @property string|null $global_appointment_code
 * @property int $patient_id
 * @property int $doctor_id
 * @property int|null $returned_lab_result_id
 * @property int|null $returned_radiology_result_id
 * @property int|null $receptionist_id
 * @property string $surgery_type
 * @property string|null $surgery_description
 * @property string|null $description
 * @property \Illuminate\Support\Carbon|null $surgery_date
 * @property \Illuminate\Support\Carbon|null $scheduled_date
 * @property \Illuminate\Support\Carbon|null $scheduled_time
 * @property string|null $operation_room
 * @property string $surgery_cost
 * @property string $discount
 * @property string $amount_paid
 * @property string|null $payment_method
 * @property string $payment_status
 * @property int|null $payment_received_by
 * @property int|null $financial_account_id
 * @property \Illuminate\Support\Carbon|null $payment_date
 * @property int|null $estimated_duration
 * @property string $status
 * @property string|null $cancellation_reason
 * @property \Illuminate\Support\Carbon|null $cancelled_at
 * @property int|null $cancelled_by
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AccountingTransaction> $accountingTransactionsViaLinks
 * @property-read int|null $accounting_transactions_via_links_count
 * @property-read \App\Models\Appointment|null $appointment
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Doctor> $assistingDoctors
 * @property-read int|null $assisting_doctors_count
 * @property-read \App\Models\User|null $cancelledBy
 * @property-read \App\Models\Doctor $doctor
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\SurgeryFile> $files
 * @property-read int|null $files_count
 * @property-read \App\Models\FinancialAccount|null $financialAccount
 * @property-read \App\Models\FollowUp|null $followUp
 * @property-read mixed $cost
 * @property-read mixed $final_amount
 * @property-read mixed $remaining_balance
 * @property-read \App\Models\JournalEntry|null $journalEntry
 * @property-read \App\Models\Patient $patient
 * @property-read \App\Models\User|null $paymentReceivedBy
 * @property-read \App\Models\User|null $receptionist
 * @property-read \App\Models\LabRequest|null $returnedLabResult
 * @property-read \App\Models\RadiologyResult|null $returnedRadiologyResult
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ServiceAccountingLink> $serviceAccountingLinks
 * @property-read int|null $service_accounting_links_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\VoiceNote> $voiceNotes
 * @property-read int|null $voice_notes_count
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery byPaymentStatus($paymentStatus)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery byStatus($status)
 * @method static \Database\Factories\SurgeryFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery forDoctor($doctorId)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery forPatient($patientId)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery query()
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery scheduledOn($date)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery upcoming()
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereAmountPaid($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereAppointmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereCancellationReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereCancelledAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereCancelledBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereDiscount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereDoctorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereEstimatedDuration($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereFinancialAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereGlobalAppointmentCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereJournalEntryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereOperationRoom($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery wherePatientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery wherePaymentMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery wherePaymentReceivedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery wherePaymentStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereReceptionistId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereReturnedLabResultId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereReturnedRadiologyResultId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereScheduledDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereScheduledTime($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereSurgeryCost($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereSurgeryDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereSurgeryDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereSurgeryType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Surgery whereUuid($value)
 */
	class Surgery extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $surgery_id
 * @property string|null $file_type
 * @property string $file_path
 * @property string $file_name
 * @property string|null $mime_type
 * @property int|null $file_size
 * @property string|null $description
 * @property int|null $uploaded_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read mixed $file_size_formatted
 * @property-read mixed $file_url
 * @property-read \App\Models\Surgery $surgery
 * @property-read \App\Models\User|null $uploadedBy
 * @method static \Database\Factories\SurgeryFileFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|SurgeryFile newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SurgeryFile newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SurgeryFile query()
 * @method static \Illuminate\Database\Eloquent\Builder|SurgeryFile whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SurgeryFile whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SurgeryFile whereFileName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SurgeryFile whereFilePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SurgeryFile whereFileSize($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SurgeryFile whereFileType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SurgeryFile whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SurgeryFile whereMimeType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SurgeryFile whereSurgeryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SurgeryFile whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SurgeryFile whereUploadedBy($value)
 */
	class SurgeryFile extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $journal_entry_id
 * @property int $patient_id
 * @property int $transplant_doctor_id
 * @property int|null $created_by
 * @property \Illuminate\Support\Carbon $appointment_date
 * @property \Illuminate\Support\Carbon|null $appointment_day
 * @property int|null $daily_number
 * @property \Illuminate\Support\Carbon|null $completed_at
 * @property string $status
 * @property string|null $reason
 * @property string|null $notes
 * @property string $consultation_fee
 * @property string $discount
 * @property string $payment_status
 * @property string $amount_paid
 * @property string|null $payment_method
 * @property \Illuminate\Support\Carbon|null $payment_date
 * @property int|null $payment_received_by
 * @property int|null $financial_account_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AccountingTransaction> $accountingTransactionsViaLinks
 * @property-read int|null $accounting_transactions_via_links_count
 * @property-read \App\Models\User|null $createdBy
 * @property-read \App\Models\FinancialAccount|null $financialAccount
 * @property-read float $remaining_balance
 * @property-read \App\Models\JournalEntry|null $journalEntry
 * @property-read \App\Models\Patient $patient
 * @property-read \App\Models\User|null $paymentReceivedBy
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ServiceAccountingLink> $serviceAccountingLinks
 * @property-read int|null $service_accounting_links_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\TransplantServiceRecord> $serviceRecords
 * @property-read int|null $service_records_count
 * @property-read \App\Models\User $transplantDoctor
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment cancelled()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment completed()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment forDoctor($doctorId)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment inProgress()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment query()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment scheduled()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment whereAmountPaid($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment whereAppointmentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment whereAppointmentDay($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment whereCompletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment whereConsultationFee($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment whereDailyNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment whereDiscount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment whereFinancialAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment whereJournalEntryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment wherePatientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment wherePaymentMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment wherePaymentReceivedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment wherePaymentStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment whereReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment whereTransplantDoctorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantAppointment whereUpdatedAt($value)
 */
	class TransplantAppointment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $service_name
 * @property string $price
 * @property string $status
 * @property int $created_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \App\Models\User $creator
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\TransplantServiceRecord> $serviceRecords
 * @property-read int|null $service_records_count
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantService active()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantService inactive()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantService newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantService newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantService onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantService query()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantService whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantService whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantService whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantService whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantService wherePrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantService whereServiceName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantService whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantService whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantService withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantService withoutTrashed()
 */
	class TransplantService extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $transplant_service_record_id
 * @property int $transplant_service_id
 * @property string $service_price
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\TransplantServiceRecord $serviceRecord
 * @property-read \App\Models\TransplantService $transplantService
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceItem newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceItem newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceItem query()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceItem whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceItem whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceItem whereServicePrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceItem whereTransplantServiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceItem whereTransplantServiceRecordId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceItem whereUpdatedAt($value)
 */
	class TransplantServiceItem extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $patient_id
 * @property int|null $transplant_doctor_id
 * @property int|null $transplant_appointment_id
 * @property string $subtotal
 * @property string $discount
 * @property string $total_amount
 * @property string $amount_paid
 * @property string $remaining_balance
 * @property string $payment_status
 * @property int|null $financial_account_id
 * @property \Illuminate\Support\Carbon|null $payment_date
 * @property int|null $collected_by
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \App\Models\User|null $collectedBy
 * @property-read \App\Models\FinancialAccount|null $financialAccount
 * @property-read \App\Models\Patient $patient
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\TransplantServiceItem> $serviceItems
 * @property-read int|null $service_items_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\TransplantService> $services
 * @property-read int|null $services_count
 * @property-read \App\Models\TransplantAppointment|null $transplantAppointment
 * @property-read \App\Models\User|null $transplantDoctor
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord forDoctor($doctorId)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord paid()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord partial()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord query()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord unpaid()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord whereAmountPaid($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord whereCollectedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord whereDiscount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord whereFinancialAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord wherePatientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord wherePaymentStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord whereRemainingBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord whereSubtotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord whereTransplantAppointmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord whereTransplantDoctorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|TransplantServiceRecord withoutTrashed()
 */
	class TransplantServiceRecord extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $type_name
 * @property string $status
 * @property int|null $created_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User|null $creator
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Medicine> $medicines
 * @property-read int|null $medicines_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PharmacySale> $pharmacySales
 * @property-read int|null $pharmacy_sales_count
 * @method static \Illuminate\Database\Eloquent\Builder|TypeOfMedicine active()
 * @method static \Illuminate\Database\Eloquent\Builder|TypeOfMedicine inactive()
 * @method static \Illuminate\Database\Eloquent\Builder|TypeOfMedicine newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|TypeOfMedicine newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|TypeOfMedicine query()
 * @method static \Illuminate\Database\Eloquent\Builder|TypeOfMedicine whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TypeOfMedicine whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TypeOfMedicine whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TypeOfMedicine whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TypeOfMedicine whereTypeName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|TypeOfMedicine whereUpdatedAt($value)
 */
	class TypeOfMedicine extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $role
 * @property string $status
 * @property string|null $consultation_fee
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property mixed $password
 * @property string|null $remember_token
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \App\Models\Doctor|null $doctor
 * @property-read \App\Models\HRStaff|null $hrStaff
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Notification> $notifications
 * @property-read int|null $notifications_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Spatie\Permission\Models\Permission> $permissions
 * @property-read int|null $permissions_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Spatie\Permission\Models\Role> $roles
 * @property-read int|null $roles_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Laravel\Sanctum\PersonalAccessToken> $tokens
 * @property-read int|null $tokens_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Notification> $unreadNotifications
 * @property-read int|null $unread_notifications_count
 * @method static \Database\Factories\UserFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|User newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|User newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|User onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|User permission($permissions, $without = false)
 * @method static \Illuminate\Database\Eloquent\Builder|User query()
 * @method static \Illuminate\Database\Eloquent\Builder|User role($roles, $guard = null, $without = false)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereConsultationFee($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereEmailVerifiedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User wherePassword($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereRememberToken($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereRole($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|User withoutPermission($permissions)
 * @method static \Illuminate\Database\Eloquent\Builder|User withoutRole($roles, $guard = null)
 * @method static \Illuminate\Database\Eloquent\Builder|User withoutTrashed()
 */
	class User extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $user_id
 * @property string $noteable_type
 * @property int $noteable_id
 * @property string $file_path
 * @property string|null $file_type
 * @property int|null $duration
 * @property string|null $transcription
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read mixed $duration_formatted
 * @property-read mixed $file_url
 * @property-read \Illuminate\Database\Eloquent\Model|\Eloquent $noteable
 * @property-read \App\Models\User $user
 * @method static \Database\Factories\VoiceNoteFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|VoiceNote newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|VoiceNote newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|VoiceNote onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|VoiceNote query()
 * @method static \Illuminate\Database\Eloquent\Builder|VoiceNote whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VoiceNote whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VoiceNote whereDuration($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VoiceNote whereFilePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VoiceNote whereFileType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VoiceNote whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VoiceNote whereNoteableId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VoiceNote whereNoteableType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VoiceNote whereTranscription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VoiceNote whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VoiceNote whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|VoiceNote withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|VoiceNote withoutTrashed()
 */
	class VoiceNote extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string|null $type
 * @property int $capacity
 * @property string $price_per_day
 * @property int $occupied_beds
 * @property string|null $location
 * @property string|null $description
 * @property int $is_active
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Admission> $activeAdmissions
 * @property-read int|null $active_admissions_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Admission> $admissions
 * @property-read int|null $admissions_count
 * @property-read int $available_beds
 * @property-read float $occupancy_percentage
 * @method static \Database\Factories\WardFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Ward newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Ward newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Ward query()
 * @method static \Illuminate\Database\Eloquent\Builder|Ward whereCapacity($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Ward whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Ward whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Ward whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Ward whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Ward whereLocation($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Ward whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Ward whereOccupiedBeds($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Ward wherePricePerDay($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Ward whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Ward whereUpdatedAt($value)
 */
	class Ward extends \Eloquent {}
}

