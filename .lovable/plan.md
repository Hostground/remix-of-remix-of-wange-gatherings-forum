# Menukoppeling naar OC T'Wangske

## Aanpassing
- Voeg in het bestaande hoofdmenu na Contact de koppeling **OC T'Wangske** toe naar https://beta.twangske.be/.
- Open de website in een nieuw tabblad, zodat bezoekers de website van De Bende van Wange niet kwijtraken. Geef bij de koppeling aan dat deze een nieuw tabblad opent.
- Gebruik als toelichting: “Onze thuisbasis”, zonder OC T'Wangske voor te stellen als onderdeel van de vereniging.
- Neem dezelfde koppeling op in het mobiele menu.

## Oplevering en controle
- Controleer de weergave van het menu en de bestemming van de koppeling.
- Lever een nieuw downloadbaar PHP-pakket voor cPanel met deze aanpassing. De preview-app blijft ongewijzigd.

## Technische details
- Het bestaande hoofdmenu staat in `cpanel/app/views/layout.php`; desktop en mobiel gebruiken dezelfde navigatie.
- Gebruik voor de externe koppeling `target="_blank"` en `rel="noopener noreferrer"`.
- Genereer het downloadpakket via `php dev/package.php`, zodat de controlesommen opnieuw kloppen.
- Er zijn geen wijzigingen aan ledengegevens of het MySQL-schema nodig.
