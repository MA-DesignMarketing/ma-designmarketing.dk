# Fase 4 · contentplan og godkendelse

Dato: 11. november 2026. Fase 4 er implementeret. Fase 5 er ikke startet.

## Leveret

- Kundegrid med 3 kolonner, datobaseret standardrækkefølge, statusmærker og nedtoning af ikke-udgivne billeder. Stories er ikke i griddet. Månedsskift og månedsfelt.
- Kalender mandag først med alle typer, titel, tidspunkt, status og pillar-prik. Separate lister for ventende godkendelser på tværs af måneder og udaterede idéer. Pillar-fordeling viser daterede opslag og stories separat.
- Opslagsdetaljer med grid-billede, ordnede filer, billeder/video/download, metadata, caption, hashtags, godkendelsesoplysninger og kommentartråd. Kommentarer fra kunde og admin, på alle statusser. Output escapes.
- Kundegodkendelse/ændringsønske med versionskontrol og transaktion. Ændring kræver kommentar. Godkendelse gemmer korrekt bruger/tid. En gammel formular kan ikke godkende ændret indhold eller overskrive en tidligere beslutning.
- Automatisk godkendelse via ApprovalService på autentificerede HTML-sidevisninger og valgfri cron. Strengt mindre end auto_approve_hours; også overdue. NULL, inaktiv virksomhed, slået-fra godkendelse eller deaktiveret contentplan forhindrer automatik. Preview foretager ingen automatik, mails eller andre skrivninger. Filrequests/HEAD starter ikke automatik.
- Admin opretter/redigerer opslag med fil-/pillarvalg og rækkefølge, grid-billede, status og dansk udgivelsestid. Materiale fra andre kunder afvises. Ændret godkendt/planlagt indhold kræver fornyet godkendelse, når godkendelse er aktiveret; gamle stempler fjernes. Publiceret indhold behandles som historik. Ingen integration udgiver på sociale medier.
- Admin-grid med drag/drop, pileknapper og nummereret fallback uden JavaScript. Gemning ændrer ikke datoer. Fremmede/ufuldstændige/stale id-lister afvises. Dashboard viser ventende godkendelser og ønskede ændringer på tværs af aktive kunder.
- Transaktionel mailkø til godkendelsesinvitation, kundegodkendelse, ændring og automatisk godkendelse. Låsning og sent_at beskytter almindelige retry/dubletter. Fejl forsøges igen efter 15 minutter; forældede invitationer springes over. Retry bruger den aktuelle kontakt-/adminadresse. Al afsendelse sker via den eksisterende Mailer.
- Privat `/fil/{id}` blev nødvendig for medievisningen og er derfor implementeret nu. Ejer-/modulkontrol, MIME og faktisk storage-sti valideres. Admin har samlet adgang; preview kun valgt kunde. Ingen upload i denne fase. Range/HEAD understøttes til video; PDF downloades.

## Opgradering

Tag backup og importér kun **database/migrations/004_content_plan.sql** i en eksisterende fase 3-database. Den tilføjer posts.version og post_notifications uden at slette tidligere indhold. Import fra tidligere skema og gentaget import er testet. Fra fase 1/2 skal migration 003 også anvendes først.

Helt nye installationer bruger schema.sql, som allerede indeholder alle ændringer. Importér ikke schema/seed over en eksisterende database. Brugerens oprindelige database og config.php er ikke anvendt/ændret i testene; config er hashkontrolleret uændret.

## Udførte tests

En separat portal-kopi i `/private/tmp/ma-portal-phase4-check` og nye MariaDB 13.0.2-databaser med fiktive seed-data. Integration kørte med PHP 8.5.12, lokal mail-capture og ingen rigtige mailmodtagere. Domænetesten bruger mailmock og egne fixtures, der deaktiveres efter testen.

| Kontrol | Resultat |
| --- | --- |
| Migration fra fase 3 | Import af tidligere skema + seed + migration 004 lykkedes |
| Gentaget migration | Lykkedes uden sletning af tidligere data |
| Nyt schema + seed | Importeret uden fejl i separate regressionsdatabaser |
| PHP-syntaks | Alle 120 PHP-filer i projektet bestod PHP 8.5.12 og PHP 8.3.28 |
| JavaScript-syntaks | app.js bestod `node --check` |
| `tests/phase4.php` | 38 domænetjek bestået: versionskontrol, godkendelse/ændring, kommentarer, auto-frister, ejerskab, sortering, mailfejl/retry, aktuelle modtageradresser og forældede invitationer |
| `tests/phase4_http_check.py` | 119 tjek bestået: grid/kalender, private medier/range/HEAD, indholdsorden, fuldt godkendelsesflow med mails, XSS-escaping, gamle formularer, admin-sortering, preview og automatisk godkendelse |
| `tests/phase4_grid.js` | 12 tjek bestået for drag/drop-/pilehændelser, placeringstal og fokus. DOM-testmodel, ikke rigtig browser |
| Fil/HTML-kontrol | Direkte filrequest udløste ingen automatisk godkendelse; efterfølgende HTML-sidevisning gjorde |
| Fase 1-regression | 18 sikkerhedstjek, 17 databasetjek, ejerskabstest og 75 HTTP-tjek bestået |
| Fase 2-regression | 31 domænetjek, preview-ejerskabstest og 153 HTTP-tjek bestået |
| Fase 3-regression | 38 beregningstjek og 125 HTTP-tjek bestået |
| Cron | Kørte uden nye godkendelser/advarsler efter allerede håndterede hændelser; ingen almindelige dubletter |

HTTP-regressioner blev kørt på hver sin friske seed-database. Testenes sikkerhedskrav om fiktive data/test-databaser blev bevaret. Testserverne stoppes efter afsluttet arbejde.

### Særligt kontrolleret

- Ønsket ændring uden kommentar blev afvist uden statusskift. Kommentar/status blev gemt sammen ved korrekt handling.
- Kunden kunne ikke godkende en gammel version efter adminrettelse, gentage en godkendelse eller skrive under en anden kundes virksomhed.
- Ændret godkendt indhold blev sendt til godkendelse igen uden tidligere kundestempel.
- Præcis 48 timer blev ikke auto-godkendt; ét sekund under blev. NULL slog fra; overdue blev behandlet ved næste tjek. Preview og deaktiveret modul gav ingen automatik.
- Kundens førstegangs- og genfremsendelsesmail, adminens ændrings-/godkendelsesmail og auto-mail blev observeret i den lokale capture. Gentagne sidevisninger sendte ikke igen.
- Simuleret mailfejl bevarede opslag og kø. Cooldown blev overholdt; retry brugte den rettede kontaktadresse. En forældet invitation blev ikke sendt efter status-/versionsskift.
- Filadgang afviste forkert kunde og utilstrækkeligt modul. Ægte admin kunne læse på tværs; preview kunne ikke. PNG, delvist svar (206), ugyldigt range (416), HEAD og download-header blev kontrolleret.
- Sortering bevarede datoer og blev synlig hos kunden; ufuldstændige/fremmede lister blev afvist. JavaScript-testen kontrollerede eventrækkefølge, men ikke native browserdrag eller layout.

## Manuel accept og begrænsninger

README indeholder den konkrete opsætning og accepttjekliste. Kontrollér især grid, kalender, mobil, tastatur, faktisk drag/drop og videoafspilning/seek i din browser. Der er ikke udført visuel skærmbilled-/mobilkontrol i denne fase. Den tidligere browserkontrol endte med timeout; denne fase er verificeret via PHP-rendering, HTTP og isoleret JavaScript-hændelseslogik.

Faktisk maillevering og one.coms konkrete PHP/MariaDB-versioner er ikke verificeret. mail() bekræfter serveraccept. Som ved de tidligere mails kan et proces-/databaseudfald lige efter afsendelse og før sent_at-lagring ikke give en absolut exactly-once-garanti uden en ekstern mailtjeneste.

Upload, mapper, brugt/ubrugt og shootplaner forbliver fase 5. Andre fagmoduler færdiggøres senere. Private filers læsefunktion er allerede klar til genbrug.

**Stop:** Afvent Emmas godkendelse før fase 5.
