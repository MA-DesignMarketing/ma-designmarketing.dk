# MA Design & Marketing – hjemmeside og forespørgsler

Prisberegnerens felter, validering, prisvisning og takkebesked er bevaret. PHP sender gyldige forespørgsler til kundeportalen, som gemmer dem under **Forespørgsler** i admin og sender en notifikation. Priserne er **325 kr. pr. opslag, 200 kr. pr. story og 3.000 kr. for månedligt shoot** begge steder.

Hvis portalens kald fejler eller tager mere end fem sekunder, sendes en direkte fallbackmail med PHP `mail()`. Der bruges ikke længere SMTP/PHPMailer til denne formular, og den tidligere `private/config.php` skal ikke udfyldes til dette flow. Både notifikation og fallback bruger `info@ma-designmarketing.dk` som afsender og kundens adresse som Reply-To.

## Opsætning

PHP 8.1+ med cURL kræves på hjemmesiden. Portalen bruger sin eksisterende MariaDB/PDO-opsætning.

1. Importér portalens migration **011** i eksisterende databaser efter 010; nulstil ikke databasen. Se [portalens README](kundeportal/README.md#forespørgsler-fra-prisberegneren--migration-011).
2. Kopiér `config/forespoergsel-config.example.php` til `config/forespoergsel-config.php` på hjemmesiden. Udfyld portalens base-URL, en tilfældig hemmelig nøgle på mindst 32 tegn og timeout 5.
3. Sæt **samme nøgle** i `lead_api_secret` i `kundeportal/config/config.php`. Brug `lead_pricing` med 325/200/3000 og `lead_retention_months=12`.
4. På one.com bruges `portal_url=https://kundeportal.ma-designmarketing.dk`, hjemmesidens `mail_mode=mail` og portalens `mail_transport=mail`. `base_url`, database og øvrige portalværdier bevares for miljøet.
5. Upload de ændrede portal-filer og hjemmesidens `private/`, `api/`, `config/`, `storage/` og `tests/website-router.php`. Bevar eksisterende rigtige configs. Upload også skjulte `.htaccess`-filer. `config/forespoergsel-config.php` og portalens `config.php` er ignoreret af Git og skal overføres særskilt.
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
- Hjemmeside: `http://localhost:8001/social-media-management.php`.
- Hjemmesidens lokale config: `portal_url=http://localhost:8000`, `mail_mode=log`.
- Portalens lokale config: `base_url=http://localhost:8000`, `session_secure=false`, `mail_transport=log`.
- Notifikationer: `kundeportal/storage/logs/local-mail.eml`.
- Fallbackmails: `storage/logs/website-mail.eml`.

Lokalt sendes ingen mails. PhpStorms statiske HTML-preview udfører ikke PHP. Brug de to servere ovenfor, så server-til-server-kaldet kører mellem to forskellige PHP-processer.

## Test

Vent mindst tre sekunder, udfyld formularen og samtykket, og send. Kontrollér pris/valg i admin og i portalens mail-log. Stop derefter **kun portalens terminal** med Ctrl+C, send igen med hjemmesiden fortsat kørende, og kontrollér samme takkebesked samt fallbackens mail-log. Start portalen igen bagefter.

Afprøv også manglende felter, forkert hemmelig nøgle, tre forespørgsler pr. mailadresse pr. døgn, ti i alt pr. time, Opret som kunde, statushistorik og sletning. Hjemmesidens eksisterende fem forsøg pr. IP pr. time gælder stadig. Tabt slettes ved næste oprydning; Ny/Kontaktet slettes efter 12 måneder uden ændringer. Linket `privatlivspolitik.html` er fortsat en pladsholder.

Se [detaljer, migrationskommandoer og testresultater](kundeportal/docs/forespoergsler-011.md).
