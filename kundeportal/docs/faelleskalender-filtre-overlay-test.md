# Rettelser til fælleskalenderens filtre og overlay

## Ændringer

- Eksisterende kalenderopslag åbnes direkte i adminens redigeringsformular i måned og uge. Gamle redigeringslinks gennem kundevalget viderestilles også direkte efter adgangs-/ejerskabstjek.
- Overlayet har én overskrift: Redigér opslag eller Nyt opslag. Kundens navn og farveprik står i det faste headerområde; kunden kan ikke ændres på opslaget.
- Nye opslag går direkte til den valgte kunde, hvis kundefiltret har præcis ét eksplicit valg. Alle kunder og flere valgte kunder viser fortsat kundevalget. Format og status forvælges ikke på nye opslag.
- En fælles indlæsningstilstand holder fejlbeskeden skjult ved succes. Ved en faktisk fejl vises den øverst under headeren, og iframe/formular skjules. Kryds, Esc, fokusretur og advarsel om ugemte ændringer er bevaret.
- Hjælp om automatisk godkendelse vises kun, når kundegodkendelse og en automatisk timegrænse er slået til, og den valgte status er Idé, I gang, Til godkendelse eller Ønsker ændring. Synligheden følger også ændringer i statusfeltet før gemning.
- Kunder, Format og Status er selvstændige filtergrupper med Alle, one-click, flervalg og individuel sammenklapning gemt i localStorage. Nulstil filtre vises ved aktive valg. Antal ved hvert punkt beregnes med de **andre** gruppers valg taget i betragtning.
- Kalenderen bruger ELLER inden for en gruppe og OG på tværs af grupper. Godkendelser og ændringer følger stadig kun kundefiltret. Der findes fortsat ingen to-do-liste i projektet.
- Filtre bevares ved periode-/visningsskift, +mere, genindlæsning og gemning i overlayet. Uden JavaScript bruger filterlinjerne almindelige links og samme filtrering/antal på serveren.

Eksempel:

`/admin?visning=uge&uge=2040-W47&kunder=1&format=reel,story&status=til_godkendelse`

Formatværdier: `post`, `carousel`, `reel`, `long_reel`, `story`.

Statusværdier: `ide`, `i_gang`, `til_godkendelse`, `oensker_aendring`, `godkendt`, `planlagt`, `udgivet`.

## Database og installation

**Ingen databaseændringer, ny migration eller nulstilling.** Den tidligere migration 010 for kundefarver er stadig nødvendig, hvis den endnu ikke er kørt i et miljø. Den er allerede kørt lokalt.

Upload de ændrede PHP-, CSS- og JavaScript-filer samlet, og genindlæs uden cache. Ingen filer er uploadet til one.com i forbindelse med denne rettelse.

## Kontrolleret lokalt 12. november 2026

- `php -l` på alle PHP-filer under app, public, config, bin og tests: bestået.
- `node --check` på dashboard.js og content-plan.js: bestået.
- `php kundeportal/tests/calendar_filters.php`: 12 domænekontroller af OG/ELLER, facetterede antal, sidste fravalg, URL-værdier og ugyldige filtre.
- `php kundeportal/tests/shared_calendar.php`: 21 eksisterende kontroller bestået.
- `php kundeportal/tests/security.php`: 18 eksisterende sikkerhedskontroller bestået.
- 52 HTTP-kontroller i isoleret database med fiktive data: måned/uge med kombinerede filtre, serverfallback, periodefelter, kundeoprettelseslinks, relevante hjælpetekster for statusser, direkte gamle redigeringslinks og afvist kundeadgang. Antallet inkluderer login-/CSRF-forudsætninger.
- 44 Chrome-kontroller: direkte åbning, én overskrift, fast kundeidentitet, ingen falsk fejl ved succes/gentaget load, faktisk 404 med skjult formular, Alle/én/flere kunder ved oprettelse, dynamiske antal, OG/ELLER, nulstil, URL, gruppetilstand i localStorage, live hjælpetekst, 320–1440 px, gemning med alle filtre bevaret, tastatur, fallback uden JavaScript og kundens fortsatte læseoverlay.
- Læsekontrol af fælleskalenderen og begge contentplaner mod den eksisterende lokale database uden skrivehandlinger eller mails.

## Kort testliste

1. **Eksisterende opslag:** klik fra måned og uge. Redigering åbner direkte med én overskrift, fast kundenavn og farveprik. Der må ikke være et kundevalg eller en fejlbesked.
2. **Nyt opslag:** vælg præcis én kunde og klik på en dag: kunden skal være forvalgt. Gentag med Alle kunder og to valgte kunder: kundevalget skal vises. Gem og kontrollér samme periode og filtre.
3. **Kombination:** vælg én kunde, Reel og Til godkendelse. Kun matchende opslag vises. Tilføj Story: Reel ELLER Story vises, stadig kun for kunden og status. Kontrollér antallene i de øvrige grupper samt Godkendelser og ændringer, der kun følger kunden.
4. **Filtertilstand:** fjern det sidste valg, brug Nulstil filtre, genindlæs/del URL'en, og klap hver gruppe sammen før genindlæsning. Test også Space/Enter og uden JavaScript.
5. **Hjælp og fejl:** skift mellem Til godkendelse og Godkendt/Planlagt/Udgivet: den automatiske godkendelseshjælp skal følge status. Test et ugyldigt opslagslink: fejl øverst og ingen formular. Luk med Esc/kryds og kontrollér fokusretur.
6. **Mobil:** test 320–390 px. Grupper kan åbnes/lukkes, filterchips ruller lokalt, og siden må ikke få vandret overflow.
