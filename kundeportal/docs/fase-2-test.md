# Fase 2 · kundestyring og kundevisning

Dato: 11. november 2026. Fase 1 blev godkendt af Emma før dette arbejde. Kun fase 2 er tilføjet; fase 3 er ikke startet.

## Leveret

- `/admin/kunder`: kundeliste med kontakt, status, antal brugere og adgang til oprettelse/redigering.
- Oprettelse/redigering af virksomhed: navn, valgfrit 8-cifret CVR, kontakt-e-mail, aktiv-status, godkendelse og auto-godkendelsestid. Tomt timefelt gemmes som NULL.
- Faner for oplysninger, brugere og moduler. Danske valideringsbeskeder og bevarede formularværdier efter 303-redirect.
- Kundebrugere: oprettelse, redigering og deaktivering. Rollen fastsættes til client på serveren, og company_id kommer fra den autoriserede kundekontekst i adminruten. En URL med en anden kundes bruger-id afvises med 404. Adminbrugere kan ikke redigeres som kundebrugere.
- Velkomstmail med engangslink til valg af kode; kunden får aldrig en delt eller admin-valgt adgangskode. Kun SHA-256-tokenhash lagres, gyldigt i én time. Bruger/token oprettes atomisk; mail sendes efter commit. Samme Mailer som fase 1.
- Genudsendelse af velkomst-/adgangskodelink med 15 minutters begrænsning. Inaktive kunder/brugere får ingen mails. Ved afsendelsesfejl bevares brugeren, og admin ser en fejlbesked.
- Brugerændringer ugyldiggør tidligere sessioner og resetlinks. Kontakt-e-mail og brugerens login-e-mail håndteres separat.
- Modulvalg gemmes for alle seks valgfrie moduler. Menu og direkte adgang følger ændringen på kundens næste request uden nyt login. Overblik består altid, og eksisterende data slettes ikke.
- Se som kunde via CSRF-beskyttet POST `/admin/se-som/{id}`. Admin-identiteten bevares; en separat sessionsværdi vælger virksomheden. De centrale ejerskabstjek bruger denne virksomhed. Første aktive kundebruger bruges til hilsen/kontooplysninger; uden aktive brugere vises virksomheden.
- Tydelig læsebjælke på alle visninger, også fejlsider, og POST `/admin/stop-visning` tilbage til samme kunde. Sessions-id skiftes ved start/stop.
- Global middleware afviser alle ikke-læsende requests i preview, også auth og ukendte/fremtidige ruter. Kun stop af preview og logout er tilladt som sessionshandlinger. Adminruter afvises imens, og kundens kontoside har ingen adgangskodeformular. Kundevisningen deles af fanerne i samme browser-session.
- Ingen ændring af schema.sql, seed.sql, den almindelige hjemmeside eller den eksisterende config.php. Ingen databaseimport/migration er nødvendig.

## Udførte tests

Der blev brugt en separat portal-kopi i `/private/tmp/ma-portal-phase2-check` og nye databaser med fiktive seed-data på en isoleret MariaDB 13.0.2-server. Projektets eksisterende config/database blev ikke brugt i integrationstestene. Hashkontrol bekræftede, at den originale config.php var uændret efter testen.

| Kontrol | Resultat |
| --- | --- |
| `php -l` | Alle 77 PHP-filer i projektet bestod både PHP 8.5.12 og PHP 8.3.28 |
| `tests/security.php` | 18 tidligere sikkerheds-/layoutchecks bestået |
| `tests/database.php` | 17 tidligere databasetjek bestået; transaktionen rullet tilbage |
| `tests/phase2.php` | 31 bestået: validering, rolle/ejer, modulvalg, tokenhash/udløb, nested transaktion, genudsendelse, sessionsinvalidering og preview-kontekst; transaktionen rullet tilbage |
| `tests/ownership.php` | Kundens egen fil tilladt, fremmed fil afvist med 404 |
| `tests/phase2_preview_ownership.php` | Admin i preview fik kun den valgte kundes fil; anden kundes fil afvist med 404 |
| `tests/phase2_http_check.py` | 153 bestået: oprettelse/redigering, dublet-e-mail, velkomst og valg af kode, moduleditering uden nyt login, dataisolation, inaktive kunder/brugere, preview og direkte omgåelsesforsøg |
| `tests/http_check.py` | 75 tidligere fase 1-HTTP-tjek bestået på en separat frisk testdatabase |
| `tests/phase2_mail_failure.php` | Simuleret mailfejl: brugeren og token blev gemt, mens afsendelsen blev meldt fejlet |

Preview-testen prøvede bl.a. direkte POST til konto, login, glemt adgangskode, nulstilling, kundeoprettelse/redigering, moduler, brugere, velkomstmail og en fremtidig contentrute. Alle blev afvist med 403. PUT/DELETE blev også afvist. Et forkert CSRF-token kunne ikke afslutte preview. Efter korrekt stop havde samme admin igen adgang, og blokerede ændringer var ikke gemt. Testen kontrollerede også, at preview ikke afsendte mails.

Mailfejlstesten brugte `sendmail_path=/usr/bin/false`. Alle andre testmails blev fanget i en lokal fil med et capture-script. Ingen mails blev sendt til Emma, kunder eller andre. Testserverne stoppes efter afsluttet arbejde.

## Gentagelse og manuel accept

README indeholder opsætning og testkommandoer. Fase 2-HTTP-testen kræver en ny seed-database og ændrer fiktive konti/opretter testkunder. Den må ikke køres mod en normal database. Fase 1- og fase 2-HTTP-test skal bruge hver sin friske database.

Manuel test i din portal:

1. Log ind som admin → Kunder → Opret kunde. Vælg moduler og gem. Opret derefter en bruger på fanen Brugere.
2. Brug en e-mailadresse, du selv kontrollerer, til at teste faktisk maillevering og valg af kode. Linket skal kun kunne bruges én gang.
3. Log ind som kunden i en separat browser/session. Kontrollér navnet og de valgte moduler. Slå et modul fra som admin, og genindlæs kunden; menu og direkte link skal følge ændringen.
4. Se som kunde: kontrollér virksomhed, hilsen, moduler, læsebjælke og kontoside uden kodeformular. Gå tilbage med knappen i bjælken.
5. Deaktivér brugeren/virksomheden, og kontrollér, at kundeadgang ophører. Prøv dublet-e-mail, forkert CVR og tomt timefelt.
6. Kontrollér mobilvisning, tastatur, labels og fokus. Kontrollér mail på one.com og de faktiske hostingversioner ved upload.

## Begrænsninger

Den automatiske browserforbindelse var ikke tilgængelig. Et forsøg på at åbne den lokale portal via den native browserkontrol endte med timeout. Der er derfor ikke udført visuel skærmbilledkontrol eller manuel mobil-/tastaturgennemgang. HTML/layouts er renderet og kontrolleret via HTTP-tests. Faktisk maillevering og one.com-deployment er ikke udført.

Fagmoduler, timeregistrering, målere og resten af dashboardet kommer i efterfølgende faser. Fremtidige services, der skriver ved sidevisning (fx læsekvitteringer og automatisk godkendelse), skal også respektere preview og undlade skrivning der.

**Stop:** Afvent Emmas godkendelse af fase 2 før fase 3.
