<?php

namespace App\Services;

use App\Models\Admission;
use App\Models\Appointment;
use App\Models\EmergencyBilling;
use App\Models\LabRequest;
use App\Models\PharmacySale;
use App\Models\RadiologyRequest;
use App\Models\Surgery;
use App\Models\TransplantAppointment;
use App\Models\TransplantServiceRecord;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Accrual-basis revenue (matches Accounting → Income Statement service totals).
 */
class AccrualRevenueService
{
    public function __construct(
        protected AdmissionBillingService $admissionBillingService
    ) {
    }

    /**
     * @return array{total: float, cash_collected: float, breakdown: array<string, float>, streams: Collection}
     */
    public function summarize(Carbon $startDate, Carbon $endDate): array
    {
        $start = $startDate->copy()->startOfDay();
        $end = $endDate->copy()->endOfDay();

        $metrics = [
            'Appointments' => $this->appointmentRevenue($start, $end),
            'Transplant Appointments' => $this->transplantAppointmentRevenue($start, $end),
            'Laboratory' => $this->labRevenue($start, $end),
            'Radiology' => $this->radiologyRevenue($start, $end),
            'Surgery' => $this->surgeryRevenue($start, $end),
            'Admissions' => $this->admissionRevenue($start, $end),
            'Pharmacy' => $this->pharmacyRevenue($start, $end),
            'Emergency' => $this->emergencyRevenue($start, $end),
            'Transplant Services' => $this->transplantServiceRevenue($start, $end),
        ];

        $breakdown = collect($metrics)
            ->mapWithKeys(fn (array $row, string $label) => [$label => round((float) ($row['accrual'] ?? 0), 2)])
            ->filter(fn ($amount) => $amount > 0.0005)
            ->sortDesc()
            ->all();

        $total = round(array_sum($breakdown), 2);
        $cashCollected = round(collect($metrics)->sum(fn (array $row) => (float) ($row['paid'] ?? 0)), 2);
        $unpaidRevenue = round(max(0, $total - $cashCollected), 2);
        $streams = $this->buildStreams($breakdown, $total);

        return [
            'total' => $total,
            'cash_collected' => $cashCollected,
            'unpaid_revenue' => $unpaidRevenue,
            'breakdown' => $breakdown,
            'streams' => $streams,
        ];
    }

    /**
     * @return array{paid: float, accrual: float}
     */
    protected function revenueMetrics(float $paid, float $unpaid, float $partial): array
    {
        $paid = max(0, $paid);
        $unpaid = max(0, $unpaid);
        $partial = max(0, $partial);

        return [
            'paid' => round($paid, 2),
            'accrual' => round($paid + $unpaid + $partial, 2),
        ];
    }

    /**
     * @return array{paid: float, accrual: float}
     */
    protected function appointmentRevenue(Carbon $start, Carbon $end): array
    {
        $paid = 0.0;
        $unpaid = 0.0;
        $partial = 0.0;

        $appointments = Appointment::whereBetween('appointment_date', [$start, $end])
            ->where(function ($q) {
                $q->where('status', '!=', Appointment::STATUS_CANCELLED)
                    ->orWhere(function ($subQ) {
                        $subQ->where('status', Appointment::STATUS_CANCELLED)
                            ->whereNotIn('payment_status', ['Unpaid', 'Partial']);
                    });
            })
            ->with('doctor')
            ->get();

        foreach ($appointments as $appointment) {
            if ($appointment->is_free) {
                continue;
            }

            $fee = (float) ($appointment->consultation_fee ?? 0);
            if ($fee <= 0 && $appointment->doctor) {
                $fee = (float) ($appointment->doctor->consultation_fee ?? 0);
            }
            if ($fee <= 0) {
                continue;
            }

            $net = max(0, $fee - (float) ($appointment->discount ?? 0));
            $paidAmt = (float) ($appointment->amount_paid ?? 0);
            $balance = max(0, $net - $paidAmt);
            $paid += $paidAmt;
            if ($balance > 0) {
                if ($paidAmt > 0) {
                    $partial += $balance;
                } else {
                    $unpaid += $balance;
                }
            }
        }

        return $this->revenueMetrics($paid, $unpaid, $partial);
    }

    /**
     * @return array{paid: float, accrual: float}
     */
    protected function transplantAppointmentRevenue(Carbon $start, Carbon $end): array
    {
        if (! Schema::hasTable('transplant_appointments')) {
            return $this->revenueMetrics(0, 0, 0);
        }

        $paid = 0.0;
        $unpaid = 0.0;
        $partial = 0.0;

        $rows = TransplantAppointment::whereBetween('appointment_date', [$start, $end])
            ->where(function ($q) {
                $q->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                    ->orWhere(function ($subQ) {
                        $subQ->where('status', TransplantAppointment::STATUS_CANCELLED)
                            ->where('payment_status', 'Paid');
                    });
            })
            ->get();

        foreach ($rows as $row) {
            $net = max(0, (float) ($row->consultation_fee ?? 0) - (float) ($row->discount ?? 0));
            if ($net <= 0) {
                continue;
            }
            $paidAmt = (float) ($row->amount_paid ?? 0);
            $balance = max(0, $net - $paidAmt);
            $paid += $paidAmt;
            if ($balance > 0) {
                if ($paidAmt > 0) {
                    $partial += $balance;
                } else {
                    $unpaid += $balance;
                }
            }
        }

        return $this->revenueMetrics($paid, $unpaid, $partial);
    }

    /**
     * @return array{paid: float, accrual: float}
     */
    protected function labRevenue(Carbon $start, Carbon $end): array
    {
        $paid = 0.0;
        $unpaid = 0.0;
        $partial = 0.0;

        $rows = LabRequest::whereBetween('created_at', [$start, $end])
            ->where('status', '!=', LabRequest::STATUS_CANCELLED)
            ->get();

        foreach ($rows as $row) {
            $net = max(0, (float) ($row->total_amount ?? 0) - (float) ($row->discount ?? 0));
            $paidAmt = (float) ($row->paid_amount ?? $row->amount_paid ?? 0);
            $balance = max(0, $net - $paidAmt);
            $paid += $paidAmt;
            if ($balance > 0) {
                if ($paidAmt > 0) {
                    $partial += $balance;
                } else {
                    $unpaid += $balance;
                }
            }
        }

        return $this->revenueMetrics($paid, $unpaid, $partial);
    }

    /**
     * @return array{paid: float, accrual: float}
     */
    protected function radiologyRevenue(Carbon $start, Carbon $end): array
    {
        $paid = 0.0;
        $unpaid = 0.0;
        $partial = 0.0;

        $rows = RadiologyRequest::whereBetween('created_at', [$start, $end])
            ->where('status', '!=', RadiologyRequest::STATUS_CANCELLED)
            ->get();

        foreach ($rows as $row) {
            $net = max(0, (float) ($row->total_amount ?? 0) - (float) ($row->discount ?? 0));
            $paidAmt = (float) ($row->amount_paid ?? 0);
            $balance = max(0, $net - $paidAmt);
            $paid += $paidAmt;
            if ($balance > 0) {
                if ($paidAmt > 0) {
                    $partial += $balance;
                } else {
                    $unpaid += $balance;
                }
            }
        }

        return $this->revenueMetrics($paid, $unpaid, $partial);
    }

    /**
     * @return array{paid: float, accrual: float}
     */
    protected function surgeryRevenue(Carbon $start, Carbon $end): array
    {
        $paid = 0.0;
        $unpaid = 0.0;
        $partial = 0.0;

        $rows = Surgery::where(function ($q) use ($start, $end) {
            $q->whereBetween('surgery_date', [$start, $end])
                ->orWhere(function ($subQ) use ($start, $end) {
                    $subQ->whereBetween('created_at', [$start, $end])
                        ->where(function ($paymentQ) {
                            $paymentQ->whereIn('payment_status', ['pending', 'partially_paid', 'unpaid'])
                                ->orWhereIn('payment_status', ['Pending', 'Partially Paid', 'Unpaid'])
                                ->orWhereNull('payment_status');
                        });
                });
        })
            ->whereNotIn('status', ['Cancelled', 'cancelled'])
            ->get();

        foreach ($rows as $row) {
            $net = max(0, (float) ($row->surgery_cost ?? $row->price ?? 0) - (float) ($row->discount ?? 0));
            $paidAmt = (float) ($row->amount_paid ?? 0);
            $balance = max(0, $net - $paidAmt);
            $paid += $paidAmt;
            if ($balance > 0) {
                if ($paidAmt > 0) {
                    $partial += $balance;
                } else {
                    $unpaid += $balance;
                }
            }
        }

        return $this->revenueMetrics($paid, $unpaid, $partial);
    }

    /**
     * @return array{paid: float, accrual: float}
     */
    protected function admissionRevenue(Carbon $start, Carbon $end): array
    {
        $paid = 0.0;
        $unpaid = 0.0;
        $partial = 0.0;

        $rows = Admission::whereBetween('admission_date', [$start, $end])->get();

        foreach ($rows as $row) {
            $billing = $this->admissionBillingService->calculateBill($row);
            $net = (float) ($billing['total_amount'] ?? 0);
            $paidAmt = (float) ($billing['amount_paid'] ?? 0);
            $balance = max(0, $net - $paidAmt);
            $paid += $paidAmt;
            if ($balance > 0) {
                if ($paidAmt > 0) {
                    $partial += $balance;
                } else {
                    $unpaid += $balance;
                }
            }
        }

        return $this->revenueMetrics($paid, $unpaid, $partial);
    }

    /**
     * @return array{paid: float, accrual: float}
     */
    protected function pharmacyRevenue(Carbon $start, Carbon $end): array
    {
        $paid = 0.0;
        $unpaid = 0.0;
        $partial = 0.0;

        $sales = PharmacySale::whereBetween('sold_at', [$start, $end])
            ->with(['invoice.payments', 'returns'])
            ->get();

        foreach ($sales as $sale) {
            $amounts = $this->pharmacySaleAmounts($sale);
            $paidAmt = (float) $amounts['paid'];
            $balance = (float) $amounts['balance'];
            $paid += $paidAmt;
            if ($balance > 0) {
                if ($paidAmt > 0) {
                    $partial += $balance;
                } else {
                    $unpaid += $balance;
                }
            }
        }

        return $this->revenueMetrics($paid, $unpaid, $partial);
    }

    /**
     * @return array{paid: float, accrual: float}
     */
    protected function emergencyRevenue(Carbon $start, Carbon $end): array
    {
        if (! Schema::hasTable('emergency_billings')) {
            return $this->revenueMetrics(0, 0, 0);
        }

        $paid = 0.0;
        $unpaid = 0.0;
        $partial = 0.0;

        $rows = EmergencyBilling::whereBetween('created_at', [$start, $end])->get();

        foreach ($rows as $row) {
            $net = (float) ($row->total_amount ?? 0);
            $paidAmt = (float) ($row->amount_paid ?? 0);
            $balance = max(0, $net - $paidAmt);
            $paid += $paidAmt;
            if ($balance > 0) {
                if ($paidAmt > 0) {
                    $partial += $balance;
                } else {
                    $unpaid += $balance;
                }
            }
        }

        return $this->revenueMetrics($paid, $unpaid, $partial);
    }

    /**
     * @return array{paid: float, accrual: float}
     */
    protected function transplantServiceRevenue(Carbon $start, Carbon $end): array
    {
        if (! Schema::hasTable('transplant_service_records')) {
            return $this->revenueMetrics(0, 0, 0);
        }

        $paid = 0.0;
        $unpaid = 0.0;
        $partial = 0.0;

        $rows = TransplantServiceRecord::whereBetween('created_at', [$start, $end])
            ->whereNotIn('payment_status', ['Cancelled'])
            ->get();

        foreach ($rows as $row) {
            $net = (float) ($row->total_amount ?? 0);
            if ($net <= 0) {
                continue;
            }
            $paidAmt = (float) ($row->amount_paid ?? 0);
            $balance = max(0, $net - $paidAmt);
            $paid += $paidAmt;
            if ($balance > 0) {
                if ($paidAmt > 0) {
                    $partial += $balance;
                } else {
                    $unpaid += $balance;
                }
            }
        }

        return $this->revenueMetrics($paid, $unpaid, $partial);
    }

    /**
     * @param  array<string, float>  $breakdown
     */
    protected function buildStreams(array $breakdown, float $total): Collection
    {
        $meta = [
            'Pharmacy' => ['icon' => 'fa-pills', 'color' => 'emerald'],
            'Surgery' => ['icon' => 'fa-procedures', 'color' => 'blue'],
            'Laboratory' => ['icon' => 'fa-flask', 'color' => 'cyan'],
            'Radiology' => ['icon' => 'fa-x-ray', 'color' => 'indigo'],
            'Appointments' => ['icon' => 'fa-calendar-check', 'color' => 'violet'],
            'Transplant Appointments' => ['icon' => 'fa-calendar-plus', 'color' => 'purple'],
            'Admissions' => ['icon' => 'fa-bed', 'color' => 'sky'],
            'Emergency' => ['icon' => 'fa-ambulance', 'color' => 'rose'],
            'Transplant Services' => ['icon' => 'fa-cut', 'color' => 'fuchsia'],
        ];

        return collect($breakdown)->map(function ($amount, $label) use ($meta, $total) {
            $info = $meta[$label] ?? ['icon' => 'fa-circle', 'color' => 'gray'];

            return [
                'label' => $label,
                'amount' => (float) $amount,
                'icon' => $info['icon'],
                'color' => $info['color'],
                'percentage' => $total > 0 ? round(($amount / $total) * 100, 1) : 0,
            ];
        })->values();
    }

    /**
     * @return array{total: float, discount: float, net: float, paid: float, balance: float}
     */
    protected function pharmacySaleAmounts(PharmacySale $sale): array
    {
        $storedAmount = (float) ($sale->total_amount ?? 0);
        $discount = (float) ($sale->discount ?? 0);

        if (($sale->sale_type ?? null) === 'walk-in') {
            $totalAmount = $storedAmount + $discount;
            $netAmount = $storedAmount;
            $paidAmount = $storedAmount;
            $balanceAmount = 0.0;
        } else {
            $totalAmount = $storedAmount;
            $paidAmount = max(0, $totalAmount - $discount);

            if ($sale->invoice) {
                $invoice = $sale->invoice;
                $invoiceSubtotal = (float) ($invoice->subtotal ?? 0);
                $invoiceDiscount = 0.0;

                if ($invoice->relationLoaded('payments')) {
                    $invoiceDiscount = (float) ($invoice->payments->sum('discount') ?? 0);
                } else {
                    $invoiceDiscount = (float) $invoice->payments()->sum('discount');
                }

                if ($invoiceDiscount <= 0 && (float) ($invoice->discount ?? 0) > 0) {
                    $invoiceDiscount = (float) $invoice->discount;
                }

                if ($invoiceDiscount > 0 && $invoiceSubtotal > 0) {
                    $discount = ($totalAmount / $invoiceSubtotal) * $invoiceDiscount;
                } else {
                    $discount = 0.0;
                }

                $invoiceGrandTotal = (float) ($invoice->grand_total ?? 0);
                $invoiceNetTotal = max(0, $invoiceGrandTotal - $invoiceDiscount);
                $invoiceAmountPaid = (float) ($invoice->amount_paid ?? 0);

                if ($invoiceAmountPaid > 0 && $invoiceNetTotal > 0 && $invoiceSubtotal > 0) {
                    $baseNetForLine = ($totalAmount / $invoiceSubtotal) * $invoiceNetTotal;
                    $paymentRatio = $invoiceAmountPaid / max($invoiceNetTotal, 0.01);
                    $paidAmount = $baseNetForLine * $paymentRatio;
                } else {
                    $paidAmount = 0.0;
                }
            }

            $netAmount = max(0, $totalAmount - $discount);
            $paidAmount = min($paidAmount, $netAmount);
            $balanceAmount = max(0, $netAmount - $paidAmount);
        }

        return $this->applyPharmacySaleReturns($sale, [
            'total' => $totalAmount,
            'discount' => $discount,
            'net' => $netAmount,
            'paid' => $paidAmount,
            'balance' => $balanceAmount,
        ]);
    }

    /**
     * @param  array{total: float, discount: float, net: float, paid: float, balance: float}  $amounts
     * @return array{total: float, discount: float, net: float, paid: float, balance: float}
     */
    protected function applyPharmacySaleReturns(PharmacySale $sale, array $amounts): array
    {
        if (! $sale->relationLoaded('returns') || $sale->returns->isEmpty()) {
            return $amounts;
        }

        $returnAmount = (float) $sale->returns->sum('total_amount');
        if ($returnAmount <= 0) {
            return $amounts;
        }

        $paidAmount = (float) $amounts['paid'];
        $balanceAmount = (float) $amounts['balance'];
        $fromPaid = min($returnAmount, $paidAmount);
        $paidAmount -= $fromPaid;
        $remainder = $returnAmount - $fromPaid;
        if ($remainder > 0) {
            $fromBalance = min($remainder, $balanceAmount);
            $balanceAmount -= $fromBalance;
        }

        $amounts['paid'] = $paidAmount;
        $amounts['balance'] = $balanceAmount;
        $amounts['net'] = max(0, (float) $amounts['net'] - $returnAmount);

        return $amounts;
    }

    /**
     * Line-level accrual revenue for financial reports (matches summarize() totals).
     */
    public function revenueDetailLines(Carbon $startDate, Carbon $endDate): Collection
    {
        $start = $startDate->copy()->startOfDay();
        $end = $endDate->copy()->endOfDay();
        $lines = collect();

        $appointments = Appointment::whereBetween('appointment_date', [$start, $end])
            ->where(function ($q) {
                $q->where('status', '!=', Appointment::STATUS_CANCELLED)
                    ->orWhere(function ($subQ) {
                        $subQ->where('status', Appointment::STATUS_CANCELLED)
                            ->whereNotIn('payment_status', ['Unpaid', 'Partial']);
                    });
            })
            ->with(['patient', 'doctor'])
            ->get();

        foreach ($appointments as $appointment) {
            if ($appointment->is_free) {
                continue;
            }

            $fee = (float) ($appointment->consultation_fee ?? 0);
            if ($fee <= 0 && $appointment->doctor) {
                $fee = (float) ($appointment->doctor->consultation_fee ?? 0);
            }

            $net = max(0, $fee - (float) ($appointment->discount ?? 0));
            if ($net <= 0.0005) {
                continue;
            }

            $lines->push($this->formatRevenueDetailLine(
                'Appointment',
                'Appointments',
                'APT-' . ($appointment->global_appointment_code ?? $appointment->id),
                $appointment->appointment_date,
                'Appointment consultation',
                $appointment->patient ? trim($appointment->patient->first_name . ' ' . $appointment->patient->last_name) : 'N/A',
                $net,
                $appointment->payment_method ?? 'N/A',
                $appointment->payment_status ?? 'Unpaid',
                $appointment->id
            ));
        }

        if (Schema::hasTable('transplant_appointments')) {
            $transplantAppointments = TransplantAppointment::whereBetween('appointment_date', [$start, $end])
                ->where(function ($q) {
                    $q->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                        ->orWhere(function ($subQ) {
                            $subQ->where('status', TransplantAppointment::STATUS_CANCELLED)
                                ->where('payment_status', 'Paid');
                        });
                })
                ->with('patient')
                ->get();

            foreach ($transplantAppointments as $row) {
                $net = max(0, (float) ($row->consultation_fee ?? 0) - (float) ($row->discount ?? 0));
                if ($net <= 0.0005) {
                    continue;
                }

                $lines->push($this->formatRevenueDetailLine(
                    'Transplant Appointment',
                    'Transplant Appointments',
                    'TX-APT-' . $row->id,
                    $row->appointment_date,
                    'Transplant appointment',
                    $row->patient ? trim($row->patient->first_name . ' ' . $row->patient->last_name) : 'N/A',
                    $net,
                    $row->payment_method ?? 'N/A',
                    $row->payment_status ?? 'Unpaid',
                    $row->id
                ));
            }
        }

        $labRequests = LabRequest::whereBetween('created_at', [$start, $end])
            ->where('status', '!=', LabRequest::STATUS_CANCELLED)
            ->with('patient')
            ->get();

        foreach ($labRequests as $row) {
            $net = max(0, (float) ($row->total_amount ?? 0) - (float) ($row->discount ?? 0));
            if ($net <= 0.0005) {
                continue;
            }

            $lines->push($this->formatRevenueDetailLine(
                'Lab Request',
                'Laboratory',
                'LAB-' . $row->id,
                $row->created_at,
                'Laboratory request #' . $row->id,
                $row->patient ? trim($row->patient->first_name . ' ' . $row->patient->last_name) : 'N/A',
                $net,
                $row->payment_method ?? 'N/A',
                $row->payment_status ?? 'Unpaid',
                $row->id
            ));
        }

        $radiologyRequests = RadiologyRequest::whereBetween('created_at', [$start, $end])
            ->where('status', '!=', RadiologyRequest::STATUS_CANCELLED)
            ->with('patient')
            ->get();

        foreach ($radiologyRequests as $row) {
            $net = max(0, (float) ($row->total_amount ?? 0) - (float) ($row->discount ?? 0));
            if ($net <= 0.0005) {
                continue;
            }

            $lines->push($this->formatRevenueDetailLine(
                'Radiology Request',
                'Radiology',
                $row->request_number ?? ('RAD-' . $row->id),
                $row->created_at,
                'Radiology request #' . $row->id,
                $row->patient ? trim($row->patient->first_name . ' ' . $row->patient->last_name) : 'N/A',
                $net,
                'N/A',
                $row->payment_status ?? 'Unpaid',
                $row->id
            ));
        }

        $surgeries = Surgery::where(function ($q) use ($start, $end) {
            $q->whereBetween('surgery_date', [$start, $end])
                ->orWhere(function ($subQ) use ($start, $end) {
                    $subQ->whereBetween('created_at', [$start, $end])
                        ->where(function ($paymentQ) {
                            $paymentQ->whereIn('payment_status', ['pending', 'partially_paid', 'unpaid'])
                                ->orWhereIn('payment_status', ['Pending', 'Partially Paid', 'Unpaid'])
                                ->orWhereNull('payment_status');
                        });
                });
        })
            ->whereNotIn('status', ['Cancelled', 'cancelled'])
            ->with('patient')
            ->get();

        foreach ($surgeries as $row) {
            $net = max(0, (float) ($row->surgery_cost ?? $row->price ?? 0) - (float) ($row->discount ?? 0));
            if ($net <= 0.0005) {
                continue;
            }

            $lines->push($this->formatRevenueDetailLine(
                'Surgery',
                'Surgery',
                $row->global_appointment_code ?? ('SUR-' . $row->id),
                $row->surgery_date ?? $row->created_at,
                'Surgery #' . $row->id,
                $row->patient ? trim($row->patient->first_name . ' ' . $row->patient->last_name) : 'N/A',
                $net,
                'N/A',
                $row->payment_status ?? 'Unpaid',
                $row->id
            ));
        }

        $admissions = Admission::whereBetween('admission_date', [$start, $end])->with('patient')->get();
        foreach ($admissions as $row) {
            $billing = $this->admissionBillingService->calculateBill($row);
            $net = (float) ($billing['total_amount'] ?? 0);
            if ($net <= 0.0005) {
                continue;
            }

            $lines->push($this->formatRevenueDetailLine(
                'Admission',
                'Admissions',
                'ADM-' . $row->id,
                $row->admission_date,
                'Admission #' . $row->id,
                $row->patient ? trim($row->patient->first_name . ' ' . $row->patient->last_name) : 'N/A',
                $net,
                'N/A',
                $row->payment_status ?? 'Unpaid',
                $row->id
            ));
        }

        $sales = PharmacySale::whereBetween('sold_at', [$start, $end])
            ->with(['invoice.payments', 'returns', 'customer'])
            ->get();

        foreach ($sales as $sale) {
            $amounts = $this->pharmacySaleAmounts($sale);
            $net = (float) ($amounts['net'] ?? 0);
            if ($net <= 0.0005) {
                continue;
            }

            $lines->push($this->formatRevenueDetailLine(
                'Pharmacy Sale',
                'Pharmacy',
                'PHS-' . $sale->id,
                $sale->sold_at,
                'Pharmacy sale #' . $sale->id,
                $sale->customer?->name ?? ($sale->customer_name ?? 'Walk-in'),
                $net,
                $sale->payment_method ?? 'N/A',
                $sale->sale_type === 'walk-in' ? 'Paid' : ($sale->invoice?->payment_status ?? 'Unpaid'),
                $sale->id
            ));
        }

        if (Schema::hasTable('emergency_billings')) {
            $emergencyRows = EmergencyBilling::whereBetween('created_at', [$start, $end])->with('patient')->get();
            foreach ($emergencyRows as $row) {
                $net = (float) ($row->total_amount ?? 0);
                if ($net <= 0.0005) {
                    continue;
                }

                $lines->push($this->formatRevenueDetailLine(
                    'Emergency Billing',
                    'Emergency',
                    'EMG-' . $row->id,
                    $row->created_at,
                    'Emergency billing #' . $row->id,
                    $row->patient ? trim($row->patient->first_name . ' ' . $row->patient->last_name) : 'N/A',
                    $net,
                    'N/A',
                    $row->payment_status ?? 'Unpaid',
                    $row->id
                ));
            }
        }

        if (Schema::hasTable('transplant_service_records')) {
            $transplantServices = TransplantServiceRecord::whereBetween('created_at', [$start, $end])
                ->whereNotIn('payment_status', ['Cancelled'])
                ->with('patient')
                ->get();

            foreach ($transplantServices as $row) {
                $net = (float) ($row->total_amount ?? 0);
                if ($net <= 0.0005) {
                    continue;
                }

                $lines->push($this->formatRevenueDetailLine(
                    'Transplant Service',
                    'Transplant Services',
                    'TX-SVC-' . $row->id,
                    $row->created_at,
                    'Transplant service #' . $row->id,
                    $row->patient ? trim($row->patient->first_name . ' ' . $row->patient->last_name) : 'N/A',
                    $net,
                    'N/A',
                    $row->payment_status ?? 'Unpaid',
                    $row->id
                ));
            }
        }

        return $lines->sortByDesc('transaction_date')->values();
    }

    /**
     * @param  \Carbon\CarbonInterface|\DateTimeInterface|string  $date
     */
    protected function formatRevenueDetailLine(
        string $type,
        string $sourceType,
        string $transactionNumber,
        $date,
        string $description,
        string $customer,
        float $amount,
        string $paymentMethod,
        string $status,
        int|string $id
    ): array {
        $dateValue = $date instanceof \Carbon\CarbonInterface
            ? $date
            : Carbon::parse($date);

        return [
            'type' => $type,
            'transaction_number' => $transactionNumber,
            'transaction_date' => $dateValue->format('Y-m-d'),
            'description' => $description,
            'source_type' => $sourceType,
            'customer' => $customer,
            'amount' => round($amount, 2),
            'payment_method' => $paymentMethod,
            'account' => 'N/A',
            'status' => $status,
            'id' => $id,
        ];
    }
}
