<?php

namespace App\Http\Requests;

use App\Models\Attendance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('attendance.create') ?? false;
    }

    public function rules(): array
    {
        $attendance = $this->route('attendance');

        return [
            'employee_id' => [
                'required',
                'integer',
                'exists:employees,id',
            ],
            'attendance_date' => [
                'required',
                'date',
                Rule::unique('attendances', 'attendance_date')
                    ->where('employee_id', $this->input('employee_id'))
                    ->ignore($attendance?->id),
            ],
            'status' => [
                'required',
                Rule::in(Attendance::STATUSES),
            ],
            'check_in' => [
                'nullable',
                'date_format:H:i',
            ],
            'check_out' => [
                'nullable',
                'date_format:H:i',
                'after_or_equal:check_in',
            ],
            'remarks' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }
}
