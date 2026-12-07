<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('employees.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'employee_code' => [
                'required',
                'string',
                'max:50',
                'unique:employees,employee_code',
            ],
            'name' => [
                'required',
                'string',
                'max:150',
            ],
            'department_id' => [
                'required',
                'integer',
                'exists:departments,id',
            ],
            'designation' => [
                'required',
                'string',
                'max:100',
            ],
            'phone' => [
                'nullable',
                'string',
                'max:25',
            ],
            'email' => [
                'nullable',
                'email',
                'max:150',
                'unique:employees,email',
            ],
            'joining_date' => [
                'required',
                'date',
            ],
            'employment_status' => [
                'required',
                Rule::in(['active', 'inactive']),
            ],
            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }
}