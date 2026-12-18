<?php

use PHPUnit\Framework\TestCase;

// These model tests use real SQL but roll back their own temporary fixtures.
// Avoid model methods that start/commit their own transactions in this class.
final class SocialPlatformTest extends TestCase
{
    private ?mysqli $db = null;
    private Social $social;
    private Posts $posts;
    private Communities $communities;
    private Admin $admin;
    private int $owner;
    private int $member;
    private int $outsider;
    private int $section;
    private int $post;
    private string $tag;

    protected function setUp(): void
    {
        if (getenv('VEXA_TEST_DB') !== '1') {
            $this->markTestSkipped('Enable only on a disposable test database: VEXA_TEST_DB=1');
        }

        $this->db = Database::getInstance(
            getenv('VEXA_DB_HOST') ?: 'localhost',
            getenv('VEXA_DB_USER') ?: 'root',
            getenv('VEXA_DB_PASSWORD') ?: '',
            getenv('VEXA_DB_NAME') ?: 'vexa_minimal',
            (int)(getenv('VEXA_DB_PORT') ?: 3306)
        )->getConnection();
        $this->db->begin_transaction();
        $this->social = new Social($this->db);
        $this->posts = new Posts($this->db);
        $this->communities = new Communities($this->db, $this->social);
        $this->admin = new Admin($this->db, $this->social);
        $this->tag = 'qa_' . bin2hex(random_bytes(6));

        $this->owner = $this->addUser('owner');
        $this->member = $this->addUser('member');
        $this->outsider = $this->addUser('outsider');

        Database::execute($this->db, 'INSERT INTO sections (name,description,owner_id) VALUES (?,?,?)',
            [$this->tag, 'Temporary test community', $this->owner]);
        $this->section = (int)$this->db->insert_id;
        Database::execute($this->db, 'INSERT INTO posts (user_id,section_id,title,content,visibility) VALUES (?,?,?,?,?)',
            [$this->owner, $this->section, $this->tag, 'Temporary test post', 'public']);
        $this->post = (int)$this->db->insert_id;
    }

    protected function tearDown(): void
    {
        if ($this->db !== null) $this->db->rollback();
    }

    private function addUser(string $suffix): int
    {
        $name = $this->tag . '_' . $suffix;
        Database::execute($this->db, 'INSERT INTO users (username,email,password,display,bio) VALUES (?,?,?,?,?)',
            [$name, $name . '@example.test', password_hash('QA-only-12345', PASSWORD_DEFAULT), 'QA display', 'QA bio']);
        return (int)$this->db->insert_id;
    }

    private function follow(int $from, int $to): void
    {
        Database::execute($this->db, 'INSERT INTO follows (user_id,target_id) VALUES (?,?)', [$from, $to]);
    }

    public function testPrivatePostIsExcludedFromSearchAndSavedFeed(): void
    {
        $post = $this->posts->visible($this->post, $this->member);
        $this->admin->postAction('bookmark', $this->member, $this->post, [], $post);
        $this->assertCount(1, $this->posts->feed($this->member, mode: 'saved', query: $this->tag));

        Database::execute($this->db, "UPDATE posts SET visibility='private' WHERE id=?", [$this->post]);
        $this->assertSame([], $this->posts->feed($this->member, mode: 'saved', query: $this->tag));
        $this->assertSame([], $this->posts->feed(0, query: $this->tag));
        $this->assertSame($this->post, (int)$this->posts->visible($this->post, $this->owner)['id']);
    }

    public function testMutualPostRequiresBothFollows(): void
    {
        Database::execute($this->db, "UPDATE posts SET visibility='mutual' WHERE id=?", [$this->post]);
        $this->follow($this->member, $this->owner);
        $this->assertSame([], $this->posts->feed($this->member, query: $this->tag));
        $this->follow($this->owner, $this->member);
        $this->assertCount(1, $this->posts->feed($this->member, query: $this->tag));
        $this->assertSame([], $this->posts->feed($this->outsider, query: $this->tag));
    }

    public function testUnlistedCommunityIsExcludedFromDirectoryButAccessibleById(): void
    {
        $this->assertCount(1, $this->communities->directory(0, $this->tag));
        Database::execute($this->db, 'UPDATE sections SET listed=0 WHERE id=?', [$this->section]);
        $this->assertSame([], $this->communities->directory(0, $this->tag));
        $this->assertSame($this->section, (int)$this->communities->detail($this->section, 0, false)['id']);
    }

    public function testDuplicateReportDoesNotCreateAnotherRecord(): void
    {
        $post = $this->posts->visible($this->post, $this->member);
        $this->admin->postAction('report-post', $this->member, $this->post, ['reason' => 'First report'], $post);
        $this->admin->postAction('report-post', $this->member, $this->post, ['reason' => 'Repeated report'], $post);
        $reports = $this->social->rows('SELECT id,reason FROM post_reports WHERE post_id=? AND reporter_id=?',
            [$this->post, $this->member]);
        $this->assertCount(1, $reports);
        $this->assertSame('First report', $reports[0]['reason']);
        $this->admin->resolveReport((int)$reports[0]['id']);
        $row = $this->social->rows('SELECT reviewed_at FROM post_reports WHERE id=?', [(int)$reports[0]['id']])[0];
        $this->assertNotNull($row['reviewed_at']);
    }

    public function testReportOwnPostIsRejected(): void
    {
        $post = $this->posts->visible($this->post, $this->owner);
        $this->expectException(DomainException::class);
        $this->admin->postAction('report-post', $this->owner, $this->post, ['reason' => 'Own post'], $post);
    }

    public function testMutedNoticeAndRecipientOwnership(): void
    {
        $this->social->saveNoticePreferences($this->member, ['follow']);
        $this->social->notify($this->member, $this->owner, 'follow');
        $this->assertSame(0, $this->social->unreadCount($this->member));

        $this->social->saveNoticePreferences($this->member, []);
        $this->social->notify($this->member, $this->owner, 'follow');
        $notices = $this->social->notices($this->member);
        $this->assertCount(1, $notices);
        $id = (int)$notices[0]['id'];
        $this->social->changeNotice('dismiss-notice', $this->outsider, $id);
        $this->assertSame(1, $this->social->unreadCount($this->member));
        $this->social->changeNotice('read-notice', $this->member, $id);
        $this->assertSame(0, $this->social->unreadCount($this->member));
        $this->assertCount(1, $this->social->notices($this->member));
    }

    public function testReadReceiptsDoNotAffectAnotherConversation(): void
    {
        Database::execute($this->db, 'INSERT INTO messages (sender_id,recipient_id,content) VALUES (?,?,?)',
            [$this->owner, $this->member, 'First conversation']);
        $first = (int)$this->db->insert_id;
        Database::execute($this->db, 'INSERT INTO messages (sender_id,recipient_id,content) VALUES (?,?,?)',
            [$this->owner, $this->outsider, 'Other conversation']);
        $second = (int)$this->db->insert_id;

        // Even a cursor past the second message must only mark the member's thread.
        $this->social->readThread($this->member, $this->owner, $second);
        $this->assertNotNull($this->social->rows('SELECT read_at FROM messages WHERE id=?', [$first])[0]['read_at']);
        $this->assertNull($this->social->rows('SELECT read_at FROM messages WHERE id=?', [$second])[0]['read_at']);
        $this->assertCount(1, $this->social->conversation($this->member, $this->owner, 0));
    }
}
