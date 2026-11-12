# Prisberegner: Send forespørgsel

## Implementering

Den eksisterende beregner er i `social-media-management.php`. Den tidligere `mail()`-blok er erstattet med én fælles SMTP-afsendelse, brugt af både fetch-endpointet `api/send-forespoergsel.php` og almindelig POST uden JavaScript.

Feltnavne og id'er er bevaret: `opslag`, `stories`, `shoot`, `navn`, `virksomhed`, `email`, `telefon`, `profil`, `besked`, `samtykke`, `website`. Opslag/stories er fortsat **positioner 0–4 i de eksisterende valglister**, ikke frie antal. E-mailen viser de faktiske antal.

De eksisterende priser, valglister og PHP-beregning er flyttet uændret til `private/calculator.php`, så siden og endpointet bruger samme kilde. JavaScript-beregningen er bevaret og opdaterer også det skjulte felt `vist_pris`. Serveren kontrollerer, at den viste pris er et heltal og præcis matcher valgene. Mailen mærker beløbet **Vejledende pris vist til kunden**, pr. måned ekskl. moms. Tilkøb efter behov nævnes som separat prissætning.

PHPMailer 7.2.0 er manuelt inkluderet fra det officielle release under `private/vendor/phpmailer/`. Den bruger SMTP AUTH og SSL/TLS på port 465 med normal certifikatkontrol; debugoutput er slået fra. From og modtager er altid `info@ma-designmarketing.dk`; kundens validerede mailadresse bruges kun som Reply-To. HTML og tekstalternativ indeholder kontaktfelter, valg, vist pris og tidspunkt i Europe/Copenhagen.

## Validering og sikkerhed

- Navn, virksomhed, gyldig e-mail og det eksisterende samtykke kræves både i browseren og på serveren.
- Strenge trimmes og valideres som UTF-8. Alle enkeltlinjefelter, inklusive navn og e-mail, afviser linjeskift og kontroltegn **før trim**. Besked tillader normale linjeskift. HTML-mailen escapes; tekstalternativet er ren tekst.
- Maksimum: navn/virksomhed 180 tegn, e-mail 254, telefon 50, profil 500 og besked 5.000. Arrays, ugyldige indeks, ugyldig shoot-værdi og ændret pris afvises. Uploads accepteres ikke; requestgrænsen er 64 KiB.
- Session/CSRF-token, SameSite=Lax og HttpOnly. Secure-cookie på HTTPS. Cross-site browserrequests afvises. Den eksisterende honeypot er bevaret.
- Maksimalt fem validerede afsendelsesforsøg pr. IP på én time, fælles på tværs af sessioner med fil-lås. IP lagres som hash i filnavnet; filen indeholder kun tidspunkter. SMTP-fejl tæller også som et forsøg.
- Config, logs og tredjepartskode beskyttes af `private/.htaccess`. Config og runtime-filer er ignoreret af Git. SMTP-adgangskoder, kontaktoplysninger og beskeder skrives ikke i applikationsloggen. SMTP-fejl logges kun med SMTP-statuskode og fejlklasse.

Et tilfældigt `_form_id` oprettes på hver formularside. Serveren gemmer udstedelsestidspunktet i sessionen og kræver mindst tre sekunder før afsendelse. Skjulte klienttidsstempler stoles ikke på. Flere faner har uafhængige tidspunkter; op til 20 formular-id'er beholdes. Browseren viser også en venlig besked ved for hurtig afsendelse.

Samtykket er påkrævet og har teksten “Jeg accepterer, at MA Design & Marketing kontakter mig om min forespørgsel” med et link til pladsholderen `privatlivspolitik.html`. Der er ingen databaseforbindelse i forespørgselsfunktionen, og kontaktfelter/beskeder skrives ikke til session eller rate-filer. Sessionen gemmer kun CSRF-token, formular-id/tidspunkt og eventuel succesmarkering ved fallback.

## API-svar

`api/send-forespoergsel.php` accepterer kun POST. Alle svar er JSON med en boolesk `success` og en dansk `message`. Valideringsfejl kan desuden indeholde `errors`, og tresekunderstjekket kan indeholde `retry_after`.

- 200: succes (eller skjult honeypot-afvisning uden mail).
- 403: ugyldigt session-/CSRF-/formular-id.
- 405: en anden metode end POST, med `Allow: POST`.
- 413: for stor request eller upload.
- 422: ugyldige felter eller manglende samtykke.
- 429: for hurtig afsendelse eller fem forsøg pr. time, med `Retry-After`.
- 503: konfigurations-/SMTP-/serverfejl med en generisk besked. Tekniske detaljer vises ikke for kunden.

## Frontend

Fetch sender FormData til endpointet på samme origin. Knappen viser Sender… og deaktiveres under afsendelsen; gentagne submit-events ignoreres. Ved succes vises en dansk bekræftelse, og kun kontaktfelter, honeypot og samtykke nulstilles. Beregnerens valg og pris beholdes. Ved validerings-/netværks-/SMTP-fejl beholdes felterne, og knappen aktiveres igen. Feltfejl vises med aria-invalid og tilknyttet tekst. Statusboksen bruger sidens skrifttype og de ønskede brandfarver.

Uden JavaScript bruger formularen samme servervalidering og SMTP-afsendelse med Post/Redirect/Get ved succes. Hvis man ændrer skyderne uden JavaScript, kræver den opdaterede serverpris en ny bekræftelse, før mailen sendes, så mailen ikke indeholder en pris, kunden aldrig har set.

## Testet 12. november 2026

Der er brugt en isoleret kopi, fiktive kontakter og en lokal TLS-SMTP-server med testcertifikat. Ingen rigtige mails er sendt til one.com.

- `php tests/inquiry.php`: 102 kontroller, inklusive alle 75 kombinationer af eksisterende beregnervalg, arrays, længdegrænser, linjeskift, priser, HTML-escaping, tekstalternativ, dansk emne og tidszone.
- 45 HTTP/SMTP-kontroller: rigtig PHPMailer-overførsel over TLS, From/To/Reply-To, Unicode-emne, begge maildele, servervalidering, CSRF, honeypot, rate limit, fejl ved tom/forkert adgangskode, ingen følsomme logdata, requeststørrelse og fallback uden JavaScript. Tresekunderstjekket, forfalsket klienttid, ukendt formular-id, rate-grænsen på tværs af sessioner, 30-minuttersgrænsen og udløb efter én time er kontrolleret.
- 16 browserkontroller: eksisterende prisopdatering, Sender…, dobbelt-submit, succes uden reload, nulstilling af kontaktfelter, bevarede beregnervalg, SMTP-/netværks-/feltfejl, dansk klientvalidering, blokering før tre sekunder, præcis samtykketekst/link og visning ved 390/768/1440 px. Ingen JavaScript-fejl.
- Fire kontroller mod separat lokal Apache: `.htaccess` giver 403 for config, config-eksempel og bibliotek, mens offentlig CSS giver 200.
- `php -l` på alle tilføjede/ændrede PHP-filer samt `node --check js/inquiry.js`: bestået.

## Kort test efter upload

1. Vælg opslag/stories og hvert billede/video-valg. Kontrollér pris og antal i modtaget mail.
2. Send med danske tegn, telefon, profil og en flerlinjet besked. Kontrollér emne, HTML, tekstalternativ, tidspunkt og Reply-To.
3. Prøv tomt navn, ugyldig mail, manglende samtykke og afsendelse inden for tre sekunder. Intet må sendes. Efter fem valide forsøg fra samme IP inden for en time skal næste afvises, også i en ny session.
4. Ved succes skal kontaktfelter være tomme, mens beregnervalg bevares. Dobbeltklik må ikke sende to gange.
5. Kontrollér fejlflow med en bevidst forkert SMTP-adgangskode i **testmiljøet**: ingen succesbesked, felterne beholdes. Gendan adgangskoden bagefter.
6. Kontrollér 403 på `/private/config.php` og mobilvisningen.

## Fejlsøgning

- **503 med configuration_incomplete i private/storage/php.log:** udfyld SMTP-adgangskoden i `private/config.php`.
- **SMTP-kode 535:** kontrollér mailkontoens brugernavn og adgangskode.
- **SMTP-kode 0/forbindelsesfejl:** kontrollér host, port og certifikat/CA-konfiguration på PHP-serveren. Slå ikke TLS-certifikatkontrol fra.
- **429:** vent til der er gået cirka tre sekunder fra sidens indlæsning, eller op til én time efter fem gentagne afsendelsesforsøg. `Retry-After` angiver ventetiden i sekunder. I et isoleret lokalt testmiljø kan egne `private/storage/rate-*.json` slettes før en ny test.
- **403 fra endpointet:** genindlæs formularsiden for et gyldigt session-/CSRF-token.
- **PHP vises som tekst eller formularen findes ikke i preview:** brug MAMP eller den lokale PHP-server, ikke et statisk HTML-preview.

Standardkonfigurationen følger den ønskede `send.one.com:465`. one.com beskriver også `mailout.one.com` til hjemmesider på deres webhoteller; ved en hostspecifik afvisning bør indstillingen afklares med one.com og ændres i config, ikke i frontend.

Kilder: [PHPMailer-installation](https://github.com/PHPMailer/PHPMailer#installation), [PHPMailer 7.2.0](https://github.com/PHPMailer/PHPMailer/releases/tag/v7.2.0), [one.com SMTP-indstillinger](https://help.one.com/hc/da/articles/115005594305-Kan-jeg-bruge-jeres-SMTP-server).
