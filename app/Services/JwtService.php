<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Carbon;
use RuntimeException;

class JwtService
{
    public function __construct(
        private readonly string $secret,
        private readonly int $ttlMinutes,
        private readonly int $invitationTtlMinutes,
    ) {
    }

    public function issueForUser(User $user): string
    {
        $now = Carbon::now();

        $payload = [
            'iss' => config('app.url'),
            'type' => 'user',
            'sub' => $user->id,
            'iat' => $now->timestamp,
            'exp' => $now->copy()->addMinutes($this->ttlMinutes)->timestamp,
        ];

        return JWT::encode($payload, $this->secret, 'HS256');
    }

    public function issueForInvitation(Invitation $invitation): string
    {
        $now = Carbon::now();
        $expiresAt = $invitation->expires_at instanceof Carbon
            ? $invitation->expires_at
            : $this->defaultInvitationExpiry();

        $payload = [
            'iss' => config('app.url'),
            'type' => 'invitation',
            'invitation_id' => $invitation->id,
            'email' => $invitation->email,
            'iat' => $now->timestamp,
            'exp' => $expiresAt->timestamp,
        ];

        return JWT::encode($payload, $this->secret, 'HS256');
    }

    public function decode(string $token): array
    {
        try {
            $payload = JWT::decode($token, new Key($this->secret, 'HS256'));
        } catch (\Throwable $exception) {
            throw new RuntimeException('Токен недействителен', previous: $exception);
        }

        return (array) $payload;
    }

    public function defaultInvitationExpiry(): Carbon
    {
        return Carbon::now()->addMinutes($this->invitationTtlMinutes);
    }
}

