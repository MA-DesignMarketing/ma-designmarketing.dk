# Kundeportal · MA Design & Marketing

Ren PHP 8.1+ og MariaDB 10.6+, uden Composer eller build-trin. Al brugerfladetekst er dansk.

## Status og fasegrænse

**Fase 1 er testet og godkendt af Emma. Fase 2 er implementeret:** admin kan oprette/redigere kunder og kundebrugere, aktivere moduler, sende velkomst-/adgangskodelinks og åbne “Se som kunde” med kun læseadgang. Kundernes fagmoduler og det samlede driftsdashboard er fortsat pladsholdere. Filer er stadig private, uden upload-/filudleveringsrute.

**Der er ingen databaseændringer i fase 2.** En database oprettet med fase 1-skemaet kan bruges direkte. Importér ikke schema/seed igen i en eksisterende database. Din `config.php` skal bevares.

Fase 3–9 afventer særskilt godkendelse. Se `docs/kravspecifikation-kundeportal.md` og `docs/fase-2-test.md`.

## Lokal opsætning med MAMP og PhpStorm

1. Installér/start MAMP med **PHP 8.1 eller nyere** og MariaDB/MySQL-porten. MAMP leveres ofte med MySQL; den målrettede produktion er MariaDB. Brug helst MariaDB 10.6+ også til den endelige integrationstest. PHP skal have `pdo_mysql`, `session`, `filter`, `fileinfo` og `json`.
2. Sæt Apache document root til `kundeportal/public`. Aktivér `mod_rewrite`, og tillad `.htaccess` (`AllowOverride All`). Et alternativ er et lokalt virtual host, fx `http://localhost:8888`.
3. Opret en **tom testdatabase**, fx `ma_portal_test`, med `utf8mb4_unicode_ci` via phpMyAdmin. Opret en bruger, der kun har adgang til denne database.
4. Importér først `database/schema.sql`, derefter `database/seed.sql` i denne database. Seed importeres kun én gang i en tom database og indeholder **kun fiktive testdata**. Datoer beregnes ved import. Redigér/importér aldrig seed på produktion.
5. Kopiér `config/config.example.php` til `config/config.php`. Udfyld databaseværdier, og sæt `base_url` til `http://localhost:8888`, `session_secure` til `false` **kun lokalt**, `debug` til `true`. MySQL-porten i MAMP er typisk 8889; brug din faktiske port. Brug `127.0.0.1` for TCP-forbindelse.
6. Hvis portalen ligger i en undermappe, skal hele stien med i `base_url`, fx `http://localhost:8888/kundeportal/public`. Brug HTTPS og `session_secure=true`, hvis dit lokale miljø har TLS.
7. Kopiér mapperne fra `database/fixtures/` til `storage/uploads/` (de er allerede kopieret i den leverede arbejdsmappe). Det er fire PNG-farveflader til test. Ingen virkelige kundebilleder. Disse filer bliver først synlige via adgangskontrolleret filudlevering i fase 5.
8. Giv PHP skriveadgang til `storage/logs/` og `storage/uploads/`, fx ejerskab svarende til webserveren. Brug ikke chmod 777. Config skal kun kunne læses af den nødvendige serverbruger.
9. Åbn `/login`. I PhpStorm: **Settings → PHP → CLI Interpreter** → vælg MAMPs PHP, fx `/Applications/MAMP/bin/php/php8.x.x/bin/php`. Brug MAMPs URL i browseren; PhpStorms indbyggede preview kræver sin egen PHP-opsætning og er ikke den samme server.

En 502 på PHP, mens HTML virker, peger ofte på serverens PHP-forbindelse. Kontrollér PHP-version/funktion i MAMP og loggen, før du ændrer links.

### Testkonti

| Rolle | E-mail | Virksomhed |
| --- | --- | --- |
| Admin | info@ma-designmarketing.dk | Emma |
| Kunde | kunde1@example.test | Studio Glød · alle moduler |
| Kunde | kunde2@example.test | Form & Farve · aftale og kontakt |

Alle starter med **`SkiftMig!2026`** og tvinges til at vælge en anden adgangskode ved første login. De fiktive `.test`-adresser kan ikke modtage mail. Brug en kontrolleret mailadresse i en lokal/testkonto for at kontrollere maillevering. Mail afsendes altid via `App\Core\Mailer` og PHP `mail()`; MAMP kræver en fungerende lokal mailopsætning. En succesfuld `mail()` betyder, at serveren har accepteret mailen, ikke at modtageren har fået den.

## Upload til one.com via SFTP

1. Opret en **separat produktionsdatabase** og en databasebruger i one.coms kontrolpanel. Importér kun `schema.sql`. Brug aldrig test-seed eller testadgangskoder på et offentligt produktionsmiljø.
2. Opret første admin med et lokalt genereret hash: kør `php -r 'echo password_hash("DIN_EGEN_MIDLERTIDIGE_ADGANGSKODE", PASSWORD_DEFAULT), PHP_EOL;'` i MAMP-terminalen. Vælg mindst 10 tegn; del ikke koden eller hash via URL. Indsæt via phpMyAdmins formular i `users`: `company_id=NULL`, `role=admin`, navn/email, hash, `must_change_password=1`, `active=1`, `session_version=1`. De andre felter har standardværdier. Vælg en permanent adgangskode ved første login.
3. Upload hele `kundeportal/` uden for offentlig document root, og peg **portal.ma-designmarketing.dk** på `kundeportal/public/`. Konfigurér PHP 8.1+ og HTTPS. Kontrollér one.coms faktiske muligheder for subdomænets document root.
4. Opret `config/config.php` på webhotellet med produktionens databaseværdier, `base_url=https://portal.ma-designmarketing.dk`, `session_secure=true`, `debug=false` og et entydigt `session_name` (fx `ma_portal_prod`). Denne fil er git-ignoreret og må aldrig ligge i `public/`.
5. Kontrollér skriveadgang til storage og mailafsenderen `info@ma-designmarketing.dk`. Hent loggen via SFTP, hvis noget fejler. Ingen kommandolinje er nødvendig på webhotellet.
6. Hvis document root ikke kan peges på `public/`, uploades hele mappen til subdomænets rod. Den øverste `.htaccess` omskriver internt til `public/`. `base_url` er stadig subdomænets rod. Der må ikke ligge en anden `index.html` i denne rod.
7. Kontrollér beskyttelsen med direkte URL'er: `/config/config.php`, `/database/seed.sql`, `/storage/uploads/1/11111111111111111111111111111111.png`, `/app/bootstrap.php`, `/bin/cron.php`, `/tests/security.php` og `/.gitignore` skal give 403/404, aldrig filindhold. Kontrollér også `/public/../config/` med et HTTP-værktøj, der bevarer stien.
8. `/login` skal virke uden `index.php` i adressen. Alle POST-handlinger kræver CSRF og svarer med en 303-redirect ved almindelig validering. Sikkerhedsafvisning kan give 403/419.

### Test-subdomæne

Upload en separat kopi til **test.ma-designmarketing.dk** med **egen database, config, storage og session_name** (`ma_portal_test`). Sæt `base_url` til testsubdomænet, `session_secure=true`, `debug=false` på det offentlige testmiljø. Importér schema og test-seed. Afskærm gerne hele testsubdomænet med one.coms adgangskodebeskyttelse, fordi det har kendte testkonti. Brug aldrig produktionskunders filer eller data i test. Cookies har ingen delt `Domain` og deles ikke mellem subdomænerne.

### Valgfrit cron-job

`bin/cron.php` er kun til CLI og udfører endnu ingen opgaver. Automatisk godkendelse og påmindelser implementeres i senere faser. Et fremtidigt cron-job skal bruge samme config og aldrig ligge offentligt. Løsningen skal fortsat virke uden cron via sidevisninger.

## Sikkerhedsmodel

- PDO native prepared statements (`ATTR_EMULATE_PREPARES=false`). Dynamiske tabelnavne begrænses til en intern allowlist; ingen brugerdata anvendes som SQL-syntaks.
- Kunde-id hentes fra den validerede session/bruger, aldrig fra en formular. `CompanyResource::findOwned()` henter ressourcen og filtrerer ejerskab i samme forespørgsel. Moduler afvises server-side, også ved direkte URL. Admin har kun kundekontekst under “Se som kunde”. Adminidentiteten bevares, mens ejerskabsmetoden bruger den valgte virksomhed. Preview har en global skriveblokering, også på auth-ruter.
- Sammensatte fremmednøgler fastholder samme virksomhed for pillars, filer, mapper, opslag og top-opslag. Polymorfe kommentarer skal valideres i kommende kommentarservices. Ingen kommentarer kan skrives i fase 1.
- Sessions-id skiftes ved login og logout. Cookie: HttpOnly, SameSite=Lax, Secure undtagen eksplicit lokal HTTP. Inaktivitetstimeout: 8 timer. Brugerens aktiv-status, rolle, virksomhedsstatus og sessionsversion genkontrolleres på hver request. Adgangskodeskift ugyldiggør tidligere sessioner og nulstillingslinks.
- Login: højst fem fejlforsøg pr. e-mail **eller** IP på 15 minutter, også på tværs af e-mails/IP'er. Databaselåse gør kontrollen robust ved samtidige forsøg. Succes nulstiller ikke tælleren. Kun REMOTE_ADDR bruges; en falsk videresendelsesheader kan ikke omgå grænsen.
- Nulstilling: 256-bit token, kun SHA-256-hash i DB, én time, engangsbrug med transaktion/lås. Ens svar ved ukendt/inaktiv konto. Begrænset antal forespørgsler pr. e-mail/IP samt højst én mail pr. konto pr. kvarter.
- Minimum 10 Unicode-tegn; højst 72 bytes, så bcrypt ikke ignorerer slutningen af adgangskoden. `password_hash()` / `password_verify()`. Seed-brugere skal skifte kode.
- Alle POST-requests CSRF-kontrolleres før routing. Logout er kun POST. HTML-data escapes via `e()`; færdigrenderet skabelonindhold og `csrf_field()` er de eneste tilsigtede HTML-fragmenter. Mail er ren tekst.
- Fejl logges i privat storage. `debug=false` viser kun dansk fejltekst og en reference. Login-, konto- og token-sider er `no-store`, `noindex` og `Referrer-Policy: no-referrer`. CSP begrænser ressourcer til egen origin og Google Fonts.
- Alle DB-tidspunkter og seed-data bruger UTC. Lokal visning og kommende kalendermåneder skal konvertere via Europe/Copenhagen. Gem ikke lokal sommertid som UTC.

## Test af fase 1

Vælg MAMPs PHP-sti i stedet for `php`, hvis PHP ikke ligger i PATH.

```sh
find kundeportal -type f -name '*.php' -exec php -l {} \;
php kundeportal/tests/security.php
php kundeportal/tests/database.php
php kundeportal/tests/ownership.php
```

`security.php` kræver ingen database og tester bl.a. CSRF, dynamisk routing, sessionsudløb, escaping og lokal/produktionsconfig. `database.php` kræver en frisk, importeret **testdatabase** og en tilhørende `config.php`; kører i en transaktion og ruller alle tests tilbage. Brug aldrig scriptet på produktionsdatabasen.

Gennemfør også denne browsertest med MAMP/Apache:

1. Åbn `/` uden login → login. Log ind med hver seed-konto → tvunget adgangskodeskift → nyt login → admin til `/admin`, kunde til `/`. Prøv forkert nuværende kode og en ny kode på under 10 tegn.
2. Kunde 1 ser Studio Glød og alle seks moduler. Kunde 2 ser Form & Farve og kun aftale/kontakt. Direkte `/brand` for kunde 2 → 404. Direkte `/admin` som kunde → 403. UI'et har ingen valg af kunde-id.
3. Send fem forkerte login med samme e-mail/IP; det sjette forsøg blokeres, også med korrekt kode. Gentag med forskellige e-mails på samme IP. Vent 15 minutter, og bekræft adgang igen. I en isoleret DB-test kan forsøgenes dato flyttes tilbage.
4. Slet/ændr CSRF-feltet i en login-, konto- eller logoutformular via browserens udviklerværktøjer → 419. GET `/logout` → 405. Almindelig logout afslutter adgangen; gammel sessions-id må ikke fungere.
5. Bed om nulstilling med en kontrolleret mailadresse. Prøv linket, en ændret token, et udløbet link og genbrug efter succes. En tidligere session og tidligere resetlinks må ikke fungere efter ændring. En ukendt adresse giver samme bekræftelse.
6. Kontrollér i browserens cookiepanel: HttpOnly, SameSite=Lax og Secure på HTTPS. Genindlæs efter 8 timers inaktivitet → login. Kontrollér at session-id skifter ved login.
7. Åbn desktop og mobil (fx 390 px), brug Tab og Enter til alle formularer og menuen. Fokus skal være synligt; formularer virker uden JavaScript. Fejltekst må ikke afsløre SQL eller adgangskoder med `debug=false`.
8. Udfør de direkte filadgangstests ovenfor på både korrekt document root og fallback-opsætning. Disse Apache-regler testes ikke af PHPs indbyggede udviklingsserver.

Testresultater fra denne levering står i `docs/fase-1-test.md`. Integration og maillevering kræver et faktisk database-/mailmiljø; de er ikke dækket af et syntakstjek.

### Valgfri automatisk HTTP-test

`tests/http_check.py` kræver kun Python 3s standardbibliotek og skal køres mod en **ny, isoleret seed-database**, efter CLI-testene. Den ændrer alle tre seed-kontiers adgangskoder og tilføjer loginforsøg. Den må kun køre på localhost og kræver `--confirm-isolated-test`. Testscriptet forventer et sessionsnavn, der starter med `ma_portal`.

Start med en lokal config (`base_url=http://localhost:18888`, `session_secure=false`), og sørg for at PHP `mail()` i **denne testserver** skriver til en lokal capture-fil via `sendmail_path`. Det må ikke være rigtig mailafsendelse. Capture-filen skal tømmes før testen. Start fra projektmappen med din PHP-sti og den lokale mail-capture-kommando:

```sh
php -d sendmail_path=/DIN/LOKALE/capture-mail.sh -S localhost:18888 -t kundeportal/public kundeportal/tests/server.php
```

Et capture-script uden mailafsendelse kan fx indeholde `#!/bin/sh` og på næste linje `cat >> /private/tmp/ma-portal-mail.eml`. Giv scriptet lokal køreadgang. Kør derefter i en anden terminal:

```sh
python3 kundeportal/tests/http_check.py --base-url http://localhost:18888 --mail-file /private/tmp/ma-portal-mail.eml --confirm-isolated-test
```

Stop serveren efter testen. Routeren er kun et lokalt testværktøj; den bruger ikke Apache og tester derfor ikke `.htaccess`. Importér en frisk testdatabase igen før en ny fuld HTTP-test.

## Fase 2 · kundestyring

Log ind som admin, og vælg **Kunder** i venstremenuen eller gå til `/admin/kunder`.

1. **Opret kunde:** virksomhedsnavn, valgfrit CVR, kontakt-e-mail, aktiv-status, godkendelse og automatisk godkendelsestid. Et tomt timefelt slår automatisk godkendelse fra. Vælg de ønskede moduler. Overblik er altid tilgængeligt. Godkendelsesindstillingerne gemmes nu; selve flowet kommer i fase 4.
2. **Brugere:** opret kundens bruger med navn og unik e-mail. Brugeren bliver altid kunde hos den valgte virksomhed; formularen kan ikke oprette en admin eller flytte en bruger til en anden kunde. En aktiv kunde/aktiv bruger udløser automatisk en velkomstmail med et engangslink, gyldigt i én time. Der sendes ingen adgangskode.
3. **Redigér bruger:** ændringer afslutter brugerens eksisterende sessioner og ugyldiggør tidligere adgangskodelinks. Du kan deaktivere brugeren eller rette navn/e-mail. Virksomhedens kontakt-e-mail ændrer ikke brugernes loginadresser. Der sendes ikke automatisk en mail ved redigering; brug knappen nedenfor til at sende et nyt link.
4. **Send link igen:** en bruger, der ikke har valgt kode, får en velkomstmail. En eksisterende bruger får et link til en ny adgangskode. Der kan højst oprettes ét link pr. bruger pr. kvarter, også hvis den tidligere mail fejlede eller brugerens e-mail blev rettet. Vent 15 minutter, før du forsøger igen. Hvis kunden/brugeren er inaktiv, sendes ingen mail.
5. **Moduler:** slå til/fra på fanen Moduler. Kundens næste sidevisning får den nye menu uden nyt login, og direkte links til deaktiverede moduler afvises. Eksisterende indhold bevares. Hvis du slår alle fra, består Overblik og Din konto.
6. **Se som kunde:** knappen på en aktiv kundes side åbner kundens portal. En tydelig bjælke viser virksomhed og læseadgang. Velkomsthilsen og kontooplysninger kommer fra virksomhedens første aktive bruger; uden aktive brugere vises virksomheden. Du forbliver admin, og portalen filtrerer ressourcer efter den valgte virksomhed.
7. **Tilbage til admin:** brug knappen i bjælken. Start/stop bruger POST med CSRF og skifter sessions-id. Kundevisningen gælder alle faner i samme browser-session. Almindelige adminruter og alle skrivehandlinger afvises imens; kun stop af visningen og logout kan ændre sessionen. Kundens adgangskode kan ikke ændres i preview. En inaktiv kunde kan ikke åbnes i preview.

Oprettelse af bruger og token sker i én transaktion. Mailafsendelse sker bagefter. Hvis mailen fejler, bevares brugeren, og admin får en dansk fejlbesked med mulighed for senere genudsendelse. `mail()`-accept er fortsat ikke en garanti for levering til indbakken.

### Test af fase 2

Brug en **isoleret testdatabase** med test i navnet og fiktive seed-data. Bevar din normale config, eller brug en separat testkopi af hele portalen. CLI-testene nedenfor ruller ændringer tilbage:

```sh
php kundeportal/tests/security.php
php kundeportal/tests/database.php
php kundeportal/tests/phase2.php
php kundeportal/tests/phase2_preview_ownership.php
```

Fuld HTTP-test kræver en **ny seed-database**, en lokal portal med mail-capture som beskrevet ovenfor og en tom capture-fil. Kør fase 1- og fase 2-HTTP-test mod hver sin friske database; begge ændrer seed-brugernes koder.

```sh
python3 kundeportal/tests/phase2_http_check.py --base-url http://localhost:18888 --mail-file /private/tmp/ma-portal-mail.eml --confirm-isolated-test
```

Mailfejl kan testes uden afsendelse med følgende CLI-test. Den opretter én fiktiv bruger i testdatabasen og ruller ikke tilbage, fordi testen skal bevise, at brugeren bevares efter en afsendelsesfejl:

```sh
php -d sendmail_path=/usr/bin/false kundeportal/tests/phase2_mail_failure.php
```

Manuel accepttest:

- Opret en kunde og en bruger. Kontrollér velkomstlink og login med kundens egen kode. Ved rigtig mailtest skal du bruge en adresse, du selv kontrollerer.
- Skift moduler som admin, og genindlæs kundens portal i en separat browser/session. Kun valgte moduler må vises; et direkte deaktiveret link skal afvises.
- Åbn Se som kunde, kontrollér virksomhed/menu og bjælke, og prøv kontosiden. Ingen ændring af kundedata skal være mulig. Tilbage til admin skal føre til samme kunde.
- Ret en bruger/deaktivér en virksomhed, og kontrollér, at tidligere kundeadgang stopper. Prøv dublet-e-mail, ugyldig e-mail/CVR og tomt timefelt.
- Kontrollér formularer og menu på mobil og med tastatur. Kontrollér faktisk maillevering på one.com; de automatiske tests sender aldrig rigtige mails.
