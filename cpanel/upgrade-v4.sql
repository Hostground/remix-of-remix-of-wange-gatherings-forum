-- Importeer EENMALIG bij een bestaande v3-installatie.
-- Maak eerst een back-up in phpMyAdmin (Exporteren). Leden, onderwerpen en berichten blijven staan.
-- Alle bestaande categorieën komen in de sectie "Algemeen" en krijgen de standaardrechten,
-- zodat er voor bezoekers en leden niets verandert.
SET NAMES utf8mb4;

CREATE TABLE forum_sections (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO forum_sections (id, name, sort_order) VALUES (1, 'Algemeen', 1);

ALTER TABLE forum_categories
  ADD section_id INT UNSIGNED NULL,
  ADD parent_id INT UNSIGNED NULL,
  ADD icon VARCHAR(16) NOT NULL DEFAULT '💬',
  ADD color CHAR(7) NOT NULL DEFAULT '#2f5d46',
  ADD show_latest TINYINT UNSIGNED NOT NULL DEFAULT 3,
  ADD inherit_permissions TINYINT(1) NOT NULL DEFAULT 1,
  ADD KEY idx_cat_parent (parent_id),
  ADD CONSTRAINT fk_cat_section FOREIGN KEY (section_id) REFERENCES forum_sections(id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_cat_parent FOREIGN KEY (parent_id) REFERENCES forum_categories(id) ON DELETE RESTRICT;
UPDATE forum_categories SET section_id = 1;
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

-- Standaardrechten: gasten zien en lezen, leden (en Kern/DBVW) mogen alles.
INSERT IGNORE INTO forum_category_permissions (category_id, gkey, can_view, can_read, can_start, can_reply, can_upload)
SELECT c.id, g.gkey, 1, 1, IF(g.gkey='gast',0,1), IF(g.gkey='gast',0,1), IF(g.gkey='gast',0,1)
FROM forum_categories c CROSS JOIN member_groups g;
