<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Models\Department;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->can('employees.view'), 403);

        return view('admin.employees.index');
    }

    public function data(Request $request)
    {
        abort_unless($request->user()->can('employees.view'), 403);

        $draw = max(0, (int) $request->input('draw', 0));
        $start = max(0, (int) $request->input('start', 0));

        $length = (int) $request->input('length', 10);
        $length = $length === -1 ? 100 : min(max($length, 1), 100);

        $totalRecords = Employee::count();

        $query = Employee::query()->with('department');

        $search = trim((string) $request->input('search.value', ''));

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('employee_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('designation', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('department', function ($departmentQuery) use ($search) {
                        $departmentQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $filteredRecords = (clone $query)->count();

        $sortableColumns = [
            0 => 'id',
            1 => 'employee_code',
            2 => 'name',
            3 => 'designation',
            5 => 'joining_date',
            6 => 'employment_status',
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
            $query->orderByDesc('id');
        }

        $employees = $query
            ->skip($start)
            ->take($length)
            ->get();

        $data = $employees->map(function ($employee) {
            return [
                'id' => $employee->id,
                'employee_code' => $employee->employee_code,
                'name' => $employee->name,
                'designation' => $employee->designation,
                'department' => $employee->department->name,
                'joining_date' => $employee->joining_date?->format('d M Y'),
                'employment_status' => $employee->employment_status,
                'edit_url' => route('admin.employees.edit', $employee),
                'delete_url' => route('admin.employees.destroy', $employee),
            ];
        });

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $data,
        ]);
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->can('employees.create'), 403);

        $departments = Department::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.employees.create', compact('departments'));
    }

    public function store(StoreEmployeeRequest $request)
    {
        $employee = DB::transaction(function () use ($request) {
            return Employee::create($request->validated());
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Employee created successfully.',
                'employee' => $employee->load('department'),
            ], 201);
        }

        return redirect()
            ->route('admin.employees.index')
            ->with('success', 'Employee created successfully.');
    }

    public function edit(Request $request, Employee $employee)
    {
        abort_unless($request->user()->can('employees.edit'), 403);

        $departments = Department::where(function ($query) use ($employee) {
            $query->where('is_active', true)
                ->orWhere('id', $employee->department_id);
        })
            ->orderBy('name')
            ->get();

        return view(
            'admin.employees.edit',
            compact('employee', 'departments')
        );
    }

    public function update(
        UpdateEmployeeRequest $request,
        Employee $employee
    ) {
        $data = $request->validated();

        DB::transaction(function () use ($data, $employee) {
            $lockedEmployee = Employee::whereKey($employee->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedEmployee->update($data);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Employee updated successfully.',
            ]);
        }

        return redirect()
            ->route('admin.employees.index')
            ->with('success', 'Employee updated successfully.');
    }

    public function destroy(Request $request, Employee $employee)
    {
        abort_unless($request->user()->can('employees.delete'), 403);

        DB::transaction(function () use ($employee) {
            $lockedEmployee = Employee::whereKey($employee->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedEmployee->attendances()->exists()) {
                abort(
                    422,
                    'This employee has attendance records. Mark the employee inactive instead.'
                );
            }

            $lockedEmployee->delete();
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Employee deleted successfully.',
            ]);
        }

        return redirect()
            ->route('admin.employees.index')
            ->with('success', 'Employee deleted successfully.');
    }
}