<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class JwtAuth
{
    public function __construct(private readonly JwtService $jwt)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $this->extractToken($request);

        if (!$token) {
            throw new AuthenticationException('Требуется токен авторизации');
        }

        $payload = $this->jwt->decode($token);

        if (($payload['type'] ?? null) !== 'user' || empty($payload['sub'])) {
            throw new AuthenticationException('Неверный тип токена');
        }

        /** @var User|null $user */
        $user = User::find($payload['sub']);

        if (!$user || empty($user->password)) {
            throw new AuthenticationException('Пользователь недоступен');
        }

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }

    private function extractToken(Request $request): ?string
    {
        $header = $request->header('Authorization');

        if (!$header || !str_starts_with($header, 'Bearer ')) {
            return null;
        }

        return substr($header, 7);
    }
}
