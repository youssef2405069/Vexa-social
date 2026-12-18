<?php

final class Communities
{
    public function __construct(private mysqli $db, private Social $social) {}

    public function directory(int $viewer, string $query = '', string $sort = 'name', bool $limited = true): array
    {
        $order = $sort === 'active' ? 'latest DESC,s.name' : ($sort === 'popular' ? 'member_count DESC,s.name' : 's.name');
        return $this->social->rows("SELECT s.*,
            EXISTS(SELECT 1 FROM community_members cm WHERE cm.section_id=s.id AND cm.user_id=?) AS joined,
            (SELECT COUNT(*) FROM community_members cm JOIN users m ON m.id=cm.user_id
                WHERE cm.section_id=s.id AND m.suspended=0) AS member_count,
            (SELECT MAX(p.created_at) FROM posts p JOIN users u ON u.id=p.user_id
                WHERE p.section_id=s.id AND p.visibility IN ('public','members') AND p.hidden=0 AND u.suspended=0) AS latest
            FROM sections s WHERE s.listed=1 AND (?='' OR LOCATE(?,s.name)>0
                OR LOCATE(?,s.description)>0 OR LOCATE(?,s.category)>0) ORDER BY $order" . ($limited ? " LIMIT 60" : ""),
            [$viewer,$query,$query,$query,$query]);
    }

    public function detail(int $id, int $viewer, bool $admin): array
    {
        $section = $this->social->rows('SELECT s.*,u.username AS owner,cm.role FROM sections s
            LEFT JOIN users u ON u.id=s.owner_id
            LEFT JOIN community_members cm ON cm.section_id=s.id AND cm.user_id=?
            WHERE s.id=?', [$viewer,$id])[0] ?? throw new HttpError('Community unavailable.', 404);
        $section['manageable'] = $admin || ($viewer && ((int)$section['owner_id'] === $viewer || $section['role'] === 'moderator'));
        return $section;
    }

    public function members(int $id): array
    {
        return $this->social->rows('SELECT u.id,u.username,cm.role,cm.joined_at FROM community_members cm
            JOIN users u ON u.id=cm.user_id WHERE cm.section_id=? AND u.suspended=0
            ORDER BY cm.role DESC,cm.joined_at,u.id LIMIT 100', [$id]);
    }

    public function count(int $id): int
    {
        return (int)$this->social->rows('SELECT COUNT(*) AS total FROM community_members cm JOIN users u ON u.id=cm.user_id
            WHERE cm.section_id=? AND u.suspended=0', [$id])[0]['total'];
    }

    public function membership(string $action, int $id, int $viewer): void
    {
        $section = $this->detail($id,$viewer,false);
        if ($action === 'join-community') {
            Database::execute($this->db, 'INSERT IGNORE INTO community_members (section_id,user_id) VALUES (?,?)', [$id,$viewer]);
            if ($this->db->affected_rows && $section['owner_id']) {
                $this->social->notify((int)$section['owner_id'],$viewer,'join',section: $id);
            }
            return;
        }
        if ((int)$section['owner_id'] === $viewer) throw new DomainException('Transfer ownership before leaving.');
        Database::execute($this->db,'DELETE FROM community_members WHERE section_id=? AND user_id=?',[$id,$viewer]);
    }

    public function audit(int $actor, string $action, ?int $subject): void
    {
        Database::execute($this->db,'INSERT INTO moderation_log (actor_id,action,subject_id) VALUES (?,?,?)',[$actor,$action,$subject]);
    }

    public function moderate(string $action, int $id, int $actor, bool $admin, array $input): void
    {
        $this->social->transact(function () use ($action,$id,$actor,$admin,$input) {
            $this->social->rows('SELECT id FROM sections WHERE id=? FOR UPDATE',[$id]);
            $section = $this->detail($id,$actor,$admin);
            if (!$section['manageable']) throw new HttpError('Community moderator access required.',403);
            if ($action === 'community-rules') {
                $rules = Input::text($input['rules'] ?? '', 'Rules', 1500, false);
                Database::execute($this->db,'UPDATE sections SET rules=? WHERE id=?',[$rules,$id]);
            } else {
                $target = Input::id($input['target'] ?? null);
                if (in_array($action,['community-hide','community-restore'],true)) {
                    $post = $this->social->rows('SELECT hidden,visibility FROM posts WHERE id=? AND section_id=? FOR UPDATE',[$target,$id])[0]
                        ?? throw new HttpError('Post unavailable in this community.',404);
                    if (!$admin && !in_array($post['visibility'],['public','members'],true)) {
                        throw new HttpError('Post unavailable in this community.',404);
                    }
                    if (!$admin && ($action === 'community-restore' || $post['hidden'])) {
                        throw new HttpError('An administrator must restore hidden posts.',403);
                    }
                    Database::execute($this->db,'UPDATE posts SET hidden=? WHERE id=? AND section_id=?',
                        [(int)($action === 'community-hide'),$target,$id]);
                } else {
                    if (!$admin && (int)$section['owner_id'] !== $actor) throw new HttpError('Community owner access required.',403);
                    if ($action === 'community-owner') {
                        if (!$admin) throw new HttpError('Administrator access required.',403);
                        if (!$this->social->rows("SELECT id FROM users WHERE id=? AND suspended=0 AND password IS NOT NULL",[$target])) {
                            throw new DomainException('Choose an active member.');
                        }
                        Database::execute($this->db,'INSERT IGNORE INTO community_members (section_id,user_id) VALUES (?,?)',[$id,$target]);
                        Database::execute($this->db,'UPDATE sections SET owner_id=? WHERE id=?',[$target,$id]);
                    } else {
                        if ((int)$section['owner_id'] === $target) throw new DomainException('The owner cannot be removed or demoted.');
                        if ($action === 'community-remove') {
                            Database::execute($this->db,'DELETE FROM community_members WHERE section_id=? AND user_id=?',[$id,$target]);
                        } else {
                            Database::execute($this->db, 'UPDATE community_members SET role=? WHERE section_id=? AND user_id=?',
                                [$action === 'community-promote' ? 'moderator' : 'member',$id,$target]);
                        }
                    }
                }
            }
            $this->audit($actor,$action,$target ?? $id);
        });
    }

    public function moderationPosts(int $id, bool $admin): array
    {
        return $this->social->rows('SELECT id,title,hidden FROM posts WHERE section_id=?
            AND (?=1 OR (hidden=0 AND visibility IN (\'public\',\'members\'))) ORDER BY id DESC LIMIT 50',[$id,(int)$admin]);
    }
}
