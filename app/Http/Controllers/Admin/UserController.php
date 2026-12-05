<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    private function lockAdminRole(): void
    {
        Role::query()
            ->where('name', 'Admin')
            ->where('guard_name', config('auth.defaults.guard'))
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function countAdmins(): int
    {
        return User::role('Admin')->count();
    }
    public function index(Request $request)
    {
        abort_unless($request->user()->can('users.view'), 403);

        return view('admin.users.index');
    }

    public function data(Request $request)
    {
        abort_unless($request->user()->can('users.view'), 403);

        $draw = max(0, (int) $request->input('draw', 0));
        $start = max(0, (int) $request->input('start', 0));

        $length = (int) $request->input('length', 10);
        $length = $length === -1 ? 100 : min(max($length, 1), 100);

        $totalRecords = User::count();

        $query = User::query()->with('roles');

        $search = trim((string) $request->input('search.value', ''));

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('roles', function ($roleQuery) use ($search) {
                        $roleQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $filteredRecords = (clone $query)->count();

        $sortableColumns = [
            0 => 'id',
            1 => 'name',
            2 => 'email',
            4 => 'created_at',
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

        $users = $query
            ->skip($start)
            ->take($length)
            ->get();

        $data = $users->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->roles->pluck('name')->implode(', '),
                'created_at' => $user->created_at?->format('d M Y'),
                'edit_url' => route('admin.users.edit', $user),
                'delete_url' => route('admin.users.destroy', $user),
            ];
        });

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $data,
        ]);
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(StoreUserRequest $request)
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {

            if ($data['role'] === 'Admin') {
                $this->lockAdminRole();
            }
            
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);

            $user->assignRole($data['role']);

            return $user;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'User created successfully.',
                'user' => $user->load('roles'),
            ], 201);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User created successfully.');
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        $data = $request->validated();

        $actorId = $request->user()->id;

        DB::transaction(function () use ($data, $user, $actorId) {

            // Serialize all Admin membership changes.
            $this->lockAdminRole();

            $lockedUser = User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $newRole = $data['role'];

            // Prevent an Admin from demoting their own account.
            if (
                $lockedUser->id === $actorId &&
                $lockedUser->hasRole('Admin') &&
                $newRole !== 'Admin'
            ) {
                abort(422, 'You cannot change your own Admin role.');
            }

            $currentIsAdmin = $lockedUser->hasRole('Admin');

            // Prevent demotion of the last Admin.
            if ($currentIsAdmin && $newRole !== 'Admin') {
                if ($this->countAdmins() <= 1) {
                    abort(422, 'The last Admin account cannot be demoted.');
                }
            }

            $lockedUser->update([
                'name' => $data['name'],
                'email' => $data['email'],
            ]);

            if (! empty($data['password'])) {
                $lockedUser->update([
                    'password' => Hash::make($data['password']),
                ]);
            }

            $lockedUser->syncRoles([$newRole]);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'User updated successfully.',
            ]);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    public function destroy(Request $request, User $user)
    {
        abort_unless($request->user()->can('users.delete'), 403);

        if ($request->user()->is($user)) {
            abort(422, 'You cannot delete your own account.');
        }

        DB::transaction(function () use ($user) {

            // Lock first to serialize Admin membership changes.
            $this->lockAdminRole();

            $lockedUser = User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $lockedUser->hasRole('Admin') &&
                $this->countAdmins() <= 1
            ) {
                abort(422, 'The last Admin account cannot be deleted.');
            }

            $lockedUser->delete();
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'User deleted successfully.',
            ]);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User deleted successfully.');
    }
}
