# Contentplan: samlet grid, kalender og opslagsoverlay

Kontrolleret lokalt 12. november 2026 med PHP 8.5, MariaDB og separat Chrome-testprofil. Testdata, uploads og mailopsamling lå i et isoleret testmiljø; kundedata blev ikke brugt til skriveprøver.

## Ændringer

- Admins contentplan pr. kunde og kundens contentplan viser 340 px sticky grid og månedskalender side om side. Under 1024 px skiftes mellem de to dele.
- Griddet bruger tre kolonner, 3:4-billeder, 2 px mellemrum og danske dato-tags. Stories udelades; fremtidige og tidligere opslag sorteres efter udgivelsesdato, nyeste først. Opslag uden dato ligger til sidst. Manuel rækkefølge er fjernet.
- Grid og kalender fremhæver hinandens opslag ved hover og tastaturfokus. Godkendelsesfilter, månedsnavigation og kalenderens tags bevares.
- Opslag åbnes i et modal-overlay. Admin opretter fra dagscellen med dato udfyldt, vælger format først og kan bruge kundens hashtag-sæt. Grid-felter skjules for Story. Fælleskalenderen åbner først kundevalget; eksisterende opslag kan ikke flyttes til en anden kunde her.
- Gemning opdaterer begge visninger og lukker overlayet med samme måned og scrollposition. Ugemte adminændringer udløser en bekræftelse. Esc, kryds og klik udenfor lukker; fokus holdes i dialogen og returneres bagefter.
- Kundens overlay er en læsevisning med kommentarer og betingede godkendelsesknapper. Oprettelse og redigering kræver fortsat `RequireAdmin`; kundens handlinger kræver virksomhedsejerskab og CSRF-token.
- Overlayets indlejrede side tillades kun på samme origin og kun på opslagsoverlayets ruter med `overlay=1`. Almindelige sider beholder `X-Frame-Options: DENY` og `frame-ancestors 'none'`.

## Database og installation

**Ingen databaseændring. Ingen nulstilling eller migration skal køres.** Den gamle `posts.grid_position` beholdes ubrugt for at undgå unødvendige ændringer i eksisterende data. Der er derfor ingen ny migrationsfil.

Upload ændrede portal-filer samlet, inklusive `public/assets/js/content-plan.js` og de nye PHP-skabeloner/servicen. Genindlæs uden cache. Lokal server på port 8000 bruger projektfilerne direkte.

## Udført kontrol

- `php -l` på alle PHP-filer i portalens app, public, config, bin og tests: bestået.
- `node --check` på begge JavaScript-filer: bestået.
- 101 HTTP-kontroller i isoleret seed-database: login, samlet visning, modal-headers, dato/tid, gemning, kundevalg, kommentarer, ændringsønske med obligatorisk kommentar, godkendelse, Story, upload af grid og to slides i rækkefølge, CSRF og rolle-/ejerskabsafvisninger. Antallet inkluderer forudsætningskontroller som login og CSRF-felter.
- 58 browserkontroller: admin/kunde ved 390, 768, 1024 og 1440 px, ingen side-overflow, sticky bredde, mobilskifter, overlay, ren/ugemt lukning, datofelt, format først, Story-felter, gemning med opdateret grid, Enter, Tab-fokus, Esc, fokusretur, fælles kundevalg, gensidig fremhævning, mobile overlay-felter og lukning ved klik udenfor. Ingen JavaScript-fejl.
- Opdateret `php kundeportal/tests/phase4.php`: 38 domænekontroller bestået, inklusive datoordning på tværs af måneder, stories og virksomhedsisolation. Den gamle drag-and-drop-test er fjernet sammen med funktionen.
- Eksisterende `php kundeportal/tests/security.php`: 18 sikkerhedskontroller bestået.
- Direkte rendering med den lokale databases eksisterende admin-/kunderoller: fælleskalender og begge contentplaner renderede korrekt. Dette var en læsekontrol uden automatisk godkendelse eller mailafsendelse.

## Kort testliste

1. **Layout:** åbn samme kundes contentplan som admin og kunde. Kontrollér begge paneler på desktop og Grid/Kalender-skifter på mobil. Skift måned, og brug Til godkendelse.
2. **Grid:** kontrollér 3:4, dato-tags, nedtoning, tomt billedfelt og fravær af stories. Skift kalenderens måned; grid skal stadig indeholde opslag fra andre måneder i datoordenen. Hover/fokus skal fremhæve det tilsvarende opslag i begge visninger.
3. **Oprettelse:** klik på en dag som admin, og gentag med Tab + Enter. Datoen skal være udfyldt, mens tidspunkt vælges manuelt. Vælg Story: grid-felter forsvinder. Upload færdigt materiale, vælg hashtag-sæt og gem; samme måned bevares. Fra fælleskalenderen vælges kunde først.
4. **Overlay:** åbn et eksisterende opslag fra begge paneler. Test kryds, Esc og klik udenfor samt Tab/Shift+Tab og fokusretur. Ret caption som admin, og prøv at lukke: annullér advarslen og kontrollér, at indholdet beholdes. Gem og kontrollér opdateringen.
5. **Kundehandlinger:** kommentér eget opslag. Godkend et opslag til godkendelse, og test Ønsker ændring både uden og med kommentar. Kunden må ikke have redigerbare opslagsfelter eller oprettelse på tomme dage.
6. **Adgang:** som kunde, åbn `/admin/kunder/1/contentplan/ny?overlay=1` og `/admin/kunder/1/contentplan/1?overlay=1`: forvent HTTP 403. Send også POST med gyldigt kundetoken til `/admin/kunder/1/contentplan` og `/admin/kunder/1/contentplan/1`: forvent 403. Prøv et opslag fra en anden virksomhed via kundens detalje-, kommentar- og godkendelsesadresser: forvent 404, uden ændringer. POST uden CSRF-token skal afvises.
