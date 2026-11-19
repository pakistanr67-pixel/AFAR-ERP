<?php

namespace App\Middleware;

use App\Services\AuthService;

class RoleMiddleware
{
    public static function handle(array $roles): void
    {
        AuthService::requireRole($roles);
    }
}
