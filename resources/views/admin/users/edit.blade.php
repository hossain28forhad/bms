
@extends('layouts.app')

@section('title', 'Edit User')
@section('page-heading', 'Edit User')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-6">
        <h1 class="text-2xl font-bold">Edit User</h1>
        <p class="bms-muted text-sm mt-1">Update account information and role.</p>
    </div>

    <div class="bms-card">
        <form action="{{ route('admin.users.update', $user) }}"
              method="POST"
              class="space-y-5 ajax-user-form">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-semibold mb-2" for="name">Full Name</label>
                <input id="name" name="name" type="text"
                       value="{{ $user->name }}" class="bms-input"
                       required maxlength="255">
                <p class="field-error text-red-500 text-sm mt-1" data-error="name"></p>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-2" for="email">Email Address</label>
                <input id="email" name="email" type="email"
                       value="{{ $user->email }}" class="bms-input"
                       required maxlength="255">
                <p class="field-error text-red-500 text-sm mt-1" data-error="email"></p>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-2" for="role">User Role</label>

                <select id="role" name="role" class="bms-input" required
                    @if(auth()->id() === $user->id) disabled @endif>
                    <option value="Admin" @selected($user->hasRole('Admin'))>Admin</option>
                    <option value="Manager" @selected($user->hasRole('Manager'))>Manager</option>
                </select>

                @if(auth()->id() === $user->id)
                    <input type="hidden" name="role" value="Admin">
                    <p class="bms-muted text-xs mt-1">You cannot change your own role.</p>
                @endif

                <p class="field-error text-red-500 text-sm mt-1" data-error="role"></p>
            </div>

            <div class="border-t pt-5" style="border-color:var(--border)">
                <h2 class="font-semibold mb-1">Change Password</h2>
                <p class="bms-muted text-xs mb-4">
                    Leave these fields empty to keep the current password.
                </p>

                <div class="mb-4">
                    <label class="block text-sm font-semibold mb-2" for="password">New Password</label>
                    <input id="password" name="password" type="password"
                           class="bms-input" placeholder="Minimum 12 characters"
                           autocomplete="new-password">
                    <p class="field-error text-red-500 text-sm mt-1" data-error="password"></p>
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2"
                           for="password_confirmation">Confirm New Password</label>
                    <input id="password_confirmation" name="password_confirmation"
                           type="password" class="bms-input"
                           placeholder="Re-enter new password"
                           autocomplete="new-password">
                </div>
            </div>

            <div class="flex flex-wrap gap-3 pt-3">
                <button type="submit" class="bms-button submit-btn">Save Changes</button>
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
            toastr.success(response.message || 'User updated successfully.');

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
                toastr.error(xhr.responseJSON?.message || 'Unable to update user.');
            }
        },

        complete: function () {
            button.prop('disabled', false).text(
                form.find('[name="_method"]').val() === 'PUT'
                    ? 'Save Changes'
                    : 'Create User'
            );
        }
    });
});
</script>
@endpush
