# Fase 7 · Brand

Testet lokalt den 11. november 2026. Testene brugte en separat portal-kopi i `/private/tmp/ma-portal-phase7-check/site`, særskilte MariaDB-testdatabaser med fiktivt seed og lokale fixturebilleder. Ingen filer er uploadet til one.com, og ingen rigtige mails er sendt. Portalens oprindelige config.php er kontrolleret med SHA-256 og er uændret. Den oprindelige database er ikke migreret under testen.

## Leverance

Admin kan redigere brandanalyse, konkurrentanalyse, målgruppe, tone of voice og gør/gør ikke. Personaer, content pillars og hashtag-sæt kan oprettes, redigeres og slettes. Pillars genbruges i contentplanen; sletning af en pillar med tilknyttede opslag eller hashtag-sæt afvises med en forklaring.

Brandmaterialer markeres enkeltvis blandt kundens filer. Ingen masseformular kan utilsigtet fjerne markeringer ved PHP-afkortning af mange felter. Markering deler ikke private mapper eller kladdeshootplaner. Kunden kan kun læse eget brand og hente egne delte brandfiler; Brand-modulet er tilstrækkeligt til download uden Content-modulet. Der er ingen ny upload-, kommentar- eller mailfunktion i denne fase.

Fælles versionskontrol og kundelås beskytter brandredigering mod forældede formularer. Alle nye POST-ruter bruger den eksisterende CSRF- og preview-beskyttelse og følger Post/Redirect/Get. Brugeren får danske fejltekster. Tekst escapes, og farver valideres som hex og vises med den eksisterende SVG-prik.

## Automatiske resultater

| Kontrol | Resultat |
| --- | --- |
| PHP-syntaks med PHP 8.5.12 | 158 filer bestået |
| PHP-syntaks med PHP 8.3.28 | 158 filer bestået |
| Generel sikkerhed | 18 bestået |
| Fase 1 database | 17 bestået |
| Fase 2 | 31 bestået |
| Fase 3 | 38 bestået |
| Fase 4 domæne | 38 bestået |
| Fase 5 domæne | 33 bestået |
| Fase 6 domæne | 29 bestået |
| Fase 7 domæne/database | 30 bestået |
| Fase 7 HTTP | 131 bestået |
| Fase 4 HTTP-regression | 119 bestået |
| Fase 6 HTTP-regression | 80 bestået |
| Migration 007 | To kørsler på samme database; begge eksisterende brandprofiler og deres tekster bevaret, version 1 |

Domænetestene dækker profilredigering, tekstgrænser, Unicode, ugyldige arrays, farver, rækkefølge, CRUD, tilknytninger, kundeejerskab, forældede versioner og filmarkering. HTTP-testen kontrollerer admin/kunde-roller, CSRF, PRG, escaped output, deling, download, tomme tilstande, modulskift og skrivebeskyttet preview. De tidligere HTTP-faser blev kørt på hver sin friske database.

## Manuel kontrol og installation

Visuel browserkontrol på desktop/mobil og med tastatur er ikke udført. Gennemgå kontrollisten i README. MAMP/Apache, HTTPS, .htaccess og one.com skal testes i det faktiske miljø.

Tag backup og importér `database/migrations/007_brand.sql` via phpMyAdmin på en eksisterende fase 6-database. Importér ikke schema eller seed over eksisterende kundedata. Fase 8 er ikke startet.
