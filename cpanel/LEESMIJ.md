# Website De Bende van Wange – installatie op cPanel

Zelfstandige PHP 8 + MySQL-website met evenementen, inschrijvingen, fotogalerijen, forum, leden, nieuwsbrief en back-ups. Er is geen Composer, framework of externe cloud nodig.

## Vereisten

- PHP 8.1 of hoger met **PDO MySQL**, **mbstring**, **iconv**, **GD** en **zip** (de extensie `zip` heeft de ingebouwde updater nodig).
- MySQL of MariaDB.
- Apache met mod_rewrite (standaard op de meeste cPanel-hostingen).
- Een mailbox of SMTP-account voor bevestigingen en meldingen.

Controleer in cPanel via **Select PHP Version** of **MultiPHP Manager** de PHP-versie en zet de extensies `pdo_mysql`, `mbstring`, `iconv`, `gd` en `zip` aan.

## 1. Database

1. Ga in cPanel naar **MySQL Databases**. Maak een database en een databasegebruiker aan en geef die gebruiker **ALL PRIVILEGES** op die database.
2. Open **phpMyAdmin**, kies de nieuwe database en ga naar **Importeren**.
3. Bij een **nieuwe installatie** importeer je alleen `schema.sql`.
4. Bij een **bestaande installatie** gebruik je niet opnieuw `schema.sql`. Lees eerst het hoofdstuk **Upgraden** hieronder.

## 2. Bestanden uploaden

### Aanbevolen: interne bestanden buiten de publieke map

```text
/home/cpuser/
├── app/                 ← map uit de zip
├── vendor/              ← map uit de zip
├── config.php           ← kopie van config.sample.php, ingevuld
├── cron.php             ← bestand uit de zip
└── public_html/         ← INHOUD van de map public/ uit de zip
```

Voor een subdomein kan de publieke map bijvoorbeeld `/home/cpuser/beta.debendevanwange.be` zijn. Zet de **Document Root** van dat subdomein op deze publieke map. De startpagina moet dan meteen de website tonen, niet een bestandslijst en niet een extra `/public/` in het webadres.

### Alternatief: alles samen in de publieke map

Zet `app/`, `vendor/`, `config.php`, `cron.php` en de **inhoud** van `public/` samen in de publieke map. Het meegeleverde `.htaccess` blokkeert dan de interne mappen en `config.php`.

**Belangrijk:** neem ook de verborgen `.htaccess`-bestanden mee. Kies in cPanel Bestandsbeheer bij **Instellingen** voor **Show Hidden Files**. Maak de map `uploads` schrijfbaar; rechten 755 volstaan meestal.

## 3. config.php

Kopieer `config.sample.php` naar `config.php` en vul in:

- `app.url`: het volledige webadres zonder slash op het einde, bijvoorbeeld `https://beta.debendevanwange.be`.
- `app.contact_to`: het adres dat contactberichten ontvangt.
- `db`: host, databasenaam, gebruiker en wachtwoord uit stap 1.
- `smtp`: de gegevens van je mailbox uit cPanel → **Email Accounts → Connect Devices**.
- `app.recovery_key`: een eigen lange sleutel van minstens 24 tekens, waarmee je de noodherstelpagina `/recovery.php` kan openen als de website zelf niet meer draait. Kies er zelf een, bewaar hem veilig, en laat hem niet leeg. Zonder sleutel staat noodherstel uit.
- `app.storage_dir`: de privémap voor back-ups en het updatelogboek. Laat deze leeg; dan kiest de website zelf de beste plaats, bij voorkeur één map boven de publieke map.
- `app.keep_backups`: hoeveel back-ups er bewaard blijven. Standaard 5.

Gebruik meestal poort 465 met encryptie `ssl`, of poort 587 met encryptie `tls`. Laat `app.debug` op `false` staan op de live website. Zo zien bezoekers geen technische foutdetails.

## 4. Eerste beheerder

1. Surf naar `https://JOUWDOMEIN/install.php`.
2. Maak de eerste beheerder aan.
3. **Verwijder daarna meteen `install.php`** uit de publieke map.

Als `install.php` een algemene fout geeft, controleer dan eerst de databasegegevens, de database-rechten en of het juiste SQL-bestand is geïmporteerd. Zet eventueel tijdelijk `app.debug` op `true`, reproduceer de fout en zet debugging daarna opnieuw uit.

## 5. Upgraden van een bestaande installatie

### Aanbevolen: via de website

Ga naar **Beheer → Updates**, kies het ZIP-bestand van de nieuwe versie en klik op **Uploaden en controleren**. Er wordt dan nog niets gewijzigd: je krijgt eerst te zien welke bestanden vervangen worden en wat de database-upgrade doet. Pas na jouw bevestiging installeer je het pakket.

Tijdens de installatie zien bezoekers kort een wachtpagina. Eerst maakt de website automatisch een back-up van database en programmabestanden. Loopt er iets mis, dan wordt alles vanzelf teruggezet en draait de website opnieuw op de vorige versie.

Wat een update nooit aanraakt: je ingevulde `config.php`, alle foto's in `uploads`, en de back-ups.

### Handmatig, als alternatief

Maak eerst een back-up van de database via phpMyAdmin → **Exporteren** en download ook de map `uploads`. Upload daarna de nieuwe programmabestanden. Je bestaande ingevulde `config.php` blijft behouden.

Importeer in phpMyAdmin **eenmalig** het passende upgradebestand:

- Van **versie 4 naar versie 5**: alleen `upgrade-v5.sql`.
- Van **versie 5.x naar 5.3.0**: alleen `upgrade-v6.sql`. Bij oudere versies eerst de voorgaande upgrades uitvoeren.
- Van **versie 3 naar versie 4**: alleen `upgrade-v4.sql`.
- Van **versie 2 naar versie 4**: eerst `upgrade-v3.sql`, daarna `upgrade-v4.sql`.
- Van **versie 1 naar versie 4**: `upgrade-forum-v2.sql`, `upgrade-v3.sql` en daarna `upgrade-v4.sql`, in die volgorde.
- Bij een **nieuwe installatie**: geen enkel upgradebestand; alleen `schema.sql`.

De upgrade voegt tabellen en velden toe. Bestaande leden, evenementen, onderwerpen en berichten blijven behouden. Importeer een upgradebestand niet een tweede keer.

### Als de website zelf niet meer open gaat

Open `https://JOUWDOMEIN/recovery.php` en meld je aan met de `recovery_key` uit `config.php`. Deze pagina werkt los van de rest van de website, dus ook wanneer die niet meer draait of je niet meer kan inloggen. Van daaruit kan je:

- de onderhoudsmodus uitzetten, zodat de website weer bereikbaar is;
- een back-up terugzetten, met of zonder database;
- een ZIP-bestand van een nieuwe versie uploaden en installeren.

De herstelsleutel staat nergens op de website; bewaar hem daarom op een veilige plaats buiten de server.

## 6. Evenementen en inschrijvingen

Ga naar **Beheer → Evenementen**.

- Maak een evenement aan met datum, locatie, beschrijving en hoofdfoto.
- Vink **Inschrijven open** aan om het formulier op de evenementpagina te tonen.
- Laat het capaciteitsveld leeg voor onbeperkte plaatsen of vul een maximum in.
- Zet eventuele keuzes, bijvoorbeeld `Vlees` en `Veggie`, elk op een aparte regel.
- Bezoekers kiezen 1 tot 20 personen en kunnen dieetwensen of opmerkingen invullen.
- De bevestigingsmail bevat een persoonlijke annuleerlink. Geannuleerde plaatsen komen weer vrij.
- **Zet in mijn agenda** downloadt een `.ics`-bestand voor Apple Agenda, Google Agenda en Outlook.

Via **Inschrijvingen** bij een evenement zie je het aantal personen en de totalen per keuze. Je kunt inschrijvingen annuleren of herstellen en de lijst als CSV downloaden voor Excel.

## 7. Fotogalerij per evenement

Open in het beheer een evenement en kies **Foto's**.

- Upload tot 30 foto's per keer, elk maximaal 5 MB.
- JPG, PNG, WEBP en GIF worden veilig ingelezen, verkleind en opnieuw als PNG opgeslagen.
- Voeg desgewenst een bijschrift toe of verwijder een foto.
- De galerij verschijnt automatisch op de publieke evenementpagina.

Bij veel foto's kan de host een limiet op de totale uploadgrootte hebben. Upload dan in kleinere delen of verhoog in cPanel `upload_max_filesize` en `post_max_size` waar je hosting dat toelaat.

## 8. Forum en leden

Het forum bevat:

- waarderingen, citeren, opmaakknoppen en foto's bij berichten;
- peilingen en aanwezigheidslijsten;
- labels, ongelezen-indicatoren en een activiteitenpagina;
- zoeken op tekst, auteur en label;
- onderwerpen volgen en meldingen bij reacties;
- ledenprofielen met profielfoto, badge en berichtentelling;
- privéberichten tussen leden.

Lezen kan voor iedereen. Schrijven vraagt een bevestigd account. Moderators kunnen onderwerpen vastzetten, sluiten, verbergen of verwijderen en berichten modereren. Admins beheren daarnaast evenementen, rollen, nieuwsbrieven, mails en back-ups.

Leden kiezen in hun eigen **profiel** of ze mails willen voor gevolgde onderwerpen, privéberichten en de nieuwsbrief. De nieuwsbrief staat bij nieuwe leden standaard uit.

### Secties, subcategorieën en rechten (versie 4)

Onder **Beheer → Forum** maak je **secties** aan (bv. Algemeen, Evenementen, Vereniging) en kies je per categorie de sectie, een icoon of emoji, een kleur en hoeveel recente onderwerpen op het forumoverzicht verschijnen (0 = niet tonen). Een categorie kan onder een **hoofdcategorie** hangen; ze wordt dan een subcategorie en volgt de sectie van haar hoofdcategorie. Eén niveau diep.

Elke categorie heeft een **rechtentabel** met vinkjes voor Zien, Lezen, Onderwerp starten, Reageren en Foto's, per groep:

- **Gast**: iedereen die niet is ingelogd. Gasten kunnen nooit schrijven.
- **Lid**: elk bevestigd account.
- **Kern** en **DBVW**: geef je per lid aan in **Beheer → Gebruikers** (aanvinken). Je kan de lijst daar ook per groep filteren. Een lid kan in beide groepen zitten; de rechten tellen dan samen, ook met die van Lid.

Wil je een categorie alleen voor Kern, vink dan Gast, Lid en DBVW volledig uit. Leden in Kern zijn ook Lid, dus Lid moet uit staan. Beheerders en moderators mogen altijd alles. Subcategorieën nemen de rechten van hun hoofdcategorie over zolang "Rechten overnemen" aangevinkt is. Wie een categorie niet mag lezen, ziet haar onderwerpen ook niet in zoeken, nieuwe activiteit, de startpagina, meldingen of mails van gevolgde onderwerpen.

Na de upgrade staan alle bestaande categorieën in de sectie "Algemeen" met de vertrouwde rechten (gasten lezen, leden schrijven). Er verandert dus niets tot je zelf iets aanpast.

Een categorie verwijderen kan pas als ze geen subcategorieën meer heeft. Bevat ze onderwerpen, dan kies je eerst naar welke categorie die verhuizen; er gaat niets verloren. Foto's in een afgeschermde categorie staan onder een lange, onvoorspelbare bestandsnaam: niemand vindt ze zonder de link, maar wie de link heeft kan de foto wel openen.

## 9. Nieuwsbrief en mailwachtrij

Ga naar **Beheer → Nieuwsbrief**.

1. Schrijf een onderwerp en tekst.
2. Stuur eerst een testversie naar je eigen adres.
3. Kies daarna voor versturen. Er wordt één aparte mail per ontvanger klaargezet; ontvangers zien elkaars adres nooit.

Meldingen en nieuwsbrieven worden in kleine delen verstuurd. Vlak voor elke verzending wordt opnieuw gecontroleerd of het lid nog toestemming geeft, bevestigd en niet geblokkeerd is. Elke ledenmail bevat een afmeldlink.

Zonder geplande taak ga je naar **Beheer → Mailwachtrij** en klik je op **Verstuur volgende 40 mails**. Mislukte mails kun je daar na het oplossen van het SMTP-probleem opnieuw proberen. Na drie automatische mislukte pogingen stopt een mail tijdelijk.

## 10. Automatisch versturen met een cPanel Cron Job

1. Ga in cPanel naar **Cron Jobs**.
2. Kies **Eens per vijf minuten** (`*/5 * * * *`).
3. Gebruik bij de aanbevolen mappenstructuur dit commando, met je eigen cPanel-gebruikersnaam:

```bash
/usr/local/bin/php /home/cpuser/cron.php 50
```

Staat alles in `public_html`, gebruik dan:

```bash
/usr/local/bin/php /home/cpuser/public_html/cron.php 50
```

Het getal is het maximale aantal mails per run. Gebruik bijvoorbeeld 20 als je hosting een lagere maillimiet heeft. Het bestand werkt alleen via de commandoregel en niet via de browser. Vraag bij je hosting alleen het juiste pad naar PHP 8 na als `/usr/local/bin/php` niet bestaat.

Controleer na de eerste runs de mailwachtrij en test met een echt SMTP-account of de mails aankomen.

## 11. Back-up en terugzetten

### Automatische back-ups bij elke update

Bij elke installatie via **Beheer → Updates** bewaart de website eerst een back-up van de database en de programmabestanden in een privémap op de server. De nieuwste vijf blijven staan; oudere worden opgeruimd. Je kan er zelf ook één maken, één terugzetten, of het SQL-bestand downloaden.

Die privémap ligt buiten de publieke map en is extra afgeschermd met een `.htaccess`. Foto's in `uploads` zitten er niet in en worden door een update ook nooit gewijzigd.

### Handmatig een back-up downloaden

Ga naar **Beheer → Back-up** en klik op **Download back-up**. Het SQL-bestand wordt rechtstreeks als beveiligde download aangeboden en niet in de publieke webmap opgeslagen.

- Het bestand bevat alle databasegegevens, dus ook persoonsgegevens. Bewaar het veilig.
- Foto's staan niet in het SQL-bestand. Maak ook een kopie van de map `uploads` via cPanel Bestandsbeheer of de cPanel-back-up.
- Zet de database bij voorkeur terug in een lege database via phpMyAdmin → **Importeren**.

### Terugzetten

Via **Beheer → Updates** kan je een bewaarde back-up terugzetten, met of zonder database. Gaat de website zelf niet meer open, gebruik dan de noodherstelpagina `/recovery.php` (zie hoofdstuk 5).

## 12. Na de installatie controleren

- Startpagina en evenementpagina openen zonder `/public/` in het adres.
- Een testinschrijving maken en de bevestigingsmail en annuleerlink controleren.
- Een testfoto uploaden en de galerij bekijken.
- Een forumonderwerp zoeken en een reactie plaatsen.
- Een testnieuwsbrief naar de beheerder sturen.
- Een back-up downloaden en veilig bewaren.
- In `config.php` een `recovery_key` van minstens 24 tekens gezet, en `/recovery.php` openen om te controleren dat je je ermee kan aanmelden.
- `install.php` verwijderd en `app.debug` op `false`.

## 13. Cloudflare Turnstile (v5.1.0)

In **Beheer > Instellingen > Cloudflare Turnstile** kun je spamcontrole inschakelen en een sitekey en secret key instellen. Maak hiervoor een Managed-widget in https://dash.cloudflare.com/ en voeg de exacte hostnaam uit `app.url` in `config.php` toe. Vul de sleutels uitsluitend op je eigen beheerscherm in, niet in een chat. De secret key blijft verborgen; een leeg veld behoudt de bestaande sleutel.

Kies registratie, contact en wachtwoord vergeten; inloggen is optioneel en staat standaard niet aangevinkt. De bescherming staat na een upgrade uit totdat je ze zelf inschakelt. Er is geen schema-upgrade nodig: instellingen worden in de bestaande tabel `settings` opgeslagen. SMTP-testmails blijven apart werken.

Het formulier laadt Cloudflare Turnstile en de server verifieert het token via Siteverify, inclusief hostnaam en formulieractie. Een ontbrekend, ongeldig, verlopen of al gebruikt token, of een onbereikbare verificatiedienst, blokkeert de verwerking wanneer bescherming aanstaat. De server heeft uitgaande HTTPS nodig: bij voorkeur de PHP-extensie `curl`, anders `allow_url_fopen` met TLS-certificaatcontrole. Zie https://developers.cloudflare.com/turnstile/get-started/server-side-validation/.

Test eerst publieke formulieren voordat je inloggen beschermt. Controleer de hostnaam en sleutels bij fouten. Schakel Turnstile zo nodig uit in Instellingen. Alleen bij buitensluiting: zet via phpMyAdmin op je eigen hosting `turnstile_enabled` in `settings` op `0`. Bewaar privéback-ups veilig: deze bevatten ook opgeslagen instellingen.

Deze release heet **5.1.0**, met databaseversie **5**, en omvat ook de OC T'Wangske-menukoppeling en het nieuwe logo. Elk volgend updatepakket krijgt een eigen semantisch versienummer dat overeenkomt met de pakketnaam en `app/release.json`.

## 14. Visuele forumeditor (v5.2.0)

Nieuwe onderwerpen en reacties gebruiken een WYSIWYG-editor met vet, cursief, lijstjes, citaten, links en ongedaan maken/opnieuw. Opmaak is tijdens het typen zichtbaar; de knop **Citeer** voegt het bericht in de editor toe. Foto's blijven via het bestaande uploadveld werken.

De editor wordt lokaal vanaf je hosting geladen, zonder externe editordienst. Zonder JavaScript of wanneer het editorbestand niet laadt, blijft het gewone tekstveld met de bestaande opmaakknoppen beschikbaar. Bestaande berichten en de database blijven ongewijzigd: de editor verstuurt dezelfde tekstnotatie, en de server blijft uitsluitend de bestaande veilige opmaak renderen. Maximaal 20.000 tekens inclusief opmaak. Geen tabellen, geneste lijstjes of andere uitgebreide opmaak; geplakte tekst wordt beperkt tot ondersteunde opmaak.

Versie **5.2.0**, databaseversie **5**. Installeer via **Beheer > Updates**. Controleer daarna een nieuw onderwerp, een reactie en Citeer.

Voor ontwikkelaars: `dev/editor.js` gebruikt Tiptap 2.27.2 (core, starter-kit en extension-link). Installeer deze drie pakketten in een tijdelijke map en bundel de bron met Bun als browser-IIFE naar `public/assets/forum-editor.js`; licenties staan in `public/assets/editor-licenses.txt`. Het normale cPanel-pakket bevat de kant-en-klare bundel: op de hosting is geen Bun of Node nodig.

## 15. Forumindeling (v5.3.0)

- **Dorpsplein:** Algemeen & Dorpsbabbel, Activiteiten & Aankondigingen, Zoekertjes & Burenhulp, Ideeën & Suggesties. Iedereen kan lezen; schrijven vereist een account.
- **Ledenruimte:** Verslagen & Documenten, Planning & Organisatie, Evaluatie van evenementen, Ledencafé. Alleen Lid, Kern en DBVW.
- **Kern & Bestuur:** Financiën & Rekeningen, Bestuur & vzw-administratie, Kernberaad & Strategie. Alleen Kern.

Beheerders en moderators hebben, zoals voorheen, toegang tot alle categorieën. Elk ingelogd account telt momenteel als Lid; dit is geen controle op betaald of bevestigd verenigingslidmaatschap.

De updater voert `upgrade-v6.sql` automatisch uit. Bestaande onderwerpen en eigen categorieën blijven behouden. De drie ongewijzigde oorspronkelijke categorieën worden onder Dorpsplein hergebruikt, met behoud van hun rechten. De nieuwe leden- en kerncategorieën krijgen de hierboven vermelde rechten; een bestaande gelijknamige categorie binnen deze secties krijgt dezelfde afscherming.

Ken kernleden de groep **Kern** toe via Beheer > Gebruikers. Controleer de indeling en rechten via Beheer > Forum. De groep DBVW krijgt geen toegang tot Kern & Bestuur zonder de aanvullende groep Kern.

## 16. Uitgebreide editor en nieuw logo — v5.3.0

De werkbalk biedt smileys, koppen, tussenkoppen, doorstrepen, nummerlijsten, inline code, codeblokken en citaten met auteur. Video’s voeg je toe met een HTTPS-link van YouTube of Vimeo. De speler laadt pas na een klik op ‘Video laden’; dan maakt de browser verbinding met die videodienst. Andere videohosts en eigen HTML zijn niet toegestaan.

De opmaak blijft veilige tekst: `## Kop`, `### Tussenkop`, `~~doorstrepen~~`, `1. Item`, backticks voor code, en `[video](https://...)` voor video. Bestaande berichten blijven leesbaar. Het nieuwe blauw-gouden metalen logo vervangt de vorige versie, ook als browsericoon.

Installeer het volledige pakket via **Beheer > Updates**. Maak vooraf een back-up en herlaad nadien de pagina. De forumindeling uit hoofdstuk 15 is inbegrepen; bestaande onderwerpen blijven behouden.
