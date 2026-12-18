CREATE DATABASE IF NOT EXISTS vexa_minimal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vexa_minimal;

CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(30) NOT NULL UNIQUE,
    email VARCHAR(254) NULL UNIQUE,
    password VARCHAR(255),
    role ENUM('member','admin') NOT NULL DEFAULT 'member',
    display VARCHAR(60) NOT NULL,
    bio VARCHAR(240) NOT NULL DEFAULT '',
    profile_visibility ENUM('members','mutual','private') NOT NULL DEFAULT 'members',
    favorite_section INT NULL,
    suspended BOOLEAN NOT NULL DEFAULT FALSE,
    notice_cursor INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE sections (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(40) NOT NULL UNIQUE,
    description VARCHAR(240) NOT NULL,
    category VARCHAR(60) NULL,
    image VARCHAR(60) NULL
) ENGINE=InnoDB;

ALTER TABLE users ADD FOREIGN KEY (favorite_section) REFERENCES sections(id);

CREATE TABLE section_fields (
    id INT PRIMARY KEY AUTO_INCREMENT,
    section_id INT NOT NULL,
    name VARCHAR(50) NOT NULL,
    UNIQUE (section_id, name),
    UNIQUE (id, section_id),
    FOREIGN KEY (section_id) REFERENCES sections(id)
) ENGINE=InnoDB;

CREATE TABLE posts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    section_id INT NOT NULL,
    title VARCHAR(120) NOT NULL,
    content TEXT NOT NULL,
    link VARCHAR(500),
    media VARCHAR(60),
    shares INT NOT NULL DEFAULT 0,
    visibility ENUM('public','members','mutual','private') NOT NULL DEFAULT 'members',
    hidden BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (id, section_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (section_id) REFERENCES sections(id)
) ENGINE=InnoDB;

CREATE TABLE post_values (
    post_id INT NOT NULL,
    field_id INT NOT NULL,
    section_id INT NOT NULL,
    value VARCHAR(80) NOT NULL,
    PRIMARY KEY (post_id, field_id),
    FOREIGN KEY (post_id, section_id) REFERENCES posts(id, section_id) ON DELETE CASCADE,
    FOREIGN KEY (field_id, section_id) REFERENCES section_fields(id, section_id)
) ENGINE=InnoDB;

CREATE TABLE follows (
    user_id INT NOT NULL,
    target_id INT NOT NULL,
    PRIMARY KEY (user_id, target_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (target_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE likes (
    user_id INT NOT NULL,
    post_id INT NOT NULL,
    PRIMARY KEY (user_id, post_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE comments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    post_id INT NOT NULL,
    content VARCHAR(500) NOT NULL,
    hidden BOOLEAN NOT NULL DEFAULT FALSE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sender_id INT NOT NULL,
    recipient_id INT NOT NULL,
    content VARCHAR(600) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notices (
    id INT PRIMARY KEY AUTO_INCREMENT,
    recipient_id INT NOT NULL,
    actor_id INT NOT NULL,
    post_id INT NULL,
    kind ENUM('follow','like','comment','message') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE settings (
    id INT PRIMARY KEY,
    comments BOOLEAN NOT NULL DEFAULT TRUE,
    messaging BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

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

INSERT INTO settings (id) VALUES (1);
INSERT INTO sections (id, name, description) VALUES
    (1, 'Gaming', 'Share games, achievements and setups.'),
    (2, 'Fashion', 'Talk outfits, brands and style.'),
    (3, 'Cars', 'Compare models and modifications.'),
    (4, 'Technology', 'Discuss devices and tools.'),
    (5, 'Sports', 'Talk training, teams and big moments.');
INSERT INTO section_fields (section_id,name) VALUES
    (1,'Game'), (1,'Platform'), (2,'Brand'), (3,'Car model'), (4,'Device'), (5,'Sport');

