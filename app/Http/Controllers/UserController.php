<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Staff;
use App\Models\Department;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        $authUser = auth()->user();
        $query = User::latest();

        // Enforce hierarchy visibility:
        // Root Admin sees all users.
        // Non-root users see own account and users strictly below their level.
        if (!$authUser->isRootAdmin()) {
            $subordinateRoles = \App\Models\Role::subordinateRoleSlugsFor($authUser);
            $query->where(function ($q) use ($authUser, $subordinateRoles) {
                $q->where('id', $authUser->id)
                  ->orWhereIn('role', $subordinateRoles);
            });
        }

        $users = $query->get();
        return view('users.index', compact('users'));
    }

    public function presenceJson()
    {
        $authUser = auth()->user();
        $query = User::query();

        if (!$authUser->isRootAdmin()) {
            $subordinateRoles = \App\Models\Role::subordinateRoleSlugsFor($authUser);
            $query->where(function ($q) use ($authUser, $subordinateRoles) {
                $q->where('id', $authUser->id)
                  ->orWhereIn('role', $subordinateRoles);
            });
        }

        $users = $query->get()->map(function($user) {
            return [
                'id'          => $user->id,
                'status'      => $user->presenceStatus(),
                'last_logout' => $user->last_logout_at ? $user->last_logout_at->diffForHumans() : 'No logout record',
                'last_login'  => $user->last_login_at  ? $user->last_login_at->diffForHumans()  : 'Never',
            ];
        });

        return response()->json($users);
    }

    public function show(User $user)
    {
        if (!auth()->user()->canSeeUser($user)) {
            abort(403, 'You do not have permission to view this user.');
        }

        return redirect()->route('users.edit', $user->id);
    }

    public function create()
    {
        $authUser = auth()->user();
        $roles = \App\Models\Role::where('is_active', true);

        // Non-root users can only assign roles strictly below their own level
        if (!$authUser->isRootAdmin()) {
            $assignableRoles = \App\Models\Role::subordinateRoleSlugsFor($authUser);
            $roles->whereIn('slug', $assignableRoles);
        }

        $roles = $roles->orderByRaw("CASE WHEN slug='root_admin' THEN 1 WHEN slug='system_admin' THEN 2 WHEN slug='super_admin' THEN 3 WHEN slug='admin' THEN 4 ELSE 5 END")->orderBy('name')->get();
        return view('users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'address' => 'nullable|string',
            'role' => 'required|exists:roles,slug',
            'default_landing_page' => 'nullable|string|max:100',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // Hierarchy enforcement: user cannot assign a role at or above their level
        if (!auth()->user()->canAssignRole($request->role)) {
            abort(403, 'You do not have permission to assign this role.');
        }

        // Validate that default_landing_page is permitted for the chosen role
        if ($request->filled('default_landing_page')) {
            $landingPage = $request->default_landing_page;
            if (!in_array($landingPage, \App\Services\SidebarService::allKeys())) {
                return redirect()->back()->withInput()->withErrors(['default_landing_page' => 'The selected landing page is invalid.']);
            }
            $tempUser = new User(['role' => $request->role]);
            if (!$tempUser->canShowMenu($landingPage)) {
                return redirect()->back()->withInput()->withErrors(['default_landing_page' => 'The selected landing page is not permitted for the chosen role.']);
            }
        }

        // Enforce subscription user limit before creating an operational user
        if ($limitError = \App\Services\SubscriptionLimitService::checkUserCreationLimit($request->role)) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['subscription' => $limitError])
                ->with('error', $limitError);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'role' => $request->role,
            'default_landing_page' => $request->default_landing_page ?: null,
            'password' => Hash::make($request->password),
            'must_change_password' => $request->password === 'password' || $request->boolean('must_change_password'),
            'status' => 1,
        ]);

        // Auto-create staff profile if a staff role is selected
        $staffRoles = [
            'doctor'                => 'Doctor',
            'nurse'                 => 'Nurse',
            'receptionist'          => 'Receptionist',
            'lab_technician'        => 'Lab Technician',
            'pharmacist'            => 'Pharmacist',
            'accountant'            => 'Accountant',
            'radiology_technician'  => 'Radiology Technician',
        ];

        if (array_key_exists($user->role, $staffRoles)) {
            $names = explode(' ', $user->name, 2);
            $firstName = $names[0];
            $lastName = $names[1] ?? '';
            $dept = Department::first();

            app(\App\Services\IdReuseService::class)->create(
                Staff::class,
                [
                    'user_id'           => $user->id,
                    'first_name'        => $firstName,
                    'last_name'         => $lastName,
                    'email'             => $user->email,
                    'phone'             => $user->phone,
                    'designation'       => $staffRoles[$user->role],
                    'department_id'     => $dept ? $dept->id : null,
                    'has_system_access' => true,
                ],
                'Staff profile created via UserController@store'
            );
        }

        return redirect()->route('users.index')->with('success', 'User account created successfully.');
    }

    public function edit(User $user)
    {
        $authUser = auth()->user();

        // Hierarchy check: cannot edit higher-level users or other users at same level
        if (!$authUser->canEditUser($user)) {
            abort(403, 'You do not have permission to edit this user.');
        }

        $roles = \App\Models\Role::where('is_active', true);

        if (!$authUser->isRootAdmin()) {
            $allowedSlugs = \App\Models\Role::subordinateRoleSlugsFor($authUser);
            // If editing own account, current role must be visible in the dropdown
            if ($user->id === $authUser->id && !in_array($user->role, $allowedSlugs, true)) {
                $allowedSlugs[] = $user->role;
            }
            $roles->whereIn('slug', $allowedSlugs);
        }

        $roles = $roles->orderByRaw("CASE WHEN slug='root_admin' THEN 1 WHEN slug='system_admin' THEN 2 WHEN slug='super_admin' THEN 3 WHEN slug='admin' THEN 4 ELSE 5 END")->orderBy('name')->get();

        $landingPageGroups = \App\Services\SidebarService::getAvailableLandingPagesForUser($user);

        return view('users.edit', compact('user', 'roles', 'landingPageGroups'));
    }

    public function update(Request $request, User $user)
    {
        $authUser = auth()->user();

        // Hierarchy check: cannot update higher-level users or other users at same level
        if (!$authUser->canEditUser($user)) {
            abort(403, 'You do not have permission to update this user.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:50|regex:/^[0-9+\-\s\(\)]+$/',
            'address' => 'nullable|string',
            'role' => 'required|exists:roles,slug',
            'default_landing_page' => 'nullable|string|max:100',
            'password' => 'nullable|string|min:8|confirmed',
            'status' => 'required|boolean',
        ]);

        // Hierarchy role assignment check
        if ($request->role !== $user->role) {
            // Non-root users cannot change their own role (no self-promotion/demotion)
            if ($user->id === $authUser->id && !$authUser->isRootAdmin()) {
                abort(403, 'You cannot change your own role.');
            }
            if (!$authUser->canAssignRole($request->role)) {
                abort(403, 'You do not have permission to assign this role.');
            }
        }

        // Validate that default_landing_page is permitted for this user (considering the role being assigned)
        if ($request->filled('default_landing_page')) {
            $landingPage = $request->default_landing_page;
            if (!in_array($landingPage, \App\Services\SidebarService::allKeys())) {
                return redirect()->back()->withInput()->withErrors(['default_landing_page' => 'The selected landing page is invalid.']);
            }
            $targetUser = clone $user;
            $targetUser->role = $request->role;
            if (!$targetUser->canShowMenu($landingPage)) {
                return redirect()->back()->withInput()->withErrors(['default_landing_page' => 'The selected landing page is not permitted for this user.']);
            }
        }

        // Prevent disabling Root Admin (Requirement 12: Cannot be disabled)
        $status = $request->status;
        if ($user->isRootAdmin() && $status == 0) {
            return redirect()->back()->withInput()->with('error', 'The Root Administrator account cannot be disabled.');
        }

        // Enforce subscription user limit if reactivating an inactive user
        if ((int) $user->status === 0 && (int) $status === 1) {
            if ($limitError = \App\Services\SubscriptionLimitService::checkUserCreationLimit($request->role)) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['subscription' => $limitError])
                    ->with('error', $limitError);
            }
        }

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'role' => $request->role,
            'default_landing_page' => $request->default_landing_page ?: null,
            'status' => $status,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $oldRole = $user->role;
        $user->update($data);

        // Manage linked staff table on role change
        $staffRoles = [
            'doctor'                => 'Doctor',
            'nurse'                 => 'Nurse',
            'receptionist'          => 'Receptionist',
            'lab_technician'        => 'Lab Technician',
            'pharmacist'            => 'Pharmacist',
            'accountant'            => 'Accountant',
            'radiology_technician'  => 'Radiology Technician',
        ];

        if ($oldRole !== $request->role) {
            // If new role is a staff role
            if (array_key_exists($request->role, $staffRoles)) {
                $staff = Staff::where('user_id', $user->id)->first();
                if (!$staff) {
                    $names = explode(' ', $user->name, 2);
                    $firstName = $names[0];
                    $lastName = $names[1] ?? '';
                    $dept = Department::first();

                    app(\App\Services\IdReuseService::class)->create(
                        Staff::class,
                        [
                            'user_id'           => $user->id,
                            'first_name'        => $firstName,
                            'last_name'         => $lastName,
                            'email'             => $user->email,
                            'phone'             => $user->phone,
                            'designation'       => $staffRoles[$request->role],
                            'department_id'     => $dept ? $dept->id : null,
                            'has_system_access' => true,
                        ],
                        'Staff profile created via UserController@update'
                    );
                } else {
                    $staff->update([
                        'designation' => $staffRoles[$request->role],
                    ]);
                }
            } else {
                // If the new role is not a staff role (e.g. admin or super_admin), we decouple the staff record
                $staff = Staff::where('user_id', $user->id)->first();
                if ($staff) {
                    $staff->update([
                        'user_id' => null,
                        'has_system_access' => false,
                    ]);
                }
            }
        } else {
            // If role hasn't changed, but details might have changed, sync them to Staff
            $staff = Staff::where('user_id', $user->id)->first();
            if ($staff) {
                $names = explode(' ', $request->name, 2);
                $firstName = $names[0];
                $lastName = $names[1] ?? '';
                $staff->update([
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $request->email,
                    'phone' => $request->phone,
                ]);
            }
        }

        return redirect()->route('users.index')->with('success', 'User account updated successfully.');
    }

    public function destroy(User $user)
    {
        // Don't allow self-deletion
        if ($user->id === auth()->id()) {
            return redirect()->route('users.index')->with('error', 'You cannot delete your own account.');
        }

        // Prevent deleting Root Admin entirely (cannot be deleted even by Root Admin self-delete)
        if ($user->isRootAdmin()) {
            if (!auth()->user()->isRootAdmin()) {
                abort(403, 'You do not have permission to delete the Root Administrator.');
            }
            return redirect()->route('users.index')->with('error', 'The Root Administrator account cannot be deleted.');
        }

        // Hierarchy enforcement for user deletion
        if (!auth()->user()->canDeleteUser($user)) {
            abort(403, 'You do not have permission to delete this user.');
        }

        // Deletion safety: prevent deleting users who have recorded clinical, financial, operational, or audit history
        if ($user->hasHistoricalActivity()) {
            return redirect()->route('users.index')->with('error', 'Cannot delete user: This user has recorded clinical, financial, operational, or audit history. Deactivate the account instead.');
        }

        // If user is linked to a staff record that has clinical/operational history, block deletion
        $staff = Staff::where('user_id', $user->id)->first();
        if ($staff) {
            if ($staff->appointments()->exists() ||
                $staff->prescriptions()->exists() ||
                \App\Models\LabReport::where('staff_id', $staff->id)->exists() ||
                \App\Models\Payroll::where('staff_id', $staff->id)->exists() ||
                \App\Models\Attendance::where('staff_id', $staff->id)->exists() ||
                \App\Models\SalaryAdvance::where('staff_id', $staff->id)->exists() ||
                \App\Models\LeaveRequest::where('staff_id', $staff->id)->exists()) {
                return redirect()->route('users.index')->with('error', 'Cannot delete user: The linked staff member has recorded clinical, appointment, or payroll history.');
            }
        }

        \DB::transaction(function () use ($user) {
            // Decouple staff member user_id to prevent CASCADE deletion
            $staff = Staff::where('user_id', $user->id)->first();
            if ($staff) {
                $staff->update([
                    'user_id' => null,
                    'has_system_access' => false,
                ]);
            }

            $user->delete();
        });

        return redirect()->route('users.index')->with('success', 'User account deleted successfully.');
    }

    /**
     * Return JSON permitted landing pages for dynamic dropdown updates.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function landingPagesJson(Request $request)
    {
        $roleSlug = $request->query('role');
        $userId = $request->query('user_id');

        $user = $userId ? User::find($userId) : null;

        if ($roleSlug) {
            $groups = \App\Services\SidebarService::getAvailableLandingPagesForRole($roleSlug, $user);
        } elseif ($user) {
            $groups = \App\Services\SidebarService::getAvailableLandingPagesForUser($user);
        } else {
            $groups = [];
        }

        return response()->json(['groups' => $groups]);
    }
}
