<?php

declare(strict_types=1);

namespace ISchoolNotes\Repositories;

use PDO;

final class UserRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function findActiveByLoginId(string $loginId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT users.id, users.school_login_id, users.full_name, users.email, users.password_hash,
                    users.status, roles.name AS role
             FROM users
             INNER JOIN roles ON roles.id = users.role_id
             WHERE users.school_login_id = :login_id AND users.status = 'active'
             LIMIT 1"
        );
        $stmt->execute(['login_id' => $loginId]);
        $user = $stmt->fetch();

        return is_array($user) ? $user : null;
    }

    public function updateLastLogin(int $userId): void
    {
        $stmt = $this->db->prepare('UPDATE users SET last_login_at = NOW(), updated_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $userId]);
    }
}
