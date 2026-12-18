<?php

use PHPUnit\Framework\TestCase;

final class AccountsTest extends TestCase
{
    private ?mysqli $db = null;
    private Accounts $accounts;
    private array $input;

    protected function setUp(): void
    {
        if (getenv('VEXA_TEST_DB') !== '1') {
            $this->markTestSkipped('Enable only on a disposable test database: VEXA_TEST_DB=1');
        }
        $this->db = $this->database()->getConnection();
        $this->db->begin_transaction();
        $this->accounts = new Accounts($this->db);
        $username = 'test_' . bin2hex(random_bytes(6));
        $this->input = [
            'username' => $username, 'display' => 'Test member', 'email' => $username . '@example.test',
            'password' => 'TestPassword123', 'confirm_password' => 'TestPassword123',
        ];
    }

    protected function tearDown(): void
    {
        if ($this->db !== null) {
            $this->db->rollback();
        }
    }

    private function database(): Database
    {
        return Database::getInstance(
            getenv('VEXA_DB_HOST') ?: 'localhost',
            getenv('VEXA_DB_USER') ?: 'root',
            getenv('VEXA_DB_PASSWORD') ?: '',
            getenv('VEXA_DB_NAME') ?: 'vexa_minimal',
            (int)(getenv('VEXA_DB_PORT') ?: 3306)
        );
    }

    public function testSingleton(): void
    {
        $first = $this->database();
        $second = $this->database();
        $this->assertSame($first, $second);
        $this->assertSame($first->getConnection(), $second->getConnection());
    }

    public function testRegisterAndSignIn(): void
    {
        $username = $this->accounts->register($this->input);
        $id = $this->accounts->signIn($this->input);
        $account = $this->accounts->current($id);

        $this->assertSame($this->input['username'], $username);
        $this->assertSame($username, $account['username']);
        $this->assertSame('member', $account['role']);
        $this->assertArrayNotHasKey('password', $account);
    }

    public function testWrongPassword(): void
    {
        $this->accounts->register($this->input);
        $this->expectException(DomainException::class);
        $this->accounts->signIn(['username' => $this->input['username'], 'password' => 'wrong']);
    }

    public function testDuplicateUsername(): void
    {
        $this->accounts->register($this->input);
        $this->expectException(DomainException::class);
        $this->accounts->register($this->input);
    }

    public function testEmailSignIn(): void
    {
        $this->accounts->register($this->input);
        $id = $this->accounts->signIn($this->input);
        $emailLogin = ['username' => strtoupper($this->input['email']), 'password' => $this->input['password']];
        $this->assertSame($id, $this->accounts->signIn($emailLogin));
    }

    public function testDuplicateEmail(): void
    {
        $this->accounts->register($this->input);
        $this->expectException(DomainException::class);
        $this->accounts->register(array_replace($this->input, ['username' => $this->input['username'] . '_2']));
    }

    public function testPasswordMismatch(): void
    {
        $this->expectException(DomainException::class);
        $this->accounts->register(array_replace($this->input, ['confirm_password' => 'DifferentPass123']));
    }

    public function testSuspendedAccountCannotSignIn(): void
    {
        $this->accounts->register($this->input);
        $id = $this->accounts->signIn($this->input);
        Database::execute($this->db, 'UPDATE users SET suspended=1 WHERE id=?', [$id]);
        $this->assertNull($this->accounts->current($id));
        $this->expectException(DomainException::class);
        $this->accounts->signIn($this->input);
    }
    public function testPasswordIsStoredAsHash(): void
    {
        $this->accounts->register($this->input);
        $id = $this->accounts->signIn($this->input);
        $row = Database::execute($this->db, 'SELECT password FROM users WHERE id=?', [$id])->fetch_assoc();
        $this->assertNotSame($this->input['password'], $row['password']);
        $this->assertTrue(password_verify($this->input['password'], $row['password']));
    }

    public function testRegistrationCannotChooseAdminRole(): void
    {
        $this->accounts->register(array_replace($this->input, ['role' => 'admin']));
        $id = $this->accounts->signIn($this->input);
        $this->assertSame('member', $this->accounts->current($id)['role']);
    }

    public function testDuplicateEmailWithDifferentCaseIsRejected(): void
    {
        $this->accounts->register($this->input);
        $this->expectException(DomainException::class);
        $this->accounts->register(array_replace($this->input, [
            'username' => $this->input['username'] . '_2',
            'email' => strtoupper($this->input['email']),
        ]));
    }
}
