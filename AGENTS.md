# Arbejdsregler for portfolioen

- Læg al ny kode i `/portfolio/`. Spørg mig først, før du ændrer filer uden for mappen. Du må aldrig ændre `kundeportal/`, `private/`, `config/` eller `launch/`.
- Genbrug `/css/style.css` til designvariabler, `.wrap`, `.btn`, header og footer. Skriv kun nye regler i `portfolio/assets/css/portfolio.css`. Arbejd mobile-first, og brug de ekstra farver `--pf-dark: #063959` og `--pf-accent: #93CFFA`.
- Start PHP-filer med `<?php` og `declare(strict_types=1);`. Brug bindestreger i sammensatte CSS-klassenavne som `.nav-links` og `.btn-primary`. Skriv kommentarer og tekster på dansk.
- Brug PHP uden framework, semantisk HTML5 og vanilla JavaScript. Brug ingen biblioteker eller build-værktøjer.
- Skriv al dynamisk tekst ud med `htmlspecialchars()`.
- Medtag Cookiebot-scriptet, fontene og favicon-linkene fra `index.html` i portfolioens `<head>`. Tilpas stierne til undermappen.
- Hold indholdet inden for 1120 px med `--wrap`. Test ved 390 px, 768 px og 1440 px.
- Forklar kort efter hver opgave, hvad du har lavet, hvilke filer du har ændret og hvorfor, så jeg kan forklare koden til eksamen.
- Lav aldrig git commit, git push eller skift branch. Det gør jeg selv.
