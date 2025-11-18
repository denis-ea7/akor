<?php

namespace App\GraphQL\Mutations;

use App\Models\Company;
use App\Models\Invitation;
use App\Models\Role;
use App\Models\User;
use App\Models\UserCompany;
use App\Models\UserCompanyRole;
use App\Services\InvitationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrganizationMutator
{
    public function __construct(private readonly InvitationService $invitations)
    {
    }

    public function inviteOrganization(mixed $_, array $args): array
    {
        $currentUser = $this->requireAuthenticatedUser();

        if (!$this->userHasRole($currentUser, [Role::SERVICE_ADMIN])) {
            throw new RuntimeException('Недостаточно прав');
        }

        $input = $args['input'] ?? [];
        $ownerEmail = mb_strtolower(trim((string) ($input['ownerEmail'] ?? '')));
        $companyName = trim((string) ($input['companyName'] ?? ''));

        if ($ownerEmail === '' || $companyName === '') {
            throw new RuntimeException('Переданы некорректные данные');
        }

        if (Company::where('name', $companyName)->exists()) {
            throw new RuntimeException('Организация уже существует');
        }

        return DB::transaction(function () use ($currentUser, $ownerEmail, $companyName) {
            $owner = User::firstOrCreate(['email' => $ownerEmail]);

            $company = Company::create([
                'name' => $companyName,
                'created_by_user_id' => $currentUser->id,
            ]);

            $membership = UserCompany::firstOrCreate([
                'user_id' => $owner->id,
                'company_id' => $company->id,
            ]);

            $this->assignRoles($membership, [Role::COMPANY_OWNER], $currentUser->id);

            $invitation = $this->invitations->create(
                $owner,
                $company,
                [Role::COMPANY_OWNER],
                'organization_owner',
                $currentUser
            );

            return $this->formatInvitationPayload($invitation);
        });
    }

    public function inviteUser(mixed $_, array $args): array
    {
        $currentUser = $this->requireAuthenticatedUser();
        $input = $args['input'] ?? [];

        $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
        $companyId = (int) ($input['companyId'] ?? 0);
        $roleIds = array_values(array_unique(array_map('intval', $input['roleIds'] ?? [])));

        if ($email === '' || $companyId <= 0 || $roleIds === []) {
            throw new RuntimeException('Переданы некорректные данные');
        }

        $allowedRoles = [Role::COMPANY_ADMIN, Role::COMPANY_USER];
        $invalid = array_diff($roleIds, $allowedRoles);

        if ($invalid !== []) {
            throw new RuntimeException('Неверный список ролей');
        }

        $company = Company::find($companyId);

        if (!$company) {
            throw new RuntimeException('Организация не найдена');
        }

        $canManage = $this->userHasRole($currentUser, [Role::SERVICE_ADMIN])
            || $this->userHasRole($currentUser, [Role::COMPANY_OWNER, Role::COMPANY_ADMIN], $company->id);

        if (!$canManage) {
            throw new RuntimeException('Недостаточно прав для приглашения в эту организацию');
        }

        return DB::transaction(function () use ($company, $currentUser, $email, $roleIds) {
            $user = User::firstOrCreate(['email' => $email]);

            $membership = UserCompany::firstOrCreate([
                'user_id' => $user->id,
                'company_id' => $company->id,
            ]);

            $this->assignRoles($membership, $roleIds, $currentUser->id);

            $invitation = $this->invitations->create(
                $user,
                $company,
                $roleIds,
                'company_user',
                $currentUser
            );

            return $this->formatInvitationPayload($invitation);
        });
    }

    private function assignRoles(UserCompany $membership, array $roleIds, ?int $assignedBy): void
    {
        foreach ($roleIds as $roleId) {
            UserCompanyRole::firstOrCreate(
                [
                    'user_company_id' => $membership->id,
                    'role_id' => $roleId,
                ],
                [
                    'assigned_by_user_id' => $assignedBy,
                ]
            );
        }
    }

    private function formatInvitationPayload(Invitation $invitation): array
    {
        return [
            'invitationId' => $invitation->id,
            'invitationToken' => $invitation->token,
            'expiresAt' => $invitation->expires_at,
        ];
    }

    private function requireAuthenticatedUser(): User
    {
        $user = Auth::user();

        if (!$user instanceof User) {
            throw new RuntimeException('Не удалось определить пользователя');
        }

        return $user;
    }

    private function userHasRole(User $user, array $roleIds, ?int $companyId = null): bool
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, UserCompany> $memberships */
        $memberships = $user->memberships()
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->with('roleAssignments')
            ->get();

        foreach ($memberships as $membership) {
            $ids = $membership->roleAssignments->pluck('role_id')->all();

            if (array_intersect($ids, $roleIds) !== []) {
                return true;
            }
        }

        return false;
    }
}


