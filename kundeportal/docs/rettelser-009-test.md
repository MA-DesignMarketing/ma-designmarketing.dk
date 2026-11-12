# Test af de bestilte rettelser · migration 009

Testet lokalt den 12. november 2026 i en separat portal-kopi, egne MariaDB-testdatabaser, mailopsamling og Chrome-profil under `/private/tmp/ma-portal-revisions-check`. Kun fiktive data og fixturefiler. Ingen rigtige mails er sendt, og intet er uploadet til one.com. Ved den oprindelige aflevering var den lokale database på port 3306 endnu ikke migreret. Den er efterfølgende opdateret som beskrevet nedenfor.

## Resultater

- 29 målrettede datavaliderings-/privatlivskontroller bestået.
- 134 HTTP-kontroller bestået: begge kundefiltre, kontrakt/privatliv, kundeoprettelse, Drive, deling, direkte grid/content-upload, sikker filadgang, badges og links.
- Grænser testet med præcis 5 MB og 5 MB + 1 byte. Forkert MIME/endelse afvises. Ugyldigt content efter en gyldig grid-upload ruller opslag og nye filer tilbage.
- Migration 009 kørt to gange på kopier af det tidligere schema. Antal kunder, opslag, filer, filkoblinger og shootplaner er bevaret. Private og delte filers adgang bevares uafhængigt af nye Drive-kort.
- Uændrede domæneflows: fase 3 (38), fase 4 (38), fase 6 (29), fase 7 (30) og fase 8 (26) bestået.
- Generelle sikkerhedstjek: 18 bestået.
- Chrome: 64 ændrede sidevisninger ved 320, 390, 768 og 1440 pixels. Ingen side-overløb, manglende feltlabels, manglende alt-tekster, ødelagte billeder, private marker-tekster på kundesider eller JavaScript-exceptions.
- Samtlige PHP-kildefiler er syntakskontrolleret med PHP 8.5.12. Private backups er ikke en del af leverancen. Der er også kørt JavaScript-syntakskontrol.

Kundens og previews virksomhedsdata indeholder ingen af de nye felter `contact_name`, `contact_phone`, `internal_note`, `contract_stored_name`, `contract_original_name` eller `contract_size`. Kontraktruten kræver admin og afviser preview. Kundens mappebilleder kræver korrekt virksomhed, aktivt Content-modul og delt mappe. Beskedfiler er ikke tilgængelige som opslagmateriale.

Direkte filvalg er også kontrolleret i Chrome: ét grid-billede og to contentfiler registreres som 1 og 2, så afkortede uploads afvises.

Den gamle contentbank-uploadrute er fjernet. Færdige filer uploades i opslagets formular, og tidligere tilknyttede filer bevares. Gamle lokale filer slettes ikke; de eksisterer fortsat som historik, men Drive-contentmodulet giver ikke i sig selv downloadadgang til dem.

## Billeder

- [Admin-fælleskalender](screenshots/revision-009-calendar-desktop.png)
- [Kundens Google Drev-kort](screenshots/revision-009-drive-mobile.png)

## Installation og afgrænsning

Brug backup- og migrationskommandoerne øverst i README. Ingen nulstilling. Eksisterende mappe-/shootkoblinger og mapperækkefølge fjernes som bestilt; filadgang gemmes før fjernelsen, og øvrige data bevares. Eksisterende Drive-links/personoplysninger gættes ikke. Ingen generel ændring af øvrige moduler eller hjemmesidens navigation. Alle-kunder og eksplicit flervalg bevares særskilt i URL, også hvis der senere oprettes flere kunder.

Den lokale config er kun tilføjet `message_attachment_max_bytes=5242880`, med privat backup først. Hosting, faktisk Google Drev-deling, Safari og fysisk mobil er ikke testet. Seed-Drive-links og billeder er fiktive. Tidligere HTTP-antagelser om de gamle kundeformularer, lokale contentbank, mappe-/shootdeling og små testgrænser for vedhæftninger er forældede for de ændrede flows. De dækkes af de målrettede rettelsestests her; de uændrede domæneflows er testet som angivet ovenfor.

Afklaret: mappebilledet er valgfrit for admin. Uden billede vises Google Drev-pladsholderen. Drive-link og Del med kunden er implementeret som aftalt.


## Opfølgning: kalenderfejl i den lokale installation

Fejlloggen viste manglende `files.purpose` og `folders.drive_url`, fordi migration 009 ikke var importeret i den lokale database. Efter privat SQL-backup (`storage/backups/before-009-20261112-164337.sql`) blev migrationen gennemført. Antal kunder, brugere, opslag, filkoblinger, filer, mapper, shootplaner og beskeder blev kontrolleret før og efter og var uændrede.

Den lokale server blev genstartet med `bin/start-local.sh`, korrekte uploadgrænser og lokal mailopsamling. Admin-fælleskalender, admin-contentkalender og kundens contentkalender blev renderet direkte med deres faktiske roller og rene læseforespørgsler; alle tre gav korrekt kalender-HTML. Ingen adgangskoder, læsestatus eller godkendelsesstatus blev ændret af kontrollen. Login-siden på localhost:8000 svarede HTTP 200. Databasen er ikke nulstillet.
