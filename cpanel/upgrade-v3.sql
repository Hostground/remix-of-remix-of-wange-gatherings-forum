-- Importeer EENMALIG bij een bestaande v2-installatie (die met forum, profielen en privéberichten).
-- Maak eerst een back-up in phpMyAdmin (Exporteren). Leden, evenementen en berichten blijven staan.
SET NAMES utf8mb4;
ALTER TABLE events ADD registration_open TINYINT(1) NOT NULL DEFAULT 0, ADD capacity SMALLINT UNSIGNED NULL, ADD reg_choices VARCHAR(500) NOT NULL DEFAULT '';
ALTER TABLE users ADD mail_replies TINYINT(1) NOT NULL DEFAULT 1, ADD mail_pm TINYINT(1) NOT NULL DEFAULT 1, ADD newsletter TINYINT(1) NOT NULL DEFAULT 0, ADD unsub_token CHAR(32) NULL UNIQUE;

-- Uitbreiding v3: inschrijvingen, fotogalerij, volgen, mailwachtrij, nieuwsbrief
CREATE TABLE event_registrations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  people TINYINT UNSIGNED NOT NULL DEFAULT 1,
  choice VARCHAR(100) NOT NULL DEFAULT '',
  remarks VARCHAR(1000) NOT NULL DEFAULT '',
  cancel_hash CHAR(64) NOT NULL,
  status ENUM('ok','geannuleerd') NOT NULL DEFAULT 'ok',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reg(event_id,email),
  KEY idx_reg_cancel(cancel_hash),
  FOREIGN KEY(event_id) REFERENCES events(id) ON DELETE CASCADE,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE event_photos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id INT UNSIGNED NOT NULL,
  file VARCHAR(255) NOT NULL,
  caption VARCHAR(200) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE forum_follows (
  user_id INT UNSIGNED NOT NULL,
  topic_id INT UNSIGNED NOT NULL,
  PRIMARY KEY(user_id,topic_id),
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY(topic_id) REFERENCES forum_topics(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE newsletters (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  subject VARCHAR(200) NOT NULL,
  body TEXT NOT NULL,
  created_by INT UNSIGNED NULL,
  recipients INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE mail_queue (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  to_email VARCHAR(190) NOT NULL,
  subject VARCHAR(200) NOT NULL,
  body TEXT NOT NULL,
  kind ENUM('reply','pm','newsletter','system') NOT NULL,
  status ENUM('wacht','verstuurd','fout','overgeslagen') NOT NULL DEFAULT 'wacht',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  last_error VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at DATETIME NULL,
  KEY idx_queue(status,id),
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
