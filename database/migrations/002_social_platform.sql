-- Apply once after 001_accounts_and_communities.sql on an existing Vexa database.
ALTER TABLE users ADD COLUMN avatar_image VARCHAR(60) NULL,
    ADD COLUMN cover_image VARCHAR(60) NULL,
    ADD COLUMN muted_notices VARCHAR(120) NOT NULL DEFAULT '';
ALTER TABLE sections ADD COLUMN owner_id INT NULL,
    ADD COLUMN rules VARCHAR(1500) NOT NULL DEFAULT '',
    ADD COLUMN icon_image VARCHAR(60) NULL,
    ADD COLUMN listed BOOLEAN NOT NULL DEFAULT TRUE,
    ADD COLUMN created_at TIMESTAMP NULL DEFAULT NULL,
    ADD FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE sections MODIFY created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP;
CREATE TABLE community_members (
    section_id INT NOT NULL,
    user_id INT NOT NULL,
    role ENUM('member','moderator') NOT NULL DEFAULT 'member',
    joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (section_id,user_id),
    INDEX (user_id,section_id),
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE bookmarks (
    user_id INT NOT NULL,
    post_id INT NOT NULL,
    PRIMARY KEY (user_id,post_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB;
ALTER TABLE comments ADD COLUMN parent_id INT NULL,
    ADD COLUMN created_at TIMESTAMP NULL DEFAULT NULL,
    ADD FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE SET NULL;
ALTER TABLE comments MODIFY created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE messages ADD COLUMN read_at TIMESTAMP NULL DEFAULT NULL,
    ADD COLUMN sender_deleted BOOLEAN NOT NULL DEFAULT FALSE,
    ADD COLUMN recipient_deleted BOOLEAN NOT NULL DEFAULT FALSE,
    ADD INDEX (recipient_id, sender_id, read_at);
UPDATE messages SET read_at=created_at;
ALTER TABLE notices MODIFY kind ENUM('follow','like','comment','message','reply','mention','join','announcement') NOT NULL,
    ADD COLUMN section_id INT NULL,
    ADD COLUMN comment_id INT NULL,
    ADD COLUMN read_at TIMESTAMP NULL DEFAULT NULL,
    ADD FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
    ADD FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE;
CREATE TABLE post_reports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    post_id INT NOT NULL,
    reporter_id INT NOT NULL,
    reason VARCHAR(320) NOT NULL,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (post_id,reporter_id),
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE moderation_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    actor_id INT NULL,
    action VARCHAR(40) NOT NULL,
    subject_id INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
