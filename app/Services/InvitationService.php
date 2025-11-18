<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Str;

class InvitationService
{
    public function __construct(private readonly JwtService $jwt)
    {
    }

    public function create(
        User $user,
        Company $company,
        array $roleIds,
        string $type,
        ?User $invitedBy = null,
    ): Invitation {
        $expiresAt = $this->jwt->defaultInvitationExpiry();

        $invitation = Invitation::create([
            'email' => $user->email,
            'token' => Str::uuid()->toString(),
            'type' => $type,
            'company_id' => $company->id,
            'user_id' => $user->id,
            'invited_by_user_id' => $invitedBy?->id,
            'role_ids' => array_values($roleIds),
            'expires_at' => $expiresAt,
        ]);

        $token = $this->jwt->issueForInvitation($invitation);
        $invitation->update(['token' => $token]);

        return $invitation->refresh();
    }
}

