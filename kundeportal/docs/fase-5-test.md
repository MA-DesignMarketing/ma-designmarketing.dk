# Fase 5 · adminstyret contentbank og shootplaner

Dato: 11. november 2026. Fase 5 er implementeret. Fase 6 er ikke startet.

## Emmas afklaring og leverancen

Materialet oprettes og administreres i admin og deles med den relevante virksomhed. Kunden ser/downloader delt indhold og kommenterer delte shootplaner. Det oprindelige krav om kundeupload er erstattet; der findes ingen kundeuploadrute eller kundevendt uploadformular.

- Adminfanen Content: mapper, multi-upload, shootplaner, redigering og deling.
- Nye mapper og planer er kladder. Mappen har egen deling; hvis den tilhørende shootplan er kladde, forbliver mappen og filerne private. Delte/afsluttede planer ses hos kunden; nye kundekommentarer er kun tilladt på delte planer.
- Contentbank med billed-/videopreviews, PDF-download, navn, størrelse, dato og brugt/ubrugt. Brug i post_files tæller som Brugt. Ren brug som grid-billede forklares særskilt.
- Admin opretter dato/tid, sted, beskrivelse, tjekliste og status. Mapper kan knyttes til samme kundes shootplaner. Admin og kunde deler kommentartråd; adminens kladdekommentarer bliver synlige ved deling. Kommende shoots vises på dashboardet.
- Mapper og planer har versionskontrol, som afviser gamle formularer.
- Kundeadgang kræver content-modul og korrekt virksomhed. Delingskontrollen gælder også direkte fil-links, brandadgang, medier i contentplanen og preview. Privat materiale skjules i opslagsmedier og kan ikke kunde-/auto-godkendes før deling. “Se som kunde” er fortsat rent læsende.
- UploadService er admin-only og kontrollerer faktisk HTTP-upload, størrelse, filendelse, server-MIME og billedmetadata. Tilladte formater: JPG/JPEG, PNG, WEBP, GIF, MP4, MOV og PDF. Der gemmes tilfældige navne privat pr. virksomhed med 0750/0640 og kontrol mod symlinkmapper.
- Hele modtagne batches valideres før lagring. Metadata er transaktionelle; almindelige fejl rydder nye diskfiler op. Overstor POST får en dansk 413-side før CSRF-kontrollen, når PHP allerede har fjernet felterne.
- Den eksisterende config-grænse på 26.214.400 bytes = 25 MB er bevaret. UI tager også PHP-grænser i betragtning. JavaScript hjælper med antal/per-fil/samlet størrelse; sikkerhedstjek ligger på serveren.

## Migration og originaldata

Importér **kun database/migrations/005_content.sql** efter backup ved opgradering fra fase 4. Eksisterende mapper bevarer synligheden; nye mapper starter som kladde. Shootplaner i kladde holder tilknyttede mapper private. Migrationen tilføjer deling/versionskolonner og sletter/flytter/omdøber ingen eksisterende filer eller mapper. Nye installationer bruger schema.sql og de fiktive seed-data.

Brugerens oprindelige config.php og database/storage blev ikke anvendt til integrationstests. Config er verificeret uændret med hash. Testkopien indeholdt kun fiktive filer fra database/fixtures og nye testuploads. Seed-mappens tidligere navn “Fra kunden” er ændret til “Ekstra materiale” kun i nye seed-data; eksisterende mapper omdøbes ikke.

## Faktisk udførte tests

Isoleret portal-kopi: `/private/tmp/ma-portal-phase5-check`. Nye MariaDB 13.0.2-testdatabaser. PHP 8.5.12-server med lokal mail-capture. Til grænsetest blev max_upload_bytes sat til 2048 i testkopien og PHP post_max_size til 64K; normal config blev ikke ændret. OPcache blev slået fra i testserveren, så hurtige skift af testconfig ikke kunne genbruge den foregående database.

| Kontrol | Resultat |
| --- | --- |
| Opgradering fra tidligere schema/seed | Migration 005 lykkedes og bevarede adgang til eksisterende eksempelmateriale |
| Gentaget migration | Lykkedes uden at ændre tidligere delingsvalg |
| Nyt schema/seed | Importeret uden fejl i separate regressionstestdatabaser |
| PHP-syntaks | Alle 140 PHP-filer i kundeportal bestod PHP 8.5.12 og PHP 8.3.28 |
| `tests/phase5.php` | 33 domænetjek bestået med egne deaktiverede fixtures og uden rigtige mails |
| `tests/phase5_http_check.py` | 147 HTTP-/multipart-uploadtjek bestået på en frisk testdatabase og ren fiktiv storage-kopi |
| DB-fejl midt i upload | Simuleret INSERT-fejl ved anden fil: begge flyttede diskfiler blev fjernet, begge metadataindsættelser rullet tilbage; svaret var dansk 500 uden SQL-detaljer |
| Upload-UI | 8 JavaScript-hændelsestjek bestået: antal, per-filgrænse, samlet grænse og nulstilling af validering |
| Tidligere grid-JS | 12 hændelsestjek bestået |
| JavaScript-syntaks | app.js bestod node --check |
| Tidligere domæne/sikkerhed | 18 sikkerhedstjek, 17 databasetjek, 31 fase 2-, 38 fase 3-, 38 fase 4-tjek og begge ejerskabstests bestået |
| Tidligere HTTP-flow | Fase 1: 75, fase 2: 153, fase 3: 125 og fase 4: 119 tjek bestået, hver på friske seed-data |

### Upload og deling

Ægte multipart-uploads af PNG, JPEG, WEBP, GIF og PDF blev gemt og kontrolleret. Browser-MIME-forfalskning, PHP-endelse, for stor/tom fil, én forkert fil i en batch, forkert filantal og native PHP-afkortning ved for mange filer blev afvist uden nye metadata/diskfiler. Overstor samlet POST gav en venlig 413. Kunder, forkert kunde/mappekontekst og preview kunne ikke uploade.

Den særskilte rollback-test brugte en midlertidig trigger **kun i testdatabasen**, som fejlede på anden fil. Den blev fjernet efter testen. Disk- og metadata-snapshots bekræftede, at en tidligere gyldig fil i samme batch ikke blev efterladt. Triggeren indgår ikke i leveringen eller migrationen.

Kladdemappe, kladdeplan og tilknyttede filer kunne ikke åbnes direkte. Deling af mappen alene omgåede ikke en privat shootplan. Efter deling af planen kunne kunden læse/downloade og kommentere; ingen uploadfunktion blev vist. Tilbagetrækning af deling lukkede også gamle fil-links og opslagsmedier. Kundegodkendelse af privat materiale blev afvist og kunne gennemføres efter deling. Afslutning bevarede kommentarhistorikken, men afviste nye kundekommentarer.

Stale adminformularer, fremmede relationer, XSS-tekst, moduladgang, private filnavne, tilfældige storage-navne og korrekt kommentarforfatter blev kontrolleret. Contentbankens Brugt/Ubrugt fulgte opslagskoblingerne.

## Manuel accept og begrænsninger

README har opsætning og konkret accepttjekliste. Importér migrationen i din testdatabase først. Kontrollér mobil, tastatur/fokus, rigtige fotos/videoer, MP4/MOV-afspilning/seek og den faktiske hostinggrænse i din browser. Der er ikke udført visuel skærmbilled-/mobilkontrol eller rigtig MP4/MOV-codec-afspilning i denne fase. Videoformater er understøttet i MIME-regler og den eksisterende filroute; byte-range/HEAD blev testet i fase 4. JavaScript-tjek anvender en testmodel, ikke en rigtig browser.

Portalen kræver hverken GD, ffmpeg, Composer eller build-trin. Små fiktive JPEG/WEBP-filer blev genereret lokalt til de første tests og derefter indlejret i HTTP-testen, så gentagelse ikke kræver billedbibliotek. Ingen virkelige kundeuploads blev brugt, og ingen rigtige mails blev sendt.

Faktisk one.com-deployment og serverens PHP/MariaDB-/uploadgrænser er ikke verificeret. Fil-/DB-transaktioner er kompenseret ved almindelige fejl, men et proces-/netværksudfald med ukendt commit-resultat kan kræve manuel kontrol af privat log/storage. Testserverne stoppes efter arbejdet.

**Stop:** Afvent Emmas godkendelse før fase 6.
