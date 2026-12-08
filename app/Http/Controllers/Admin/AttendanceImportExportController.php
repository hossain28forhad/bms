<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Imports\AttendanceImport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;
use App\Exports\AttendanceExport;
use App\Models\Attendance;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Validation\Rule;

class AttendanceImportExportController extends Controller
{
    public function import(Request $request): JsonResponse
    {
        abort_unless(
            $request->user()->can('attendance.create'),
            403
        );

        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:xlsx,xls,csv,txt',
                'max:10240',
            ],
        ]);

        $import = new AttendanceImport($request->user()->id);

        try {
            Excel::import($import, $validated['file']);

            return response()->json([
                'success' => true,
                'message' => 'Attendance import completed.',
                'imported' => $import->imported,
                'skipped' => $import->skipped,
                'errors' => $import->errors,
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Unable to import the file. Please check the file format and try again.',
            ], 422);
        }
    }

    public function exportExcel(Request $request)
    {
        abort_unless($request->user()->can('attendance.view'), 403);

        $filters = $request->validate([
            'date' => ['nullable', 'date'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'status' => ['nullable', Rule::in(\App\Models\Attendance::STATUSES)],
        ]);

        return Excel::download(
            new AttendanceExport($filters),
            'attendance-' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    public function exportCsv(Request $request)
    {
        abort_unless($request->user()->can('attendance.view'), 403);

        $filters = $request->validate([
            'date' => ['nullable', 'date'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'status' => ['nullable', Rule::in(\App\Models\Attendance::STATUSES)],
        ]);

        return Excel::download(
            new AttendanceExport($filters),
            'attendance-' . now()->format('Y-m-d') . '.csv',
            \Maatwebsite\Excel\Excel::CSV
        );
    }


    public function exportPdf(Request $request)
    {
        abort_unless($request->user()->can('attendance.view'), 403);

        $filters = $request->validate([
            'date' => ['nullable', 'date'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'status' => ['nullable', \Illuminate\Validation\Rule::in(Attendance::STATUSES)],
        ]);

        $attendances = Attendance::with(['employee.department', 'markedBy'])
            ->when($filters['date'] ?? null, function ($query, $date) {
                $query->whereDate('attendance_date', $date);
            })
            ->when($filters['date_from'] ?? null, function ($query, $date) {
                $query->whereDate('attendance_date', '>=', $date);
            })
            ->when($filters['date_to'] ?? null, function ($query, $date) {
                $query->whereDate('attendance_date', '<=', $date);
            })
            ->when($filters['status'] ?? null, function ($query, $status) {
                $query->where('status', $status);
            })
            ->orderByDesc('attendance_date')
            ->orderBy('employee_id')
            ->get();

        $pdf = Pdf::loadView('admin.attendances.pdf', compact('attendances', 'filters'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('attendance-' . now()->format('Y-m-d') . '.pdf');
    }
}
