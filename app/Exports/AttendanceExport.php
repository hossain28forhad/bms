<?php

namespace App\Exports;

use App\Models\Attendance;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class AttendanceExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(
        private readonly array $filters = []
    ) {}

    public function query(): Builder
    {
        return Attendance::query()
            ->with(['employee.department', 'markedBy'])
            ->when($this->filters['date'] ?? null, function ($query, $date) {
                $query->whereDate('attendance_date', $date);
            })
            ->when($this->filters['date_from'] ?? null, function ($query, $date) {
                $query->whereDate('attendance_date', '>=', $date);
            })
            ->when($this->filters['date_to'] ?? null, function ($query, $date) {
                $query->whereDate('attendance_date', '<=', $date);
            })
            ->when($this->filters['status'] ?? null, function ($query, $status) {
                $query->where('status', $status);
            })
            ->orderByDesc('attendance_date')
            ->orderBy('employee_id');
    }

    public function headings(): array
    {
        return [
            'Employee Code',
            'Employee Name',
            'Department',
            'Attendance Date',
            'Status',
            'Check In',
            'Check Out',
            'Remarks',
            'Marked By',
        ];
    }

    public function map($attendance): array
    {
        return [
            $attendance->employee?->employee_code,
            $attendance->employee?->name,
            $attendance->employee?->department?->name,
            $attendance->attendance_date?->format('Y-m-d'),
            $attendance->status,
            $attendance->check_in,
            $attendance->check_out,
            $attendance->remarks,
            $attendance->markedBy?->name,
        ];
    }
}
