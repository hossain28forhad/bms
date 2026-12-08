<?php

namespace App\Imports;

use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Row;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

class AttendanceImport implements
    OnEachRow,
    WithHeadingRow,
    WithChunkReading,
    SkipsEmptyRows
{
    public int $imported = 0;

    public int $skipped = 0;

    public array $errors = [];

    public function __construct(
        private readonly int $userId
    ) {}

    public function onRow(Row $row): void
    {
        $rowNumber = $row->getIndex();
        $data = $row->toArray();

        if (empty(array_filter($data, fn ($value) => $value !== null && $value !== ''))) {
            return;
        }

        $data['employee_code'] = trim((string) ($data['employee_code'] ?? ''));

        try {
            // Convert Excel date and time values.
            if (isset($data['attendance_date']) && is_numeric($data['attendance_date'])) {
                $data['attendance_date'] = ExcelDate::excelToDateTimeObject(
                    (float) $data['attendance_date']
                )->format('Y-m-d');
            }

            foreach (['check_in', 'check_out'] as $field) {
                if (isset($data[$field]) && is_numeric($data[$field])) {
                    $data[$field] = ExcelDate::excelToDateTimeObject(
                        (float) $data[$field]
                    )->format('H:i');
                } elseif (! empty($data[$field])) {
                    $data[$field] = Carbon::parse($data[$field])->format('H:i');
                }
            }

            $validator = Validator::make($data, [
                'employee_code' => ['required', 'string', 'max:50', 'exists:employees,employee_code'],
                'attendance_date' => ['required', 'date'],
                'status' => ['required', Rule::in(Attendance::STATUSES)],
                'check_in' => ['nullable', 'date_format:H:i'],
                'check_out' => ['nullable', 'date_format:H:i'],
                'remarks' => ['nullable', 'string', 'max:5000'],
            ]);

            if ($validator->fails()) {
                $this->skipRow($rowNumber, $validator->errors()->all());
                return;
            }

            if (
                ! empty($data['check_in']) &&
                ! empty($data['check_out']) &&
                $data['check_out'] < $data['check_in']
            ) {
                $this->skipRow($rowNumber, ['Check-out time cannot be earlier than check-in time.']);
                return;
            }

            $employee = Employee::where('employee_code', $data['employee_code'])->first();

            $date = Carbon::parse($data['attendance_date'])->format('Y-m-d');

            $exists = Attendance::where('employee_id', $employee->id)
                ->whereDate('attendance_date', $date)
                ->exists();

            if ($exists) {
                $this->skipRow($rowNumber, ['Attendance already exists for this employee and date.']);
                return;
            }

            DB::transaction(function () use ($data, $employee, $date) {
                Attendance::create([
                    'employee_id' => $employee->id,
                    'attendance_date' => $date,
                    'status' => $data['status'],
                    'check_in' => $data['check_in'] ?: null,
                    'check_out' => $data['check_out'] ?: null,
                    'remarks' => $data['remarks'] ?? null,
                    'marked_by' => $this->userId,
                ]);
            });

            $this->imported++;

        } catch (Throwable $e) {
            $this->skipRow($rowNumber, ['Import failed: ' . $e->getMessage()]);
        }
    }

    private function skipRow(int $rowNumber, array $messages): void
    {
        $this->skipped++;

        $this->errors[] = [
            'row' => $rowNumber,
            'messages' => $messages,
        ];
    }

    public function chunkSize(): int
    {
        return 500;
    }
}
