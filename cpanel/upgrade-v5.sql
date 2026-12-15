-- Versie 5 wijzigt geen tabellen. Dit bestand legt alleen de databaseversie vast,
-- zodat de ingebouwde updater weet welke upgrades al zijn uitgevoerd.
-- De updater voert het zelf uit. Bij een handmatige upgrade van versie 4 importeer je het eenmalig.
SET NAMES utf8mb4;
INSERT INTO settings (name, value) VALUES ('schema_version', '5') ON DUPLICATE KEY UPDATE value = '5';
