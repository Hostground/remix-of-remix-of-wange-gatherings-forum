-- Importeer EENMALIG bij een bestaande v1-installatie. Maak eerst een back-up.
SET NAMES utf8mb4;
ALTER TABLE users ADD avatar VARCHAR(255) NULL, ADD bio VARCHAR(500) NOT NULL DEFAULT '';
ALTER TABLE forum_topics ADD tag VARCHAR(20) NOT NULL DEFAULT '', ADD rsvp TINYINT(1) NOT NULL DEFAULT 0;

-- Forumuitbreiding v2
CREATE TABLE forum_reactions (
  post_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  kind ENUM('like','heart','thanks') NOT NULL,
  PRIMARY KEY(post_id,user_id),
  FOREIGN KEY(post_id) REFERENCES forum_posts(id) ON DELETE CASCADE,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE forum_attachments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id INT UNSIGNED NOT NULL,
  file VARCHAR(255) NOT NULL,
  FOREIGN KEY(post_id) REFERENCES forum_posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE forum_polls (
  topic_id INT UNSIGNED PRIMARY KEY,
  question VARCHAR(200) NOT NULL,
  FOREIGN KEY(topic_id) REFERENCES forum_topics(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE forum_poll_options (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  topic_id INT UNSIGNED NOT NULL,
  label VARCHAR(150) NOT NULL,
  FOREIGN KEY(topic_id) REFERENCES forum_polls(topic_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE forum_poll_votes (
  topic_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  option_id INT UNSIGNED NOT NULL,
  PRIMARY KEY(topic_id,user_id),
  FOREIGN KEY(topic_id) REFERENCES forum_polls(topic_id) ON DELETE CASCADE,
  FOREIGN KEY(option_id) REFERENCES forum_poll_options(id) ON DELETE CASCADE,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE forum_rsvps (
  topic_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  status ENUM('ja','misschien','nee') NOT NULL,
  PRIMARY KEY(topic_id,user_id),
  FOREIGN KEY(topic_id) REFERENCES forum_topics(id) ON DELETE CASCADE,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE forum_reads (
  user_id INT UNSIGNED NOT NULL,
  topic_id INT UNSIGNED NOT NULL,
  last_read_id INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY(user_id,topic_id),
  FOREIGN KEY(topic_id) REFERENCES forum_topics(id) ON DELETE CASCADE,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 topic_id INT UNSIGNED NULL,
 text VARCHAR(255) NOT NULL,
 seen TINYINT(1) NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_notification_user(user_id,seen),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(topic_id) REFERENCES forum_topics(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE private_messages (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 sender_id INT UNSIGNED NOT NULL,
 recipient_id INT UNSIGNED NOT NULL,
 body TEXT NOT NULL,
 seen TINYINT(1) NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_pm_sender(sender_id,recipient_id,id),
 KEY idx_pm_recipient(recipient_id,sender_id,id),
 FOREIGN KEY(sender_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(recipient_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
