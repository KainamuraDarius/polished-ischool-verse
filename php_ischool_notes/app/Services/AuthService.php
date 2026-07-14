<?php

declare(strict_types=1);

namespace ISchoolNotes\Services;

use ISchoolNotes\Core\Session;
use ISchoolNotes\Repositories\UserRepository;

final class AuthService
{
    public function __construct(private readonly UserRepository $users)
    {
    }

    public function attempt(string $loginId, string $password): bool
    {
        $user = $this->users->findActiveByLoginId($loginId);

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            return false;
        }

        Session::regenerate();
        Session::set('user', [
            'id' => (int) $user['id'],
            'login_id' => $user['school_login_id'],
            'name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ]);
        $this->users->updateLastLogin((int) $user['id']);

        return true;
    }

    public function logout(): void
    {
        Session::destroy();
    }

    public static function dashboardPathFor(array $user): string
    {
        return match ($user['role'] ?? null) {
            'teacher', 'admin' => '/teacher/dashboard',
            'student' => '/student/dashboard',
            default => '/login',
        };
    }
}
