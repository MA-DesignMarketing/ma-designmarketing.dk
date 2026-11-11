# Fase 6 · Analyse

Testet lokalt den 11. november 2026. Ingen filer er uploadet til one.com, ingen produktionsdatabase er brugt, og ingen rigtige mails er sendt. Den oprindelige config.php er kontrolleret med SHA-256 og er uændret.

## Leverance

- Admin tilføjer Analyse som modul til relevante Social Media Management-kunder.
- Én samlet månedsanalyse pr. virksomhed, kladde/publicering og afpublicering.
- Alle ni nøgletal, udvikling i forhold til præcist forrige publicerede kalendermåned, engagement-rate og tre vurderinger.
- Op til tre forskellige egne udgivne topopslag fra måneden med adgangskontrollerede billeder.
- To inline SVG-grafer over 12 måneder med egne skalaer, huller ved manglende data og tilgængelig tabel.
- Versionskontrol beskytter mod overskrivning fra et forældet redigeringsvindue.

## Automatiske resultater

Testene er kørt mod en kopi i `/private/tmp/ma-portal-phase6-check/site` og særskilte MariaDB-testdatabaser med fiktivt seed og fiktive fixturebilleder.

| Kontrol | Resultat |
| --- | --- |
| PHP-syntaks, PHP 8.5.12 | 147 filer bestået |
| PHP-syntaks, PHP 8.3.28 | 147 filer bestået |
| Generelle sikkerhedstjek | 18 bestået |
| Database, fase 1 | 17 bestået |
| Fase 2 | 31 bestået |
| Fase 3 | 38 bestået |
| Fase 4 | 38 bestået |
| Fase 5 | 33 bestået |
| Fase 6 domæne/database | 29 bestået |
| Fase 6 HTTP | 80 bestået, gentaget efter sidste funktionelle ændring |
| Migration 006 | Kørt to gange; alle tre eksisterende analyser bevaret med version 1 |

Fase 6 tester nulværdier, stigning/fald, procent ved nulbaseline, engagement, ugyldige tal/arrays/måneder, tekstgrænse, duplikerede topopslag, kundeejerskab, kladdestatus og danske månedsgrænser for topopslag. Desuden oprettelse, publicering, afpublicering og afvisning af forældet version.

HTTP-testen kontrollerer admin- og kundeadgang, deaktiverede moduler, direkte links til kladder, escaping, CSRF, PRG, preview-skrivebeskyttelse, topbilleder med kun Analyse aktiveret og straksvirkende adgangsspærring ved deaktivering. Fase 5-testens første kørsel brugte CLI's standardgrænse for uploads; den blev gentaget og bestod med uploadgrænser svarende til testconfig.

## Afventer manuel kontrol

Visuel kontrol på desktop/mobil og med tastatur er ikke udført i en grafisk browser. Apache/.htaccess, MAMP, HTTPS og one.com skal kontrolleres i det faktiske miljø. Der er ingen ekstern API-integration; tallene indtastes manuelt i admin. Testene erstatter ikke kundens gennemgang af indhold og tal.

Importér migration 006 via phpMyAdmin efter backup af en eksisterende database. Fase 7 er ikke startet.
