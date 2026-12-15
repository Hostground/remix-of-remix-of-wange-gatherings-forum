# Forumcategorieën in Invision-stijl

## Wat er nu al is
Het forum heeft al categorieën (naam, omschrijving, volgorde) die je in het beheer aanmaakt. Het overzicht toont per categorie alleen het aantal onderwerpen en de laatste activiteit; de onderwerpen zie je pas na een klik.

## Wat erbij komt

### Forumoverzicht
- Categorieën gegroepeerd onder hoofdsecties (bv. "Algemeen", "Evenementen", "Vereniging"), zoals bij Invision.
- Subcategorieën: een categorie kan onder een andere hangen; subcategorieën staan als kleine links onder hun hoofdcategorie.
- Per categorie een icoon/emoji en kleur, aantal onderwerpen en berichten.
- Laatste bericht per categorie: titel van het onderwerp, auteur met avatar en tijd.
- Onder elke categorie de 3 recentste onderwerpen (instelbaar per categorie, of uit te zetten), met ongelezen-markering.

### Categoriepagina
- Kruimelpad (Forum › Hoofdcategorie › Subcategorie).
- Subcategorieën bovenaan, daaronder de onderwerpen: vastgezet eerst, met reacties, auteur, laatste reactie en ongelezen-stip.
- Paginering en sorteren (laatste activiteit, nieuwste, meeste reacties).

### Beheer
- Secties en categorieën aanmaken, bewerken en sorteren; kiezen onder welke sectie of hoofdcategorie een categorie valt.
- Icoon, kleur en "toon recente onderwerpen op overzicht" per categorie.
- Rechten per categorie via een rechtentabel (zoals Invision), zie "Ledengroepen en rechten".
- Een categorie verwijderen kan pas als ze leeg is, of na het verplaatsen van haar onderwerpen naar een andere categorie (geen gegevensverlies).

## Ledengroepen en rechten
Vier groepen:
- **Gast** — iedereen die niet is ingelogd (automatisch).
- **Lid** — elk geregistreerd, bevestigd account (automatisch).
- **Kern** — door de beheerder toegekend.
- **DBVW** — door de beheerder toegekend.

Een lid kan zowel Kern als DBVW zijn; de rechten tellen dan samen. Beheerder en moderator blijven bestaan als aparte beheerrollen en mogen altijd alles in het forum.

Per categorie een rechtentabel met vinkjes per groep:

```text
                 Zien  Lezen  Onderwerp starten  Reageren  Foto's
Gast              x     x
Lid               x     x          x               x         x
Kern              x     x          x               x         x
DBVW              x     x          x               x         x
```

- Bij een nieuwe categorie staat een standaard zoals hierboven; je vinkt aan of uit, bv. een categorie "Kernoverleg" alleen voor Kern.
- Subcategorieën nemen de rechten van hun hoofdcategorie over, tenzij je ze apart instelt.
- Wie een categorie niet mag zien, vindt ze ook niet terug in zoeken, activiteit, recente onderwerpen of meldingen.
- In Gebruikersbeheer vink je Kern en/of DBVW aan per lid, en filter je de ledenlijst per groep. Groepen verschijnen als badge op het profiel.

## Levering
Nieuw pakket bende-van-wange-v4.zip met bijgewerkte handleiding en een apart upgradebestand; bestaande categorieën en onderwerpen blijven staan en komen in een standaardsectie "Algemeen".

## Technische details
- Nieuwe tabel `forum_sections` (id, name, sort_order). `forum_categories` krijgt `section_id`, `parent_id` (één niveau diep), `icon`, `color`, `show_latest`, `inherit_permissions`.
- Nieuwe tabellen `member_groups` (gast, lid, kern, dbvw; vaste sleutels) en `user_groups` (user_id, group_id) voor Kern/DBVW; gast en lid worden afgeleid uit de sessie. Bestaande `user_roles` (admin/moderator) blijft apart.
- `forum_category_permissions` (category_id, group_id, can_view, can_read, can_start, can_reply, can_upload). Eén helper `forum_can($user,$cat,$action)` die de groepen van de gebruiker samenvoegt; alle forumqueries filteren op toegestane categorie-id's.
- Upgrade geeft bestaande categorieën de standaardrechten zodat er niets verandert voor bezoekers.
- `forum_posts`-tellingen per categorie via één gegroepeerde query; laatste bericht en recente onderwerpen via window-functie (`ROW_NUMBER() OVER (PARTITION BY category_id …)`, MySQL 8 / MariaDB 10.2+) met fallback-subquery.
- Rechtencontrole bij topic aanmaken en bij lezen (members_only) in de bestaande forumroutes, ook in zoeken, activiteit en meldingen.
- Wijzigingen in `schema.sql` én `upgrade-v4.sql`; upgrade getest op een kopie met v3-gegevens. Schermtests voor overzicht, subcategorieën, rechten en verplaatsen-bij-verwijderen op PHP 8.3/MariaDB.

## Optionele ideeën
- Categorie volgen (mail bij elk nieuw onderwerp).
- Moderators per categorie aanwijzen.
