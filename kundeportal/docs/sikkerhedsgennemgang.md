# Sikkerhedsgennemgang · fase 9

Gennemgået lokalt den 12. november 2026. Kontrollerne omfatter kodegennemgang og automatiske tests mod fiktive data. Den oprindelige config og database er ikke ændret.

| Område | Gennemgang og kontrol |
| --- | --- |
| SQL | PDO native prepared statements. Dynamiske tabel-/kolonnenavne kommer fra interne allowlists/modelkonstanter; brugerværdier bindes. |
| Roller og ejerskab | Admin-ruter kræver admin; kunder bruger sessionens company_id. Kundeforespørgsler og relaterede filer/opslag kontrolleres i korrekt virksomhed. Direkte og ændrede URL'er testes. |
| Moduler | Aktive moduler kontrolleres på serveren, også ved direkte URL og download. |
| Preview | Global skriveblokering, bevaret adminidentitet og valgte kundes data. Ingen læsestatus eller mail-/godkendelsesautomatik i preview. |
| Login og konti | Password hash/verify, minimumslængde, tvunget skift af seed-koder, begrænsning efter fem fejlforsøg, session versionskontrol og aktive brugere/virksomheder. |
| Reset | Tilfældig engangstoken, kun hash i DB, udløb og ugyldiggørelse ved brug/kodeskift. |
| Session | HttpOnly, SameSite=Lax, Secure i offentlige miljøer, id-skift ved login/logout og otte timers inaktivitet. Offentlig HTTP-base-URL eller fravalg af Secure afvises af config. |
| CSRF | Alle POST-handlinger kontrolleres før routing. Logout bruger POST. Manglende token og preview-skrivning testes. |
| Output | Dynamiske tekster escapes. Pillarfarver valideres som hex; filnavne kan ikke injicere markup eller headers. |
| Upload | Server-MIME, endelse, billedvalidering, størrelses-/antalgrænser, tilfældige navne, uploadkontrol, privat storage og rollback af DB/filer ved fejl. Contentupload er admin-only; kundens upload er kun beskedvedhæftning. |
| Download | Ejerskab, modul og deling kontrolleres før streaming. Private beskedfiler gives kun via kontakttrådens adgang. Symlinks/stier, MIME, range og HEAD håndteres i eksisterende filcontroller. |
| Mail | Én Mailer, UTF-8/base64-emner. Notifikationskøer/låse og retry bevares. Beskedmails indeholder ikke privat tekst eller filer. Ingen rigtige mails i testen. |
| Fejl og headers | Ingen caching, nosniff, framebeskyttelse, referrer-policy og CSP gælder også ved serverfejl. 405 sender Allow. Delvist skabelonoutput fjernes, og produktion viser kun dansk fejl/reference. |
| Apache/private filer | Beskyttende .htaccess-filer og public document root er gennemgået. Faktisk Apache/one.com-afvisning skal stadig kontrolleres efter upload. |

Fase 9 har forbedret den centrale fejlvisning, inklusive exception/fatal-fejl og manglende databaseforbindelse. Der er ikke ændret på rettigheder, moduler eller gemte kundeoplysninger under opgraderingen. Regressionstestene for login, konti, ejerskab, preview, uploads og samtlige moduler består.

Dette er den lokale kode-/testgennemgang. HTTPS-opsætning, webhotellets Apache-regler, reelle mailadresser, adgang til server/backups og de faktiske driftstilladelser kan først kontrolleres i det miljø, der sættes i drift. Se README for ibrugtagningslisten og `fase-9-test.md` for resultater og begrænsninger.
