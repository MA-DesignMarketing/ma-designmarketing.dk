# Kundeportal · MA Design & Marketing

## Første launch på one.com – uden testdata

Brug den rene `launch/`-pakke og [den præcise upload-/launchvejledning](../docs/launch.md). Importér kun det samlede `schema.sql` i en **tom live-database**; det indeholder alle tabeller og registrerer migration 003–013. **Seed må aldrig køres på live.** Lokale filer og databasen er bevaret. Pakken har tomme beskyttede storage-mapper; produktionsconfigs udfyldes særskilt fra .example-filerne. Instruktioner længere nede om seed og MAMP gælder kun lokal/test.

Generér dit eget admin-hash lokalt fra hjemmesidens rod:

```sh
php kundeportal/bin/hash-password.php
```

Kør præcis denne SQL i phpMyAdmin på live, efter schema-import. Erstat kun pladsholderen med hele hashet:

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

Admin hedder Emma og logger ind med info@ma-designmarketing.dk og den adgangskode, du valgte lokalt. Der oprettes ingen testkonti eller kunder. Scriptet skal ikke uploades.

---

Ren PHP 8.1+ og MariaDB 10.6+, uden Composer eller build-trin. Al brugerfladetekst er dansk.

## Seneste rettelser · migration 009

De aftalte admin-/kundetilpasninger ligger i `database/migrations/009_portal_revisions.sql`. **Nulstil ikke databasen og genimportér ikke schema/seed over eksisterende data.** Den lokale database blev opdateret med migration 009 den 12. november 2026 efter backup, da den manglende opdatering gav fejl i kalenderen. På andre installationer skal backup og migration køres før test af den opdaterede kode. Migrationen er testet to gange på kopier af det tidligere schema.

- Overblik har fælleskalender med kunde/status/format og særskilt kundefilter til kalender og godkendelsesliste. Vælg én, flere eller alle kunder. Måned og valg bevares i URL'en.
- Kundelisten har kontaktperson og telefon. Kontaktoplysningerne, kontrakten og intern kommentar gives kun til admin. Kundesider og preview bruger en eksplicit dataprojektion uden de nye private felter.
- Kontrakter er PDF-filer på højst 5 MB i privat storage. Admin kan hente og erstatte dem. Ny kontrakt gemmes først, og den gamle fil fjernes efter vellykket gemning.
- Contentbanken viser Google Drev-kort med navn, billede og **Del med kunden**. Linket skal være HTTPS på præcis `drive.google.com`. Rækkefølge og mappe-/shootkobling er fjernet; mapper sorteres alfabetisk. Shootplanerne bevares separat.
- Upload af færdigt grid-billede og content sker direkte på opslag/story/reel i Contentplanen. Nyt content tilføjes efter eksisterende filer i valgt rækkefølge. Filer kan derefter ordnes/fjernes fra opslaget med de eksisterende placeringsfelter. Arbejdsfiler ligger i Google Drev.
- De eksisterende lokale filer slettes ikke ved migration. Deres hidtidige adgang gemmes, før mappe-/shootkoblingen fjernes. Deling af et nyt Drive-kort ændrer derfor ikke gamle private eller færdige filers adgang. Content-modulet alene giver ikke længere adgang til gamle lokale contentbankfiler; de kræver en relevant tilknytning til opslag, brand eller analyse.
- Ulæste beskeder vises som badges i adminens og kundens menu. `message_attachment_max_bytes` er 5 MB i config. Beskeder og kommentarer deler én helper, der escaper tekst og kun gør HTTP(S)-adresser klikbare.

Eksisterende mapper får ikke gættede Drive-links. Mappebilledet er valgfrit for admin; uden billede vises en Google Drev-pladsholder. Tilføj det rigtige link og eventuelt billede i admin, og behold/vælg **Del med kunden**. Kontaktpersoner og telefonnumre for eksisterende virksomheder udfyldes af admin. Der er ikke opfundet personoplysninger ved migrationen.

### Præcise lokale kommandoer

Kør fra projektets rod. Disse værdier matcher din lokale config: host `127.0.0.1`, port `3306`, bruger `kundeportal`, database `kundeportal`. Når `-p` spørger, bruges databaseadgangskoden fra `kundeportal/config/config.php`.

```sh
mkdir -p kundeportal/storage/backups
umask 077
portal_backup="kundeportal/storage/backups/before-009-$(date +%Y%m%d-%H%M%S).sql"
mariadb-dump -h 127.0.0.1 -P 3306 -u kundeportal -p --single-transaction --hex-blob --routines --triggers kundeportal > "$portal_backup"
```

Fortsæt kun, hvis backupkommandoen lykkedes og filen ikke er tom:

```sh
mariadb -h 127.0.0.1 -P 3306 -u kundeportal -p kundeportal < kundeportal/database/migrations/009_portal_revisions.sql
```

Genstart den lokale PHP-server med `bash kundeportal/bin/start-local.sh`, så PHPs uploadgrænser på 25 MB pr. fil og 64 MB pr. request er aktive. Besked-, kontrakt- og mappebilledgrænserne håndhæves fortsat til 5 MB i applikationen. Hvis port 8000 er i brug, skal den tidligere lokale portalserver stoppes først. Uploadgrænserne skal også være tilstrækkelige hos one.com/MAMP.

På one.com: tag database-/filbackup, og importér **kun** `009_portal_revisions.sql` i den eksisterende database via phpMyAdmin. Tilføj `'message_attachment_max_bytes' => 5 * 1024 * 1024` til din eksisterende config ved upload. Den lokale config har fået netop denne nye værdi; øvrige indstillinger er bevaret, og en privat config-backup er gemt.

Ved en **ny testinstallation** importeres det opdaterede schema og seed. Kopiér desuden `database/asset-fixtures/{company_id}/...` til `storage/company-assets/{company_id}/...` for de fiktive mappebilleder og demo-PDF-kontrakten. De fiktive seed-Drive-links skal erstattes af rigtige links. Importér aldrig seed på en eksisterende database eller i produktion.

### Kort testliste for rettelserne

1. **Admin-overblik:** vælg én/flere/alle kunder i begge filtre, genindlæs, skift måned og åbn et opslag. Kontrollér tre tags og fravær af Dine kunder/Ulæste beskeder-kortene.
2. **Kunder:** opret/redigér kontaktperson og telefon; kontrollér kolonner og status-tooltip. Upload PDF på/over 5 MB, erstat den, og prøv download som kunde og under preview. Kontroller, at kontaktperson, telefon, kontrakt og intern note ikke findes i kundens HTML.
3. **Content:** gem et gyldigt/ugyldigt Drive-link, upload et gyldigt/for stort billede, skift deling og kontrollér alfabetisk sortering. Ingen filupload, filvisning eller Brugt/Ubrugt i mapper. Shootplaner er stadig tilgængelige. Upload færdigt materiale direkte på et opslag.
4. **Beskeder:** send begge veje; badges skal vises ved ulæste og forsvinde ved nul. Prøv præcis 5 MB og 5 MB + 1 byte. Prøv HTTP(S)-links, HTML og JavaScript-tekst i besked og kommentarer.
5. **Kundespejl:** kontrollér kundens badge, kalenderens to tags uden Kunde, eget færdigt materiale og delte Drive-kort i ny fane. Andre kunders filer/billeder og admin-kontrakter skal afvises.
6. **Migration:** kontroller bevarede antal kunder, opslag, filer og shootplaner. Gentag migrationen i en testdatabase og kontrollér, at gamle private filer stadig er private, selv hvis Drive-kortets deling ændres.

Se `docs/rettelser-009-test.md` for automatiske resultater og afgrænsning.

## Status og fasegrænse

**Fase 1–8 er godkendt. Fase 9 er implementeret og klar til din afsluttende gennemgang.** Portalen er gennemgået for adgangskontrol, kundeadskillelse, fejlhåndtering, tomme tilstande, mobilvisning og tastaturnavigation. Admin-dashboardet viser nu også aktive målere ved advarselsgrænsen. Besked-, brand-, analyse-, content- og aftalefunktionerne er bevaret.

**Opgradering fra fase 8:** upload den opdaterede kode. **Fase 9 kræver ingen ny database-migration eller ændring af config.php.** Tidligere installationer skal have migration 003–008 importeret i rækkefølge efter backup. Nye installationer bruger schema.sql og eventuelt seed.sql i en separat testdatabase. Importér aldrig schema/seed over eksisterende kundedata.

Der er testet 160 sidevisninger i lokal Chrome ved 320, 390, 768 og 1440 pixels samt 11 interaktioner med tastatur/menu/formularer. Alle fasernes automatiske tests er gentaget på separate testdatabaser. Se `docs/fase-9-test.md`, `docs/sikkerhedsgennemgang.md` og screenshots i `docs/screenshots/`. Intet er uploadet til one.com, og der er ikke sendt rigtige mails. HTTPS, Apache-regler og faktisk maillevering skal kontrolleres i det miljø, du tager i brug.

**Brug beskeder:** kunden åbner **Kontakt mig**. Admin åbner **Beskeder** i venstremenuen eller **Kundens beskeder** hos den enkelte kunde. Skriv en besked, og vælg eventuelt én fil. Beskedtekst er obligatorisk. Tilladte filtyper og uploadgrænse vises ved feltet. Beskedfiler gemmes privat og kan kun hentes af admin og den relevante kunde via `/fil/{id}`. De vises ikke i contentbanken eller i vælgerne til brand og opslag.

En tråd viser de seneste 50 beskeder, ældste øverst og nyeste nederst. **Se ældre beskeder** åbner historikken. Kun viste indgående beskeder markeres læst. Læsestatus deles mellem kundebrugerne i samme virksomhed og mellem adminbrugere. “Se som kunde” ændrer ingen læsestatus og kan ikke sende beskeder. Gentagen indsendelse af samme formular opretter ikke dobbelt besked, fil eller mail.

Kontakt mig skal være aktivt under kundens **Moduler**, og kunden skal være aktiv, før der kan sendes nye beskeder. Hvis modulet slås fra, mister kunden adgang til tråd og beskedfiler; admin kan stadig læse historikken. Eksisterende beskeder slettes ikke. Nye beskeder sender mail til modparten: kundens kontaktmail ved adminbeskeder og `admin_email` ved kundebeskeder. Mailen indeholder et loginbeskyttet link, ikke beskedtekst eller vedhæftning. Mislykkede notifikationer gemmes i kø og forsøges tidligst igen efter 15 minutter ved autentificerede HTML-sidevisninger eller via cron. Køen sættes på pause for inaktive kunder og deaktiveret Kontakt-modul. Filrequests, HEAD og preview sender ikke mails.

**Brug Brand:** Admin → Kunder → vælg kunden → **Brand**. Gem brandprofilen, og opret/redigér personaer, pillars og hashtag-sæt i formularerne. Rækkefølge angives med et helt tal; laveste tal vises først. En pillar, som bruges på opslag eller hashtag-sæt, kan ikke slettes, før tilknytningerne er flyttet/fjernet. Eksisterende pillars i contentplanen genbruges, så ændringer også vises dér.

Under **Brandmaterialer** markeres hver enkelt af kundens filer med Ja/Nej. Upload foregår i kundens contentbank fra admin. Brandmarkeringen ændrer ikke delingen: mappen skal være delt, og en eventuel shootplan skal være delt eller afsluttet, før kunden kan se og hente filen. Brand-download virker også, når kunden ikke har Content-modulet. Slå **Brand** til under kundens **Moduler**, når kunden skal have adgang. Gemte brandændringer vises med det samme, mens modulet er aktivt; der er ikke et særskilt kladdeflow for brandet.

**Tilføj Analyse:** gå til Admin → Kunder → vælg kunden → Moduler, og slå **Analyse** til for den relevante Social Media Management-kunde. Analyse er et særskilt tilvalg; det tilføjes ikke automatisk ud fra aftalens navn. Grafisk design-kunden i testdata har det slået fra. Når modulet er slået fra, er både menu, analyser og rapportbilleder beskyttet mod direkte adgang, medmindre billedet også er tilgængeligt via et andet aktivt modul.

Vælg derefter fanen **Analyse**, vælg måned, og åbn **Opret eller redigér**. Indtast månedens samlede tal og dine tre vurderinger. Vælg eventuelt op til tre forskellige udgivne opslag fra samme måned og virksomhed. Gem som **Kladde** eller **Publiceret**. En eksisterende analyse kan afpubliceres ved at gemme den som kladde. Billeder kræver fortsat en delt mappe og en delt/afsluttet tilknyttet shootplan. Der sendes ingen ny mailtype ved publicering af analyser.

Alle ni faser er implementeret lokalt. Se `docs/kravspecifikation-kundeportal.md` og den aktuelle afleveringsrapport `docs/fase-9-test.md`.

## Åbn portalen fra PhpStorm Preview

Kundeportal-knappen bruger `http://localhost:8000/`, når hjemmesiden åbnes som lokal fil eller via localhost/PhpStorm Preview. På den offentlige hjemmeside bruger knappen fortsat `https://kundeportal.ma-designmarketing.dk`. Subdomænet viser først portalen, når den er uploadet og sat op hos one.com.

Din lokale config er sat til `http://localhost:8000` med database på port 3306. Start fra projektets rod i PhpStorms Terminal:

```sh
bash kundeportal/bin/start-local.sh
```

Hold terminalen åben, genindlæs hjemmesiden i Chrome, og klik **Kundeportal**. Du kan også åbne `http://localhost:8000/login` direkte. Stop serveren med Ctrl+C. Scriptet kræver PHP 8.1+ og en kørende database. Hvis PHP ikke findes i PATH, kan du sætte `MA_PORTAL_PHP` til din fulde PHP-sti. PhpStorm Preview alene starter ikke denne separate portalserver.

Lokal opstart gemmer testmails i `storage/logs/local-mail.eml`, så de ikke sendes til rigtige modtagere. Åbn filen lokalt for at finde fx nulstillingslinks. Scriptet, mailfilen og lokale SQL-backups må ikke gøres offentlige. Upload ikke testmails eller backups. Lokale backups ligger i `storage/backups/` og er git-ignoreret. Den manglende migration 008 blev importeret i den lokale database den 12. november 2026 efter SQL-backup; eksisterende data er bevaret.

## Lokal opsætning med MAMP og PhpStorm

1. Installér/start MAMP med **PHP 8.1 eller nyere** og MariaDB/MySQL-porten. MAMP leveres ofte med MySQL; den målrettede produktion er MariaDB. Brug helst MariaDB 10.6+ også til den endelige integrationstest. PHP skal have `pdo_mysql`, `session`, `filter`, `fileinfo` og `json`.
2. Sæt Apache document root til `kundeportal/public`. Aktivér `mod_rewrite`, og tillad `.htaccess` (`AllowOverride All`). Et alternativ er et lokalt virtual host, fx `http://localhost:8888`.
3. Opret en **tom testdatabase**, fx `ma_portal_test`, med `utf8mb4_unicode_ci` via phpMyAdmin. Opret en bruger, der kun har adgang til denne database.
4. Importér først `database/schema.sql`, derefter `database/seed.sql` i denne database. Seed importeres kun én gang i en tom database og indeholder **kun fiktive testdata**. Datoer beregnes ved import. Redigér/importér aldrig seed på produktion.
5. Kopiér `config/config.example.php` til `config/config.php`. Udfyld databaseværdier, og sæt `base_url` til `http://localhost:8888`, `session_secure` til `false` **kun lokalt**, `debug` til `true`. MySQL-porten i MAMP er typisk 8889; brug din faktiske port. Brug `127.0.0.1` for TCP-forbindelse.
6. Hvis portalen ligger i en undermappe, skal hele stien med i `base_url`, fx `http://localhost:8888/kundeportal/public`. Brug HTTPS og `session_secure=true`, hvis dit lokale miljø har TLS.
7. Kopiér mapperne fra `database/fixtures/` til `storage/uploads/` (de er allerede kopieret i den leverede arbejdsmappe). Det er fire PNG-farveflader til test. Ingen virkelige kundebilleder. Disse filer kan fra fase 4 vises via adgangskontrolleret filudlevering på opslag, som de er knyttet til.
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
3. Upload hele `kundeportal/` uden for offentlig document root, og peg **kundeportal.ma-designmarketing.dk** på `kundeportal/public/`. Konfigurér PHP 8.1+ og HTTPS. Kontrollér one.coms faktiske muligheder for subdomænets document root.
4. Opret `config/config.php` på webhotellet med produktionens databaseværdier, `base_url=https://kundeportal.ma-designmarketing.dk`, `session_secure=true`, `debug=false` og et entydigt `session_name` (fx `ma_portal_prod`). Denne fil er git-ignoreret og må aldrig ligge i `public/`.
5. Kontrollér skriveadgang til storage og mailafsenderen `info@ma-designmarketing.dk`. Hent loggen via SFTP, hvis noget fejler. Ingen kommandolinje er nødvendig på webhotellet.
6. Hvis document root ikke kan peges på `public/`, uploades hele mappen til subdomænets rod. Den øverste `.htaccess` omskriver internt til `public/`. `base_url` er stadig subdomænets rod. Der må ikke ligge en anden `index.html` i denne rod.
7. Kontrollér beskyttelsen med direkte URL'er: `/config/config.php`, `/database/seed.sql`, `/storage/uploads/1/11111111111111111111111111111111.png`, `/app/bootstrap.php`, `/bin/cron.php`, `/tests/security.php` og `/.gitignore` skal give 403/404, aldrig filindhold. Kontrollér også `/public/../config/` med et HTTP-værktøj, der bevarer stien.
8. `/login` skal virke uden `index.php` i adressen. Alle POST-handlinger kræver CSRF og svarer med en 303-redirect ved almindelig validering. Sikkerhedsafvisning kan give 403/419.

### Test-subdomæne

Upload en separat kopi til **test.ma-designmarketing.dk** med **egen database, config, storage og session_name** (`ma_portal_test`). Sæt `base_url` til testsubdomænet, `session_secure=true`, `debug=false` på det offentlige testmiljø. Importér schema og test-seed. Afskærm gerne hele testsubdomænet med one.coms adgangskodebeskyttelse, fordi det har kendte testkonti. Brug aldrig produktionskunders filer eller data i test. Cookies har ingen delt `Domain` og deles ikke mellem subdomænerne.

### Valgfrit cron-job

`bin/cron.php` er kun til CLI og kontrollerer forbrugsadvarsler hos aktive kunder med aftalemodulet slået til. Hvis dit miljø tilbyder PHP-cron, kan det køres fx hvert kvarter med den rigtige PHP-sti og portalens eksisterende config. Scriptet kan sende rigtige mails, så test altid med separat config/database og mail-capture først. Der kræves ikke cron på one.com: advarsler kontrolleres også ved kundens overblik/aftale, ved adminvisning af målere/timer og efter ændringer i forbrug/målere. Cron kontrollerer også automatisk godkendelse og forsøger igen med fejlede opslagsmails. Automatikken kører desuden ved almindelige, autentificerede HTML-sidevisninger. Den kører ikke på filrequests, HEAD eller under “Se som kunde”. Cron-filen må aldrig flyttes ind i public/. Cron forsøger fra fase 8 også igen med ventende beskednotifikationer.

## Sikkerhedsmodel

- PDO native prepared statements (`ATTR_EMULATE_PREPARES=false`). Dynamiske tabelnavne begrænses til en intern allowlist; ingen brugerdata anvendes som SQL-syntaks.
- Kunde-id hentes fra den validerede session/bruger, aldrig fra en formular. `CompanyResource::findOwned()` henter ressourcen og filtrerer ejerskab i samme forespørgsel. Moduler afvises server-side, også ved direkte URL. Admin har kun kundekontekst under “Se som kunde”. Adminidentiteten bevares, mens ejerskabsmetoden bruger den valgte virksomhed. Preview har en global skriveblokering, også på auth-ruter.
- Sammensatte fremmednøgler fastholder samme virksomhed for pillars, filer, mapper, opslag og top-opslag. Kommentarservices validerer emne, virksomhed og den relevante status, før kommentarer gemmes. Kunder kan kommentere egne opslag og delte shootplaner.
- Sessions-id skiftes ved login og logout. Cookie: HttpOnly, SameSite=Lax, Secure undtagen eksplicit lokal HTTP. Inaktivitetstimeout: 8 timer. Brugerens aktiv-status, rolle, virksomhedsstatus og sessionsversion genkontrolleres på hver request. Adgangskodeskift ugyldiggør tidligere sessioner og nulstillingslinks.
- Login: højst fem fejlforsøg pr. e-mail **eller** IP på 15 minutter, også på tværs af e-mails/IP'er. Databaselåse gør kontrollen robust ved samtidige forsøg. Succes nulstiller ikke tælleren. Kun REMOTE_ADDR bruges; en falsk videresendelsesheader kan ikke omgå grænsen.
- Nulstilling: 256-bit token, kun SHA-256-hash i DB, én time, engangsbrug med transaktion/lås. Ens svar ved ukendt/inaktiv konto. Begrænset antal forespørgsler pr. e-mail/IP samt højst én mail pr. konto pr. kvarter.
- Minimum 10 Unicode-tegn; højst 72 bytes, så bcrypt ikke ignorerer slutningen af adgangskoden. `password_hash()` / `password_verify()`. Seed-brugere skal skifte kode.
- Alle POST-requests CSRF-kontrolleres før routing. Logout er kun POST. HTML-data escapes via `e()`; færdigrenderet skabelonindhold og `csrf_field()` er de eneste tilsigtede HTML-fragmenter. Mail er ren tekst.
- Fejl logges i privat storage. `debug=false` viser kun dansk fejltekst og en reference. Login-, konto- og token-sider er `no-store`, `noindex` og `Referrer-Policy: no-referrer`. CSP begrænser ressourcer til egen origin og Google Fonts.
- Alle DB-tidspunkter og seed-data bruger UTC. Lokal visning og kalendermåneder konverteres via Europe/Copenhagen. Manuelle registreringers entry_date er en dansk kalenderdato, ikke et UTC-tidspunkt. Gem ikke lokal sommertid som UTC.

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

Historiske resultater står i `docs/fase-1-test.md`; den aktuelle levering er dokumenteret i `docs/fase-9-test.md`. Integration og maillevering kræver et faktisk database-/mailmiljø; de er ikke dækket af et syntakstjek.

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

1. **Opret kunde:** virksomhedsnavn, valgfrit CVR, kontakt-e-mail, aktiv-status, godkendelse og automatisk godkendelsestid. Et tomt timefelt slår automatisk godkendelse fra. Vælg de ønskede moduler. Overblik er altid tilgængeligt. Godkendelsesindstillingerne bruges fra fase 4 i contentplanens godkendelsesflow.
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

## Fase 3 · overblik, aftale og forbrug

### Hos kunden

Overblikket viser kun indhold for aktiverede moduler: ventende godkendelser (når kundegodkendelse er slået til), næste godkendte/planlagte udgivelse, ulæste beskeder fra admin, seneste publicerede analyse, brand/content-links og forbrug. Contentplanen er bygget i fase 4. Contentbanken er tilføjet i fase 5; analyse, brand og beskedtråd færdiggøres i fase 6–8. En kladdeanalyse vises aldrig som den seneste publicerede analyse.

Din aftale (`/aftale`) viser pakkebeskrivelse, opgaveoversigt, vilkår og eventuelt et sikkert HTTP(S)-fakturalink. Kunden kan kun læse. Der vises venlige tomme tilstande, hvis aftale, faktura eller målere endnu ikke er tilføjet.

- **Kalendermåned:** forbruget følger dansk kalendertid. Opslagsdatoer er gemt i UTC; start/slut konverteres korrekt ved sommer-/vintertid. Start er inklusive, næste måneds start er eksklusive. Den nye måned begynder automatisk på en ny opgørelse, uden at historiske data slettes.
- **Klippekort:** samlet forbrug på tværs af måneder. Det nulstilles ikke automatisk.
- **Manuel registrering:** summerer loggens dato/opgave/antal. Kunden ser sin egen log under bjælken. Månedlige målere viser også de tre foregående måneder med deres logge.
- **Opslag/stories:** tæller kun status `published`. Opslag omfatter post/carousel/reel/long_reel, men ingen stories. Stories tælles separat. Ikke-udgivne opslag tæller ikke med.
- Forbrug og aftalt mængde vises med danske tal. En sats er pr. enhed ekskl. moms. Overforbrug vises i tal; bjælken fylder højst 100 %, så layoutet bevares.

Alle beregninger og advarselsregler er samlet i `MeterService`. Der anvendes hundrededele ved summen af manuelle værdier og sammenligningen med advarselsgrænsen.

### Hos admin

Vælg en kunde under **Admin → Kunder**:

- **Aftale:** redigér titel, tekster og fakturalink. Brug fuld http-/https-adresse, aldrig script- eller data-URL.
- **Målere:** opret/redigér navn, enhed, aftalt mængde, periode, manuel/opslag/stories, valgfri sats, advarselsprocent, sortering og aktiv-status. Inaktive målere bevarer deres data, men skjules hos kunden og sender ingen advarsler.
- **Timer:** registrér dato, opgave og forbrug på en manuel måler hos den valgte kunde. Du kan rette og slette egne kunderegistreringer. Dansk komma og punktum accepteres som decimaltegn, højst to decimaler; brug ingen tusindtalsseparator i input. Efter gem/slet genberegnes forbruget. Ved redigering bevares den oprindelige created_by.

Ændringer i aftalt mængde, kilde eller periode beregner historikken efter den nye opsætning. Der gemmes ikke frosne versioner af tidligere pakkestørrelser. Gamle registreringer bevares og kan findes på Timer, også efter kildeskift. Et nyt klippekort oprettes som en ny måler; deaktivér den gamle for at bevare historikken og få en ny særskilt advarselsperiode.

### Advarsler

Når grænsen nås (`>= warn_percent`), sendes én advarsel til virksomhedens kontakt-e-mail og én til config.admin_email gennem den fælles Mailer. Inaktive virksomheder, inaktive målere og kunder uden aftalemodulet sender ingen advarsler. “Se som kunde” foretager hverken advarselsopdateringer eller mailafsendelse.

Advarselsloggen `meter_warnings` har en unik måler/periode-nøgle. En databaselås forhindrer samtidige afsendelser, og kunde/admin gemmes hver for sig. En fejlet modtager forsøges tidligst igen efter 15 minutter; den allerede accepterede mail sendes ikke igen. `meters.warned_at` sættes, når begge mails er accepteret af mailserveren. Næste måned får en månedlig måler en ny periode; et klippekort får kun én advarsel i sin samlede periode. At ændre grænsen eller komme under/over den igen giver ikke en ny mail i samme periode.

`mail()` giver kun serverens accept, ikke en leveringskvittering. Som ved anden mail uden en ekstern idempotensgaranti kan et proces-/databaseudfald lige efter afsendelse og før registrering i databasen give en gentagelse. Normale samtidige requests, genvisninger og delvise mailfejl er dækket af testene. Fejl logges privat i storage/logs/.

### Test af fase 3

Importér migration 003 i din testdatabase først. Brug kun fiktive data og en separat config/testkopi. CLI-testen ruller alle ændringer tilbage og erstatter mail med en testfunktion:

```sh
php kundeportal/tests/phase3.php
```

Fuld HTTP-test kræver en ny seed-database med fase 3-skema og mail-capture som ovenfor. Testen opretter/retter/sletter fiktive registreringer, ændrer seed-koder og sender kun til den lokale capture-fil:

```sh
python3 kundeportal/tests/phase3_http_check.py --base-url http://localhost:18888 --mail-file /private/tmp/ma-portal-mail.eml --confirm-isolated-test
```

Manuel accepttest:

1. Importér kun migration 003 i en kopi af din eksisterende database. Log ind som begge testkunder. SMM-kunden har målere til 10 opslag/16 stories pr. måned; designkunden starter med 14 af 20 timer på klippekortet i en frisk seed.
2. Opret/redigér aftale og fakturalink som admin. Kontrollér, at kun den rigtige kunde ser ændringerne.
3. Opret en manuel månedlig måler. Registrér timer i denne og sidste måned. Kunden skal se særskilt forbrug og tre historiske måneder. Et klippekort skal tælle begge måneder samlet.
4. På designkundens seed-klippekort: registrér 2 timer mere, så forbruget når 16/20 = 80 %. Kontrollér én mail til kunde og én til admin med adresser, du selv kontrollerer i test. Genindlæs flere gange og overskrid grænsen igen; der må ikke komme dubletter i samme periode.
5. Se som kunde skal vise samme forbrug, men ingen skrivehandling eller advarselsmail må ske dér.
6. Slå aftalemodulet fra: forbrugskort og menupunkt forsvinder, og `/aftale` afvises. Aktivér igen: data skal være bevaret.
7. Kontrollér mobilvisning, tastatur/fokus og fakturalink i din lokale browser. Faktisk maillevering kræver en rigtig mailopsætning; capture-testene beviser kun format og flow.

## Fase 4 · contentplan og godkendelse

### Kunde

`/contentplan` viser et sticky Instagram-grid på 340 px ved siden af månedskalenderen. Griddet har tre kolonner med billeder i 3:4 og dato-tags; det viser opslag på tværs af måneder, nyeste udgivelsesdato først, uden stories. Ikke-udgivne billeder er let nedtonede. Kalenderen viser den valgte måned med status- og formattags. Under 1024 px vælger du Grid eller Kalender med en lille skifter. Du kan vælge måned med pile eller månedsfelt. Der er ingen manuel sortering.

**Til godkendelse** viser alle ventende opslag på tværs af måneder. Opslag uden dato står særskilt under månedsvisningen, så idéer ikke forsvinder. Pillar-fordelingen viser daterede opslag og stories separat for den valgte måned, inklusive kladder og planlagt indhold.

Klik på et opslag i grid eller kalender for at åbne et overlay med grid-billede, alle filer i valgt rækkefølge, type/pillar/dato, caption, hashtags, status og kommentarer. Luk med kryds, Esc eller klik udenfor; fokus vender tilbage til udgangspunktet. Kunden kan kommentere alle sine opslag. Billeder og video vises i portalen; øvrige tilladte filer kan downloades. Opslag og kommentarer vises som tekst, aldrig som brugerleveret HTML.

Når kundegodkendelse er slået til, har `awaiting_approval` knapperne **Godkend** og **Ønsker ændring**. Ændring kræver en kommentar og gemmer kommentar/status i samme transaktion. Gamle formularer kan ikke godkende indhold, som Emma har ændret siden. Ved godkendelse registreres den faktiske bruger, tidspunkt og version. En gentaget godkendelse ændrer ikke opslaget igen.

**Automatisk godkendelse:** med en timegrænse bliver ventende opslag godkendt, når tiden til publish_at er **mindre end** grænsen. Præcis 48 timer er altså endnu ikke mindre end 48. Overskredne udgivelsestidspunkter behandles også ved næste tjek. NULL slår automatik fra. Inaktiv virksomhed, deaktiveret contentplan eller fravalgt kundegodkendelse slår den også fra. Auto-godkendelse sætter auto_approved=1 og ingen fiktiv bruger; reglen vises tydeligt i portalen. Den kører på autentificerede HTML-sidevisninger og valgfri cron, aldrig i preview eller på filrequests.

### Admin

Kunde → **Contentplan** → **Opret opslag**:

- Vælg emne, type, pillar, dansk udgivelsestid, caption, hashtags og status. Idéer kan være uden dato; til godkendelse, planlagt og udgivet kræver dato. Tidspunkter i en ikke-eksisterende eller gentaget sommertids-time afvises med forklaring frem for at vælge en vilkårlig UTC-værdi.
- Vælg grid-billede og filer fra kundens eksisterende contentbank. Kryds filerne af, og giv dem unikke placeringer. Placering 1 vises først. Filer/pillars fra andre virksomheder afvises.
- “Til godkendelse” sender en mail til virksomhedens kontaktadresse. Kunden vælger godkendelse/ændring i portalen. Admin får mail ved kundegodkendelse, ændringsønske og automatisk godkendelse. Admin-dashboardet samler ventende opslag og ændringsønsker på tværs af aktive kunder.
- Ændrer du indhold på et godkendt/planlagt opslag og beholder godkendt/planlagt status, kræves ny kundegodkendelse, når den er slået til. Gamle godkendelsesstempler nulstilles. Admin kan stadig vælge status eksplicit; en admin-godkendelse vises som adminens egen, ikke som kundens. Publicerede opslag håndteres som historik, og et gammelt stempel genbruges ikke på ændret indhold.
- Status “Udgivet” registrerer udgivelsen i portalen og opdaterer forbrugstællere. Der er ingen integration, som udgiver til sociale medier.
- Klik i en dagscelle (eller fokusér datoknappen og tryk Enter) for at oprette i overlayet med datoen udfyldt. Vælg tidspunkt selv. Format vælges først; Story skjuler grid-billedet. Hashtags kan tilføjes fra kundens sæt eller skrives frit. Eksisterende opslag fra fælleskalenderen åbnes direkte. Ved oprettelse vælges kunden først, medmindre præcis én kunde er valgt i filtret.
- Gem lukker overlayet og opdaterer grid og kalender på samme måned. Ugemte adminændringer udløser en advarsel ved lukning. Hover eller fokus på et opslag fremhæver samme opslag i begge visninger.

Gemning og kundebeslutninger bruger versionskontrol og låsning. Åbner du samme opslag i to faner, skal den gamle fane genindlæses før gemning. Griddets rækkefølge følger udgivelsesdatoen automatisk.

### Mailkø og private filer

`post_notifications` gemmer mailhændelsen i samme transaktion som opslag/beslutning. Mail sendes først efter commit. Fejl logges privat og forsøges tidligst igen efter 15 minutter ved en senere sidevisning/cron. Et accepteret forsøg gensendes ikke ved almindelige gentagne requests. Forældede invitationer om tidligere opslagsversioner bliver ikke gensendt. Modtageradressen opdateres ved retry fra kundens aktuelle kontaktadresse eller config.admin_email. Mail() betyder stadig serveraccept, ikke en indbakkekvittering; et udfald lige mellem afsendelse og registrering kan ikke give absolut exactly-once uden en ekstern mailtjeneste.

`/fil/{id}` kræver login og virksomhedsejerskab. Kundeadgang kræver content-modulet, et brandmateriale med brand-modulet eller en fil, der er knyttet til et opslag med contentplan-modulet. Admin kan læse alle kunders filer; preview er afgrænset til den valgte kunde. MIME, tilfældigt filnavn og den faktiske storage-sti kontrolleres; ingen filsti kommer direkte fra requesten. Video/range og HEAD understøttes. PDF sendes som download. Upload sker fra adminens contentbank i fase 5.

### Test af fase 4

Brug kun en **isoleret testdatabase med test i navnet**, de fiktive seed-data og den rigtige testconfig. Domænetesten opretter egne fixtures, som deaktiveres efter testen; den bruger en mailmock og ændrer ikke rigtige konti:

```sh
php kundeportal/tests/phase4.php
```

Den tidligere træk-og-slip-test er fjernet sammen med manuel sortering. Portalen har ingen Node-/Composer-/build-afhængighed. Browser- og mobilkontrol af det samlede layout er beskrevet i [redesignets testliste](docs/contentplan-redesign-test.md).

HTTP-test kræver en **ny seed-database med det samlede skema** og lokal mail-capture som i vejledningen ovenfor. Den ændrer fiktive konti, opslag og godkendelsesindstillinger. Den må ikke køres mod en normal database:

```sh
python3 kundeportal/tests/phase4_http_check.py --base-url http://localhost:18888 --mail-file /private/tmp/ma-portal-mail.eml --confirm-isolated-test
```

Manuel accepttest:

1. Importér migration 004 i testmiljøet. Åbn grid/kalender med testkunde 1. Stories skal kun være i kalenderen; klik på et opslag og kontrollér medier, rækkefølge og kommentarer.
2. Opret et opslag som admin med dato mindst et par dage ude, og send til godkendelse. Brug en kontrolleret mailadresse til rigtig mailtest. Ønsk en ændring som kunde med kommentar, ret/genfremsend som admin, og godkend som kunde. Kontrollér status, navn, tidspunkt og mails.
3. Åbn en kundebeslutning i en fane, ret opslagets indhold som admin i en anden session, og prøv den gamle formular: den skal afvises.
4. Vælg en kort auto-frist eller et nært tidspunkt i test. En normal sidevisning skal auto-godkende én gang; preview skal hverken godkende, kommentere eller sende mail.
5. Sortér admin-griddet med mus og pileknapper, gem, og kontrollér kundens grid. Prøv også placeringstal uden JavaScript. Datoer skal være bevaret.
6. Test private filer som rigtig kunde, forkert kunde, admin og preview. Kontrollér videoafspilning/seek og download i din browser. Test mobil, tastatur, labels og fokus.

## Fase 5 · contentbank og shootplaner

### Arbejdsmodel

Efter Emmas afklaring er denne fase **adminstyret**: admin opretter mapper, uploader filer og opretter/redigerer shootplaner. Kunden ser det, admin deler med sin virksomhed, downloader og kommenterer delte shootplaner. Det oprindelige ønske om kundeupload til “Fra kunden” er erstattet. En eventuel eksisterende mappe med dette navn er blot en almindelig adminstyret mappe; nye seed-data kalder den “Ekstra materiale”. Login, kundegodkendelser og øvrige eksisterende rettigheder er bevaret.

### Admin → Kunde → Content

1. **Opret shootplan:** titel, dansk dato/tid, sted, beskrivelse og tjekliste med ét punkt pr. linje. Nye planer er kladder. Vælg **Delt med kunden**, når planen er klar. En delt plan kræver dato/tid. Afsluttede planer vises som læsearkiv hos kunden med de eksisterende kommentarer.
2. **Opret mappe:** vælg navn, rækkefølge og eventuel shootplan. Nye mapper er kladder. En plan kan have flere mapper. En mappe kan kun knyttes til en plan hos samme virksomhed.
3. **Upload:** åbn mappen, og vælg flere filer. Filtyper: JPG/JPEG, PNG, WEBP, GIF, MP4, MOV og PDF. Uploadgrænsen er fortsat 25 MB pr. fil i config; lavere PHP-servergrænser respekteres. UI viser de faktiske grænser og højst 20 filer ad gangen. Det præcise maksimum afhænger også af PHP max_file_uploads. Filernes størrelse/type/antal kontrolleres igen på serveren. En afvist fil afviser hele den modtagne batch.
4. **Del materialet:** markér “Del mappe og filer med kunden”. En mappe knyttet til en kladdeshootplan forbliver dog skjult, indtil planen deles. Filer, der tilføjes en allerede delt/synlig mappe, bliver synlige med det samme; uploadformularen fortæller dette før upload.
5. **Tilbagetræk:** fjern deling på mappen eller sæt shootplanen tilbage i kladde. Listen, direkte fil-links og contentplanens medier følger samme synlighed. Privat materiale kan ikke kundegodkendes eller automatisk godkendes, før det deles. Kunden kan stadig sende kommentarer/ændringsønsker om opslaget.
6. **Kommentarer:** admin og kunde bruger samme tråd på delte shootplaner. Admin kan også kommentere kladder; de kommentarer bliver synlige ved deling. Kunden kan kun skrive, mens planen er delt, og kan læse historikken efter afslutning. Kommentarerne sender ikke ekstra mailnotifikationer i denne fase.

Mapper og planer bruger versionskontrol. En gammel adminfane kan ikke overskrive en nyere deling/redigering. Upload er kun tilgængelig for rigtig admin, ikke kunde eller “Se som kunde”. Alle POST-formularer har CSRF. Kunden kan ikke vælge en anden virksomheds mappe/plan via URL eller formular.

### Kundens visning

`/content` viser delte mapper og delte/afsluttede shootplaner. `/content/mappe/{id}` viser billeder/video som previews, filnavn, størrelse, dato, brugt/ubrugt og download. “Brugt” betyder, at filen indgår i et opslags indhold via post_files, uanset status. Ren brug som grid-billede vises særskilt. Private mapper/filer vises hverken her, via direkte `/fil/{id}`, i brandadgang eller som medier i contentplanen.

Kladdeplaner er private. En tilknyttet mappe kræver både egen deling og en delt/afsluttet plan. Eksisterende mapper sættes ikke pludselig private ved migrationen, så tidligere publicerede opslag fortsat kan vise deres indhold. Ingen filer flyttes, slettes eller omdøbes af migrationen.

### PHP og storage

- Appens per-filgrænse sættes i config.max_upload_bytes. Den eksisterende værdi 25 MB er ikke ændret.
- PHP skal have file_uploads slået til. Kontrollér upload_max_filesize, post_max_size, max_file_uploads, midlertidig uploadmappe og lagerplads i dit lokale/hostede miljø. Eksempel: upload_max_filesize=25M og post_max_size=128M. Den samlede grænse gælder hele requesten, inklusive felter/headers; vælg færre filer, hvis en batch bliver for stor. I MAMP skal den rigtige PHP-version/php.ini bruges og serveren genstartes efter ændring.
- Frontend hjælper med antal, størrelse og samlet størrelse, men er ikke sikkerhedskontrollen. For stor samlet POST giver en dansk 413-side, også når PHP har fjernet formularfelterne før appen ser dem. Det skjulte antal hjælper med at opdage filer, som PHP har afkortet fra en stor batch. Uden JavaScript skal den viste filgrænse pr. batch følges; PHP kan afkorte for mange valgte filer.
- Backend accepterer kun faktiske HTTP-uploads (`is_uploaded_file`), kontrollerer faktisk størrelse og MIME med fileinfo samt filendelsen. Billeder får desuden et getimagesize-tjek. Browserens oplyste MIME-type er ikke betroet.
- Filer gemmes under storage/uploads/{company_id}/ med tilfældige 32-hex-navne og MIME-afledt endelse. Originalnavn bruges kun som metadata. Mapper/filer skal være skrivbare for PHP; der bruges 0750/0640, ikke 777. Symlinkmapper accepteres ikke. Original storage/config er ikke brugt af testene.
- Alle filer i en modtaget batch valideres før flytning. Metadata gemmes i én transaktion. Ved almindelig disk-/DB-fejl rulles metadata tilbage, og nye diskfiler ryddes op. Ved et ukendt commit-/forbindelsesudfald bevares filerne konservativt, så en mulig gennemført commit ikke efterlades med slettede filer; kontrollér den private log ved sådan en driftsfejl.
- Udlevering sker fortsat via adgangskontrolleret filroute, med korrekt MIME, download og Range/HEAD fra fase 4. PDF downloades. PHP-GD, ffmpeg, Composer og build-værktøjer kræves ikke af uploadfunktionen.

### Test af fase 5

Brug kun en separat testkopi/config og en isoleret database med test i navnet. Importér migration 005, eller brug en helt ny seed-database. Domænetesten opretter egne fiktive fixtures, som deaktiveres efter test:

```sh
php kundeportal/tests/phase5.php
node kundeportal/tests/phase5_upload_ui.js
```

Node bruges kun til valgfri hændelseslogik-test, ikke i produktionsportalen. HTTP-testen kræver en **ny** seed-database, en **separat portal-kopi i en tempmappe**, fiktive filer fra database/fixtures, lokal mail-capture og PHP-testserveren fra den tidligere vejledning. Sæt OPcache fra i testserveren, når testconfig skifter database hurtigt. I den isolerede config anvendes max_upload_bytes=2048 og PHP post_max_size=64K, upload_max_filesize=25M/max_file_uploads=20 for at teste grænser uden store filer. De små JPEG/WEBP-testbilleder er indlejret i scriptet; ingen billedbiblioteker behøves.

```sh
python3 kundeportal/tests/phase5_http_check.py --base-url http://localhost:18888 --mail-file /private/tmp/ma-portal-mail.eml --site-root /private/tmp/DIN-ISOLEREDE-TESTKOPI --confirm-isolated-test
```

Testen ændrer fiktive koder og indhold og gemmer/sletter kun filer i testkopien. Kør ikke mod din normale portal/storage. De tidligere HTTP-tests kræver hver sin friske seed-database. Resultater og begrænsninger står i docs/fase-5-test.md.

Manuel accept:

1. Importér migration 005 efter backup. Opret en kladdeshootplan og en mappe knyttet til den. Upload et par billeder og en video fra admin.
2. Log ind som kunden i en separat session. Kladdeplan/mappe/filer må ikke ses, heller ikke via kendte links. Del mappen alene; kladdeplanen skal stadig holde materialet privat.
3. Del shootplanen. Kunden skal nu kunne se/download materialet og kommentere planen, uden opret-/uploadfunktioner.
4. Kommentér fra begge roller. Afslut shootet; kunden kan læse historikken, men ikke skrive nye kommentarer.
5. Træk mappens deling tilbage. Direkte fil-links og contentplanens medievisning skal også afvises. Kontrollér kunde- og auto-godkendelse, hvis et ventende opslag bruger den private fil.
6. Test forkert filtype, for store filer og flere filer. Kontrollér, at fejl ikke giver en delvist gemt modtaget batch. Test også “Se som kunde”, mobil, tastatur/fokus, download og videoafspilning i din browser.

## Test af fase 6

Importér migration 006 inden test af en eksisterende testdatabase. På en ny, isoleret database importeres schema og seed. Brug en separat portal-kopi og config; test aldrig mod produktionsdata.

```sh
php kundeportal/tests/phase6.php
python3 kundeportal/tests/phase6_http_check.py --base-url http://localhost:18888 --mail-file /private/tmp/ma-portal-test-mail.eml --confirm-isolated-test
```

CLI-testen kræver et databasenavn med `test`, opretter kun fiktive testopslag/analyser og rydder dem igen. HTTP-testen kræver en frisk seed-database, skifter testkontiernes adgangskoder, ændrer moduler/analyser og bruger lokal mailopsamling. Brug testserveropsætningen beskrevet ovenfor, med OPcache slået fra. Den må ikke bruge rigtig mailafsendelse.

Test manuelt som admin: tilføj Analyse til en SMM-kunde, opret en månedsanalyse med tal og topopslag, gem som kladde, kontrollér med “Se som kunde”, publicér og kontrollér igen. Log ind som grafisk design-kunden og kontrollér, at Analyse ikke er tilgængelig. Prøv også et forældet åbent redigeringsvindue: gemning skal afvises, indtil siden genindlæses. Kontrollér også layout, fokus og grafer på dine egne enheder; den fælles Chrome-kontrol er gennemført i fase 9.

Udvikling sammenlignes kun med den præcist foregående kalendermåneds publicerede analyse. Ved en tidligere værdi på 0 vises den absolutte ændring, mens procenten ikke kan beregnes; 0 til 0 vises som 0 %. Ved rækkevidde 0 vises ingen engagement-rate. Graferne viser 12 kalendermåneder frem til den valgte måned med separate skalaer for følgere/rækkevidde og huller ved manglende analyser. Tabellen under graferne gør tallene tilgængelige uden at aflæse SVG.

## Test af fase 7

Brug en separat testkopi med fiktive data, egen config og en database med `test` i navnet. Importér migration 007, hvis testdatabasen allerede er oprettet. En frisk installation bruger schema og seed.

```sh
php kundeportal/tests/phase7.php
python3 kundeportal/tests/phase7_http_check.py --base-url http://localhost:18888 --mail-file /private/tmp/ma-portal-test-mail.eml --confirm-isolated-test
```

CLI-testen opretter en fiktiv virksomhed og rydder den op igen. HTTP-testen kræver en frisk seed-database og den lokale testserver med mailopsamling beskrevet ovenfor. Den ændrer testkontiers adgangskoder, moduler, brandindhold og mappedeling. Brug aldrig disse tests mod produktion eller rigtig mailafsendelse.

Manuel kontrol:

1. Log ind som admin, åbn Studio Glød → Brand, og redigér profil, personaer, pillars og hashtags. Kontrollér resultatet via “Se som kunde”.
2. Kontrollér, at kunden kun kan læse og hente materiale, og at den anden kunde ikke kan se det samme brand eller hente filerne.
3. Markér en fil som brandmateriale, og prøv hentning med kun Brand-modulet aktivt. Gør mappen privat: filnavn og download skal forsvinde hos kunden.
4. Prøv at slette en pillar med tilknyttede opslag. Fjern/flyt tilknytningerne før sletning. Kontrollér også, at redigering af navn og farve vises i contentplanen.
5. Åbn to redigeringsvinduer. Gem i det første og derefter det andet: den gamle version skal afvises med besked om at genindlæse.
6. Kontrollér mobil/desktop, tastaturnavigation, fokus, labels, lange tekster og tomme tilstande. Den fælles Chrome-kontrol er gennemført i fase 9; gentag også på dine egne enheder.

## Test af fase 8

Brug en separat testkopi med fiktive data, egen config, egen storage og en database med `test` i navnet. Importér migration 008 på en eksisterende fase 7-testdatabase. En frisk installation bruger schema og seed.

```sh
php kundeportal/tests/phase8.php
python3 kundeportal/tests/phase8_http_check.py --base-url http://localhost:18888 --mail-file /private/tmp/ma-portal-test-mail.eml --site-root /private/tmp/ma-portal-test/site --confirm-isolated-test
```

CLI-testen bruger en falsk mailafsender, opretter kun fiktive beskeder og rydder dem op igen. HTTP-testen kræver en frisk seed-database og den lokale testserver med mailopsamling beskrevet ovenfor, `max_upload_bytes=2048`, `upload_max_filesize=25M` og `post_max_size=64K` i testmiljøet. `--site-root` skal være den separate portal-kopi under en tempmappe. Testen skifter seed-kontiernes koder, sender fiktive beskeder, uploader testbilleder og ændrer moduler. Brug aldrig den almindelige database eller rigtig mailafsendelse. Tøm mail-capture-filen før testen.

Manuel kontrol:

1. Log ind som kunde og admin i hver sit browservindue. Send beskeder begge veje. Kontrollér kundens overblik, admin-indbakken, dashboardets ulæste tæller og læsestatus efter åbning af tråden.
2. Vedhæft en tilladt fil fra begge roller. Hent filen som den korrekte kunde. En anden kunde må ikke kunne hente den. Filen skal ikke optræde i brand- eller contentvælgeren.
3. Prøv forkert filtype, for stor fil og tom besked. Fejlen skal være dansk, teksten skal bevares, og filen skal vælges igen. Ingen delvis besked eller fil må blive gemt.
4. Åbn “Se som kunde”: læsning skal ikke fjerne kundens ulæste markering, og der må ikke være en sendefunktion.
5. Slå Kontakt mig fra hos kunden: kunden skal miste adgang til både tråd og beskedfiler. Admin bevarer historikken og får en forklaring om at aktivere modulet for at sende.
6. Test faktisk maillevering med kontrollerede adresser på testmiljøet. En accepteret PHP `mail()` garanterer ikke levering. Kontrollér afsender, dansk emne og korrekte rollebestemte links.
7. Gennemgå desktop/mobil, tastaturnavigation, filfelt, lange beskeder og ældre sider. Den fælles Chrome-kontrol er gennemført i fase 9; gentag også på dine egne enheder.

## Afsluttende test og ibrugtagning

Fase 9 ændrer kun kode, skabeloner, styles og dokumentation. Ved serverfejl vises en designet dansk fejlside med reference, også når databasen ikke kan kontaktes. Delvist renderet HTML fjernes, og tekniske detaljer vises kun med `debug=true`. Fejlsiden kræver ikke en databaseforbindelse. Loggen ligger stadig privat i `storage/logs/php.log`.

```sh
find kundeportal -type f -name '*.php' -exec php -l {} \;
php kundeportal/tests/security.php
php kundeportal/tests/phase9.php
node --check kundeportal/public/assets/js/app.js
node kundeportal/tests/phase5_upload_ui.js
```

Databasetests må kun køres mod en isoleret testdatabase. Til nye HTTP-fejltests startes den separate testkopis PHP-server med `tests/error_fixture_router.php` i stedet for `tests/server.php`. Den har kun kunstige fejlruter på PHPs lokale udviklingsserver og må aldrig bruges på produktion:

```sh
python3 kundeportal/tests/phase9_http_check.py --base-url http://localhost:18888 --confirm-isolated-test
```

Browserkontrollen bruger installeret Chrome og Node.js uden npm-afhængigheder. Opret en separat portal-kopi under `/private/tmp/ma-portal-phase9-check/site` med frisk seed-database, egen config, storage, sessioner og lokal mailopsamling som beskrevet ovenfor. PHP-serveren skal have `post_max_size=64K` til fejltesten og bruge `error_fixture_router.php`. Start Chrome med egen profil og lokal debug-port:

```sh
"/Applications/Google Chrome.app/Contents/MacOS/Google Chrome" --headless=new --no-first-run --no-default-browser-check --disable-background-networking --disable-sync --disable-extensions --remote-debugging-port=18892 --user-data-dir=/private/tmp/ma-portal-phase9-check/chrome about:blank
python3 kundeportal/tests/phase9_browser_setup.py --base-url http://localhost:18888 --mail-file /private/tmp/ma-portal-phase9-check/mail.eml --site-root /private/tmp/ma-portal-phase9-check/site --confirm-isolated-test
node kundeportal/tests/phase9_browser.mjs /private/tmp/ma-portal-phase9-check
```

Browseropsætningen opretter en fiktiv tom kunde, ændrer seed-koder og gemmer kun testcookies. Brug `--php` med MAMPs PHP-sti ved behov. Chrome og PHP-serveren skal køre i hver sit terminalvindue. Resultater og screenshots gemmes i testmappen. Hold debug-porten lokal, og luk testbrowser/server igen efter testen. Dette er kun et lokalt testværktøj, ikke et build-trin eller en hostingafhængighed.

Før du åbner portalen for kunder:

1. Upload hele den relevante portal-kode via SFTP efter database-/filbackup. Opret separate configs/databaser til test og produktion. Peg `kundeportal.ma-designmarketing.dk` på `public/`, aktivér HTTPS og viderestilling fra HTTP til HTTPS.
2. Kontrollér `base_url`, database, `session_secure=true`, entydigt `session_name`, `debug=false`, `mail_from` og `admin_email`. Bevar din rigtige config ved upload. Brug ikke test-seed, testfiler eller kendte testkoder i produktion.
3. Test login, kundeadskillelse, modulvalg, preview og direkte filadgang. Gentag beskyttelsestjek af config/storage/app/database/bin/docs/tests under både rigtig document root og eventuel fallback. Disse Apache-regler dækkes ikke af PHPs lokale server.
4. Kontrollér faktisk maillevering og afsender med kontrollerede adresser. Gennemfør godkendelse, forbrugsadvarsel, velkomst/nulstilling og en besked begge veje.
5. Prøv upload og download med webhotellets faktiske `upload_max_filesize`, `post_max_size` og config-grænse. Test en fil over grænsen og en privat fil hos en anden kunde.
6. Gennemgå portalen på dine egne telefoner og i Safari, og kontrollér gerne med VoiceOver. Chrome-kontrollen erstatter ikke disse miljøer.
7. Hent og gennemgå den private fejllog via SFTP. Arkivér logs efter behov, og tag regelmæssig backup af både database og private uploads. Opbevar backups uden for offentlig document root.


### Contentplanens redesign (12. november 2026)

Databasen ændres ikke, og der skal hverken migreres eller nulstilles. Den tidligere `posts.grid_position` beholdes som ubrugt historisk kolonne; hverken visning eller gemning bruger den. Upload de ændrede PHP-, CSS- og JavaScript-filer samlet. Genindlæs browseren uden cache efter opdateringen. Se [testresultater og kort testliste](docs/contentplan-redesign-test.md).

### Fælleskalender og kundefarver – migration 010

Admin-overblikkets fælleskalender har sticky one-click kundefilter, måned/uge, kompakte opslag og kundefarver. Kundernes contentplan er uændret. Der findes endnu ingen to-do-liste, så der er ingen højre kolonne.

**Eksisterende databaser skal migreres, ikke nulstilles:** importer `database/migrations/010_company_calendar_color.sql` én gang efter 009. Den lokale database er allerede opdateret med backup først. På one.com/test skal migrationen stadig køres før brug af den nye kode. Se [udrulning, testresultater og testliste](docs/faelleskalender-010-test.md).


### Fælleskalenderens filtre og overlay – opfølgende rettelser

Eksisterende opslag åbnes direkte i redigering med én overskrift og fast kundeidentitet. Nye opslag springer kundevalget over ved præcis én valgt kunde. Format- og statusfiltre kombineres med kundefiltret, har dynamiske antal, URL-værdier og sammenklappelige grupper. Godkendelseslisten følger fortsat kun kunder. Der er **ingen nye databaseændringer eller migrationer** i denne rettelse (migration 010 fra kundefarverne er fortsat forudsat). Se [testresultater og kort testliste](docs/faelleskalender-filtre-overlay-test.md).

### Forespørgsler fra prisberegneren – migration 011

`POST /api/forespoergsel` modtager hjemmesideforespørgsler med `X-Portal-Secret`, validerer, genberegner pris og gemmer før notifikationen sendes. Admin har menuen **Forespørgsler**, statushistorik, private notater, kundeoprettelse og sletning. Kunder og Se som kunde har ingen adgang. Priserne er efter afklaring **325 kr./opslag, 200 kr./story og 3.000 kr. for månedligt shoot**.

**Eksisterende databaser migreres, ikke nulstilles.** Kør fra hjemmesidens projektmappe én gang i et miljø, hvor 011 endnu ikke er kørt:

```sh
mariadb --host=127.0.0.1 --port=3306 --user=kundeportal --password kundeportal < kundeportal/database/migrations/011_leads.sql
```

Kommandoen viser den lokale databaseopsætning; brug værdierne fra det pågældende miljøs config ved andre databaser/MAMP-porte. På one.com importeres samme fil i den rigtige database via phpMyAdmin. Kør ikke schema.sql eller seed.sql i en eksisterende database.

**011 er allerede kørt lokalt**, efter backup til `storage/backups/before-011-20261112-210956.sql`. Kunder, brugere og opslag er bevaret. Kør ikke migrationen igen dér. Nye installationer bruger det opdaterede schema.sql og seed.sql, der også indeholder tre fiktive forespørgsler.

Config: `lead_api_secret` matcher hjemmesidens nøgle; `lead_pricing=['post'=>325,'story'=>200,'monthly_shoot'=>3000]`; `lead_retention_months=12`; `mail_transport=log` lokalt og `mail` på produktion. Gem aldrig nøgler i Git. `bin/cron.php` og almindelige adminvisninger rydder op. Tabt slettes ved næste oprydning, Ny/Kontaktet efter den konfigurerede periode uden ændringer; Tilbud sendt/Vundet bevares.

Start lokalt fra hjemmesidens projektmappe i to terminaler med `bash kundeportal/bin/start-local.sh` og `bash bin-start-website.sh`. Notifikationer logges i `storage/logs/local-mail.eml` i portalen. Se [samlet opsætning og test](docs/forespoergsler-011.md).

## Brandbog: redesign af Dit brand (migration 012)

Kundevisningen på `/brand` har fem sektioner: Visuel retning, Konkurrentanalyse, Målgruppe, Content Pillars og Hashtags samt Brandmaterialer. Tomme felter, kolonner og sektioner udelades. En helt tom brandbog viser beskeden om, at den er på vej. Kunden kan kun læse, kopiere HEX/hashtags, se billeder og downloade materialer.

Admin redigerer de samme fem sektioner under **Kunder → kunde → Brand**. Profiltekst gemmes pr. sektion, lister gemmes pr. række. Brug Rækkefølge til sortering (laveste tal først). Der er højst 6 farver, 4 skrifttyper, 5 moodboard-billeder, 2 fremhævede konkurrenter og 2 personas. Eksisterende ekstra personas slettes ikke ved migration; de kan fortsat administreres, mens kundevisningen bruger de første to. Knap **Se som kunde** åbner `/brand` i den eksisterende skrivebeskyttede kundevisning. Slå Brand-modulet til for kunden, når indholdet er klar.

Google Fonts-feltet er valgfrit: skriv familiens præcise navn, fx `Playfair Display`. Navnet vises med denne font, hvis Google Fonts kan levere den; ellers bruges standardskriften. Billeder skal være JPG, PNG eller WEBP, højst 5 MB. Moodboardets tre første billeder beskæres centralt i 3:4, de sidste to i 4:3; personas bruger 3:4. Forhåndsvisningen viser beskæringen. Brandmaterialer kan være et http/https-link eller en uploadet PDF, JPG, PNG, WEBP, SVG eller ZIP på højst 5 MB. Serverens PHP-uploadgrænser skal også tillade 5 MB (fx `upload_max_filesize=8M`, `post_max_size=12M`). Uploads gemmes uden for public og udleveres via `/brand/fil/{id}`. SVG og ZIP leveres altid som vedhæftede downloads, aldrig inline. Billederne kan kun læses af admin eller kunder med det rette company_id og et aktivt Brand-modul.

### Eksisterende database: migrér, nulstil ikke

Migrationen beholder eksisterende brandanalyse, konkurrentanalyse, målgruppetekst, tone of voice, gør/gør ikke, personas, pillars og hashtags. Eksisterende delte brandfiler bliver poster i Brandmaterialer med samme fysiske fil; de oprindelige filer og relationer bevares. Private filer bliver ikke gjort offentlige. Nye målgruppe- og personadetaljer gemmes struktureret i deres nye detaljefelter. Ingen af disse felter gætter på indhold fra den gamle fritekst.

Kør fra hjemmesidens rodmappe med den lokale opsætning (`127.0.0.1:3306`, database/bruger `kundeportal`). `-p` spørger efter databaseadgangskoden. Tilpas forbindelsesværdierne, hvis din config bruger andre:

```sh
mkdir -p kundeportal/storage/backups
mariadb-dump -h 127.0.0.1 -P 3306 -u kundeportal -p kundeportal > kundeportal/storage/backups/before-012.sql
mariadb -h 127.0.0.1 -P 3306 -u kundeportal -p kundeportal < kundeportal/database/migrations/012_brand_book.sql
```

Kør migration 012 **én gang**, efter de tidligere migrationer til og med 011. Importér ikke schema eller seed oven i en eksisterende database. På one.com uden terminal: eksportér først databasen i phpMyAdmin, og importér derefter kun `database/migrations/012_brand_book.sql` i den rigtige database. Upload samtidig de ændrede PHP-, CSS- og JavaScript-filer. Bevar din egen `config/config.php` og hele storage.

### Ny, separat testinstallation

Importér `database/schema.sql` og derefter `database/seed.sql` i en **tom testdatabase**; kør ikke migrationerne bagefter. Kopiér også de nye neutrale demoillustrationer (lokalt genererede PNG-billeder uden personer):

```sh
cp -R kundeportal/database/brand-fixtures/. kundeportal/storage/uploads/
```

Gør dette ud over de eksisterende fixture-kopier ovenfor. Studio Glød har 5 farver, 3 skrifttyper, 5 moodboard-billeder, 4 konkurrenter (2 fremhævede), en fuld målgruppe, 2 fulde personas med billeder, 3 pillars, 3 hashtag-samlinger og 2 materialer. Drive-linket er et tydeligt demo-link. Form & Farve har kun visuel intro og en kort målgruppetekst; Brand-modulet er fortsat slået fra som i den oprindelige seed. Slå det til under moduler for at teste den delvise visning. Opret en ny testkunde og slå Brand til for at teste den helt tomme side. Seed og demo-filer må ikke importeres i produktion.

### Kontrol

```sh
php kundeportal/tests/brand_book.php
```

Test desuden i browseren med separate admin- og kundesessioner:

- Studio Glød: alle fem sektioner, fem moodboard-billeder, sammenlignelige målgruppefelter og to materialer.
- Form & Farve med Brand slået til: kun de udfyldte sektioner. En helt ny kunde med Brand: “Din brandbog er på vej …”.
- Kopiér HEX og en hashtag-samling; indsæt i et tekstfelt og kontrollér “Kopieret”. Test `#abc`, en ugyldig farve og koblingen mellem farvevælger/HEX i admin.
- Åbn et moodboard- og personabillede; luk med kryds og Esc, og kontrollér fokus. Test ved ca. 390 px og 1680 px.
- Admin: tilføj, redigér, sortér og slet listeposter. Gem én sektion og kontrollér “Gemt”; redigér uden at gemme og forsøg at forlade siden. Kontroller beskæringspreview ved billedvalg.
- Upload gyldige billeder og materialer; afvis en falsk JPG og en fil over 5 MB. SVG skal downloades uden at køre i browseren.
- Log ind som kunde: forsøg GET/POST på `/admin/kunder/1/brand/visual` med gyldigt kunde-CSRF-token; serveren skal afvise. Admin-POST uden CSRF skal afvises. En brandfil tilhørende en anden kunde skal give 404. Gentag redigeringsforsøget i “Se som kunde”.

**Andre kundesiders bredde (ikke ændret):** Alle bruger den fælles `.portal-main` i `app.css` med max-width 1360 px og op til 80 px indvendig luft. `.card` har max-width 800 px; det bruges på Overblik, Din aftale og Analyse (kort i grids bliver smallere). Content bruger også fællescontaineren med sine egne mappe-/shootgrids. Contentplanen har allerede sin egen `.portal-main:has(.contentplan-split)`-regel med ubegrænset max-width og 24 px sideluft. Der blev ikke fundet en fælles 620 px-regel for disse kundesider. Kun Brand-siden får nu `.brand-main`: op til 1440 px indhold plus 48 px sideluft og fuldbredde sektionskort.


## Tre services i Forespørgsler · migration 013

Endpointet accepterer nu `service` (`social-media`, `content-creation`, `grafisk-design`) og et objekt `details`. Social Media bruger `posts_per_month`, `stories_per_month`, `content_option`; Content Creation bruger `hours` og `postal_code`; Grafisk design bruger `hours`. Det tidligere Social Media-payload accepteres fortsat som overgang. Samme shared secret, validering, idempotens og rate limiting gælder. Indsendte prisfelter ignoreres; portalen beregner ud fra `config/priser.php` (evt. `calculator_pricing` i config) og sin lokale `database/data/postnumre.json`.

Migration `database/migrations/013_multi_service_inquiries.sql` køres én gang efter 012, efter backup. Den flytter gamle servicevalg til JSON uden at ændre totaler eller ændringstidspunkter. Den lokale database er allerede migreret. På nye testinstallationer bruges opdateret schema og seed i en tom database. Seed har nu én forespørgsel af hver type. Importér ikke seed oven i eksisterende data.

Admin har servicekolonne/filter og detaljer for den valgte service. Content Creation viser transport og påmindelse om bro-/færgeafgift. Opret som kunde fra klippekort viser en valgfri måler med navn Timer, perioden indtil opbrugt og antal/timepris fra den gemte forespørgsel. Kundeadgang, CSRF og læsevisning er fortsat uændret.

Se [hjemmesidens README](../README.md#tre-beregnere--migration-013) for migrationskommandoer, upload, postnummerkilde, prisopsætning, lokal test og testliste. Priser og postnummerfil findes i begge projekter, så hver installation virker selvstændigt; hold spejlene ens.
