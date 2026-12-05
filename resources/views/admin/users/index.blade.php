@extends('layouts.app')

@section('title', 'User Management')
@section('page-heading', 'User Management')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Users</h1>
            <p class="bms-muted text-sm mt-1">
                Manage system users and their roles.
            </p>
        </div>

        @can('users.create')
            <a href="{{ route('admin.users.create') }}" class="bms-button">
                + Add New User
            </a>
        @endcan
    </div>

    <div class="bms-card">

        <div class="flex justify-between items-center mb-4">
            <p class="bms-muted text-sm">
                Search, sort and manage users.
            </p>
        </div>

        <div class="bms-table-wrap">
            <table
                id="usersTable"
                class="bms-table w-full"
                data-url="{{ route('admin.users.data') }}"
                data-can-edit="{{ auth()->user()->can('users.edit') ? '1' : '0' }}"
                data-can-delete="{{ auth()->user()->can('users.delete') ? '1' : '0' }}"
                data-current-user-id="{{ auth()->id() }}"
            >
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Created</th>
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

    const tableElement = document.getElementById('usersTable');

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
    const currentUserId = Number(tableElement.dataset.currentUserId);

    const usersTable = new DataTable('#usersTable', {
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
                data: 'name',
                name: 'name',
                render: function (data, type, row) {
                    if (type !== 'display') return data;

                    const you = Number(row.id) === currentUserId
                        ? ' <span class="bms-muted text-xs">(You)</span>'
                        : '';

                    return '<span class="font-semibold">' +
                        escapeHtml(data) + you + '</span>';
                }
            },
            {
                data: 'email',
                name: 'email',
                render: DataTable.render.text()
            },
            {
                data: 'role',
                name: 'role',
                orderable: false,
                render: function (data, type) {
                    if (type !== 'display') return data;

                    return '<span class="inline-block rounded-full px-3 py-1 text-xs font-semibold" ' +
                        'style="background:rgba(220,38,38,.12);color:#dc2626">' +
                        escapeHtml(data || 'No role') +
                        '</span>';
                }
            },
            {
                data: 'created_at',
                name: 'created_at'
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

                    if (canDelete && Number(row.id) !== currentUserId) {
                        actions +=
                            '<button type="button" ' +
                            'class="bms-button text-xs delete-user-btn" ' +
                            'data-delete-url="' + escapeHtml(row.delete_url) + '" ' +
                            'data-user-name="' + escapeHtml(row.name) + '">' +
                            'Delete</button>';
                    }

                    actions += '</div>';

                    return actions;
                }
            }
        ],

        language: {
            processing: 'Loading users...',
            emptyTable: 'No users found.',
            zeroRecords: 'No matching users found.',
            search: 'Search users:',
            lengthMenu: 'Show _MENU_ users',
            info: 'Showing _START_ to _END_ of _TOTAL_ users',
            infoEmpty: 'No users available',
            infoFiltered: '(filtered from _MAX_ total users)'
        }
    });

    // AJAX Delete with SweetAlert
    $('#usersTable').on('click', '.delete-user-btn', async function () {

        const button = $(this);
        const deleteUrl = button.attr('data-delete-url');
        const userName = button.attr('data-user-name');

        const result = await Swal.fire({
            title: 'Delete user?',
            text: `Are you sure you want to delete ${userName}?`,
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
                toastr.success(response.message || 'User deleted successfully.');

                usersTable.ajax.reload(null, false);
            },

            error: function (xhr) {
                const message = xhr.responseJSON?.message ||
                    'Unable to delete user. Please try again.';

                toastr.error(message);
                button.prop('disabled', false);
            }
        });
    });

});
</script>
@endpush
