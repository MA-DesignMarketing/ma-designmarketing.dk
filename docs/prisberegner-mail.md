# Prisberegnerens afsendelse

Den aktuelle løsning sender server-til-server til kundeportalen og bruger PHP `mail()` som fallback. Den tidligere SMTP/PHPMailer-opsætning bruges ikke længere af denne formular.

Se hjemmesidens [README](../README.md) og den samlede [vejledning med migration og tests](../kundeportal/docs/forespoergsler-011.md).

De eksisterende felter, valglister, klient-/servervalidering, CSRF, tresekunderstjek, honeypot, fem forsøg pr. IP pr. time, JSON success/message og danske takkebeskeder er bevaret. Priserne er 325 kr. pr. opslag og 200 kr. pr. story, og begge servere genberegner prisen. Kontaktoplysninger gemmes nu i portalens database på den godkendte portalvej; ved fallback findes de kun i mailen. Lokalt logges mailindhold til adgangsbeskyttede filer, og ingen mails sendes ud.
