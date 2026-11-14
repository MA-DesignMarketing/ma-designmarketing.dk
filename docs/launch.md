# Første launch på one.com – uden testdata

Denne vejledning gælder en **ny, tom live-database**. Din lokale database og dine lokale uploads/logs/backups er bevaret. Den rene uploadkopi ligger i `launch/`; upload aldrig hele arbejdsprojektet.

## 1. Den rene pakke

Pakken dannes lokalt fra en fast tilladelsesliste:

```sh
php kundeportal/bin/build-launch.php
```

Den leverede `launch/` er allerede dannet. Scriptet nægter at overskrive en eksisterende launch-mappe; flyt den gamle først, især hvis du har lagt live-configs i den. Det ændrer hverken localhost-configs, database eller lokale kundedata.

- `launch/website/`: upload **indholdet** til hjemmesidens webrod for ma-designmarketing.dk.
- `launch/kundeportal/`: upload **indholdet** til kundeportalens mappe på webhotellet, fx `[webrod]/kundeportal/`.
- `launch/database/schema.sql`: vælg denne fil ved import i phpMyAdmin. Den skal **ikke** uploades via SFTP.
- `launch/UPLOAD-LISTE.txt`: komplet fil-for-fil-liste; kun til lokal kontrol.
- `launch/.htaccess`: beskytter den lokale samlingsmappe, hvis nogen uploader den ved en fejl. Upload ikke selve samlingsmappen `launch/` eller denne overordnede .htaccess.

### Hjemmesiden: præcis uploadliste

Fra `launch/website/`:

```text
.htaccess
.user.ini
index.html
prisberegner.php
social-media-management.php
privatlivspolitik.html
api/send-forespoergsel.php
css/style.css
js/calculators.js
js/cookie-settings.js
js/inquiry.js
js/portal-link.js
images/emma.jpg
images/Auralilja _Case_forsidebillede.jpg
images/Hair-by-Knop-Case-forsidebillede.jpg
config/.htaccess
config/priser.php
config/forespoergsel-config.example.php
private/.htaccess
private/Inquiry.php
private/NativeMail.php
private/PortalClient.php
private/Pricing.php
private/RequestSecurity.php
private/bootstrap.php
private/calculator.php
private/data/postnumre.json
private/storage/.htaccess
private/storage/.gitkeep
storage/.htaccess
storage/logs/.htaccess
storage/logs/.gitkeep
```

`css/style.css` er hjemmesidens stylesheet; der er ingen hjemmeside-fil ved navn app.css. Alle filnavne med mellemrum skal bevares præcist. De to storage-mapper indeholder **ingen** gamle rate-filer, mails eller logs.

**Opret separat til live:** `config/forespoergsel-config.php` ud fra .example-filen. Den skal have:

```php
<?php
declare(strict_types=1);
return [
    'portal_url' => 'https://kundeportal.ma-designmarketing.dk',
    'shared_secret' => 'INDSÆT_DIN_NYE_HEMMELIGE_NØGLE_HER',
    'timeout' => 5,
    'mail_mode' => 'mail',
];
```

Kopiér ikke filen fra localhost; dens URL og mailindstilling er lokale. Generér en ny nøgle på din egen computer med `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'` og indsæt samme nøgle i portalens `lead_api_secret`. Nøglen skal holdes privat og må aldrig lægges i JavaScript, SQL, Git eller en delt log.

### Kundeportalen: præcis uploadliste

Fra `launch/kundeportal/`:

```text
.htaccess
app/                             hele runtime-mappen inkl. dens .htaccess
public/                          hele public-mappen inkl. .htaccess og .user.ini
config/.htaccess
config/config.example.php
config/priser.php
database/.htaccess
database/data/postnumre.json
storage/.htaccess
storage/uploads/.htaccess
storage/uploads/.gitkeep
storage/logs/.htaccess
storage/logs/.gitkeep
storage/company-assets/.htaccess
storage/company-assets/.gitkeep
bin/.htaccess
bin/cron.php                     valgfri lokal/CLI-cron; webadgang er afvist
```

Listen omfatter alle PHP-klasser, views, ruter, CSS og JavaScript i app/public. Der ligger ingen tests eller demo-billeder i de mapper. `database/data/postnumre.json` er nødvendige referencedata til transportberegning, **ikke testdata**. Den skal også findes i portalens installation. Upload ikke andre ting fra database-mappen.

**Opret separat til live:** `config/config.php` ud fra .example-filen og udfyld med databaseoplysningerne fra one.com. Kontrollér:

- `base_url = https://kundeportal.ma-designmarketing.dk`.
- `debug = false` som PHP-boolean, ikke tekst.
- `session_secure = true` og `session_name = ma_portal_prod`.
- `mail_transport = mail`, `mail_from` og `admin_email` er info@ma-designmarketing.dk.
- `lead_api_secret` er den samme nye nøgle som hjemmesidens shared_secret.
- `calculator_pricing` indlæser den medfølgende `priser.php`.

Ingen rigtige produktionsadgangskoder er med i launch-pakken. De udfyldes privat og må ikke erstatte dine lokale configs. PHP skal kunne skrive i storage og hjemmesidens to lagermapper; brug webhotellets ejer/rettigheder, ikke generelt 777.

### Må IKKE uploades

Disse ting findes kun lokalt eller bruges til udvikling/import:

- `kundeportal/database/seed.sql` og alle fixture-mapper (`fixtures`, `asset-fixtures`, `brand-fixtures`).
- Eksport af den lokale database, SQL-backups og `storage/backups/`.
- `database/schema.sql` og `database/migrations/*.sql` via SFTP; schema importeres kun fra din computer i phpMyAdmin. Migrationerne er allerede indbygget i schemaet ved første launch.
- Rigtige localhost-configs: hjemmesidens `config/forespoergsel-config.php`, `private/config.php` og portalens `config/config.php`.
- Lokale storage-**indholdsfiler**: kunde-/testuploads, kontrakter, mappebilleder, logs, `.eml`, rate-filer og andre kundedata. Brug udelukkende de tomme mapper fra launch-pakken.
- `tests/`, `kundeportal/tests/`, fejlfixtures, testservere, debug-/phpinfo-filer og lokal mail-capture.
- `kundeportal/bin/hash-password.php`, `kundeportal/bin/build-launch.php`, `start-local.sh`, `local-mail-capture.sh` og `bin-start-website.sh`.
- `.git/`, `.idea/`, `.codex/`, `.agents/`, `node_modules/`, `__pycache__/`, `.DS_Store`, `.env`, editor-backups og tempfiler.
- `docs/`, README-filer og den overordnede `launch/`-mappe/UPLOAD-LISTE.txt.
- `private/vendor/` og `private/config.example.php`: dette er ældre PHPMailer-materiale; det nuværende mailflow bruger ikke dem.

## 2. Subdomæne og PHP

Aktivér SSL for begge domæner og HTTP→HTTPS i one.coms kontrolpanel. Brug PHP 8.1+ med pdo_mysql, cURL, fileinfo, session og JSON. Sæt serverens `display_errors` og `display_startup_errors` til Off og `log_errors` til On. De medfølgende `.user.ini`-filer angiver det samme for PHP-FPM; kontrollér indstillingerne i hostingpanelet. Der kan være cachetid, før en .user.ini-ændring slår igennem.

Peg kundeportal.ma-designmarketing.dk på **kundeportal/public/**, så app/config/database/storage ligger uden for subdomænets offentlige rod. Hvis kontrolpanelet kun kan pege på kundeportal/, følger den eksisterende beskyttede fallback-.htaccess med og sender offentlige requests til public/. Skjulte .htaccess-filer skal med; et FTP-program kan skjule dem.

## 3. Database – kun schema, aldrig seed

1. Opret en ny, tom database via one.com og vælg den i phpMyAdmin.
2. Importér **kun** `launch/database/schema.sql` (samme indhold som kundeportal/database/schema.sql).
3. Kør ikke de gamle migrationer bagefter. Tabellen `schema_migrations` har allerede filnavnene 003–013 som kørt. Der findes aktuelt ingen automatisk migrationskørsel ved sidevisning.
4. Kontrollér 34 tabeller. Alle data-/brugertabeller er tomme. De eneste tekniske rækker er 11 migrationsregistreringer og `lead_rate_limits` med id=1 og en tom liste. De er nødvendig initialisering, ikke testdata.
5. Opret Emma som beskrevet nedenfor. Først herefter findes en bruger.

`seed.sql` er kun lokal og har advarslen **MÅ ALDRIG KØRES PÅ LIVE-DATABASEN**. Den må ikke vælges til import på live.

## 4. Opret Emma i phpMyAdmin

Kør på din Mac i projektets rod:

```sh
php kundeportal/bin/hash-password.php
```

Scriptet beder to gange om adgangskoden. I en normal terminal skjules indtastningen. Brug mindst 10 tegn og højst 72 bytes. Kun hashet udskrives på standard output. Gem selve adgangskoden privat; scriptet skal aldrig uploades.

Indsæt følgende i fanen **SQL** i den tomme live-database. Erstat kun INDSÆT_GENERERET_HASH_HER med hele det genererede hash, uden linjeskift, og bevar SQL's enkelte anførselstegn:

```sql
INSERT INTO users (
    company_id, role, name, email, password_hash,
    active, must_change_password, session_version
) VALUES (
    NULL, 'admin', 'Emma', 'info@ma-designmarketing.dk',
    'INDSÆT_GENERERET_HASH_HER',
    1, 0, 1
);
```

Der bruges ingen fast standardadgangskode. must_change_password er 0, fordi du selv netop har valgt den endelige adgangskode. Log ind på `https://kundeportal.ma-designmarketing.dk/login`.

## 5. Første kontrol efter upload

- Hjemmeside, alle tre beregnere og privatlivspolitik åbner over HTTPS. Den gamle beregneradresse giver fortsat 301.
- Admin kan logge ind, og Kunder, Beskeder og Forespørgsler er tomme. Der må ikke være Studio Glød, Form & Farve, demo-opslag eller seed-brugere.
- Send en rigtig kontrolforespørgsel til din egen virksomhed, kontrollér admin og mailmodtagelse, og slet den igen. Kontrollér også fallback-mail, hvis portalforbindelsen fejler. Live skal bruge mail, ikke log.
- Direkte adgang til fx `/config/priser.php`, `/private/bootstrap.php` på hjemmesiden og til portalens app/config/database/storage/bin skal afvises (403/404 afhængigt af document root).
- Besøgende ser danske fejlsider; tekniske oplysninger er kun i beskyttede logs. PHP-opstartsfejl kræver også serverens fejlvisning slået fra. Upload ingen fejlfixture/phpinfo for at teste dette offentligt.
- Cookiebot skal være konfigureret for de rigtige domæner. Kontrollér banner, cookiedeklaration og Cookieindstillinger på det rigtige domæne.
- Udfyld de eksisterende indholdspladsholdere før publicering: navn/adresse/regnskabsprogram og opbevaringsperiode i privatlivspolitikken samt eventuelle [Kundenavn]/casebeskrivelser og baggrundstekst på forsiden. De er ikke ændret af denne tekniske launch-klargøring.

Valgfri cron.php er kun til CLI og er ikke nødvendig for sidevisning. De eksisterende kontroller ved sidevisning bevares. Aktivér kun cron, hvis webhotellet tilbyder en passende CLI-cron; lav ikke en offentlig webadgang til den.

## Kontroller gennemført lokalt

- Det nye schema er importeret uden seed: 34 tabeller, 0 bruger-/kundedata, 11 migrationsregistreringer.
- Kolonner/defaults er sammenlignet med den lokale database opgraderet gennem alle migrationer.
- Admin-SQL, første login og tomt dashboard/kunde-/forespørgsels-/beskedoversigt er testet i en isoleret database.
- Exception, fatal fejl og syntaksfejl med debug=false viser ingen SQLSTATE, filstier, stack traces eller delvist privat output.
- Hash-scriptets længdegrænse og bekræftelse er testet. Det udskriver ikke den indtastede kode.
- Launch-mapperne indeholder ikke localhost-configs, seed, testfiler eller gamle storage-data. Lokale kundedata og den lokale database er bevaret.
- Hjemmesidens tre beregnere og en fuld forespørgsel til den friske portal er testet fra pakkernes runtime-filer; mail blev kun logget i den isolerede testkopi.
- Alle 443 PHP-filer i arbejdsprojekterne og den rene launch-pakke består `php -l`.
