@extends('layouts.app')

@section('title', 'Employee Management')
@section('page-heading', 'Employee Management')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Employees</h1>
            <p class="bms-muted text-sm mt-1">
                Manage employees and their department information.
            </p>
        </div>

        @can('employees.create')
            <a href="{{ route('admin.employees.create') }}" class="bms-button">
                + Add New Employee
            </a>
        @endcan
    </div>

    <div class="bms-card">
        <div class="mb-4">
            <p class="bms-muted text-sm">
                Search, sort and manage employees.
            </p>
        </div>

        <div class="bms-table-wrap">
            <table
                id="employeesTable"
                class="bms-table w-full"
                data-url="{{ route('admin.employees.data') }}"
                data-can-edit="{{ auth()->user()->can('employees.edit') ? '1' : '0' }}"
                data-can-delete="{{ auth()->user()->can('employees.delete') ? '1' : '0' }}"
            >
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Employee Code</th>
                        <th>Name</th>
                        <th>Designation</th>
                        <th>Department</th>
                        <th>Joining Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    const tableElement = document.getElementById('employeesTable');

    if (!tableElement || typeof window.DataTable === 'undefined') {
        console.error('DataTables is not available.');
        return;
    }

    const escapeHtml = function (value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char];
        });
    };

    const canEdit = tableElement.dataset.canEdit === '1';
    const canDelete = tableElement.dataset.canDelete === '1';

    const employeesTable = new DataTable('#employeesTable', {
        processing: true,
        serverSide: true,
        searchDelay: 400,
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        order: [[0, 'desc']],

        ajax: {
            url: tableElement.dataset.url,
            type: 'GET',
            dataSrc: 'data'
        },

        columns: [
            {
                data: 'id',
                name: 'id'
            },
            {
                data: 'employee_code',
                name: 'employee_code',
                render: DataTable.render.text()
            },
            {
                data: 'name',
                name: 'name',
                render: function (data, type) {
                    if (type !== 'display') return data;

                    return '<span class="font-semibold">' +
                        escapeHtml(data) + '</span>';
                }
            },
            {
                data: 'designation',
                name: 'designation',
                render: DataTable.render.text()
            },
            {
                data: 'department',
                name: 'department',
                orderable: false,
                render: DataTable.render.text()
            },
            {
                data: 'joining_date',
                name: 'joining_date'
            },
            {
                data: 'employment_status',
                name: 'employment_status',
                render: function (data, type) {
                    if (type !== 'display') return data;

                    const active = data === 'active';

                    return '<span class="inline-block rounded-full px-3 py-1 text-xs font-semibold" ' +
                        'style="background:' +
                        (active ? 'rgba(22,163,74,.12)' : 'rgba(220,38,38,.12)') +
                        ';color:' + (active ? '#16a34a' : '#dc2626') + '">' +
                        escapeHtml(data.toUpperCase()) +
                        '</span>';
                }
            },
            {
                data: null,
                orderable: false,
                searchable: false,
                render: function (data, type, row) {
                    if (type !== 'display') return '';

                    let actions = '<div class="flex items-center gap-2">';

                    if (canEdit) {
                        actions +=
                            '<a href="' + escapeHtml(row.edit_url) +
                            '" class="bms-button bms-button-secondary text-xs">' +
                            'Edit</a>';
                    }

                    if (canDelete) {
                        actions +=
                            '<button type="button" ' +
                            'class="bms-button text-xs delete-employee-btn" ' +
                            'data-delete-url="' + escapeHtml(row.delete_url) + '" ' +
                            'data-employee-name="' + escapeHtml(row.name) + '">' +
                            'Delete</button>';
                    }

                    actions += '</div>';

                    return actions;
                }
            }
        ],

        language: {
            processing: 'Loading employees...',
            emptyTable: 'No employees found.',
            zeroRecords: 'No matching employees found.',
            search: 'Search employees:',
            lengthMenu: 'Show _MENU_ employees',
            info: 'Showing _START_ to _END_ of _TOTAL_ employees',
            infoEmpty: 'No employees available',
            infoFiltered: '(filtered from _MAX_ total employees)'
        }
    });

    // AJAX Delete with SweetAlert
    $('#employeesTable').on('click', '.delete-employee-btn', async function () {

        const button = $(this);
        const deleteUrl = button.attr('data-delete-url');
        const employeeName = button.attr('data-employee-name');

        const result = await Swal.fire({
            title: 'Delete employee?',
            text: `Are you sure you want to delete ${employeeName}?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#737373',
            confirmButtonText: 'Yes, delete',
            cancelButtonText: 'Cancel'
        });

        if (!result.isConfirmed) return;

        button.prop('disabled', true);

        $.ajax({
            url: deleteUrl,
            method: 'POST',
            data: {
                _method: 'DELETE',
                _token: $('meta[name="csrf-token"]').attr('content')
            },

            success: function (response) {
                toastr.success(
                    response.message || 'Employee deleted successfully.'
                );

                employeesTable.ajax.reload(null, false);
            },

            error: function (xhr) {
                const message = xhr.responseJSON?.message ||
                    'Unable to delete employee. Please try again.';

                toastr.error(message);
                button.prop('disabled', false);
            }
        });
    });

});
</script>
@endpush
