SET NAMES utf8mb4;
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  verified TINYINT(1) NOT NULL DEFAULT 0,
  blocked TINYINT(1) NOT NULL DEFAULT 0,
  avatar VARCHAR(255) NULL,
  bio VARCHAR(500) NOT NULL DEFAULT '',
  mail_replies TINYINT(1) NOT NULL DEFAULT 1,
  mail_pm TINYINT(1) NOT NULL DEFAULT 1,
  newsletter TINYINT(1) NOT NULL DEFAULT 0,
  unsub_token CHAR(32) NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_roles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  role ENUM('admin','moderator') NOT NULL,
  UNIQUE KEY uq_user_role (user_id, role),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NULL,
  location VARCHAR(200) NOT NULL DEFAULT '',
  summary VARCHAR(500) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  image VARCHAR(255) NULL,
  published TINYINT(1) NOT NULL DEFAULT 1,
  registration_open TINYINT(1) NOT NULL DEFAULT 0,
  capacity SMALLINT UNSIGNED NULL,
  reg_choices VARCHAR(500) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_events_start (published, starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE forum_sections (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE forum_categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(300) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  section_id INT UNSIGNED NULL,
  parent_id INT UNSIGNED NULL,
  icon VARCHAR(16) NOT NULL DEFAULT '💬',
  color CHAR(7) NOT NULL DEFAULT '#2f5d46',
  show_latest TINYINT UNSIGNED NOT NULL DEFAULT 3,
  inherit_permissions TINYINT(1) NOT NULL DEFAULT 1,
  KEY idx_cat_parent (parent_id),
  FOREIGN KEY (section_id) REFERENCES forum_sections(id) ON DELETE SET NULL,
  FOREIGN KEY (parent_id) REFERENCES forum_categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE forum_topics (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(200) NOT NULL,
  pinned TINYINT(1) NOT NULL DEFAULT 0,
  locked TINYINT(1) NOT NULL DEFAULT 0,
  hidden TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tag VARCHAR(20) NOT NULL DEFAULT '',
  rsvp TINYINT(1) NOT NULL DEFAULT 0,
  last_post_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_topics_cat (category_id, pinned, last_post_at),
  FOREIGN KEY (category_id) REFERENCES forum_categories(id) ON DELETE RESTRICT,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE forum_posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  topic_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  hidden TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_posts_topic (topic_id, created_at),
  FOREIGN KEY (topic_id) REFERENCES forum_topics(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE email_verifications (
  token_hash CHAR(64) PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  expires_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_resets (
  token_hash CHAR(64) PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  expires_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  action VARCHAR(30) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_attempts (ip, action, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
  name VARCHAR(100) PRIMARY KEY,
  value TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- Forum v4: ledengroepen en rechten per categorie
CREATE TABLE member_groups (
  gkey VARCHAR(10) PRIMARY KEY,
  name VARCHAR(60) NOT NULL,
  assignable TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO member_groups (gkey, name, assignable, sort_order) VALUES
 ('gast','Gast',0,1), ('lid','Lid',0,2), ('kern','Kern',1,3), ('dbvw','DBVW',1,4);

CREATE TABLE user_groups (
  user_id INT UNSIGNED NOT NULL,
  gkey VARCHAR(10) NOT NULL,
  PRIMARY KEY (user_id, gkey),
  KEY idx_ug_group (gkey),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (gkey) REFERENCES member_groups(gkey) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE forum_category_permissions (
  category_id INT UNSIGNED NOT NULL,
  gkey VARCHAR(10) NOT NULL,
  can_view TINYINT(1) NOT NULL DEFAULT 0,
  can_read TINYINT(1) NOT NULL DEFAULT 0,
  can_start TINYINT(1) NOT NULL DEFAULT 0,
  can_reply TINYINT(1) NOT NULL DEFAULT 0,
  can_upload TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (category_id, gkey),
  FOREIGN KEY (category_id) REFERENCES forum_categories(id) ON DELETE CASCADE,
  FOREIGN KEY (gkey) REFERENCES member_groups(gkey) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Forumindeling v5.3.0: geen onderwerpen of categorieën verwijderen.
INSERT INTO forum_sections (name,sort_order) SELECT 'Dorpsplein',1 WHERE NOT EXISTS (SELECT 1 FROM forum_sections WHERE name='Dorpsplein');
INSERT INTO forum_sections (name,sort_order) SELECT 'Ledenruimte',2 WHERE NOT EXISTS (SELECT 1 FROM forum_sections WHERE name='Ledenruimte');
INSERT INTO forum_sections (name,sort_order) SELECT 'Kern & Bestuur',3 WHERE NOT EXISTS (SELECT 1 FROM forum_sections WHERE name='Kern & Bestuur');
INSERT INTO forum_categories (name,description,sort_order,section_id,icon,inherit_permissions) SELECT 'Algemeen & Dorpsbabbel','Vrij praten over Wange.',1,s.id,'💬',0 FROM forum_sections s WHERE s.id=(SELECT MIN(id) FROM forum_sections WHERE name='Dorpsplein') AND NOT EXISTS (SELECT 1 FROM forum_categories c WHERE c.section_id=s.id AND c.name='Algemeen & Dorpsbabbel' AND c.parent_id IS NULL);
INSERT INTO forum_categories (name,description,sort_order,section_id,icon,inherit_permissions) SELECT 'Activiteiten & Aankondigingen','Vragen en info over buurtactiviteiten.',2,s.id,'🎉',0 FROM forum_sections s WHERE s.id=(SELECT MIN(id) FROM forum_sections WHERE name='Dorpsplein') AND NOT EXISTS (SELECT 1 FROM forum_categories c WHERE c.section_id=s.id AND c.name='Activiteiten & Aankondigingen' AND c.parent_id IS NULL);
INSERT INTO forum_categories (name,description,sort_order,section_id,icon,inherit_permissions) SELECT 'Zoekertjes & Burenhulp','Hulp vragen of aanbieden.',3,s.id,'🤝',0 FROM forum_sections s WHERE s.id=(SELECT MIN(id) FROM forum_sections WHERE name='Dorpsplein') AND NOT EXISTS (SELECT 1 FROM forum_categories c WHERE c.section_id=s.id AND c.name='Zoekertjes & Burenhulp' AND c.parent_id IS NULL);
INSERT INTO forum_categories (name,description,sort_order,section_id,icon,inherit_permissions) SELECT 'Ideeën & Suggesties','Voorstellen voor het dorp en de werking.',4,s.id,'💡',0 FROM forum_sections s WHERE s.id=(SELECT MIN(id) FROM forum_sections WHERE name='Dorpsplein') AND NOT EXISTS (SELECT 1 FROM forum_categories c WHERE c.section_id=s.id AND c.name='Ideeën & Suggesties' AND c.parent_id IS NULL);
INSERT INTO forum_categories (name,description,sort_order,section_id,icon,inherit_permissions) SELECT 'Verslagen & Documenten','Verslagen, documenten en mededelingen.',1,s.id,'📋',0 FROM forum_sections s WHERE s.id=(SELECT MIN(id) FROM forum_sections WHERE name='Ledenruimte') AND NOT EXISTS (SELECT 1 FROM forum_categories c WHERE c.section_id=s.id AND c.name='Verslagen & Documenten' AND c.parent_id IS NULL);
INSERT INTO forum_categories (name,description,sort_order,section_id,icon,inherit_permissions) SELECT 'Planning & Organisatie','Voorbereiding en taakverdeling.',2,s.id,'📅',0 FROM forum_sections s WHERE s.id=(SELECT MIN(id) FROM forum_sections WHERE name='Ledenruimte') AND NOT EXISTS (SELECT 1 FROM forum_categories c WHERE c.section_id=s.id AND c.name='Planning & Organisatie' AND c.parent_id IS NULL);
INSERT INTO forum_categories (name,description,sort_order,section_id,icon,inherit_permissions) SELECT 'Evaluatie van evenementen','Wat liep goed, wat kan beter?',3,s.id,'🎪',0 FROM forum_sections s WHERE s.id=(SELECT MIN(id) FROM forum_sections WHERE name='Ledenruimte') AND NOT EXISTS (SELECT 1 FROM forum_categories c WHERE c.section_id=s.id AND c.name='Evaluatie van evenementen' AND c.parent_id IS NULL);
INSERT INTO forum_categories (name,description,sort_order,section_id,icon,inherit_permissions) SELECT 'Ledencafé','Een babbel en afspraken onder leden.',4,s.id,'☕',0 FROM forum_sections s WHERE s.id=(SELECT MIN(id) FROM forum_sections WHERE name='Ledenruimte') AND NOT EXISTS (SELECT 1 FROM forum_categories c WHERE c.section_id=s.id AND c.name='Ledencafé' AND c.parent_id IS NULL);
INSERT INTO forum_categories (name,description,sort_order,section_id,icon,inherit_permissions) SELECT 'Financiën & Rekeningen','Begroting, facturen en subsidies.',1,s.id,'💶',0 FROM forum_sections s WHERE s.id=(SELECT MIN(id) FROM forum_sections WHERE name='Kern & Bestuur') AND NOT EXISTS (SELECT 1 FROM forum_categories c WHERE c.section_id=s.id AND c.name='Financiën & Rekeningen' AND c.parent_id IS NULL);
INSERT INTO forum_categories (name,description,sort_order,section_id,icon,inherit_permissions) SELECT 'Bestuur & vzw-administratie','Statuten, verzekeringen en beslissingen.',2,s.id,'🏛️',0 FROM forum_sections s WHERE s.id=(SELECT MIN(id) FROM forum_sections WHERE name='Kern & Bestuur') AND NOT EXISTS (SELECT 1 FROM forum_categories c WHERE c.section_id=s.id AND c.name='Bestuur & vzw-administratie' AND c.parent_id IS NULL);
INSERT INTO forum_categories (name,description,sort_order,section_id,icon,inherit_permissions) SELECT 'Kernberaad & Strategie','Vertrouwelijke dossiers en overleg.',3,s.id,'🔒',0 FROM forum_sections s WHERE s.id=(SELECT MIN(id) FROM forum_sections WHERE name='Kern & Bestuur') AND NOT EXISTS (SELECT 1 FROM forum_categories c WHERE c.section_id=s.id AND c.name='Kernberaad & Strategie' AND c.parent_id IS NULL);
INSERT IGNORE INTO forum_category_permissions (category_id,gkey,can_view,can_read,can_start,can_reply,can_upload) SELECT c.id,g.gkey,(g.gkey IN ('gast','lid','kern','dbvw')),(g.gkey IN ('gast','lid','kern','dbvw')),((g.gkey IN ('gast','lid','kern','dbvw')) AND g.gkey<>'gast'),((g.gkey IN ('gast','lid','kern','dbvw')) AND g.gkey<>'gast'),((g.gkey IN ('gast','lid','kern','dbvw')) AND g.gkey<>'gast') FROM forum_categories c JOIN forum_sections s ON s.id=c.section_id CROSS JOIN member_groups g WHERE s.id=(SELECT MIN(id) FROM forum_sections WHERE name='Dorpsplein') AND c.parent_id IS NULL AND c.name IN ('Algemeen & Dorpsbabbel','Activiteiten & Aankondigingen','Zoekertjes & Burenhulp','Ideeën & Suggesties');
INSERT INTO forum_category_permissions (category_id,gkey,can_view,can_read,can_start,can_reply,can_upload) SELECT c.id,g.gkey,(g.gkey IN ('lid','kern','dbvw')),(g.gkey IN ('lid','kern','dbvw')),((g.gkey IN ('lid','kern','dbvw')) AND g.gkey<>'gast'),((g.gkey IN ('lid','kern','dbvw')) AND g.gkey<>'gast'),((g.gkey IN ('lid','kern','dbvw')) AND g.gkey<>'gast') FROM forum_categories c JOIN forum_sections s ON s.id=c.section_id CROSS JOIN member_groups g WHERE s.id=(SELECT MIN(id) FROM forum_sections WHERE name='Ledenruimte') AND c.parent_id IS NULL AND c.name IN ('Verslagen & Documenten','Planning & Organisatie','Evaluatie van evenementen','Ledencafé') ON DUPLICATE KEY UPDATE can_view=VALUES(can_view),can_read=VALUES(can_read),can_start=VALUES(can_start),can_reply=VALUES(can_reply),can_upload=VALUES(can_upload);
INSERT INTO forum_category_permissions (category_id,gkey,can_view,can_read,can_start,can_reply,can_upload) SELECT c.id,g.gkey,(g.gkey='kern'),(g.gkey='kern'),((g.gkey='kern') AND g.gkey<>'gast'),((g.gkey='kern') AND g.gkey<>'gast'),((g.gkey='kern') AND g.gkey<>'gast') FROM forum_categories c JOIN forum_sections s ON s.id=c.section_id CROSS JOIN member_groups g WHERE s.id=(SELECT MIN(id) FROM forum_sections WHERE name='Kern & Bestuur') AND c.parent_id IS NULL AND c.name IN ('Financiën & Rekeningen','Bestuur & vzw-administratie','Kernberaad & Strategie') ON DUPLICATE KEY UPDATE can_view=VALUES(can_view),can_read=VALUES(can_read),can_start=VALUES(can_start),can_reply=VALUES(can_reply),can_upload=VALUES(can_upload);

-- Databaseversie voor de ingebouwde updater.
INSERT INTO settings (name,value) VALUES ('schema_version','6');
