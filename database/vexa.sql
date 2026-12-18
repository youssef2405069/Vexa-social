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

INSERT INTO settings (id) VALUES (1);
INSERT INTO sections (id, name, description) VALUES
    (1, 'Gaming', 'Share games, achievements and setups.'),
    (2, 'Fashion', 'Talk outfits, brands and style.'),
    (3, 'Cars', 'Compare models and modifications.'),
    (4, 'Technology', 'Discuss devices and tools.'),
    (5, 'Sports', 'Talk training, teams and big moments.');
INSERT INTO section_fields (section_id,name) VALUES
    (1,'Game'), (1,'Platform'), (2,'Brand'), (3,'Car model'), (4,'Device'), (5,'Sport');

INSERT INTO users (id,username,display) VALUES (1,'vexa_demo','Vexa Demo');
INSERT INTO posts (id,user_id,section_id,title,content,visibility) VALUES
    (101,1,1,'Weekend gaming setups','What game are you playing this weekend?','public'),
    (102,1,2,'Everyday style','Which style detail do you notice first?','public'),
    (103,1,3,'Track day stories','Tell us about a car you would take to the track.','public');
INSERT INTO post_values (post_id,field_id,section_id,value) VALUES (101,1,1,'Minecraft'),(101,2,1,'PC');
