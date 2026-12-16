# Menukoppeling naar OC T'Wangske

## Aanpassing
- Voeg in het bestaande hoofdmenu na Contact de koppeling **OC T'Wangske** toe naar https://beta.twangske.be/.
- Houd de zichtbare titel exact **OC T'Wangske** en plaats een subtiele verticale streep vóór de koppeling, met wat ruimte aan beide kanten. Zo staat de thuisbasis zichtbaar los van de eigen menulinks.
- Open de website in een nieuw tabblad, zodat bezoekers de website van De Bende van Wange niet kwijtraken. Geef bij de koppeling aan dat deze een nieuw tabblad opent.
- Gebruik “Onze thuisbasis” alleen als toelichting bij de koppeling, niet als extra menutitel, zonder OC T'Wangske voor te stellen als onderdeel van de vereniging.
- Neem dezelfde koppeling op in het mobiele menu; gebruik daar een horizontale scheidingslijn wanneer de links onder elkaar staan.

## Oplevering en controle
- Controleer de weergave van het menu en de bestemming van de koppeling.
- Lever een nieuw downloadbaar PHP-pakket voor cPanel met deze aanpassing. De preview-app blijft ongewijzigd.

## Technische details
- Het bestaande hoofdmenu staat in `cpanel/app/views/layout.php`; desktop en mobiel gebruiken dezelfde navigatie.
- Gebruik voor de externe koppeling `target="_blank"` en `rel="noopener noreferrer"`.
- Genereer het downloadpakket via `php dev/package.php`, zodat de controlesommen opnieuw kloppen.
- Er zijn geen wijzigingen aan ledengegevens of het MySQL-schema nodig.
