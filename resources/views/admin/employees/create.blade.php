@extends('layouts.app')

@section('title', 'Create Employee')
@section('page-heading', 'Create New Employee')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bms-card p-6">
        <form id="employeeForm"
              class="ajax-employee-form space-y-5"
              action="{{ route('admin.employees.store') }}"
              method="POST">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="bms-label" for="employee_code">Employee Code *</label>
                    <input type="text" id="employee_code" name="employee_code"
                           class="bms-input w-full" maxlength="50" required>
                    <p class="text-sm text-red-600 mt-1" data-error="employee_code"></p>
                </div>

                <div>
                    <label class="bms-label" for="name">Full Name *</label>
                    <input type="text" id="name" name="name"
                           class="bms-input w-full" maxlength="150" required>
                    <p class="text-sm text-red-600 mt-1" data-error="name"></p>
                </div>

                <div>
                    <label class="bms-label" for="department_id">Department *</label>
                    <select id="department_id" name="department_id"
                            class="bms-input w-full" required>
                        <option value="">Select Department</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}">
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                    <p class="text-sm text-red-600 mt-1" data-error="department_id"></p>
                </div>

                <div>
                    <label class="bms-label" for="designation">Designation *</label>
                    <input type="text" id="designation" name="designation"
                           class="bms-input w-full" maxlength="100" required>
                    <p class="text-sm text-red-600 mt-1" data-error="designation"></p>
                </div>

                <div>
                    <label class="bms-label" for="phone">Phone</label>
                    <input type="text" id="phone" name="phone"
                           class="bms-input w-full" maxlength="25">
                    <p class="text-sm text-red-600 mt-1" data-error="phone"></p>
                </div>

                <div>
                    <label class="bms-label" for="email">Email</label>
                    <input type="email" id="email" name="email"
                           class="bms-input w-full" maxlength="150">
                    <p class="text-sm text-red-600 mt-1" data-error="email"></p>
                </div>

                <div>
                    <label class="bms-label" for="joining_date">Joining Date *</label>
                    <input type="date" id="joining_date" name="joining_date"
                           class="bms-input w-full" required>
                    <p class="text-sm text-red-600 mt-1" data-error="joining_date"></p>
                </div>

                <div>
                    <label class="bms-label" for="employment_status">Employment Status *</label>
                    <select id="employment_status" name="employment_status"
                            class="bms-input w-full" required>
                        <option value="active" selected>Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                    <p class="text-sm text-red-600 mt-1" data-error="employment_status"></p>
                </div>
            </div>

            <div>
                <label class="bms-label" for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="4"
                          class="bms-input w-full"
                          maxlength="5000"></textarea>
                <p class="text-sm text-red-600 mt-1" data-error="notes"></p>
            </div>

            <div class="flex flex-wrap gap-3 pt-3">
                <button type="submit" class="bms-button submit-btn">
                    Save Employee
                </button>

                <a href="{{ route('admin.employees.index') }}"
                   class="bms-button-secondary">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    $('#employeeForm').on('submit', function (e) {
        e.preventDefault();

        const form = this;
        const $form = $(form);
        const $button = $form.find('.submit-btn');

        $form.find('[data-error]').text('');
        $form.find('.border-red-500').removeClass('border-red-500');

        $button.prop('disabled', true).text('Saving...');

        $.ajax({
            url: form.action,
            method: 'POST',
            data: $form.serialize(),
            headers: {
                'Accept': 'application/json'
            },
            success: function (response) {
                toastr.success(response.message || 'Employee created successfully.');

                window.location.href = @json(route('admin.employees.index'));
            },
            error: function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON?.errors) {
                    $.each(xhr.responseJSON.errors, function (field, messages) {
                        $form.find('[data-error="' + field + '"]')
                            .text(messages[0]);

                        $form.find('[name="' + field + '"]')
                            .addClass('border-red-500');
                    });

                    toastr.error('Please correct the validation errors.');
                } else {
                    toastr.error(
                        xhr.responseJSON?.message || 'Something went wrong.'
                    );
                }
            },
            complete: function () {
                $button.prop('disabled', false).text('Save Employee');
            }
        });
    });
});
</script>
@endpush