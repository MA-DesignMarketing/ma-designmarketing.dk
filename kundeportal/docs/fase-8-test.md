# Fase 8 · Kontakt mig

Testet lokalt den 12. november 2026 med PHP 8.5.12 og en isoleret MariaDB-instans. Portal-kopi, sessioner, databasefiler, uploadede testfiler og mailopsamling ligger i `/private/tmp/ma-portal-phase8-check`. Der er kun brugt fiktive seed-data og fixturebilleder. Ingen rigtige mails er sendt, og intet er uploadet til one.com. Oprindelig config.php er kontrolleret med SHA-256 og er uændret. Den oprindelige database er ikke migreret under testen.

## Leverance

- Én samtale pr. virksomhed, kundens Kontakt mig og samlet admin-indbakke med ulæste tråde øverst.
- Send beskeder begge veje, med én valgfri sikker vedhæftning og obligatorisk beskedtekst.
- Private beskedfiler holdes ude af contentbank, brand og opslagsvælgere. Adgang kræver korrekt virksomhed og Kontakt-modul eller admin.
- Ulæste tællere i overblik/dashboard og læsestatus kun for viste beskeder. Preview er skrivebeskyttet og ændrer ikke læsestatus.
- 50 beskeder pr. side, ældre historik via link, nyeste besked nederst.
- Formularnøgle forhindrer dubletter ved gentagen indsendelse.
- Mailkø med 15 minutters retry, lås ved afsendelse og aktuelle modtageradresser. Al afsendelse går gennem den eksisterende Mailer. Mail indeholder kun link, ikke privat beskedtekst eller fil.
- Fast dansk svartidstekst og note om aldrig at dele adgangskoder og om Metas partneradgang.

## Automatiske resultater

| Kontrol | Resultat |
| --- | --- |
| PHP-syntaks, PHP 8.5.12 | 167 filer bestået |
| Generel sikkerhed | 18 bestået |
| Fase 1 database | 17 bestået |
| Fase 2 | 31 bestået |
| Fase 3 | 38 bestået |
| Fase 4 domæne | 38 bestået |
| Fase 5 domæne | 33 bestået |
| Fase 6 domæne | 29 bestået |
| Fase 7 domæne | 30 bestået |
| Fase 8 domæne/database | 26 bestået |
| Fase 8 HTTP | 404 kontroller bestået; gentaget på frisk database efter sidste kodeændring |
| Fase 4 HTTP-regression | 119 bestået |
| Fase 5 HTTP/upload-regression | 147 bestået |
| Fase 6 HTTP-regression | 80 bestået |
| Fase 7 HTTP-regression | 131 bestået |
| Migration 008 | To kørsler på samme database; tre beskeder og fire filer bevaret |
| Tvungen DB-fejl efter filflytning | Besked, mailkø og ny fil rullet tilbage; ingen rester på disk |

Domænetestene kontrollerer rolle-/kundeadgang, beskedvalidering, UTF-8, idempotens, mailretning, fejlet mail med efterfølgende retry, modulspærring, preview, læsestatus og sideinddeling. HTTP-testene kontrollerer også rigtig multipart-upload i den isolerede server, MIME/endelser, størrelsesgrænser, tomme beskeder, flere filer, filudlevering, byte-ranges, HEAD, CSRF, escaping, mailopsamling, modulændringer og de to rollers flows.

Til rollback-testen blev der midlertidigt oprettet en trigger, som afviste beskedindsættelse i den isolerede testdatabase efter upload. Svaret var den generiske danske fejlside; antal beskeder, filer, notifikationer og fysiske filer var uændret. Triggeren blev fjernet igen. Ingen produktionsdata var involveret.

## Manuel kontrol og installation

Visuel browserkontrol på desktop/mobil, tastatur og faktisk maillevering afventer. Brug kontrollisten i README. Apache/.htaccess, MAMP, HTTPS og one.com skal testes i det faktiske miljø. PHP 8.1-kompatibilitet er ikke runtime-testet i denne fase; syntaks og integration er kørt med den installerede PHP 8.5.12.

Tag backup og importér `database/migrations/008_messages.sql` via phpMyAdmin på en eksisterende fase 7-database. Importér ikke schema/seed over kundedata. Fase 9 er ikke startet.
