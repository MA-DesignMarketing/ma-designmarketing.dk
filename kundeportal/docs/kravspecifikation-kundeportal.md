# Kravspecifikation · MA Design & Marketing

Dette er arbejdsgrundlaget for portalopgaven, modtaget 10. november 2026. Arbejdet udføres fasevis. Stop efter hver fase, opsummér hvad der er lavet og testet, og afvent Emmas godkendelse.

## Formål og roller

Kundeportalen samler aftale/forbrug, brand, contentplan/godkendelse, contentbank, shootplaner, analyser og kontakt. Emma er admin og styrer alt. Kundebrugere ser kun deres egen virksomheds data. Admin kan senere se som kunde, kun læsning og med tydelig bjælke.

## Rammer og sikkerhed

PHP 8.1+ med strict_types, namespace App og egen autoloader; intet framework, Composer eller build-trin. MariaDB/PDO/mysql, utf8mb4 og InnoDB/fremmednøgler. Apache/one.com/SFTP, MAMP/PhpStorm lokalt. Server-renderede skabeloner, vanilla JS og Google Fonts som eneste eksterne frontendressource. Kode på engelsk, brugerflade og vejledning på dansk i du-form.

`public/` er document root. Beskyt app/config/database/storage/bin med `Require all denied`, også ved fallback document root. Logs og uploads private. Config med DB, base-URL, mails, uploadgrænse, Europe/Copenhagen og debug; rigtige værdier git-ignoreres. Test og produktion skal have separate databaser og storage på henholdsvis test.ma-designmarketing.dk og kundeportal.ma-designmarketing.dk.

Alle SQL-kald prepared statements. Password hash/verify, min. 10 tegn. HttpOnly/Secure/SameSite=Lax, session-id fornyes ved login, 8 timers inaktivitet. Alle POST-formularer har CSRF. Dynamisk output escapes. Central ressourcehentning med company_id-ejerskab. Maks. 5 forkerte login pr. email/IP pr. 15 minutter. Reset: tilfældig token, kun hash gemmes, én time, engangsbrug. Venlige fejlsider og private logs; ingen tekniske fejl i produktion. Alle mails samles i Mailer, PHP mail(), info@ma-designmarketing.dk, UTF-8/base64-emne.

Uploads: storage/uploads/{company_id}/, tilfældige filnavne, server-side MIME, kun jpg/jpeg/png/webp/gif/mp4/mov/pdf, configgrænse. Kun udlevering via /fil/{id} med adgangskontrol. Upload og filrute tilføjes i fase 5.

## Datamodel

Schema indeholder companies, users, login_attempts, password_resets, company_modules, agreements, meters, time_entries, brand_profiles, personas, pillars, hashtag_sets, posts, post_files, folders, files, shoot_plans, comments, messages, monthly_reports og report_top_posts. Se schema.sql for samtlige felter, indeks og fremmednøgler. Overblik er altid aktiveret. Moduler: agreement/contact/brand/content_plan/content/analytics.

Opslagsstatus: idea, in_progress, awaiting_approval, approved, changes_requested, scheduled, published. Typer: post/carousel/reel/long_reel/story. Målere: monthly/until_used, manual/posts/stories, warn_percent=80. Auto-godkendelse: 48 timer som standard, NULL slår fra.

Seed: Emma og to fiktive kunder. Social media-kunde har alle moduler, godkendelse, 10 opslag og 16 stories pr. måned. Designkunde har aftale/kontakt, 20 timers klippekort med timesats. Eksempeldata i alle moduler. Midlertidige adgangskoder skal skiftes.

## Moduler og senere acceptkriterier

### Overblik og aftale

Kun kort for aktive moduler: ventende godkendelser, målere, næste udgivelse, ulæste beskeder og seneste publicerede analyse. Aftale med pakke/opgaver/vilkår/fakturalink. Manual-sum fra time_entries, posts tæller publicerede ikke-stories, stories tæller publicerede stories. Monthly beregnes i indeværende kalendermåned og viser tre foregående måneder; until_used samlet. Kunden ser timelog. Én advarselsmail pr. periode til kunde og admin, når grænsen nås; alt samlet i MeterService.

### Contentplan og godkendelse

Månedsskift, 3-kolonnegrid nyeste øverst til venstre uden stories, planlagte/ikke-udgivne nedtonede, udgivne i farve. Kalender mandag først med titel/type/pillarprik. Detalje med gridbillede, alle filer i orden, metadata, caption, hashtags, status og kommentarer. Pillarfordeling pr. måned. Kunden kan kommentere alle opslag. Godkend/ønsker ændring kun når approval_enabled og status awaiting_approval; ændring kræver kommentar. Mails til modpart ved send til godkendelse, godkendelse og ændring. ApprovalService auto-godkender inden for auto_approve_hours før publish_at (auto_approved=1), både ved sidevisning og cron. Reglen vises tydeligt. Admin CRUD og grid-træk-og-slip.

### Content og brand

Contentbank pr. shoot/måned med thumbnails og brugt/ubrugt via post_files. Admin opretter og uploader alt materiale og deler det med kunden. Kunden læser/downloader og kommenterer delte shootplaner; der er ingen kundeupload (Emmas afklaring i fase 5). Shootplaner med dato/sted/beskrivelse/tjekliste og kommentarer ved shared; mappe kan kobles til plan. Admin styrer mapper, multi-upload og planer.

Brand er læsning/download for kunden: brand-/konkurrentanalyse, målgruppe, personaer, tone of voice, gør/gør ikke, farvede pillars, hashtags og brandfiler. Admin redigerer alle felter og markerer brandfiler.

### Analyse

Publicerede måneder nyeste først. Tal og ændring i antal/% mod forrige måned, grøn/rød pil. Engagement = (likes+kommentarer+gemte+delinger)/rækkevidde ×100, én decimal; håndtér nul rækkevidde. Top 3 med billeder. Tekster: Det gik godt / Det lærte vi / Det gør vi næste måned. Inline SVG-graf med følgere og rækkevidde, seneste 12 måneder. Adminformular, kladde/publicér.

### Kontakt

Én kronologisk tråd pr. virksomhed, vedhæftning og mailnotifikationer. Admin har samlet indbakke. Fast tekst: "Jeg svarer på hverdage inden for én arbejdsdag. Skriver du i weekenden, vender jeg tilbage mandag." Fast note om aldrig at dele adgangskoder og at bruge Metas partneradgang.

### Admin

Dashboard med ventende godkendelser, ændringer, ulæste beskeder, måleradvarsler og kommende shoots. Kunder, brugere/velkomstlink, moduler, godkendelsesindstillinger, aftaler/målere/timer, contentplan, content/shootplaner, brand, analyse og beskeder. Se som kunde er read-only og må ikke tillade nogen kundehandlinger.

## Design og ruter

Farver: fersken #FEA77A, brun #332620, creme #FFF8F3, hvid og tydelig fejl-rød. Playfair Display 400 og Montserrat 400/700. CSS-variabler. HTML/CSS-logo med MA i ferskencirkel, brandnavn med bogstavafstand. Cirkler, luft og 12–24 px radius. Desktop-venstremenu med aktive moduler; mobilmenu. Labels, alt-tekster, synligt fokus og tastaturnavigation.

Kunderuter: /login, POST /logout, /glemt-adgangskode, /nulstil/{token}, /, /aftale, /kontakt, /brand, /contentplan?visning=grid|kalender&maaned=YYYY-MM, /contentplan/opslag/{id}, /content, /content/mappe/{id}, /content/shootplan/{id}, /analyse, /analyse/{YYYY-MM}, /konto, /fil/{id}. Admin: /admin, /admin/kunder, /admin/kunder/ny, /admin/kunder/{id} med underfaner, /admin/beskeder, /admin/se-som/{id}. POST følger PRG og flash.

## Faser og stop

1. Fundament: struktur, config, autoload, router, DB, sessioner/CSRF, layouts, auth, roller/middleware, schema/seed og README. Klar når admin/kunder kan logge ind, kundedata er adskilt, og loginbegrænsning virker.
2. Admin-grundlag: kunder, brugere, moduler, read-only Se som kunde. Klar når admin opretter kunde/brugere, og kundens menu følger moduler.
3. Overblik/aftale: målere, timer, MeterService/advarsler. Klar ved korrekt forbrug for begge testkunder og månedsgrænse.
4. Contentplan: hele godkendelsesflowet fra begge roller med mails, grid/kalender/kommentarer/auto-godkendelse/pillars/admin.
5. Content: contentbank, sikre uploads, brugt/ubrugt og shootplaner.
6. Analyse: admin, kunde, udvikling, engagement, graf.
7. Brand: kundevisning og adminredigering.
8. Kontakt: tråd, vedhæftning, mails, adminindbakke.
9. Finpudsning: sikkerhed, mobil, tomme tilstande, fejlsider og README.

Kør php -l på alle PHP-filer før hver aflevering. Stop efter hver fase og vent på godkendelse. Ingen automatisk publicering.

## Status efter fase 2 · 11. november 2026

Fase 1 er testet og godkendt af Emma. Fase 2 er implementeret med kunder, brugere, modulvalg, velkomst-/adgangskodelinks og read-only kundevisning. Se fase-2-test.md for testresultater og afgrænsning. Ingen skemaændring er nødvendig i denne fase. Kundernes aftaleindhold/målere m.m. afventer de næste faser. Stop og afvent godkendelse før fase 3.

Kundevisningen bevarer admin som autentificeret identitet. En separat sessionskontekst vælger virksomheden; alle kundeforespørgsler bruger stadig den centrale ejerskabsmetode. Ingen kundehandlinger eller adminændringer tillades under preview. Fremtidige services, som ellers skriver ved GET (fx læsekvittering/automatisk godkendelse), skal også fravælges i preview, så læseadgangen bevares.

## Status efter fase 3 · 11. november 2026

Fase 3 er implementeret med kundens overblik, aftale, forbrugsbjælker/logge/historik, adminaftale/målere/timer, central MeterService og forbrugsadvarsler. Der er tilføjet meter_warnings som leveringslog; eksisterende installationer skal importere database/migrations/003_meter_warnings.sql. Schema.sql indeholder den ved en ny installation. Se fase-3-test.md og README. Stop før fase 4 og afvent godkendelse.

## Status efter fase 4 · 11. november 2026

Fase 4 er implementeret med grid/kalender, detalje, ordnede medier, kommentarer, kunde-/auto-godkendelse, pillar-fordeling, adminredigering og grid-sortering. Migration 004 tilføjer posts.version og post_notifications. Privat filudlevering blev nødvendig for medievisningen og er derfor bygget nu; uploads/contentbankens administration forbliver fase 5. Se README og fase-4-test.md. Stop før fase 5 og afvent godkendelse.

## Fase 5 og Emmas afklaring · 11. november 2026

Alt content oprettes/administreres fra admin og rulles ud til kundeprofilerne ved deling. Kunden må kommentere delte shootplaner og eksisterende opslag, men får ingen upload-/oprettelsesfunktioner til materialet. Det tidligere krav om “Fra kunden”-upload er erstattet. Uploadgrænsen forbliver 25 MB pr. fil, underlagt serverens PHP-grænser.

Fase 5 er implementeret med contentbank, admin-only multi-upload, mapper med deling, brugt/ubrugt, shootplaner, kommentarer og central filsynlighed. Migration 005 bevarer synligheden på eksisterende mapper og lader nye mapper starte som kladde; kladdeshootplaner holder tilknyttede mapper/filer private. Afsluttede planer er læsearkiv hos kunden. Se README og fase-5-test.md. Stop før fase 6 og afvent godkendelse.


### Afklaring og levering · fase 6

Der oprettes én samlet analyse pr. måned for Social Media Management-kunder. Admin tilføjer **Analyse** via kundens moduler; der indføres ikke automatisk kategorisering ud fra aftaletekst. Admin indtaster og publicerer; kunden kan læse publicerede analyser. Kommentarer på opslag og delte shootplaner bevares; analyser har ingen ny kommentarfunktion. Migration 006 tilføjer versionskontrol. Se `fase-6-test.md` for validering og resterende manuelle kontroller.


### Levering · fase 7

Brand redigeres kun fra admin og vises hos kunden, når Brand-modulet er aktivt. Brandprofil, personaer, pillars og hashtag-sæt gemmes med fælles versionskontrol, så forældede formularer afvises. Pillars genbruges fra contentplanen, og anvendte pillars beskyttes mod sletning. Brandmaterialer markeres enkeltvis fra kundens contentbank og følger fortsat mappe-/shootdeling. Kunder kan læse og downloade; der tilføjes ikke brandkommentarer eller kundeupload. Migration 007 bevarer eksisterende indhold. Se `fase-7-test.md`.


### Levering · fase 8

Kontakt mig er nu en beskedtråd pr. virksomhed med admin-indbakke og én valgfri vedhæftning pr. besked. Kunden kan sende beskeder og vedhæftninger her; contentbanken administreres fortsat af admin. Beskedvedhæftninger gemmes uden contentmappe og udleveres kun til den relevante kunde med Kontakt-modulet eller admin. Mailnotifikationer gemmes i en separat kø, forsøges igen efter fejl og indeholder kun et link til portalen. Læsestatus ændres kun for viste indgående beskeder og aldrig under preview. Migration 008 bevarer eksisterende beskeder og filer. Se `fase-8-test.md`.


### Levering · fase 9

Afsluttende kode-/sikkerhedsgennemgang, mobiltilpasninger, tomme tilstande, tastaturnavigation, aktive menupunkter og dansk fejlhåndtering er gennemført. Admin-dashboardets manglende oversigt over målere ved advarselsgrænsen er tilføjet med MeterService. Fase 9 kræver ingen migration. Alle ni faser er implementeret lokalt; drift hos one.com og faktisk maillevering afventer opsætning/test dér. Se `fase-9-test.md` og `sikkerhedsgennemgang.md`.
