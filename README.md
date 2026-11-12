# MA Design & Marketing – hjemmeside

Hjemmesiden og prisberegneren ligger i denne mappe. Kundeportalen har sin egen [vejledning](kundeportal/README.md).

## Aktiver e-mail fra prisberegneren

PHP 8.1+ med OpenSSL kræves. PHPMailer er allerede installeret manuelt i `private/vendor/phpmailer/src/` med `PHPMailer.php`, `SMTP.php` og `Exception.php`; upload mappen samlet. Hverken Composer eller et build-trin er nødvendigt på one.com. Ved geninstallation kopieres de tre klasser og LICENSE fra [det officielle release](https://github.com/PHPMailer/PHPMailer/releases/tag/v7.2.0) til samme placering.

1. Åbn `private/config.php`. Hvis filen ikke findes, kopiér `private/config.example.php` til `private/config.php`.
2. Indsæt mailkontoens adgangskode i `smtp.password`. Brugernavnet er `info@ma-designmarketing.dk`, host er `send.one.com`, og porten er `465`. Forbindelsen bruger SSL/TLS med certifikatkontrol.
3. Upload `social-media-management.php`, `api/`, `private/`, `js/inquiry.js` og den opdaterede `css/style.css` via SFTP. Upload også skjulte `.htaccess`-filer. `private/config.php` er ignoreret af Git og skal derfor sættes op særskilt på webhotellet.
4. Kontrollér, at `private/storage/` kan skrives af PHP, og at et direkte besøg på `/private/config.php` giver 403. `private/.htaccess` beskytter hele mappen, også logfiler og biblioteket. Undlad at fjerne denne fil.
5. Genindlæs uden cache, send en test via beregneren, og kontrollér indbakken/spam hos `info@ma-designmarketing.dk`. Svar på mailen: Reply-To skal være kundens adresse.

Den lokale config-fil er oprettet, men adgangskoden er **ikke udfyldt**. Der er ikke uploadet filer eller sendt produktionsmails som led i implementeringen. Skriv adgangskoden direkte i den lokale/serverens config – ikke i JavaScript eller Git.

## Lokal brug

Brug MAMP med projektmappen som document root, og åbn `/social-media-management.php` via MAMP-adressen. PhpStorms almindelige HTML-preview udfører ikke PHP.

Alternativt kan PHPs udviklingsserver bruges fra projektmappen:

```sh
php -S localhost:8001 -t . tests/website-router.php
```

Åbn `http://localhost:8001/social-media-management.php`. Routeren beskytter de private mapper lokalt, hvor `.htaccess` ellers ikke bruges. Port 8001 er adskilt fra kundeportalens lokale port 8000. En lokal afsendelse til one.com kræver også de korrekte SMTP-oplysninger; en tom adgangskode giver en venlig fejl og sender ingen mail.

## Spambeskyttelse og samtykke

Formularen kræver samtykke til kontakt og mindst cirka tre sekunder fra sidens indlæsning. Den skjulte honeypot, serverregistreret formular-id og en IP-grænse på fem afsendelsesforsøg pr. time beskytter mod spam uden CAPTCHA. Kontaktoplysninger gemmes ikke i en database eller i applikationens filer; de sendes kun pr. e-mail. Session og rate-filer indeholder kun sikkerhedsmetadata.

Linket `privatlivspolitik.html` er en pladsholder, som skal pege på den rigtige privatlivspolitik, når siden findes.

## Test

Vent mindst tre sekunder, udfyld formularen og samtykket, og send. Kontrollér mailens valg/pris, Reply-To og bekræftelsen. Prøv også manglende samtykke, ugyldig e-mail og afsendelse før tre sekunder: ingen mail må sendes. Sjette valide forsøg fra samme IP inden for en time afvises. Endpointet returnerer JSON med `success` og `message`, også ved fejl.

```sh
php tests/inquiry.php
```

Læs [funktion, test og fejlsøgning](docs/prisberegner-mail.md). Der er ingen databaseændringer.
