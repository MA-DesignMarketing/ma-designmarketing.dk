# Fase 1 · levering og test

Dato: 10. november 2026. Kun fase 1 er implementeret. Den eksisterende hjemmeside (`index.html`, CSS og prisberegner) er ikke ændret.

## Leveret

- Separat `kundeportal/` med public document root, fallback-rewrite og deny-filer i private mapper.
- Strict types, App-autoloader, config, PDO/database, request/response/router og server-renderede layouts.
- Login/logout, CSRF på alle POST, roller, inaktivitetstimeout og kundekontekst fra sessionen.
- Loginbegrænsning pr. e-mail og IP, med låse til samtidige forsøg.
- Glemt/nulstil adgangskode med Mailer, hashed engangstoken, udløb og transaktion.
- Kontoside, minimumslængde og tvunget skift af seed-koder. Eksisterende sessioner og resetlinks ugyldiggøres ved adgangskodeskift.
- Aktiverede moduler i kundemenuen og server-side modulafvisning; selve modulerne er pladsholdere.
- Alle 21 ønskede databasetabeller med indeks, checks og fremmednøgler. Suppleret med users.active/must_change_password/session_version og ejerskabsfelter på relationstabeller. posts.grid_position forbereder senere sortering.
- Fiktiv admin og to kunder med eksempeldata i alle moduler, samt fire PNG-testfiler. Dansk README og arbejdsgrundlag.

## Faktisk udført

Testmiljøet var midlertidigt og isoleret i `/private/tmp/ma-portal-tools`; ingen eksisterende database blev anvendt, og ingen software blev installeret globalt.

| Kontrol | Resultat |
| --- | --- |
| PHP-syntaks | Alle 49 leverede PHP-filer bestod `php -l` med PHP 8.3.28 |
| Sikkerheds-/layouttests | 18 bestået: CSRF, routing med parameter/submappe, escaping, danske formater, cookiepolitik, session-id og timeout, config, formular og menufilter |
| Schema og seed | Importeret uden fejl i en tom MariaDB 13.0.2-testdatabase |
| Databasetests | 17 bestået, testtransaktion rullet tilbage: konti/hash/roller, inaktiv kunde, moduler, rate limit pr. e-mail/IP, 15-minutters grænse, cross-tenant FK, tokens og adgangskodeskift |
| Central ejerskabsmetode | Egen kundes fil tilladt; anden kundes fil afvist med 404 |
| HTTP-flow | 75 bestået: alle tre roller, tvunget adgangskodeskift, sessionrotation, redirects, CSRF, konto, admin-/moduladgang, token/mailformat/engangsbrug, sessionsinvalidering, logout og rate limit på tværs af konti |
| Apache/fallback | 13 bestået: direkte adgang til private mapper/filer afvist, også `public/../`-stier, og offentlige CSS/JS tilgængelige |
| Produktionsfejl | Bevidst forkert database gav 500 med dansk tekst og reference; tekniske detaljer kun i privat log |

Alle HTTP-testmails blev opsamlet i en lokal fil via en midlertidig sendmail-capture. Ingen mails blev sendt til Emma eller andre. Databasetest og HTTP-test blev genkørt på en ny testdatabase efter rettelser. De midlertidige servere stoppes efter testen, og den midlertidige config fjernes fra leveringen.

Apache-testen brugte en kopi i tempmappen, fordi macOS afskar system-Apache fra Google Drive-mappen. Testen kontrollerede filbeskyttelse og fallback-rewrite; PHP-flowet blev testet separat med PHPs udviklingsserver.

## Skal verificeres i dit driftsmiljø

- MAMP/one.com med den faktiske MariaDB- og PHP-version, PHP-handler, TLS, document root og `.htaccess`-tilladelser. Testmiljøets MariaDB 13 er nyere end minimumskravet 10.6; den faktiske hostingversion er ikke verificeret.
- Faktisk maillevering via webhotellets mailopsætning. `mail()`-accept og korrekt mailformat er ikke en leveringskvittering.
- Visuel browserkontrol på desktop/mobil og tastaturgennemgang. Forsøg på browserpreview kunne ikke gennemføres, fordi browserforbindelsen ikke var tilgængelig. Layoutskabelonerne er renderet og kontrolleret i automatiske tests, men der er ikke lavet skærmbilledkontrol.
- De resterende fagmoduler, filudlevering/uploads, admin CRUD og read-only Se som kunde hører til fase 2–9 og er ikke med i fase 1.

## Gentagelse

Se README for konfiguration og kommandoer til `tests/security.php`, `tests/database.php`, `tests/ownership.php` og den valgfrie `tests/http_check.py`. Databasetest kræver en frisk test-seed. Browser-/Apache- og one.com-tjek er beskrevet som en konkret tjekliste.

**Stop:** Afvent Emmas godkendelse, før fase 2 påbegyndes.
