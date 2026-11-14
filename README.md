# MA Design & Marketing – hjemmeside og forespørgsler

## Første launch på one.com – uden testdata

Brug den rene `launch/`-pakke og [den præcise upload-/launchvejledning](docs/launch.md). Importér kun det samlede `schema.sql` i en **tom live-database**; det indeholder alle tabeller og registrerer migration 003–013. **Seed må aldrig køres på live.** Lokale filer og databasen er bevaret. Pakken har tomme beskyttede storage-mapper; produktionsconfigs udfyldes særskilt fra .example-filerne. Instruktioner længere nede om seed og MAMP gælder kun lokal/test.

Generér dit eget admin-hash lokalt fra hjemmesidens rod:

```sh
php kundeportal/bin/hash-password.php
```

Kør præcis denne SQL i phpMyAdmin på live, efter schema-import. Erstat kun pladsholderen med hele hashet:

```sql
INSERT INTO users (
    company_id, role, name, email, password_hash,
    active, must_change_password, session_version
) VALUES (
    NULL, 'admin', 'Emma', 'info@ma-designmarketing.dk',
    '$2y$12$QVdMftVgKH1N2yyu6w8gguUMpI.bTprZdk.z8cOJsodEg1f.y/MSy',
    1, 0, 1
);
```

Admin hedder Emma og logger ind med info@ma-designmarketing.dk og den adgangskode, du valgte lokalt. Der oprettes ingen testkonti eller kunder. Scriptet skal ikke uploades.

---

På `prisberegner.php` kan kunden vælge Social Media Management, Content Creation eller Grafisk design. De tre beregnere deler kontaktformular og takkeboks. PHP sender gyldige forespørgsler til kundeportalen, som gemmer dem under **Forespørgsler** og sender en notifikation. Social Media-priserne er fortsat **325 kr. pr. opslag, 200 kr. pr. story og 3.000 kr. for månedligt shoot**.

Hvis portalens kald fejler eller tager mere end fem sekunder, sendes en direkte fallbackmail med PHP `mail()`. Der bruges ikke længere SMTP/PHPMailer til denne formular, og den tidligere `private/config.php` skal ikke udfyldes til dette flow. Både notifikation og fallback bruger `info@ma-designmarketing.dk` som afsender og kundens adresse som Reply-To.

## Opsætning

PHP 8.1+ med cURL kræves på hjemmesiden. Portalen bruger sin eksisterende MariaDB/PDO-opsætning.

1. Eksisterende databaser skal have migrationerne til og med **013** i rækkefølge; nulstil ikke databasen. Den nye ændring er `kundeportal/database/migrations/013_multi_service_inquiries.sql` efter 012. Se vejledningen nederst.
2. Kopiér `config/forespoergsel-config.example.php` til `config/forespoergsel-config.php` på hjemmesiden. Udfyld portalens base-URL, en tilfældig hemmelig nøgle på mindst 32 tegn og timeout 5.
3. Sæt **samme nøgle** i `lead_api_secret` i `kundeportal/config/config.php`. Bevar `lead_retention_months=12`. Priserne ligger nu i `config/priser.php` på hjemmesiden og spejles i `kundeportal/config/priser.php`. Portalens valgfrie `calculator_pricing` kan indlæse denne fil, som vist i `config.example.php`; ældre configs bruger automatisk den nye prisfil. Den tidligere `lead_pricing` anvendes ikke længere.
4. På one.com bruges `portal_url=https://kundeportal.ma-designmarketing.dk`, hjemmesidens `mail_mode=mail` og portalens `mail_transport=mail`. `base_url`, database og øvrige portalværdier bevares for miljøet.
5. Upload de ændrede portal-filer og hjemmesidens `private/`, `api/`, `config/`, `storage/` og `tests/website-router.php`. Bevar eksisterende rigtige configs. Upload også `prisberegner.php`, redirect-filen `social-media-management.php`, `index.html`, de ændrede CSS/JS-filer og skjulte `.htaccess`-filer. `config/forespoergsel-config.php` og portalens `config.php` er ignoreret af Git og skal overføres særskilt.
6. Sørg for, at `storage/logs` og de eksisterende private lagermapper kan skrives af PHP. Direkte HTTP-adgang til config/storage skal give 403. Kontrollér derefter, at en test både findes i admin og giver en mail – en fallbackmail alene betyder, at portalkaldet skal undersøges.

En nøgle kan genereres lokalt med `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'`. Indsæt den privat i begge configs, ikke i JavaScript eller Git. **De lokale configs er allerede oprettet med samme nøgle, lokale adresser og mail-logning.** Intet er uploadet til one.com.

## Lokal start

Kør fra denne projektmappe i hver sit terminalvindue:

```sh
bash kundeportal/bin/start-local.sh
```

```sh
bash bin-start-website.sh
```

- Portal: `http://localhost:8000/admin/forespoergsler`.
- Hjemmeside: `http://localhost:8001/prisberegner.php`.
- Hjemmesidens lokale config: `portal_url=http://localhost:8000`, `mail_mode=log`.
- Portalens lokale config: `base_url=http://localhost:8000`, `session_secure=false`, `mail_transport=log`.
- Notifikationer: `kundeportal/storage/logs/local-mail.eml`.
- Fallbackmails: `storage/logs/website-mail.eml`.

Lokalt sendes ingen mails. PhpStorms statiske HTML-preview udfører ikke PHP. Brug de to servere ovenfor, så server-til-server-kaldet kører mellem to forskellige PHP-processer.

## Test

Vent mindst tre sekunder, udfyld formularen og samtykket, og send. Kontrollér pris/valg i admin og i portalens mail-log. Stop derefter **kun portalens terminal** med Ctrl+C, send igen med hjemmesiden fortsat kørende, og kontrollér samme takkebesked samt fallbackens mail-log. Start portalen igen bagefter.

Afprøv også manglende felter, forkert hemmelig nøgle, tre forespørgsler pr. mailadresse pr. døgn, ti i alt pr. time, Opret som kunde, statushistorik og sletning. Hjemmesidens eksisterende fem forsøg pr. IP pr. time gælder stadig. Tabt slettes ved næste oprydning; Ny/Kontaktet slettes efter 12 måneder uden ændringer. Linket `privatlivspolitik.html` er fortsat en pladsholder.

Se [detaljer, migrationskommandoer og testresultater](kundeportal/docs/forespoergsler-011.md).


## Tre beregnere · migration 013

Direkte links (virker også uden JavaScript):

- `prisberegner.php?service=social-media`
- `prisberegner.php?service=content-creation`
- `prisberegner.php?service=grafisk-design`

Den tidligere `social-media-management.php` svarer **301** til `prisberegner.php?service=social-media`. JavaScript skifter beregner på samme side og opdaterer URL'en; kontaktfelter bevares. Uden JavaScript skifter servicelinkene side, og knappen **Opdatér pris** i prisboksen opdaterer valgene uden afsendelse. Kontaktformularen indsender kun den aktive services valg. Der bruges fortsat CSRF, honeypot, mindst tre sekunders ventetid og eksisterende rate limiting. Efter succes vises kun takkeboksen via en GET; almindelig POST bruger 303, mens fetch-afsendelse navigerer til samme GET-adresse. Genindlæsning sender ikke igen.

Alle priser og valgmuligheder ligger i hjemmesidens beskyttede `config/priser.php` og portalens eget spejl `kundeportal/config/priser.php`. Hold dem ens ved prisændringer. Moms er 25 %. Content Creation tilbyder 2/3/4/5/6 timer til 3.500/5.500/7.500/9.000/11.000 kr. Klippekort tilbyder 5/10/15/20/25/30 timer til 3.000/5.800/8.400/10.800/13.000/15.000 kr. Hovedprisen er ekskl. moms; inkl. moms vises med to decimaler. Portalen beregner altid sin egen pris fra valg og egen konfiguration; indsendte totaler eller transportbeløb bruges ikke.

### Transport og postnumre

Transport bruger Haversine-afstand mellem postdistrikternes midtpunkter, jordradius 6.371 km, vejfaktor 1,3 og faktor 2 for tur/retur. Afrund til hele km, og beregn 250 kr. pr. påbegyndte 20 km. Startpostnummer 4652 giver 0 km/0 kr. og vises som Inkluderet. Eksempler med det leverede datasæt: 4600 → 31 km/500 kr.; 9990 → 735 km/9.250 kr.

De **1.089 postnumre** ligger lokalt i `private/data/postnumre.json` og `kundeportal/database/data/postnumre.json`. Begge filer skal uploades og være ens. Browseren får koordinaterne med selve siden; der bruges ingen geokodnings- eller kort-API under beregningen. Der sendes ingen kundeoplysninger til datakilden. Proveniens og hentetidspunkt står i mappernes README: [DAWA-kompatibelt udtræk fra companydata.dk](https://dawa.companydata.dk/), baseret på DAR via Datafordeleren, hentet 14. november 2026.

Et ukendt firecifret postnummer viser den ønskede tekst om at aftale transport i tilbuddet. **Et kendt dansk postnummer kræves for at sende**, som aftalt. Indtil da vises pakken alene og en tydelig note om, at transport endnu ikke er medregnet. Transporten er et estimat, og bro-/færgeafgift lægges oveni. Notifikation og admin-detalje minder om dette.

### Database og upload

**Den lokale database er allerede opdateret med 013 og backup. Kør ikke migrationen igen dér.** På en anden eksisterende installation, som allerede har migration 012, kør én gang fra webprojektets rod (tilpas databaseforbindelsen til miljøet):

```sh
mkdir -p kundeportal/storage/backups
mariadb-dump -h 127.0.0.1 -P 3306 -u kundeportal -p kundeportal > kundeportal/storage/backups/before-013.sql
mariadb -h 127.0.0.1 -P 3306 -u kundeportal -p kundeportal < kundeportal/database/migrations/013_multi_service_inquiries.sql
```

På one.com: eksportér databasen som backup i phpMyAdmin og importér migration 013 dér; ingen serverterminal er nødvendig. Upload kode, prisfiler og begge postnummerfiler samtidig med migreringen. Bevar hemmelige configs og storage. Migrationen flytter de gamle Social Media-valg til `details` (JSON), markerer dem som `social-media` og bevarer totaler, tidspunkter, noter, kundetilknytninger og historik. De gamle tre valgkolonner fjernes efter kopieringen. Der tilføjes transport_price, transport_km og postal_code. **Ingen nulstilling eller seed-import på eksisterende data.**

Ved en helt ny testdatabase importeres kun det opdaterede schema og seed, som nu har en forespørgsel pr. service; kør ikke migrationer bagefter.

I admin har Forespørgsler en servicekolonne og servicefilter, der kombineres med statusfiltret. Begge huskes i URL'en og fungerer som links uden JavaScript. En klippekort-forespørgsel foreslår ved Opret som kunde en valgfri, forhåndsafkrydset måler **Timer**, indtil opbrugt, med antal timer og timepris fra det gemte tilbudsestimat. Fjern fluebenet, hvis måleren ikke skal oprettes. Oprettelse, måler og kobling til Vundet sker i samme databasetransaktion.

### Testliste

```sh
php tests/inquiry.php
php tests/pricing.php
```

- Skift mellem tre services uden genindlæsning; kontaktfelterne skal blive stående. Genindlæs hvert direkte servicelink. Gentag med JavaScript slået fra og brug Opdatér pris.
- Prøv alle fem post-/story-niveauer, alle tre contentvalg, fem shoot-pakker og seks klippekort. Kontrollér beløb inkl. moms og klippekortets timepris.
- Content Creation: 4652 skal give Inkluderet/0 kr.; 4600 giver 500 kr.; 9990 giver 9.250 kr. Ukendt 0000 og et ikke-firecifret postnummer skal afvises før afsendelse.
- Send én forespørgsel af hver type og kontrollér service, valg, total, transport og mailindhold i portalens admin. Manipulér totalen i et API-kald til portalen: den gemte pris skal stadig være serverens beregnede pris.
- Kontrollér 301 fra den gamle side og de tre Beregn din pris-links på forsiden.
- Kontrollér Sender…, dobbeltklik, takkeboks, genindlæsning og formularværdier ved fejl. Stop portalen og kontrollér samme takkeboks via fallback-mailens lokale log.
- Kombinér service- og statusfilter i admin, genindlæs URL'en, og opret en klippekortkunde med måler. Kontrollér også fravalgt måler.

Automatiske kontroller er kørt i isolerede testkopier med mail-logning: 102 eksisterende formular-/mailtjek, 242 pris-/transport-/valideringstjek, 37 forespørgsels-domænetjek, 85 HTTP-/flowtjek og 104 browsertjek. Migration og nyinstallation er afprøvet separat, inklusive bevarelse af gamle tidspunkter og valg. Ingen testmails er sendt til rigtige modtagere.
