<?php

final class Accounts
{
    public function __construct(private mysqli $db) {}

    public function register(array $input): string
    {
        $username = Input::username($input['username'] ?? null);
        $display = Input::text($input['display'] ?? null, 'Full name', Input::DISPLAY_LIMIT);
        $email = Input::email($input['email'] ?? null);
        $password = Input::password($input['password'] ?? null, Input::PASSWORD_MIN);
        if ($password !== ($input['confirm_password'] ?? null)) {
            throw new DomainException('Passwords do not match.');
        }
        try {
            Database::execute($this->db,
                'INSERT INTO users (username, email, password, display) VALUES (?, ?, ?, ?)',
                [$username, $email, password_hash($password, PASSWORD_DEFAULT), $display]
            );
        } catch (mysqli_sql_exception $error) {
            if ($error->getCode() !== 1062) {
                throw $error;
            }
            throw new DomainException('That username or email is already in use.');
        }
        return $username;
    }

    public function signIn(array $input): int
    {
        $identifier = Input::text($input['username'] ?? null, 'Username or email', 254);
        $password = Input::password($input['password'] ?? null);
        $account = str_contains($identifier, '@')
            ? Database::execute($this->db,
                'SELECT id, password FROM users WHERE email = ? AND suspended = 0',
                [strtolower($identifier)]
            )->fetch_assoc()
            : Database::execute($this->db,
                'SELECT id, password FROM users WHERE username = ? AND suspended = 0',
                [$identifier]
            )->fetch_assoc();
        if (!$account || !$account['password'] || !password_verify($password, $account['password'])) {
            throw new DomainException('Username, email or password is incorrect.');
        }
        return (int) $account['id'];
    }

    public function current(int $id): ?array
    {
        return Database::execute($this->db, 
            'SELECT id, username, role, display, bio, profile_visibility, favorite_section, avatar_image, cover_image, muted_notices FROM users WHERE id = ? AND password IS NOT NULL AND suspended = 0',
            [$id]
        )->fetch_assoc();
    }
}
