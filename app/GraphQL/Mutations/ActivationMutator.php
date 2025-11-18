<?php

namespace App\GraphQL\Mutations;

use App\Models\Invitation;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Support\Carbon;
use RuntimeException;

class ActivationMutator
{
    public function __construct(private readonly JwtService $jwt)
    {
    }

    public function activateUser(mixed $_, array $args): array
    {
        $input = $args['input'] ?? [];

        $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
        $firstName = trim((string) ($input['firstName'] ?? ''));
        $lastName = trim((string) ($input['lastName'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $token = (string) ($input['token'] ?? '');

        if ($email === '' || $firstName === '' || $lastName === '' || $password === '' || $token === '') {
            throw new RuntimeException('Переданы некорректные данные');
        }

        $payload = $this->jwt->decode($token);

        if (($payload['type'] ?? null) !== 'invitation' || mb_strtolower((string) ($payload['email'] ?? '')) !== $email) {
            throw new RuntimeException('Неверный токен');
        }

        /** @var Invitation|null $invitation */
        $invitation = Invitation::where('token', $token)
            ->where('email', $email)
            ->first();

        if (!$invitation || $invitation->isExpired() || $invitation->accepted_at) {
            throw new RuntimeException('Приглашение недоступно');
        }

        /** @var User|null $user */
        $user = User::where('email', $email)->first();

        if (!$user || !empty($user->password)) {
            throw new RuntimeException('Аккаунт уже активирован');
        }

        $user->forceFill([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'password' => $password,
            'email_verified_at' => Carbon::now(),
        ])->save();

        $invitation->update(['accepted_at' => Carbon::now()]);

        return [
            'success' => true,
            'message' => 'Пользователь активирован',
        ];
    }
}


