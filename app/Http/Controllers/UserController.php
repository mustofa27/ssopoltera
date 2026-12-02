<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\ProgramStudy;
use App\Models\Role;
use App\Models\SupportUnit;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\PasswordPolicyService;
use App\Support\RolePermissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidationValidator;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly PasswordPolicyService $passwordPolicy
    ) {}

    public function search(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        if (mb_strlen($query) < 2) {
            return response()->json(['data' => []]);
        }

        $users = User::query()
            ->select(['id', 'name', 'email'])
            ->with(['primaryAffiliation.department:id,name', 'primaryAffiliation.programStudy:id,name'])
            ->where(function ($innerQuery) use ($query) {
                $innerQuery
                    ->where('name', 'like', "%{$query}%")
                    ->orWhere('email', 'like', "%{$query}%");
            })
            ->orderBy('name')
            ->limit(15)
            ->get()
            ->map(function (User $user): array {
                $affiliation = $user->primaryAffiliation?->programStudy?->name
                    ?? $user->primaryAffiliation?->department?->name
                    ?? 'No primary affiliation';

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'affiliation' => $affiliation,
                    'label' => $user->name.' ('.$user->email.')',
                ];
            })
            ->values();

        return response()->json(['data' => $users]);
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->with([
                'roles',
                'primaryAffiliation.department',
                'primaryAffiliation.programStudy.department',
                'primaryAffiliation.supportUnit',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($innerQuery) use ($search) {
                    $innerQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%")
                        ->orWhere('job_title', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%")
                        ->orWhere('nrp', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('users.index', compact('users', 'search'));
    }

    public function create(Request $request): View
    {
        return view('users.create', $this->formOptions($request->user()));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateUser($request);
        $this->guardPrivilegedRoleAssignment($request, $validated['roles'] ?? []);

        $user = DB::transaction(function () use ($validated): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'] ?? null,
                'password_changed_at' => ! empty($validated['password']) ? now() : null,
                'department' => $this->resolveDepartmentName($validated),
                'job_title' => $validated['job_title'] ?? null,
                'user_type' => $validated['user_type'],
                'employee_type' => $validated['employee_type'] ?? null,
                'nip' => $validated['nip'] ?? null,
                'nrp' => $validated['nrp'] ?? null,
                'is_active' => (bool) ($validated['is_active'] ?? false),
                'email_verified_at' => now(),
            ]);

            $user->roles()->sync($validated['roles'] ?? []);
            $this->syncAffiliations($user, $validated);

            if (! empty($validated['password'])) {
                $this->passwordPolicy->recordHistory($user);
            }

            return $user;
        });

        AuditLogger::log(
            event: 'user.management',
            action: 'created',
            request: $request,
            targetType: User::class,
            targetId: $user->id,
            targetLabel: $user->email,
            metadata: [
                'user_type' => $user->user_type,
                'employee_type' => $user->employee_type,
                'roles' => $user->roles()->pluck('slug')->all(),
            ]
        );

        return redirect()->route('users.index')->with('success', 'User created successfully.');
    }

    public function edit(Request $request, User $user): View
    {
        $this->guardPrivilegedTargetUser($request, $user);

        $user->load([
            'roles',
            'affiliations.supportUnit',
            'primaryAffiliation.department',
            'primaryAffiliation.programStudy',
            'primaryAffiliation.supportUnit',
        ]);

        return view('users.edit', array_merge($this->formOptions($request->user()), compact('user')));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->guardPrivilegedTargetUser($request, $user);

        $validated = $this->validateUser($request, $user);
        $this->guardPrivilegedRoleAssignment($request, $validated['roles'] ?? [], $user);

        DB::transaction(function () use ($user, $validated): void {
            $user->fill([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'department' => $this->resolveDepartmentName($validated),
                'job_title' => $validated['job_title'] ?? null,
                'user_type' => $validated['user_type'],
                'employee_type' => $validated['employee_type'] ?? null,
                'nip' => $validated['nip'] ?? null,
                'nrp' => $validated['nrp'] ?? null,
                'is_active' => (bool) ($validated['is_active'] ?? false),
            ]);

            if (! empty($validated['password'])) {
                $user->password = $validated['password'];
                $user->password_changed_at = now();
            }

            $user->save();
            $user->roles()->sync($validated['roles'] ?? []);
            $this->syncAffiliations($user, $validated);

            if (! empty($validated['password'])) {
                $this->passwordPolicy->recordHistory($user);
            }
        });

        AuditLogger::log(
            event: 'user.management',
            action: 'updated',
            request: $request,
            targetType: User::class,
            targetId: $user->id,
            targetLabel: $user->email,
            metadata: [
                'is_active' => $user->is_active,
                'user_type' => $user->user_type,
                'employee_type' => $user->employee_type,
            ]
        );

        return redirect()->route('users.index')->with('success', 'User updated successfully.');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        $this->guardPrivilegedTargetUser($request, $user);

        if ($request->user()?->id === $user->id) {
            return redirect()->route('users.index')->with('error', 'You cannot deactivate your own account.');
        }

        if ($user->is_active && $user->hasRole('super-admin')) {
            $otherActiveSuperAdmins = User::query()
                ->where('id', '!=', $user->id)
                ->where('is_active', true)
                ->whereHas('roles', fn ($query) => $query->where('slug', 'super-admin'))
                ->count();

            if ($otherActiveSuperAdmins === 0) {
                return redirect()->route('users.index')->with('error', 'Cannot deactivate the last active Super Admin account.');
            }
        }

        $user->update(['is_active' => ! $user->is_active]);

        AuditLogger::log(
            event: 'user.management',
            action: $user->is_active ? 'activated' : 'deactivated',
            request: $request,
            targetType: User::class,
            targetId: $user->id,
            targetLabel: $user->email,
            metadata: ['is_active' => $user->is_active]
        );

        return redirect()->route('users.index')->with('success', 'User status updated.');
    }

    private function canManagePrivilegedRoles(?User $actor): bool
    {
        if (! $actor) {
            return false;
        }

        return $actor->hasRole('super-admin') || $actor->hasPermission(RolePermissions::MANAGE_ROLES);
    }

    private function isPrivilegedRole(Role $role): bool
    {
        return $role->slug === 'super-admin' || $role->hasPermission(RolePermissions::MANAGE_ROLES);
    }

    private function isPrivilegedUser(User $user): bool
    {
        $user->loadMissing('roles');

        return $user->roles->contains(fn (Role $role): bool => $this->isPrivilegedRole($role));
    }

    private function guardPrivilegedTargetUser(Request $request, User $targetUser): void
    {
        if ($this->canManagePrivilegedRoles($request->user())) {
            return;
        }

        if ($this->isPrivilegedUser($targetUser)) {
            AuditLogger::log(
                event: 'security.authorization',
                action: 'privilege_escalation_blocked',
                request: $request,
                targetType: User::class,
                targetId: $targetUser->id,
                targetLabel: $targetUser->email,
                metadata: ['reason' => 'privileged_target_user']
            );

            abort(403, 'You are not authorized to manage privileged accounts.');
        }
    }

    /**
     * @param  array<int, int|string>  $roleIds
     */
    private function guardPrivilegedRoleAssignment(Request $request, array $roleIds, ?User $targetUser = null): void
    {
        if ($this->canManagePrivilegedRoles($request->user()) || empty($roleIds)) {
            return;
        }

        $selectedRoles = Role::query()->whereIn('id', $roleIds)->get();
        $hasPrivilegedRole = $selectedRoles->contains(fn (Role $role): bool => $this->isPrivilegedRole($role));

        if ($hasPrivilegedRole) {
            AuditLogger::log(
                event: 'security.authorization',
                action: 'privilege_escalation_blocked',
                request: $request,
                targetType: User::class,
                targetId: $targetUser?->id,
                targetLabel: $targetUser?->email ?? (string) $request->input('email'),
                metadata: [
                    'reason' => 'privileged_role_assignment',
                    'attempted_roles' => $selectedRoles->pluck('slug')->all(),
                ]
            );

            abort(403, 'You are not authorized to assign privileged roles.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(?User $actor = null): array
    {
        $roles = Role::orderBy('name')->get();

        if (! $this->canManagePrivilegedRoles($actor)) {
            $roles = $roles->reject(fn (Role $role): bool => $this->isPrivilegedRole($role))->values();
        }

        return [
            'roles' => $roles,
            'departments' => Department::orderBy('name')->get(),
            'programStudies' => ProgramStudy::with('department')->orderBy('name')->get(),
            'supportUnits' => SupportUnit::orderBy('name')->get(),
            'userTypes' => [
                'student' => 'Student',
                'employee' => 'Employee',
            ],
            'employeeTypes' => [
                'lecturer' => 'Lecturer',
                'lab_technician' => 'Laboratory Technician',
                'staff' => 'Staff / Administration',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validateUser(Request $request, ?User $user = null): array
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => ['nullable', $this->passwordPolicy->passwordRule()],
            'job_title' => ['nullable', 'string', 'max:255'],
            'user_type' => ['required', Rule::in(['student', 'employee'])],
            'employee_type' => ['nullable', Rule::in(['lecturer', 'lab_technician', 'staff'])],
            'nip' => ['nullable', 'string', 'max:50', Rule::unique('users', 'nip')->ignore($user?->id)],
            'nrp' => ['nullable', 'string', 'max:50', Rule::unique('users', 'nrp')->ignore($user?->id)],
            'is_active' => ['nullable', 'boolean'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['exists:roles,id'],
            'primary_department_id' => ['nullable', 'exists:departments,id'],
            'primary_program_study_id' => ['nullable', 'exists:program_studies,id'],
            'primary_support_unit_id' => ['nullable', 'exists:support_units,id'],
            'support_unit_ids' => ['nullable', 'array'],
            'support_unit_ids.*' => ['exists:support_units,id'],
        ]);

        $validator->after(function (ValidationValidator $validator) use ($user) {
            $data = $validator->getData();

            $userType = $data['user_type'] ?? null;
            $employeeType = $data['employee_type'] ?? null;
            $primaryDepartmentId = $data['primary_department_id'] ?? null;
            $primaryProgramStudyId = $data['primary_program_study_id'] ?? null;
            $primarySupportUnitId = $data['primary_support_unit_id'] ?? null;
            $supportUnitIds = array_filter((array) ($data['support_unit_ids'] ?? []));

            if ($userType === 'student') {
                if (empty($data['nrp'])) {
                    $validator->errors()->add('nrp', 'NRP is required for students.');
                }

                if (! empty($data['nip'])) {
                    $validator->errors()->add('nip', 'NIP must be empty for students.');
                }

                if (! empty($employeeType)) {
                    $validator->errors()->add('employee_type', 'Employee type must be empty for students.');
                }

                if (empty($primaryProgramStudyId)) {
                    $validator->errors()->add('primary_program_study_id', 'Primary program study is required for students.');
                }
            }

            if ($userType === 'employee') {
                if (empty($data['nip'])) {
                    $validator->errors()->add('nip', 'NIP is required for employees.');
                }

                if (! empty($data['nrp'])) {
                    $validator->errors()->add('nrp', 'NRP must be empty for employees.');
                }

                if (empty($employeeType)) {
                    $validator->errors()->add('employee_type', 'Employee type is required for employees.');
                }

                if ($employeeType === 'lecturer' && empty($primaryProgramStudyId)) {
                    $validator->errors()->add('primary_program_study_id', 'Primary program study is required for lecturers.');
                }

                if ($employeeType === 'staff' && empty($primarySupportUnitId) && count($supportUnitIds) === 0) {
                    $validator->errors()->add('primary_support_unit_id', 'At least one support unit is required for staff.');
                }

                if ($employeeType === 'lab_technician' && empty($primaryDepartmentId) && empty($primaryProgramStudyId) && empty($primarySupportUnitId) && count($supportUnitIds) === 0) {
                    $validator->errors()->add('primary_department_id', 'At least one affiliation is required for laboratory technicians.');
                }
            }

            if (! empty($primaryProgramStudyId)) {
                $programStudy = ProgramStudy::find($primaryProgramStudyId);

                if ($programStudy && ! empty($primaryDepartmentId) && (int) $programStudy->department_id !== (int) $primaryDepartmentId) {
                    $validator->errors()->add('primary_program_study_id', 'Selected program study does not belong to the selected department.');
                }
            }

            if ($user && ! empty($data['password']) && $this->passwordPolicy->isReused($user, (string) $data['password'])) {
                $validator->errors()->add('password', 'Password cannot match your recent password history.');
            }
        });

        return $validator->validate();
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncAffiliations(User $user, array $validated): void
    {
        $user->affiliations()->delete();

        $programStudy = ! empty($validated['primary_program_study_id'])
            ? ProgramStudy::find($validated['primary_program_study_id'])
            : null;

        $primaryDepartmentId = $validated['primary_department_id'] ?? $programStudy?->department_id;
        $primarySupportUnitId = $validated['primary_support_unit_id'] ?? null;
        $affiliationType = $validated['user_type'] === 'student'
            ? 'student'
            : ($validated['employee_type'] ?? 'employee');

        if ($primaryDepartmentId || $programStudy || $primarySupportUnitId) {
            $user->affiliations()->create([
                'department_id' => $primaryDepartmentId,
                'program_study_id' => $programStudy?->id,
                'support_unit_id' => $primarySupportUnitId,
                'affiliation_type' => $affiliationType,
                'is_primary' => true,
            ]);
        }

        Collection::make($validated['support_unit_ids'] ?? [])
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->reject(fn (int $id) => $primarySupportUnitId && $id === (int) $primarySupportUnitId)
            ->each(function (int $supportUnitId) use ($user, $affiliationType) {
                $user->affiliations()->create([
                    'support_unit_id' => $supportUnitId,
                    'affiliation_type' => $affiliationType,
                    'is_primary' => false,
                ]);
            });
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function resolveDepartmentName(array $validated): ?string
    {
        if (! empty($validated['primary_program_study_id'])) {
            $programStudy = ProgramStudy::with('department')->find($validated['primary_program_study_id']);

            return $programStudy?->department?->name;
        }

        if (! empty($validated['primary_department_id'])) {
            return Department::find($validated['primary_department_id'])?->name;
        }

        return null;
    }
}
