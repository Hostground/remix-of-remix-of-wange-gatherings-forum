# Nieuwe website De Bende van Wange (PHP 8 + MySQL, cPanel)

## Aanpak
De live preview hier draait geen PHP. Daarom lever ik het volledige PHP-project als downloadbaar zip-bestand (in je Bestanden), klaar om via cPanel te uploaden. Optioneel bouw ik in de preview een klikbaar ontwerp zodat je de look vooraf kunt beoordelen.

## Publieke website
- Home: korte voorstelling van de vzw (tekst van de huidige site), logo, eerstvolgende events.
- Events: lijst met komende en voorbije events, detailpagina met datum, uur, locatie, foto en beschrijving.
- Over ons en Contact (contactformulier dat via SMTP mailt).
- Forum: categorieën, onderwerpen en reacties. Lezen voor iedereen, schrijven na registratie.
- Leden: registreren, e-mailbevestiging, inloggen, wachtwoord vergeten (allemaal via SMTP).

## Beheer (admin)
- Inloggen als beheerder.
- Events aanmaken, bewerken, verwijderen, publiceren/verbergen, foto uploaden.
- Forum modereren: onderwerpen/reacties verbergen of verwijderen, onderwerpen vastzetten of sluiten, gebruikers blokkeren.
- Gebruikers beheren en rol geven (lid / moderator / admin).
- Instellingen: SMTP-gegevens testen met een testmail.

## Installatie op cPanel
1. In cPanel een MySQL-database en gebruiker aanmaken.
2. `schema.sql` importeren via phpMyAdmin.
3. Bestanden uploaden naar `public_html`, `config.php` invullen (database + SMTP).
4. Eerste admin aanmaken via een eenmalig installatiescript (daarna verwijderen).
Een LEESMIJ met deze stappen zit in de zip.

## Technische details
- PHP 8.1+, geen framework, geen Composer vereist (PHPMailer meegeleverd in `vendor/`).
- Structuur: `public/` (webroot: index.php front controller, assets, uploads), `app/` (controllers, models, views), `config.php` buiten webroot waar mogelijk, `.htaccess` voor nette URL's.
- PDO met prepared statements, `password_hash`, CSRF-tokens op alle formulieren, output-escaping, sessie-hardening, upload-validatie (alleen afbeeldingen, max grootte), eenvoudige rate limit op login/registratie.
- MySQL-tabellen (utf8mb4): `users` (e-mail, naam, wachtwoordhash, bevestigd, geblokkeerd), `user_roles`, `events`, `forum_categories`, `forum_topics`, `forum_posts`, `password_resets`, `email_verifications`, `settings`.
- Mail via PHPMailer met SMTP-host, poort, encryptie, gebruiker, wachtwoord en afzender uit config.
- Opmaak: eigen CSS, mobielvriendelijk, warme dorpse uitstraling met het bestaande logo.

## Optionele ideeën
- Inschrijven/tickets voor events.
- Fotogalerij per event.
- Nieuwsbrief naar leden.
