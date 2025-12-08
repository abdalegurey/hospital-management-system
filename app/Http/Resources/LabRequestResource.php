<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LabRequestResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lab_status' => $this->lab_status,
            'result' => [
                'lab_results' => $this->labResults->map(function ($result) {
                    return [
                        'test_name' => $result->labTest->test_name ?? 'N/A',
                        'result_value' => $result->result_value,
                        'normal_range' => $result->normal_range,
                        'status' => $result->status,
                        'notes' => $result->notes,
                    ];
                }),
                'result_summary' => $this->result_summary,
                'result_file_path' => $this->result_file_path,
            ],
            'processed_by' => $this->labTechnician ? $this->labTechnician->name : null,
            'processed_date' => $this->processed_date ? $this->processed_date->format('Y-m-d H:i:s') : null,
            'status' => $this->getReturnedLabResultStatus(), // 'served' or 'unserved'
            'patient' => [
                'id' => $this->patient_id,
                'name' => $this->patient->first_name . ' ' . $this->patient->last_name,
                'phone' => $this->patient->phone,
            ],
            'actions_available' => $this->getAvailableDoctorActions(),
            'pdf_url' => route('lab-requests.complete-pdf', $this->id),
        ];
    }
}
