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
        $this->input = ['username' => 'test_' . bin2hex(random_bytes(6)), 'password' => 'TestPassword123'];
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

    public function testSuspendedAccountCannotSignIn(): void
    {
        $this->accounts->register($this->input);
        $id = $this->accounts->signIn($this->input);
        Database::execute($this->db, 'UPDATE users SET suspended=1 WHERE id=?', [$id]);
        $this->assertNull($this->accounts->current($id));
        $this->expectException(DomainException::class);
        $this->accounts->signIn($this->input);
    }
}
