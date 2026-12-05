
@extends('layouts.app')

@section('title', 'Create User')
@section('page-heading', 'Create New User')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-6">
        <h1 class="text-2xl font-bold">Create User</h1>
        <p class="bms-muted text-sm mt-1">Add a new Admin or Manager account.</p>
    </div>

    <div class="bms-card">
        <form action="{{ route('admin.users.store') }}"
              method="POST"
              class="space-y-5 ajax-user-form">
            @csrf

            <div>
                <label class="block text-sm font-semibold mb-2" for="name">Full Name</label>
                <input id="name" name="name" type="text"
                       class="bms-input" placeholder="Enter full name"
                       required maxlength="255">
                <p class="field-error text-red-500 text-sm mt-1" data-error="name"></p>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-2" for="email">Email Address</label>
                <input id="email" name="email" type="email"
                       class="bms-input" placeholder="name@example.com"
                       required maxlength="255">
                <p class="field-error text-red-500 text-sm mt-1" data-error="email"></p>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-2" for="role">User Role</label>
                <select id="role" name="role" class="bms-input" required>
                    <option value="">Select a role</option>
                    <option value="Admin">Admin</option>
                    <option value="Manager">Manager</option>
                </select>
                <p class="field-error text-red-500 text-sm mt-1" data-error="role"></p>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-2" for="password">Password</label>
                <input id="password" name="password" type="password"
                       class="bms-input" placeholder="Minimum 12 characters"
                       required autocomplete="new-password">
                <p class="bms-muted text-xs mt-1">Use uppercase, lowercase and numbers.</p>
                <p class="field-error text-red-500 text-sm mt-1" data-error="password"></p>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-2"
                       for="password_confirmation">Confirm Password</label>
                <input id="password_confirmation" name="password_confirmation"
                       type="password" class="bms-input"
                       placeholder="Re-enter password" required
                       autocomplete="new-password">
            </div>

            <div class="flex flex-wrap gap-3 pt-3">
                <button type="submit" class="bms-button submit-btn">Create User</button>
                <a href="{{ route('admin.users.index') }}"
                   class="bms-button bms-button-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).on('submit', '.ajax-user-form', function (e) {
    e.preventDefault();

    const form = $(this);
    const button = form.find('.submit-btn');

    form.find('.field-error').text('');
    button.prop('disabled', true).text('Please wait...');

    $.ajax({
        url: form.attr('action'),
        method: 'POST',
        data: form.serialize(),

        success: function (response) {
            toastr.success(response.message || 'User created successfully.');

            window.location.href = "{{ route('admin.users.index') }}";
        },

        error: function (xhr) {
            if (xhr.status === 422 && xhr.responseJSON?.errors) {
                const errors = xhr.responseJSON.errors;

                Object.keys(errors).forEach(function (field) {
                    form.find('[data-error="' + field + '"]')
                        .text(errors[field][0]);
                });

                toastr.error('Please correct the validation errors.');
            } else {
                toastr.error(xhr.responseJSON?.message || 'Unable to create user.');
            }
        },

        complete: function () {
            button.prop('disabled', false).text('Create User');
        }
    });
});
</script>
@endpush

