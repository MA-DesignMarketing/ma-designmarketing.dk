# Fase 3 · overblik, aftale og forbrug

Dato: 11. november 2026. Kun fase 3 er tilføjet. Fase 4 er ikke startet.

## Leveret

- Kundens overblik viser kun aktive modulers kort: godkendelser, næste godkendte/planlagte udgivelse, ulæste adminbeskeder, seneste publicerede analyse, brand/content-links og målere. Ingen kladdeanalyse vises. Andre fagmodulers links går fortsat til deres eksisterende pladsholdersider.
- Din aftale med pakke, opgaver, vilkår, sikkert fakturalink og forbrugsbjælker. Manuelle målere har synlig dato/opgave/antal-log. Månedlige målere viser tre foregående måneder med deres egne opgørelser/logge; klippekort viser samlet forbrug.
- Adminfaner: Aftale, Målere og Timer. Opret/redigér målere, registrér/ret/slet manuelt forbrug, deaktivér målere med bevaret historik, og redigér aftale/fakturalink. Alle POST-handlinger er CSRF-beskyttede og følger PRG. Kundens ejerskab kontrolleres ved alle ressource-id'er.
- MeterService samler beregningerne. Kalendermåneder følger Europe/Copenhagen; opslagstidsgrænser konverteres til UTC. Manuelle entry_date-værdier er lokale kalenderdatoer. Publicerede opslag tælles separat fra stories, andre statusser tæller ikke. Hundredele anvendes i summer og tærskelsammenligninger.
- Advarselsmails til virksomheds-kontakt og admin. Låsning og unik måler/periode-nøgle beskytter mod normale samtidige dubletter. Delvis fejl gemmes pr. modtager; kun den fejlede modtager forsøges igen efter mindst 15 minutter. warned_at sættes, når begge er accepteret. Månedlige målere har ny advarselsperiode hver måned; klippekort har én samlet periode.
- Advarsler kontrolleres ved relevante kunde-/adminsider og ændringer. Valgfri CLI-cron bruger samme service. Ingen cron er nødvendig for den almindelige løsning.
- Preview beregner forbrug til visning, men skriver ikke advarselsstatus og sender ingen mails. Den globale skriveblokering fra fase 2 dækker også de nye POST-ruter.

## Databaseopdatering

Eksisterende installationer skal importere **kun** `database/migrations/003_meter_warnings.sql` i deres eksisterende database, efter backup. Den opretter meter_warnings og ændrer/sletter ingen tidligere data. Den er testet ved opgradering af det tidligere skema og ved gentagen import.

`database/schema.sql` indeholder allerede den ekstra tabel til helt nye installationer. Importér ikke hele schema/seed igen over en eksisterende portal. Den oprindelige config.php er uændret, verificeret med hash. Brugerens eksisterende database blev ikke anvendt til test eller opgraderet automatisk.

## Faktisk udført test

Isoleret testkopi: `/private/tmp/ma-portal-phase3-check`. Alle integrationstests brugte nye databaser med fiktive seed-data på en midlertidig MariaDB 13.0.2-server. PHP-flowet brugte PHP 8.5.12 og lokal sendmail-capture.

| Kontrol | Resultat |
| --- | --- |
| Migration fra tidligere skema | Import af tidligere schema + seed, efterfulgt af migration 003, lykkedes |
| Gentaget migration | Lykkedes uden at slette/ændre eksisterende data |
| Helt nyt schema + seed | Importeret uden fejl til to separate regressionsdatabaser |
| PHP-syntaks | Alle 99 PHP-filer i projektet bestod PHP 8.5.12 og PHP 8.3.28 |
| `tests/phase3.php` | 38 beregnings-/databasetjek bestået; alle testændringer rullet tilbage; ingen mails sendt |
| `tests/phase3_http_check.py` | 125 HTTP-tjek bestået, med fiktive oprettelser/rettelser/sletninger og lokal mailopsamling |
| `tests/security.php` | 18 tidligere sikkerheds-/layouttjek bestået |
| `tests/database.php` | 17 tidligere databasetjek bestået; rullet tilbage |
| `tests/phase2.php` | 31 tidligere fase 2-tjek bestået; rullet tilbage |
| Ejerskab og preview | Begge tidligere ejerskabstests bestået, inkl. afvisning af en anden kundes fil under preview |
| Fase 2 HTTP-regression | 153 tjek bestået på en separat frisk testdatabase |
| Fase 1 HTTP-regression | 75 tjek bestået på endnu en frisk testdatabase |
| Cron | Kørte og afsluttede med 0 nye advarsler efter allerede håndteret tærskel |

### Beregnings- og mailtilfælde

Testet: manuel månedssum og samlet sum, decimaler (0,10 + 0,20), tre historiske måneder, første øjeblik i næste måned, dansk midnat, start/slut i UTC, både marts- og oktober-sommertidsskift, skudår, alle ikke-story-typer, separate stories, ikke-publicerede statusser, NULL-udgivelsesdato, andre kunders data og overforbrug med afgrænset bjælke.

Advarsler blev testet præcis ved 80 %, under grænsen, ved gentagen sidevisning og ved at falde under/komme over samme grænse igen. Kun én succesafsendelse pr. modtager i perioden. Delvis mailfejl blev simuleret: admin lykkedes, kunde fejlede; efter cooldown blev kun kunden forsøgt igen. En ny måned sendte på ny for månedlig måler, men ikke for klippekort. En anden PDO-forbindelse kunne ikke tage den samme advarselslås samtidigt. Inaktive kunder/målere, deaktiveret aftalemodul og preview sendte ikke advarsler; preview oprettede heller ingen advarselslog.

HTTP-testen bekræftede seed-forbruget 14/20 timer og 1/10 opslag + 1/16 stories. Den registrerede forbrug op til 16/20 timer og kontrollerede én capture-mail til kunde og én til admin. Gentagne sidevisninger, rettelse/sletning og ny overskridelse gav ingen dubletter. Der blev også testet danske decimalinput, ugyldige tal og fakturalinks, escaped tekst, korrekt sats, moduladgang og forsøg på at skrive via preview/fremmede id'er.

Ingen mails blev sendt til rigtige modtagere. Den midlertidige testconfig var en separat fil i testkopien, og testserverne stoppes efter testen.

## Praktiske begrænsninger og accept

- Faktisk levering til indbakken og one.coms PHP/MariaDB-versioner er ikke verificeret. mail() bekræfter kun mailserverens accept. Et proces-/databaseudfald mellem accept og lagring af leveringsstatus kan ikke give en absolut exactly-once-garanti uden en ekstern mailtjenestes idempotensstøtte.
- Historik bruger målerens nuværende mængde/kilde/periode; der gemmes ikke frosne versioner af tidligere pakkeaftaler. Opret en ny måler ved et nyt klippekort, og deaktivér den gamle.
- Visuel browser-, mobil- og tastaturkontrol er ikke udført i denne fase. Browserkontrollen endte med timeout i den foregående fase; denne levering er verificeret med render-/HTTP-tests. Brug den manuelle tjekliste i README i dit eget miljø.
- Contentplan/godkendelser, contentbank, analyser, brand og beskedtråd færdiggøres i fase 4–8. Deres eksisterende data kan bruges til overblikskortene nu.

**Stop:** Afvent Emmas godkendelse før fase 4.
