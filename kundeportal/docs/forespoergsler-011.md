# Forespørgsler i admin – migration 011

## Endeligt flow

Hjemmesidens eksisterende formular, validering, tresekunderstjek, honeypot, IP-grænse, fetch-fejlvisning og takkebesked er bevaret. Efter validering sender PHP JSON via cURL til portalens `/api/forespoergsel` med headeren `X-Portal-Secret`. Der følges ikke redirects; HTTPS-certifikat kontrolleres, og hele kaldet har højst fem sekunders timeout.

Portalen validerer igen og bruger sin egen `lead_pricing`. Efter brugerens afklaring bruges **325/200/3000 kr.** på både hjemmeside og portal. En klientangivet pris stoles aldrig på. Formularens skyderindeks oversættes til faktiske antal før API-kaldet.

Gemning, første historikpost og rate-reservation sker i samme database-transaktion. Rate-kontrollen serialiseres med en låst singleton-række og håndterer samtidige kald. Grænserne er ti nye forespørgsler i et rullende timevindue og tre pr. normaliseret mailadresse i et rullende døgn. Kun tidspunkter og HMAC af mailadresser opbevares i rate-data. Afvisninger logges uden mailadresse eller indhold.

Et stabilt `request_id` udledes af formular-id og payload med HMAC. Et gentaget identisk kald returnerer det eksisterende lead uden ny mail eller ny rate-reservation. Samme id med andet indhold afvises. Det beskytter mod dubletter ved gentagelse efter et afbrudt HTTP-svar.

Efter commit sendes notifikationen via den eksisterende `App\Core\Mailer`, med emnet `Ny forespørgsel: [Virksomhed] – ca. [pris] kr./md.`, alle oplysninger, Reply-To og direkte adminlink. Mailfejl logges; leadet forbliver gemt, og API'et svarer stadig succes. Der er ingen SMTP-/Google-adgangskode i dette flow.

Ved netværksfejl, timeout, afvist eller ugyldigt portalsvar bruger hjemmesiden PHP `mail()` direkte. Fallbacken bevarer HTML/tekstalternativ og indholdet fra den tidligere direkte afsendelse. Begge mailveje bruger `info@ma-designmarketing.dk` som afsender og femte parameter `'-f'.$sender`. Den besøgende får samme tak. Hvis også fallbackmailen fejler, vises den eksisterende venlige fejlbesked, og felterne bevares.

Portalens rate-afvisninger betyder, at leadet ikke gemmes; hjemmesidens fallbackmail bruges også ved disse afviste kald. Ved timeout efter portalens commit kan både portalnotifikation og fallbackmail forekomme; gentagelse af det samme serverkald opretter fortsat ikke et ekstra lead.

## API

Kun `POST /api/forespoergsel`, med `Content-Type: application/json` og korrekt `X-Portal-Secret`. Der bruges hverken browserlogin eller CSRF-token på dette ene endpoint. Det omgår ikke andre routes' login-, preview- eller CSRF-beskyttelse.

Felter:

```json
{
  "source": "social-media-management",
  "request_id": "64 hex-tegn, genereret af hjemmesiden",
  "company_name": "Eksempelfirma",
  "contact_name": "Emma Eksempel",
  "email": "test@example.test",
  "phone": "+45 12345678",
  "profile": "@eksempel",
  "message": "En forespørgsel",
  "posts_per_month": 12,
  "stories_per_month": 20,
  "content_option": "selv",
  "consent": true
}
```

Navn, virksomhed og gyldig mail kræves. Enkeltlinjefelter afviser linjeskift/kontroltegn. Længdegrænser: 180/180/254/50/500/5000 tegn. Antal skal være heltal, opslag 0–100 og stories 0–365, mindst ét samlet; content er `selv`, `maanedlig` eller `tilkoeb`. Modtagelsestidspunktet i portalen gemmes som `consent_at`, i UTC ligesom øvrige tidspunkter.

Svar: JSON med `success`; 201 ved ny gemning, 200 ved identisk gentagelse, 401 ved forkert nøgle, 405 ved anden metode, 415 ved forkert content-type, 400 ved ugyldig JSON, 422 ved ugyldige felter, 429 ved rate-grænse, 409 ved genbrugt id med andet indhold og 503 ved intern fejl. Tekniske fejl og shared secret returneres aldrig.

## Admin og persondata

- Liste: dato, virksomhed, navn, mail, telefon, pris og status, nyeste først. One-click statusfiltre virker med URL og uden JavaScript som almindelige links.
- Detalje: oplysninger, valg, samtykketidspunkt, besked, privat notat, status, historik, Svar på mail, Opret som kunde og Slet med særskilt bekræftelse.
- Kundeoprettelsen forudfylder virksomhed, navn, mail og telefon. Kundens oprettelse, moduler, kobling og status Vundet sker atomisk. Dubletkonvertering afvises. Et internt leadnotat kopieres ikke til kunden.
- Alle adminroutes kræver login og RequireAdmin; alle POST-handlinger har CSRF. Kunder og Se som kunde afvises og får ingen data eller menupunkt. `leads` er ikke tilføjet til kundernes ressourceliste.
- **Tabt slettes ved næste oprydning**, som afklaret med brugeren. Ny og Kontaktet slettes, når `updated_at` er mindst `lead_retention_months` gammel (standard 12). Nyere notater/statusændringer nulstiller perioden; klik på Gem uden ændringer gør ikke. Tilbud sendt og Vundet bevares.
- Oprydningen kører ved normale admin-GET-visninger og i `bin/cron.php`, ikke ved kundebesøg, filrequests eller preview. Historik slettes via fremmednøgle. En oprettet kunde slettes ikke ved sletning af leadet.
- Formularen gemmer nu personoplysninger i portalens database efter den nye opgave. Den tidligere beskrivelse om kun mail er ikke længere gældende for portalvejen. Fallback gemmer ikke et lead i databasen; oplysningerne findes i mailen. Lokale mail-logs indeholder testmailenes indhold og er adgangsbeskyttet/ignoreret af Git.

## Database og udrulning

Migration: `database/migrations/011_leads.sql`, efter 010, **kun én gang**. Nye tabeller: `leads`, `lead_status_log`, `lead_rate_limits`. `source_request_id` og `version` er ekstra tekniske kolonner til dublet- og overskrivningsbeskyttelse. Eksisterende tabeller ændres ikke. Schema/seed er opdateret til nye installationer.

Fra hjemmesidens projektmappe, for den viste lokale opsætning:

```sh
mariadb --host=127.0.0.1 --port=3306 --user=kundeportal --password kundeportal < kundeportal/database/migrations/011_leads.sql
```

011 er **allerede udført lokalt** efter databasebackup `kundeportal/storage/backups/before-011-20261112-210956.sql` og config-backup. Rækkeantal i eksisterende kunder/brugere/opslag er uændret. På andre miljøer bruges miljøets databaseværdier; på one.com importeres filen via phpMyAdmin. Ingen nulstilling og ingen seed-import på eksisterende databaser.

De lokale configs har allerede samme tilfældige nøgle. På produktion/test udfyldes miljøets egen nøgle i `kundeportal/config/config.php` (`lead_api_secret`) og hjemmesidens `config/forespoergsel-config.php` (`shared_secret`). Config-filer er uden for Git og beskyttet mod HTTP. Produktion bruger HTTPS-base-URL, timeout 5 og begge mailtilstande `mail`; lokal bruger de to localhost-adresser og logtilstand.

Upload først migration/configs og alle portalændringer, derefter hjemmesidens ændringer. Bevar eksisterende database- og miljøværdier. Hjemmesidens tidligere SMTP-config og PHPMailer-filer bruges ikke af dette flow. Test faktisk one.com-maillevering efter upload; det er ikke udført her.

## Lokal start og fallbacktest

Fra hjemmesidens projektmappe, i to terminaler:

```sh
bash kundeportal/bin/start-local.sh
bash bin-start-website.sh
```

Kør kommandoerne i hver sin terminal; portalen er på 8000 og hjemmesiden på 8001. Lokalt er mail altid logbaseret. Portal: `kundeportal/storage/logs/local-mail.eml`. Hjemmesidens fallback: `storage/logs/website-mail.eml`. Tekniske logs: portalens `storage/logs/php.log` og hjemmesidens `private/storage/php.log`.

Stop portalens terminal med Ctrl+C, behold hjemmesiden kørende, og send en ny gyldig formular. Samme tak skal vises, og fallbackmailen skal kunne læses i loggen. Start portalen igen bagefter. Et fallback-only lead skal håndteres fra mailen; det importeres ikke automatisk bagefter.

## Kontroller udført 12.–13. november 2026

Kun fiktive data og private lokale logs er brugt; ingen mails er sendt ud.

- Migration på kopi af skemaet før 011: eksisterende to kunder og 11 opslag bevaret, nye tabeller tomme. Frisk schema/seed virker også.
- `tests/leads.php` i isoleret portaltestdatabase: 37 domænekontroller af pris/validering, idempotens, rate, historik, versioner, sikkerhed, konvertering/rollback, opbevaring og sletning.
- 112 HTTP-kontroller: endpoint/JSON, manglende felter, forkert nøgle, rate-grænser, mailfejl efter gemning, adminliste/badge, escaping, kundeadgang/preview, CSRF, status/historik, kundeoprettelse, cleanup fra admin/cron og slettebekræftelse.
- 11 hjemmeside/portal/fallback-kontroller: faktisk cURL-pipeline, pris/antal, idempotent gentagelse, stoppet portal, forkert nøgle, femsekunderstimeout og private tekniske logs.
- Fire samtidighedskontroller med 15 samtidige indsendelser: præcis ti gemmes og fem afvises, også i rate-data.
- To kontroller af rigtig PHP mail()-kode via lokal sendmail-capture: begge bruger -finfo@ma-designmarketing.dk og korrekt Reply-To uden ekstern afsendelse.
- 24 Chrome-kontroller: formular gennem pipeline, nulstilling, adminmenu/badge, kolonner, filtre uden reload, detalje/mailto/notat/historik, kundeoprettelse, Vundet, bekræftet sletning, kundeadgang og 320–1440 px uden side-overflow. Badge ved nul og filtre uden JavaScript er også kontrolleret. Ingen JavaScript-fejl.
- Hjemmesidens 102 eksisterende tests, portalens 18 sikkerhedstests, 21 kalender-domænetests og 12 kombinerede filtertests er bestået.
- PHP-syntakskontrol på alle PHP-filer i begge projekters kode/testmapper samt JS-syntakskontrol: bestået.

## Kort testliste

1. **Gyldig:** send 12 opslag/20 stories/selv efter mindst tre sekunder. Ny lead og notifikation skal vise 7.900 kr., korrekt Reply-To og adminlink. Gentag samme indsendelse: intet ekstra lead.
2. **Felter og nøgle:** tomt navn/virksomhed, forkert mail og manglende samtykke afvises. Direkte POST med forkert X-Portal-Secret giver 401; GET giver 405 JSON.
3. **Rate:** tre pr. mailadresse på et døgn og ti samlet på en time tillades; næste afvises med 429 og logges. Test kun mod isolerede fiktive data.
4. **Fallback:** stop portalen eller brug en utilgængelig lokal port. Samme tak og en fallbackmail i hjemmesidens log; ingen teknisk fejl vises. Begge mailveje skal bruge -f og Reply-To.
5. **Admin:** filtrér status, gem et privat notat og en status, og kontrollér historikken. Kunde og preview må ikke kunne åbne siden eller sende POST til den.
6. **Opret som kunde:** kontrollér de fire forudfyldte felter. Opret, og kontrollér company_id, Vundet og historik. Gentagelse må ikke give endnu en kunde. Et ugyldigt kontraktupload må ikke give en halv oprettelse.
7. **Sletning:** Tabt skal fjernes ved næste oprydning. Ny/Kontaktet uden ændringer i 12 måneder fjernes; nyere ændringer, Tilbud sendt og Vundet bevares. Gentag via cron og kontrollér, at historik slettes med leadet, mens en oprettet kunde bevares.
