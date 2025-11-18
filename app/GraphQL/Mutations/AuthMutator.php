<?php

namespace App\GraphQL\Mutations;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AuthMutator
{
    public function __construct(private readonly JwtService $jwt)
    {
    }

    public function login(mixed $_, array $args): array
    {
        $input = $args['input'] ?? [];
        $email = mb_strtolower($input['email'] ?? '');
        $password = $input['password'] ?? '';

        /** @var User|null $user */
        $user = User::where('email', $email)->first();

        if (!$user || empty($user->password) || !Hash::check($password, $user->password)) {
            throw new RuntimeException('Неверный логин или пароль');
        }

        $user->forceFill(['last_login_at' => Carbon::now()])->save();

        return [
            'token' => $this->jwt->issueForUser($user),
            'userId' => $user->id,
            'organizations' => $user->organizationAccess(),
        ];
    }
}


