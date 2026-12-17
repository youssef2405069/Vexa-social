<?php

final class Posts
{
    // All post reads, interactions, alerts and media use this audience rule.
    public const PAGE_SIZE = 50;

    public const AUDIENCE = "p.hidden=0 AND u.suspended=0 AND
        (p.visibility='public' OR p.user_id=?
         OR (p.visibility='members' AND ?>0)
         OR (p.visibility='mutual' AND EXISTS (
            SELECT 1 FROM follows f JOIN follows r ON r.user_id=f.target_id AND r.target_id=f.user_id
            WHERE f.user_id=? AND f.target_id=p.user_id)))";

    public function __construct(private mysqli $db) {}

    public function communities(): array
    {
        return Database::execute($this->db, 'SELECT * FROM sections ORDER BY id')->fetch_all(MYSQLI_ASSOC);
    }

    public function fields(int $section): array
    {
        return Database::execute($this->db, 
            'SELECT id, name FROM section_fields WHERE section_id=? ORDER BY id', [$section]
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function feed(int $viewer, int $favorite = 0, int $section = 0, int $post = 0, int $author = 0, bool $review = false, int $offset = 0): array
    {
        return Database::execute($this->db, 
            'SELECT p.*, s.name AS community, u.username, u.display,
             EXISTS(SELECT 1 FROM likes l WHERE l.post_id=p.id AND l.user_id=?) AS liked,
             (SELECT COUNT(*) FROM likes l JOIN users lu ON lu.id=l.user_id WHERE l.post_id=p.id AND lu.suspended=0) AS likes
             FROM posts p JOIN users u ON u.id=p.user_id JOIN sections s ON s.id=p.section_id
             WHERE (?=1 OR (' . self::AUDIENCE . '))
                 AND (?=0 OR p.section_id=?) AND (?=0 OR p.id=?) AND (?=0 OR p.user_id=?)
             ORDER BY ((p.section_id=?) + EXISTS(
                 SELECT 1 FROM follows f WHERE f.user_id=? AND f.target_id=p.user_id
             )) DESC, p.id DESC LIMIT ? OFFSET ?',
            [$viewer, (int)$review, $viewer, $viewer, $viewer, $section, $section, $post, $post, $author, $author, $favorite, $viewer, $post ? 1 : self::PAGE_SIZE + 1, $offset]
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function visible(int $post, int $viewer, bool $review = false): array
    {
        return $this->feed($viewer, post: $post, review: $review)[0] ?? throw new HttpError('Post unavailable.', 404);
    }

    public function values(int $post): array
    {
        return Database::execute($this->db, 
            'SELECT f.id, f.name, v.value FROM post_values v JOIN section_fields f ON f.id=v.field_id
             WHERE v.post_id=? ORDER BY f.id', [$post]
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function comments(int $post): array
    {
        return Database::execute($this->db, 
            'SELECT c.content, u.username FROM comments c JOIN users u ON u.id=c.user_id
             WHERE c.post_id=? AND c.hidden=0 AND u.suspended=0 ORDER BY c.id', [$post]
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function owned(int $post, int $viewer, bool $lock = false): array
    {
        return Database::execute($this->db, 
            'SELECT * FROM posts WHERE id=? AND user_id=?' . ($lock ? ' FOR UPDATE' : ''), [$post,$viewer]
        )->fetch_assoc() ?? throw new HttpError('Only the author can change this post.', 403);
    }

    public function save(int $id, int $author, int $section, array $input, ?array $file): int
    {
        $title = Input::text($input['title'] ?? '', 'Title', Input::TITLE_LIMIT);
        $body = Input::text($input['content'] ?? '', 'Post', Input::BODY_LIMIT, false);
        $link = Input::text($input['link'] ?? '', 'Link', Input::LINK_LIMIT, false);
        if ($link !== '' && (!filter_var($link, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $link))) {
            throw new DomainException('Enter a complete HTTP or HTTPS link.');
        }
        $audience = Input::choice($input['visibility'] ?? null, ['public','members','mutual','private']);
        $values = $this->validatedValues($section, $input);
        $new = $old = null;
        $this->db->begin_transaction();
        try {
            if ($id) {
                $post = $this->owned($id, $author, true);
                if ((int)$post['section_id'] !== $section || $post['hidden']) {
                    throw new DomainException('This post cannot be edited here.');
                }
                $old = $post['media'];
            }
            $new = Media::save($file);
            $media = $new ?? (isset($input['remove_media']) ? null : $old);
            if ($id) {
                Database::execute($this->db, 'UPDATE posts SET title=?,content=?,link=?,media=?,visibility=? WHERE id=?',
                    [$title,$body,$link ?: null,$media,$audience,$id]);
                Database::execute($this->db, 'DELETE FROM post_values WHERE post_id=?', [$id]);
            } else {
                Database::execute($this->db, 
                    'INSERT INTO posts (user_id,section_id,title,content,link,media,visibility) VALUES (?,?,?,?,?,?,?)',
                    [$author,$section,$title,$body,$link ?: null,$media,$audience]);
                $id = (int)$this->db->insert_id;
            }
            foreach ($values as $field => $value) {
                Database::execute($this->db, 
                    'INSERT INTO post_values (post_id,field_id,section_id,value) VALUES (?,?,?,?)',
                    [$id,$field,$section,$value]);
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollback();
            Media::remove($new);
            throw $error;
        }
        if ($media !== $old) Media::remove($old);
        return $id;
    }

    // Check the selected community fields before starting the write transaction.
    private function validatedValues(int $section, array $input): array
    {
        $fields = array_column($this->fields($section), 'name', 'id');
        $raw = $input['values'] ?? [];
        if (!is_array($raw) || array_diff_key($raw, $fields)) {
            throw new DomainException('Use fields from the selected community.');
        }
        $values = [];
        foreach ($raw as $key => $value) {
            $value = Input::text($value, $fields[$key], Input::VALUE_LIMIT, false);
            if ($value !== '') $values[$key] = $value;
        }
        return $values;
    }

    public function delete(int $id, int $viewer): void
    {
        $this->db->begin_transaction();
        try {
            $post = $this->owned($id, $viewer, true);
            Database::execute($this->db, 'DELETE FROM posts WHERE id=?', [$id]);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollback();
            throw $error;
        }
        Media::remove($post['media']);
    }
}