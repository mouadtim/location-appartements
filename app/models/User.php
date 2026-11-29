<?php

class User
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Find a user by email
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * Find a user by ID
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT id, full_name, email, phone, role, is_active, created_at FROM users WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * Register a new user (client or owner only — RG01, RG09)
     */
    public function create(string $fullName, string $email, string $plainPassword, ?string $phone, string $role): bool
    {
        // Strictly restrict public registration to 'client' or 'owner'
        if (!in_array($role, ['client', 'owner'], true)) {
            return false;
        }

        $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

        $stmt = $this->db->prepare("
            INSERT INTO users (full_name, email, password, phone, role)
            VALUES (:full_name, :email, :password, :phone, :role)
        ");

        return $stmt->execute([
            'full_name' => $fullName,
            'email'     => $email,
            'password'  => $hashedPassword,
            'phone'     => $phone ?: null,
            'role'      => $role,
        ]);
    }

    /**
     * Update basic profile details
     */
    public function updateProfile(int $id, string $fullName, string $email, ?string $phone): bool
    {
        $stmt = $this->db->prepare("
            UPDATE users
            SET full_name = :full_name, email = :email, phone = :phone
            WHERE id = :id
        ");

        return $stmt->execute([
            'id'        => $id,
            'full_name' => $fullName,
            'email'     => $email,
            'phone'     => $phone ?: null,
        ]);
    }

    /**
     * Update user password
     */
    public function updatePassword(int $id, string $newPlainPassword): bool
    {
        $hashedPassword = password_hash($newPlainPassword, PASSWORD_DEFAULT);

        $stmt = $this->db->prepare("UPDATE users SET password = :password WHERE id = :id");
        return $stmt->execute([
            'id'       => $id,
            'password' => $hashedPassword,
        ]);
    }

    /**
     * Verify current password for a user ID
     */
    public function verifyCurrentPassword(int $id, string $plainPassword): bool
    {
        $stmt = $this->db->prepare("SELECT password FROM users WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row && password_verify($plainPassword, $row['password']);
    }


    /**
     * Get all users for Admin supervision
     */
    public function getAll(): array
    {
        $stmt = $this->db->query(
            "SELECT id, full_name, email, phone, role, is_active, created_at
             FROM users
             ORDER BY created_at DESC"
        );

        return $stmt->fetchAll();
    }

    /**
     * Toggle user active status (activate/ban)
     */
    public function toggleActive(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE users
             SET is_active = NOT is_active
             WHERE id = :id AND role != 'admin'"
        );

        return $stmt->execute(['id' => $id]);
    }

    /**
     * Delete a non-admin user
     */
    public function deleteUser(int $id): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM users
             WHERE id = :id AND role != 'admin'"
        );

        return $stmt->execute(['id' => $id]);
    }

}