<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttendanceRequest;
use App\Http\Requests\UpdateAttendanceRequest;
use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->can('attendance.view'), 403);

        $employees = Employee::where('employment_status', 'active')
            ->orderBy('name')
            ->get(['id', 'employee_code', 'name']);

        return view('admin.attendances.index', compact('employees'));
    }

    public function data(Request $request)
    {
        abort_unless($request->user()->can('attendance.view'), 403);

        $draw = max(0, (int) $request->input('draw', 0));
        $start = max(0, (int) $request->input('start', 0));

        $length = (int) $request->input('length', 10);
        $length = $length === -1 ? 100 : min(max($length, 1), 100);

        $totalRecords = Attendance::count();

        $query = Attendance::query()
            ->with(['employee.department', 'markedBy']);

        // Search
        $search = trim((string) $request->input('search.value', ''));

        if ($search !== '') {
            $query->whereHas('employee', function ($employeeQuery) use ($search) {
                $employeeQuery->where(function ($q) use ($search) {
                    $q->where('employee_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('designation', 'like', "%{$search}%");
                });
            });
        }

        // Filters
        if ($request->filled('attendance_date')) {
            $query->whereDate(
                'attendance_date',
                $request->input('attendance_date')
            );
        }

        if ($request->filled('date_from')) {
            $query->whereDate(
                'attendance_date',
                '>=',
                $request->input('date_from')
            );
        }

        if ($request->filled('date_to')) {
            $query->whereDate(
                'attendance_date',
                '<=',
                $request->input('date_to')
            );
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $filteredRecords = (clone $query)->count();

        // Only allow known database columns for sorting.
        $sortableColumns = [
            0 => 'attendance_date',
            1 => 'employee_id',
            2 => 'status',
            3 => 'check_in',
            4 => 'check_out',
            5 => 'created_at',
        ];

        $orderColumn = (int) $request->input('order.0.column', 0);
        $orderDirection = strtolower(
            (string) $request->input('order.0.dir', 'desc')
        );

        if (! in_array($orderDirection, ['asc', 'desc'], true)) {
            $orderDirection = 'desc';
        }

        if (isset($sortableColumns[$orderColumn])) {
            $query->orderBy(
                $sortableColumns[$orderColumn],
                $orderDirection
            );
        } else {
            $query->orderByDesc('attendance_date')
                ->orderByDesc('id');
        }

        $attendances = $query
            ->skip($start)
            ->take($length)
            ->get();

        $data = $attendances->map(function (Attendance $attendance) {
            return [
                'id' => $attendance->id,
                'employee_id' => $attendance->employee_id,
                'attendance_date' => $attendance->attendance_date
                    ?->format('d M Y'),
                'attendance_date_raw' => $attendance->attendance_date
                    ?->format('Y-m-d'),
                'employee_code' => $attendance->employee->employee_code,
                'employee_name' => $attendance->employee->name,
                'department' => $attendance->employee->department?->name,
                'status' => $attendance->status,
                'check_in' => $attendance->check_in,
                'check_out' => $attendance->check_out,
                'check_in_display' => $attendance->check_in
                    ? \Carbon\Carbon::parse($attendance->check_in)->format('h:i A')
                    : '-',

                'check_out_display' => $attendance->check_out
                    ? \Carbon\Carbon::parse($attendance->check_out)->format('h:i A')
                    : '-',
                'remarks' => $attendance->remarks,
                'marked_by' => $attendance->markedBy?->name,
                'update_url' => route(
                    'admin.attendances.update',
                    $attendance
                ),
            ];
        });

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $data,
        ]);
    }

    public function store(StoreAttendanceRequest $request)
    {
        $data = $request->validated();

        $attendance = DB::transaction(function () use ($data, $request) {
            return Attendance::create([
                ...$data,
                'marked_by' => $request->user()->id,
            ]);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Attendance recorded successfully.',
                'attendance' => $attendance->load('employee.department'),
            ], 201);
        }

        return redirect()
            ->route('admin.attendances.index')
            ->with('success', 'Attendance recorded successfully.');
    }

    public function update(
        UpdateAttendanceRequest $request,
        Attendance $attendance
    ) {
        $data = $request->validated();

        DB::transaction(function () use ($data, $attendance) {
            $lockedAttendance = Attendance::whereKey($attendance->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedAttendance->update($data);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Attendance updated successfully.',
            ]);
        }

        return redirect()
            ->route('admin.attendances.index')
            ->with('success', 'Attendance updated successfully.');
    }
}
