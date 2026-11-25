<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use SensitiveParameter;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $role = trim((string) $request->query('role', ''));
        $status = trim((string) $request->query('status', ''));

        $users = User::query()
            ->with('roles')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($role !== '', fn ($query) => $query->role($role))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => config('permissions.protected_roles'),
            'filters' => compact('search', 'role', 'status'),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'roles' => UserRequest::ADMINISTRATIVE_ROLES,
        ]);
    }

    public function store(UserRequest $request): Response
    {
        $data = $request->validated();

        $temporaryPassword = $this->generateTemporaryPassword();

        $user = DB::transaction(function () use ($data, $temporaryPassword): User {
            $roles = Role::whereIn('name', $data['roles'])
                ->where('guard_name', 'web')
                ->get();

            $user = (new User)->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $temporaryPassword,
                'email_verified_at' => null,
                'is_active' => true,
                'must_change_password' => true,
                'temporary_password_expires_at' => now()->addHours(24),
            ]);

            $user->save();
            $user->syncRoles($roles);

            return $user;
        });

        return $this->temporaryPasswordResponse(
            $user,
            $temporaryPassword,
            __('Administrative account created.')
        );
    }

    public function edit(User $user): View
    {
        $this->ensureManageable($user);

        return view('admin.users.edit', [
            'user' => $user->load('roles'),
            'roles' => UserRequest::ADMINISTRATIVE_ROLES,
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->ensureManageable($user);

        $data = $request->validated();

        DB::transaction(function () use ($user, $data): void {
            $current = User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureManageable($current);

            $current->fill([
                'name' => $data['name'],
                'email' => $data['email'],
            ]);

            $emailChanged = $current->isDirty('email');

            if ($emailChanged) {
                $current->email_verified_at = null;
            }

            $current->save();

            $roles = Role::whereIn('name', $data['roles'])
                ->where('guard_name', 'web')
                ->get();

            $current->syncRoles($roles);

            if ($emailChanged) {
                $this->revokeActiveSessions($current);
            }
        });

        return redirect()->route('admin.users.index')
            ->with('success', __('User account updated successfully.'));
    }

    public function toggle(User $user): RedirectResponse
    {
        $this->ensureManageable($user);

        DB::transaction(function () use ($user): void {
            $current = User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureManageable($current);

            $current->is_active = ! $current->is_active;
            $current->save();

            if (! $current->is_active) {
                $this->revokeActiveSessions($current);
            }
        });

        $user->refresh();

        return back()->with(
            'success',
            $user->is_active
                ? __('User account activated.')
                : __('User account deactivated.')
        );
    }

    public function resetTemporaryPassword(User $user): Response
    {
        $this->ensureManageable($user);

        $temporaryPassword = $this->generateTemporaryPassword();

        $updatedUser = DB::transaction(function () use ($user, $temporaryPassword): User {
            $current = User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureManageable($current);

            $current->forceFill([
                'password' => $temporaryPassword,
                'must_change_password' => true,
                'temporary_password_expires_at' => now()->addHours(24),
                'remember_token' => null,
                'auth_version' => $current->auth_version + 1,
            ])->save();

            $this->deleteDatabaseSessions($current);

            return $current;
        });

        return $this->temporaryPasswordResponse(
            $updatedUser,
            $temporaryPassword,
            __('Temporary password has been reset.')
        );
    }

    /**
     * Generate a temporary password.
     *
     * Format: Nghs@ + 8 random digits
     */
    private function generateTemporaryPassword(): string
    {
        $randomNumber = random_int(0, 99999999);

        $randomDigits = str_pad((string) $randomNumber, 8, '0', STR_PAD_LEFT);

        return 'Nghs@'.$randomDigits;
    }

    private function ensureManageable(User $target): void
    {
        abort_if($target->is(auth()->user()) || $target->hasRole('super-admin'), 403);
    }

    private function revokeActiveSessions(User $user): void
    {
        $user->forceFill([
            'remember_token' => null,
            'auth_version' => $user->auth_version + 1,
        ])->save();

        $this->deleteDatabaseSessions($user);
    }

    private function deleteDatabaseSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }
    }

    private function temporaryPasswordResponse(
        User $user,
        #[SensitiveParameter] string $temporaryPassword,
        string $heading
    ): Response {
        return response()
            ->view('admin.users.temporary-password', [
                'user' => $user,
                'temporaryPassword' => $temporaryPassword,
                'heading' => $heading,
            ])
            ->header('Cache-Control', 'no-store, private, max-age=0');
    }
}
