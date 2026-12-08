@extends('layouts.app')

@section('title', 'Attendance Management')
@section('page-heading', 'Attendance Management')

@section('content')
<div class="space-y-6">

    <div class="bms-card p-5">
        <div class="flex flex-col lg:flex-row lg:items-end gap-4 justify-between">
            <div>
                <h2 class="text-lg font-semibold">Attendance Records</h2>
                <p class="bms-muted text-sm mt-1">Manage employee daily attendance.</p>
            </div>


            <div class="flex flex-wrap items-end gap-2">

                <div>
                    <label class="block text-sm mb-1">Date</label>
                    <input type="date" id="filterDate" class="bms-input">
                </div>

                <div>
                    <label class="block text-sm mb-1">Status</label>
                    <select id="filterStatus" class="bms-input">
                        <option value="">All Statuses</option>
                        <option value="present">Present</option>
                        <option value="absent">Absent</option>
                        <option value="late">Late</option>
                        <option value="half_day">Half Day</option>
                        <option value="leave">Leave</option>
                    </select>
                </div>

                <button type="button" id="resetFilters"
                    class="bms-button-secondary">
                    Reset
                </button>

                @can('attendance.view')
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.attendances.export.excel') }}"
                        id="exportExcelBtn" class="bms-button-secondary">
                        Excel
                    </a>

                    <a href="{{ route('admin.attendances.export.csv') }}"
                        id="exportCsvBtn" class="bms-button-secondary">
                        CSV
                    </a>

                    <a href="{{ route('admin.attendances.export.pdf') }}"
                        id="exportPdfBtn" class="bms-button-secondary">
                        PDF
                    </a>
                </div>
                @endcan

                @can('attendance.create')
                <button type="button" id="importAttendanceBtn"
                    class="bms-button-secondary">
                    Import
                </button>

                <button type="button" id="addAttendanceBtn" class="bms-button">
                    + Mark Attendance
                </button>
                @endcan

            </div>

        </div>
    </div>

    <div class="bms-card p-5">
        <div class="bms-table-wrap">
            <table id="attendanceTable" class="bms-table w-full">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Employee ID</th>
                        <th>Employee</th>
                        <th>Department</th>
                        <th>Status</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Marked By</th>
                        @can('attendance.create')
                        <th>Action</th>
                        @endcan
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

@can('attendance.create')
<div id="attendanceModal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4">

    <div class="bms-card w-full max-w-2xl max-h-[90vh] overflow-y-auto p-6">
        <div class="flex justify-between items-center mb-5">
            <div>
                <h2 id="modalTitle" class="text-xl font-bold">Mark Attendance</h2>
                <p class="bms-muted text-sm">Enter employee attendance information.</p>
            </div>
            <button type="button" id="closeAttendanceModal"
                class="text-2xl leading-none">&times;</button>
        </div>

        <form id="attendanceForm">
            @csrf

            <input type="hidden" id="attendanceId">
            <input type="hidden" id="updateUrl">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium mb-1">Employee *</label>
                    <select name="employee_id" id="employee_id" class="bms-input w-full" required>
                        <option value="">Select Employee</option>
                        @foreach($employees as $employee)
                        <option value="{{ $employee->id }}">
                            {{ $employee->employee_code }} - {{ $employee->name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Attendance Date *</label>
                    <input type="date" name="attendance_date" id="attendance_date"
                        class="bms-input w-full" required>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Status *</label>
                    <select name="status" id="status" class="bms-input w-full" required>
                        <option value="present">Present</option>
                        <option value="absent">Absent</option>
                        <option value="late">Late</option>
                        <option value="half_day">Half Day</option>
                        <option value="leave">Leave</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Check In</label>
                    <input type="time" name="check_in" id="check_in"
                        class="bms-input w-full">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Check Out</label>
                    <input type="time" name="check_out" id="check_out"
                        class="bms-input w-full">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium mb-1">Remarks</label>
                    <textarea name="remarks" id="remarks" rows="3"
                        class="bms-input w-full"
                        placeholder="Optional remarks..."></textarea>
                </div>
            </div>

            <div id="formErrors" class="hidden mt-4 text-sm text-red-600"></div>

            <div class="flex justify-end gap-3 mt-6">
                <button type="button" id="cancelAttendance"
                    class="bms-button-secondary">Cancel</button>
                <button type="submit" id="saveAttendance"
                    class="bms-button">Save Attendance</button>
            </div>
        </form>
    </div>
</div>


<div id="attendanceImportModal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4">

    <div class="bms-card w-full max-w-xl p-6">

        <div class="flex justify-between items-center mb-5">
            <div>
                <h2 class="text-xl font-bold">Import Attendance</h2>
                <p class="bms-muted text-sm mt-1">
                    Upload an Excel or CSV file.
                </p>
            </div>

            <button type="button" id="closeImportModal"
                class="text-2xl leading-none">&times;</button>
        </div>

        <div class="mb-4 p-3 rounded border text-sm">
            <strong>Required column headings:</strong>

            <p class="mt-2 break-words">
                employee_code, attendance_date, status, check_in,
                check_out, remarks
            </p>

            <p class="bms-muted mt-2">
                Date format: YYYY-MM-DD. Time format: HH:MM.
                Status: present, absent, late, half_day, leave.
            </p>
        </div>

        <form id="attendanceImportForm">
            @csrf

            <label class="block text-sm font-medium mb-2">
                Select Excel / CSV File *
            </label>

            <input type="file" name="file" id="attendanceImportFile"
                class="bms-input w-full"
                accept=".xlsx,.xls,.csv,.txt" required>

            <p class="bms-muted text-xs mt-2">
                Maximum file size: 10 MB. Existing attendance records
                for the same employee and date will be skipped.
            </p>

            <div id="importResult" class="hidden mt-4 p-3 rounded border text-sm"></div>

            <div class="flex justify-end gap-3 mt-6">
                <button type="button" id="cancelImportModal"
                    class="bms-button-secondary">
                    Cancel
                </button>

                <button type="submit" id="uploadAttendanceBtn"
                    class="bms-button">
                    Upload & Import
                </button>
            </div>
        </form>

    </div>
</div>
@endcan

@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const tableElement = document.getElementById('attendanceTable');

        const escapeHtml = (value) => {
            const div = document.createElement('div');
            div.textContent = value ?? '';
            return div.innerHTML;
        };

        const table = new DataTable('#attendanceTable', {
            processing: true,
            serverSide: true,
            pageLength: 10,
            order: [
                [0, 'desc']
            ],
            ajax: {
                url: @json(route('admin.attendances.data')),
                data: function(d) {
                    d.attendance_date = document.getElementById('filterDate').value;
                    d.status = document.getElementById('filterStatus').value;
                }
            },
            columns: [{
                    data: 'attendance_date'
                },
                {
                    data: 'employee_code'
                },
                {
                    data: 'employee_name'
                },
                {
                    data: 'department',
                    defaultContent: '-'
                },
                {
                    data: 'status',
                    render: function(data) {
                        const labels = {
                            present: 'Present',
                            absent: 'Absent',
                            late: 'Late',
                            half_day: 'Half Day',
                            leave: 'Leave'
                        };
                        return escapeHtml(labels[data] || data);
                    }
                },
                {
                    data: 'check_in_display',
                    defaultContent: '-'
                },
                {
                    data: 'check_out_display',
                    defaultContent: '-'
                },
                {
                    data: 'marked_by',
                    defaultContent: '-'
                },
                @can('attendance.create') {
                    data: null,
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row) {
                        return `<button type="button"
                        class="bms-button-secondary edit-attendance"
                        data-id="${Number(row.id)}">Edit</button>`;
                    }
                }
                @endcan
            ]
        });

        document.getElementById('filterDate').addEventListener('change', () => table.ajax.reload());
        document.getElementById('filterStatus').addEventListener('change', () => table.ajax.reload());

        document.getElementById('resetFilters').addEventListener('click', function() {
            document.getElementById('filterDate').value = '';
            document.getElementById('filterStatus').value = '';
            table.ajax.reload();
        });
        const exportButtons = [
            'exportExcelBtn',
            'exportCsvBtn',
            'exportPdfBtn'
        ];

        function updateExportLinks() {
            const params = new URLSearchParams();

            const date = document.getElementById('filterDate').value;
            const status = document.getElementById('filterStatus').value;

            if (date) params.set('date', date);
            if (status) params.set('status', status);

            exportButtons.forEach(id => {
                const button = document.getElementById(id);

                if (button) {
                    const url = new URL(button.href);
                    url.search = params.toString();
                    button.href = url.toString();
                }
            });
        }


        document.getElementById('filterDate').addEventListener('change', updateExportLinks);
        document.getElementById('filterStatus').addEventListener('change', updateExportLinks);

        document.getElementById('resetFilters').addEventListener('click', updateExportLinks);
        updateExportLinks();
        @can('attendance.create')
        const modal = document.getElementById('attendanceModal');
        const form = document.getElementById('attendanceForm');
        const errors = document.getElementById('formErrors');

        function openModal() {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeModal() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function resetForm() {
            form.reset();
            document.getElementById('attendanceId').value = '';
            document.getElementById('updateUrl').value = '';
            document.getElementById('modalTitle').textContent = 'Mark Attendance';
            document.getElementById('saveAttendance').textContent = 'Save Attendance';
            errors.classList.add('hidden');
            errors.innerHTML = '';
        }

        document.getElementById('addAttendanceBtn').addEventListener('click', function() {
            resetForm();
            document.getElementById('attendance_date').value =
                new Date().toLocaleDateString('en-CA');
            openModal();
        });

        document.getElementById('closeAttendanceModal').addEventListener('click', closeModal);
        document.getElementById('cancelAttendance').addEventListener('click', closeModal);

        document.getElementById('attendanceTable').addEventListener('click', function(event) {
            const button = event.target.closest('.edit-attendance');
            if (!button) return;

            const row = table.row(button.closest('tr')).data();
            if (!row) return;

            resetForm();

            document.getElementById('modalTitle').textContent = 'Edit Attendance';
            document.getElementById('saveAttendance').textContent = 'Update Attendance';
            document.getElementById('attendanceId').value = row.id;
            document.getElementById('updateUrl').value = row.update_url;
            document.getElementById('employee_id').value = row.employee_id;
            document.getElementById('attendance_date').value = row.attendance_date_raw;
            document.getElementById('status').value = row.status;
            document.getElementById('check_in').value = row.check_in ? row.check_in.substring(0, 5) : '';
            document.getElementById('check_out').value = row.check_out ? row.check_out.substring(0, 5) : '';
            document.getElementById('remarks').value = row.remarks || '';

            openModal();
        });

        form.addEventListener('submit', function(event) {
            event.preventDefault();

            errors.classList.add('hidden');
            errors.innerHTML = '';

            const isEdit = Boolean(document.getElementById('attendanceId').value);
            const url = isEdit ?
                document.getElementById('updateUrl').value :
                @json(route('admin.attendances.store'));

            const payload = new FormData(form);
            if (isEdit) payload.append('_method', 'PUT');

            const saveButton = document.getElementById('saveAttendance');
            saveButton.disabled = true;

            fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: payload
                })
                .then(async response => {
                    const result = await response.json();
                    if (!response.ok) throw result;
                    return result;
                })
                .then(result => {
                    closeModal();
                    resetForm();
                    table.ajax.reload(null, false);
                    toastr.success(result.message);
                })
                .catch(error => {
                    if (error.errors) {
                        const messages = Object.values(error.errors).flat();
                        errors.innerHTML = messages.map(escapeHtml).join('<br>');
                        errors.classList.remove('hidden');
                    } else {
                        toastr.error(error.message || 'Something went wrong.');
                    }
                })
                .finally(() => {
                    saveButton.disabled = false;
                });
        });


        // Attendance Import
        const importModal = document.getElementById('attendanceImportModal');
        const importForm = document.getElementById('attendanceImportForm');
        const importResult = document.getElementById('importResult');
        const importFile = document.getElementById('attendanceImportFile');
        const uploadButton = document.getElementById('uploadAttendanceBtn');

        function openImportModal() {
            importModal.classList.remove('hidden');
            importModal.classList.add('flex');
        }

        function closeImportModal() {
            importModal.classList.add('hidden');
            importModal.classList.remove('flex');
        }

        document.getElementById('importAttendanceBtn')
            .addEventListener('click', openImportModal);

        document.getElementById('closeImportModal')
            .addEventListener('click', closeImportModal);

        document.getElementById('cancelImportModal')
            .addEventListener('click', closeImportModal);

        importForm.addEventListener('submit', async function(event) {
            event.preventDefault();

            if (!importFile.files.length) {
                toastr.error('Please select a file.');
                return;
            }

            const payload = new FormData(importForm);

            uploadButton.disabled = true;
            uploadButton.textContent = 'Importing...';

            importResult.classList.add('hidden');
            importResult.innerHTML = '';

            try {
                const response = await fetch(
                    @json(route('admin.attendances.import')), {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector(
                                'meta[name="csrf-token"]'
                            ).content
                        },
                        body: payload
                    }
                );

                const result = await response.json();

                if (!response.ok) {
                    if (result.errors) {
                        const messages = Object.values(result.errors).flat();
                        throw new Error(messages.join('\n'));
                    }

                    throw new Error(result.message || 'Import failed.');
                }

                table.ajax.reload(null, false);

                importResult.classList.remove('hidden');

                const summary = document.createElement('div');
                summary.innerHTML =
                    `<strong>Import completed</strong>
                 <p class="mt-2">Imported: ${Number(result.imported)}</p>
                 <p>Skipped: ${Number(result.skipped)}</p>`;

                importResult.appendChild(summary);

                if (result.errors && result.errors.length) {
                    const heading = document.createElement('p');
                    heading.className = 'font-semibold mt-4';
                    heading.textContent = 'Skipped row details:';
                    importResult.appendChild(heading);

                    const list = document.createElement('ul');
                    list.className = 'list-disc pl-5 mt-2 space-y-1';

                    result.errors.forEach(error => {
                        const item = document.createElement('li');
                        item.textContent =
                            `Row ${error.row}: ${error.messages.join(', ')}`;
                        list.appendChild(item);
                    });

                    importResult.appendChild(list);
                }

                importForm.reset();
                toastr.success('Attendance import processed.');

            } catch (error) {
                toastr.error(error.message || 'Import failed.');
            } finally {
                uploadButton.disabled = false;
                uploadButton.textContent = 'Upload & Import';
            }
        });

        @endcan
    });
</script>
@endpush