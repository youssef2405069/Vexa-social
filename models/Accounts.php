<?php

final class Accounts
{
    public function __construct(private mysqli $db) {}

    public function register(array $input): string
    {
        $username = Input::username($input['username'] ?? null);
        $password = Input::password($input['password'] ?? null, Input::PASSWORD_MIN);
        try {
            Database::execute($this->db, 
                'INSERT INTO users (username, password, display) VALUES (?, ?, ?)',
                [$username, password_hash($password, PASSWORD_DEFAULT), $username]
            );
        } catch (mysqli_sql_exception $error) {
            if ($error->getCode() !== 1062) {
                throw $error;
            }
            throw new DomainException('That username is already taken.');
        }
        return $username;
    }

    public function signIn(array $input): int
    {
        $username = Input::username($input['username'] ?? null);
        $password = Input::password($input['password'] ?? null);
        $account = Database::execute($this->db, 
            'SELECT id, password FROM users WHERE username = ? AND suspended = 0',
            [$username]
        )->fetch_assoc();
        if (!$account || !$account['password'] || !password_verify($password, $account['password'])) {
            throw new DomainException('Username or password is incorrect.');
        }
        return (int) $account['id'];
    }

    public function current(int $id): ?array
    {
        return Database::execute($this->db, 
            'SELECT id, username, role, display, bio, profile_visibility, favorite_section FROM users WHERE id = ? AND password IS NOT NULL AND suspended = 0',
            [$id]
        )->fetch_assoc();
    }
}
