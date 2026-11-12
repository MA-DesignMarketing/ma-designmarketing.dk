# Fælleskalender og kundefarver – migration 010

## Leveret

Admin-overblikket har sticky kundefilter på 220 px og kalender i den resterende bredde. Filteret kan klappes sammen og huskes i localStorage. Under 900 px bliver filteret en vandret, scrollbar række chips. Der findes ingen to-do-liste i projektet, så der er ingen to-do-kolonne eller ny opgaveliste.

Alle aktive kunders daterede opslag for perioden indlæses én gang. Kundelinjerne filtrerer kalenderen og listen Godkendelser og ændringer lokalt, opdaterer URL'en og har fungerende fallback-links uden JavaScript. Antallene ved kunderne gælder hele den viste periode. Sidste fravalg vender tilbage til Alle kunder.

Værktøjslinjen har forrige/næste, klikbar periodetitel, I dag og Måned/Uge. Uger følger dansk tid og ISO-ugenumre, også ved årsskifte og sommertid. Ugens opslag står efter tidspunkt med kunde, format, status og eventuelt grid-thumbnail i 4:5. Månedens opslag har farvekant, titel med ellipsis/tooltip, kunde ved flere valgte kunder, formatikon og status med prik og tekst. Efter tre synlige opslag åbner +mere den relevante uge. Begge visninger bruger det eksisterende opslagsoverlay og oprettelse med kundevalg.

Kundeformularen har koblede farve- og HEX-felter. Serveren og browseren validerer HEX, udvider #RGB og gemmer seks cifre med store bogstaver. Kontrast under 3:1 mod hvid giver en ikke-blokerende advarsel. Kundefarven bruges kun til prikker/kanter. Kundernes egne contentplan-visninger er uændrede.

## Database og udrulning

Der skal **ikke nulstilles**. Eksisterende databaser efter migration 009 skal have denne fil kørt **én gang**:

`database/migrations/010_company_calendar_color.sql`

Den tilføjer `companies.color CHAR(7) NOT NULL DEFAULT '#A65D3B'`. Alle eksisterende kunder får denne standardfarve, som kan ændres i admin. `schema.sql` og `seed.sql` er også opdateret til nye installationer.

På one.com: tag en databasebackup, vælg den rigtige database i phpMyAdmin og importer migrationsfilen. Upload de ændrede PHP-, CSS- og JavaScript-filer samlet, og genindlæs browseren uden cache. Gør det samme på testdatabasen; importér ikke seed.sql i en eksisterende database.

Med lokal MariaDB-klient kan filen køres fra projektmappen sådan (erstat kun database og bruger med værdierne for det pågældende miljø):

```sh
mariadb --host=127.0.0.1 --port=3306 --user=DIN_BRUGER --password DIN_DATABASE < kundeportal/database/migrations/010_company_calendar_color.sql
```

**Den lokale database i dette projekt er allerede migreret. Kør ikke filen igen dér.** Backup blev taget først i `storage/backups/before-010-20261112-191026.sql`. Antallet af kunder, brugere og opslag er bevaret. Intet er uploadet eller migreret på one.com.

## Udført kontrol 12. november 2026

- `php -l` på alle portalens PHP-filer i app, public, config, bin og tests: bestået.
- `node --check` på dashboard.js og content-plan.js: bestået.
- `php kundeportal/tests/shared_calendar.php`: 21 kontroller af HEX-normalisering, ugyldig HEX, lys/mørk farve, servervalidering, ISO-årsskifte, ugevalidering og sommertid.
- `php kundeportal/tests/security.php`: 18 eksisterende sikkerhedskontroller bestået.
- Isoleret HTTP-test med fiktive seed-data og lokal mailopsamling: 58 kontroller, inklusive adminadgang, periode/filter, farvegemning og fejl, oprettelse og +mere. Antallet inkluderer login-/CSRF-forudsætninger.
- Chrome: 45 kontroller ved 320–1920 px, sticky filter, URL og localStorage, one-click uden navigation, fælles godkendelsesfilter, sidste fravalg, +mere, ugevisning, årsskifte, thumbnails, farvefelter, ugyldig/lys farve, ugeoprettelse og gemning med filter og måned bevaret. Fallback uden JavaScript, Space/Enter på kundefiltret, dagens markering og periodevælger ved 320 px er kontrolleret.
- Migration 010 afprøvet på separat database med tidligere skema og seed: to kunder og 11 opslag bevaret, begge eksisterende kunder fik standardfarven. Frisk installation med det nye skema/seed virker også.
- Læsekontrol med den eksisterende lokale database: fælleskalender samt admins og kundens contentplan renderede korrekt uden skrivehandlinger eller mailafsendelse.

## Kort manuel testliste

1. **Filter:** vælg én/flere kunder, og fravælg den sidste. Kalender og godkendelsesliste skal følge samme valg uden genindlæsning. Genindlæs/del URL'en. Prøv også uden JavaScript. Klap filteret sammen, og genindlæs.
2. **Perioder:** skift Måned/Uge, brug pile og I dag, og åbn vælgeren ved at klikke på titlen. Test uge 53 i 2026 efterfulgt af uge 1 i 2027. Dagens dato skal have ferskenfarvet cirkel.
3. **Opslag:** kontrollér tooltip, farvekant, formatikon og statusprik med tekst. Vælg én kunde: kundenavn skjules i månedsboksene. Find en dag med flere end tre opslag, og brug +mere. I ugevisningen kontrolleres tidspunkt, rækkefølge og thumbnail.
4. **Overlay:** åbn et opslag, og opret via tom plads i en dag i begge visninger. Kunde vælges først. Gem, og kontrollér, at den valgte periode og det fælles filter bevares.
5. **Farver:** gem `#abc` (skal blive `#AABBCC`). Prøv `#GGGGGG` (skal afvises også ved direkte POST). Prøv `#FFFFFF` (advarsel, men gemning tillades). Kontrollér, at farvevælger, HEX-felt og forhåndsvisning følger hinanden.
6. **Smal skærm:** test 390 px og 320 px. Chips ligger vandret med lokal rulning, periodevælgeren kan åbnes, og kalenderen ruller vandret i sit eget område uden side-overflow.
