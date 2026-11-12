# Fase 9 · Afsluttende gennemgang

Testet lokalt den 12. november 2026. Alle ni faser er nu implementeret lokalt. Fase 9 kræver ingen ny migration eller ændring af config. Den oprindelige config.php er kontrolleret med SHA-256 og er uændret. Den oprindelige database og kundernes uploads er ikke brugt eller ændret.

## Ændringer

- Samlet sikkerhedsheaders i én klasse, så de også gælder ved serverfejl. 405 svarer nu med Allow-header.
- Samlet exception- og fatal-fejlhåndtering med dansk, designet fejlside, privat log og fejlreference. Delvist renderet output fjernes; databasen er ikke nødvendig for at vise serverfejlen. Teknisk output kræver debug=true.
- Mobiltilpasning af smalle felter, lange navne/tekster, kort, tabeller, postmetadata og griddets sorteringsknapper.
- Menu uden JavaScript er synlig, mens en uvirksom menuknap skjules. Escape og Enter virker med tastatur, springlink flytter fokus til indhold, og formularfejl får fokus.
- Aktuelt modul markeres også på undersider. Kalenderens vandrette rulning kan fokuseres med tastatur.
- Dashboard viser aktive målere, der har nået advarselsgrænsen, med de eksisterende beregninger i MeterService. Inaktive kunder og kunder uden aftalemodul udelades.
- README er samlet opdateret med afsluttende test, opgradering, drift og ibrugtagning. Se også `sikkerhedsgennemgang.md`.

## Testmiljø

Separat portal-kopi, MariaDB, PHP-server, sessioner, lokal mailopsamling og Chrome-profil under `/private/tmp/ma-portal-phase9-check`. PHP 8.5.12. Alle data er fiktive seed-/testdata. Der er hverken sendt rigtige mails eller uploadet noget til one.com.

Database-/domænetests er kørt isoleret. Hver fases HTTP-test har fået sin egen friske seed-database. Browsertesten bruger admin, SMM-testkunde, fiktiv tom kunde og gæst. Den tomme kunde har lange navne, så tekstombrydning også kontrolleres.

## Resultater

| Kontrol | Resultat |
| --- | --- |
| PHP-syntaks | 174 filer bestået med PHP 8.5.12 |
| Generelle sikkerhedstjek | 18 bestået |
| Database fase 1 | 17 bestået |
| Domæne fase 2 | 31 bestået |
| Domæne fase 3 | 38 bestået |
| Domæne fase 4 | 38 bestået |
| Domæne fase 5 | 33 bestået |
| Domæne fase 6 | 29 bestået |
| Domæne fase 7 | 30 bestået |
| Domæne fase 8 | 26 bestået |
| Domæne fase 9 | 4 bestået |
| Centrale ejerskabstests | Kunde og preview bestået |
| HTTP fase 1 | 75 bestået |
| HTTP fase 2 | 153 bestået |
| HTTP fase 3 | 125 bestået |
| HTTP fase 4 | 119 bestået |
| HTTP/upload fase 5 | 147 bestået |
| HTTP fase 6 | 80 bestået |
| HTTP fase 7 | 131 bestået |
| HTTP fase 8 | 404 bestået |
| HTTP fase 9 | 53 bestået |
| JavaScript | Syntaks, 12 grid- og 8 uploadkontroller bestået |
| Chrome-layout | 160 sidevisninger bestået |
| Chrome-interaktion | 11 kontroller bestået |
| Simuleret databaseudfald | Designet 500, uden tekniske detaljer |

HTTP-kontrollerne omfatter login, begrænsning, reset, CSRF, roller, kundeadskillelse, moduler, preview, målere, godkendelse, uploads, deling, analyser, brand og beskeder. De nye fejltests dækker 404, 405, 419, 413, exception og fatal-fejl. Delvist output og private fejldetaljer er ikke med i produktionens svar. Cache-policy, CSP, nosniff, frame- og referrerbeskyttelse kontrolleres på fejlsiderne.

Chrome-kontrollen er kørt med 320, 390, 768 og 1440 pixels på kundens moduler, adminens hovedsider/formularer, tomme kundesider, login og glemt adgangskode. Alle sider svarer med 200, indlæser skrifttyperne, har korrekt hovedindhold og danske dokumenter, labels og alt-tekster. Ingen vandret side-overløb eller JavaScript-exceptions blev fundet. Kalenderen ruller vandret i sin egen fokuserbare region som tiltænkt.

Interaktionstestene kontrollerer mobilmenu med Enter/Tab/Escape, tilbageført fokus, aktivt modul på underside, springlink, navigation uden JavaScript, fokus på valideringsfejl og den designede serverfejl. Testværktøjets første Enter-simulering manglede tekstfeltet i Chrome DevTools-protokollen; det blev rettet, og hele browserkontrollen blev gentaget og bestod.

## Screenshots

Screenshots er visuelt gennemgået og viser kun fiktive data:

- [Kundens mobiloverblik](screenshots/phase9-client-mobile.png)
- [Admin-dashboard på desktop](screenshots/phase9-admin-desktop.png)
- [Serverfejl på mobil](screenshots/phase9-server-error-mobile.png)

## Resterende miljøkontrol

MAMP/Apache, one.coms .htaccess-/document-root-regler, HTTPS og Secure-cookies over faktisk TLS skal kontrolleres ved opsætning. Reelle mailadresser, maillevering og webhotellets uploadgrænser er ikke testet. Der er ikke testet med Safari, VoiceOver eller fysiske telefoner. Chrome-kontrollen er headless med emulerede skærmstørrelser og reelle browser-/tastaturhændelser. PHP 8.1 er målplatform, men runtime-testen i denne fase er kørt med den installerede PHP 8.5.12.

Der er ingen migration 009. Fra fase 8 uploades kun opdateret kode, mens den eksisterende config, database og private uploads bevares. Se README for ibrugtagningslisten.
