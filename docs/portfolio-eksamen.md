# Portfolio · Eksamensnoter til 1. semester

**Min åbning**  
Jeg har bygget en portfolio, hvor en mulig kunde kan finde et relevant projekt, se mine valg og kontakte mig. Jeg vil vise det ved at vælge Grafisk design, åbne Venstre-kandidat og gå videre til CarCoaters.

## A. Sådan hænger siderne sammen

Alle filstier herunder er fra `portfolio/`, medmindre andet er angivet.

```text
data/projects.php (kategorier og seks projekter)
├── index.php (oversigt)
│   └── includes/project-card.php (ét kort pr. projekt)
└── projekt.php?id=venstre-kandidat (én valgt case)
    └── includes/media/ (ét modul pr. resultatblok)

Begge sider bruger includes/
├── helpers.php (fælles funktioner)
├── head.php og header.php (metadata og menu)
└── contact.php og footer.php (formular og sidefod)
```

På forsiden gennemløber `foreach` alle seks projekter i `index.php:171–173`. På casesiden bruger jeg `id` fra URL'en som nøgle i arrayet i `projekt.php:6–13`. Skabelonen er den samme, men et andet id giver andre tekster og billeder. Et ukendt id giver HTTP 404.

**Vis det live** ved at sammenligne Hus & Have Avisens før/efter-billeder med Tina Laus tre opslag. Projektets data bestemmer, hvilket modul PHP henter. En tom resultatliste giver ingen tom sektion.

## B. Fra Figma til kode

- **Design tokens.** Jeg gav farverne navne i CSS. Den mørkeblå hedder `--pf-dark`, og den lyseblå hedder `--pf-accent`. Jeg genbruger de fælles skrifttyper og `.wrap` fra sitets `/css/style.css`.
- **Komponenter.** Projektkortet fra Figma blev til ét PHP-include. Jeg kan ændre kortets opbygning ét sted og se ændringen på alle seks kort.
- **Varianter.** Et valgt filter får `aria-pressed="true"`. JavaScript ændrer værdien, CSS viser flueben og blå baggrund, og skærmlæseren får besked om knappens tilstand. Se `index.php:158`, `assets/js/portfolio.js:57` og `assets/css/portfolio.css:317–319`.

## C. Teori jeg kan vise i koden

Linjerne gælder ved commit `3ebfc2a`. CSS og JS i tabellen betyder henholdsvis `assets/css/portfolio.css` og `assets/js/portfolio.js`.

| Begreb | Find det her | Sådan forklarer jeg det |
|---|---|---|
| Semantisk HTML | `includes/project-card.php:8` | Et kort er en selvstændig præsentation af en case. Derfor har jeg valgt et `article`. |
| Mobile-first og responsivt design | CSS 224–228 og 321–322 | Jeg starter med én kolonne. Fra 768 px får kortene to kolonner med den samme HTML. |
| CSS custom properties | CSS 7–9 og 27 | Jeg definerer den mørkeblå farve én gang og bruger `var(--pf-dark)` til bl.a. overskrifter. |
| DRY og genbrug | `includes/helpers.php:28` og `projekt.php:106–107, 125` | Jeg kalder `render_editorial()` med tre forskellige sæt tekster. Så skal jeg kun vedligeholde én HTML-struktur. |
| Progressive enhancement | `index.php:9–12, 164–166`, `includes/project-card.php:4–8` og JS 56–68 | PHP viser de rigtige kort allerede ved første besøg, og almindelige links virker uden JavaScript. Med JavaScript kan jeg skifte filter og opdatere URL'en uden at genindlæse siden. |
| Kontrast | CSS 332–333 | Fejlfarven har kontrast 7,92:1 på fersken og 9,26:1 på hvid. Den er læsbar på begge baggrunde. |
| Fokus | CSS 88–91 | Den mørkeblå ramme viser, hvor jeg er, når jeg tabber gennem siden. |
| Tastatur | JS 19–21 | Escape lukker menuen og giver fokus tilbage til burgerknappen. Så ved jeg, hvor jeg kan fortsætte. |
| WCAG 2.5.8 | CSS 34–46 | Udgangspunktet er 24 × 24 CSS-pixels eller tilstrækkelig afstand. Jeg giver selvstændige links mindst 24 px i højden og 44 px ved touch. Links i en sætning er undtaget. |
| WCAG 2.2.2 | JS 195–218 | Brugeren skal kunne styre længerevarende automatisk bevægelse. Banneret starter i ro, stopper når musen forlader det og har afspil/pause på små touchskærme. |
| WebP | `data/projects.php:19` | Et lettere cover betyder færre bytes at hente. Jeg har beholdt originalerne, fordi resten af sitet bruger dem. |
| Lazy loading | `includes/project-card.php:12` | Browseren kan vente med at hente billeder længere nede på siden, indtil brugeren nærmer sig dem. |
| Færre layoutskift | `projekt.php:76–78` | Med `width` og `height` kender browseren coverets proportioner, før det er hentet. Så kan den reservere plads. |
| Canonical | `projekt.php:19` og `includes/head.php:18–19` | Filteret ændrer navigationen, men casen er den samme. Derfor peger begge adresser på én foretrukken URL med projektets id. |
| Open Graph | `includes/head.php:20–26` | Jeg angiver titel, tekst og billede, så sociale medier kan vise den rigtige case, når nogen deler et link. |
| JSON-LD | `index.php:20–35, 78–80` | Jeg beskriver mig selv som en person med navn, job og virksomhed i et format, søgemaskiner kan læse. |
| Sikker tekst i HTML | `includes/helpers.php:19` | Funktionen `e()` bruger `htmlspecialchars()`, så fx tegnet `<` i kundens navn bliver vist som tekst og ikke starter et HTML-tag. |
| Tilladte medietyper | `projekt.php:114–119` | Jeg tjekker typen mod seks tilladte navne, før PHP inkluderer en fil. En ukendt type kan derfor ikke vælge en vilkårlig fil. |
| Adgangskontrol | `data/.htaccess:1` og `includes/.htaccess:1` | På Apache blokerer `Require all denied` direkte besøg i mapperne. PHP kan stadig læse filerne internt. |

## D. Sådan arbejdede jeg

Jeg brugte `AGENTS.md` i projektets rod til at afgrænse arbejdet og fastholde fælles regler om bl.a. mobile-first, dansk og PHP. Jeg gav Codex én opgave ad gangen med konkrete krav, bad om forklaringer og testede resultatet i browseren. Jeg stod selv for de visuelle sammenligninger med Figma.

Jeg arbejdede efter princippet ét commit pr. trin. Her er de 14 commits, der ændrer portfolio-mappen, fra `git log --oneline --reverse portfolio -- portfolio/`. Beskederne er forkortet. Der er ikke et særskilt trin 14 i denne liste.

```text
ae7c782 Oprettelse af struktur, header og helpers til portfolio
7894180 Typografi, links og knapper til portfolio. Tilføjer portfolioens egne stilarter oven på style.css
51d0c15 Oprettelse af header med burgermenu og footer som includes
5b27b83 Oprettelse af hero med CV-rækker og portræt
53f044b Projektdata og projektkort
9953ca7 Filterchips til portfolioen
b24b26b Kontaktsektion med formular
6217a98 Fælles projektskabelon til de 6 cases.
71ee5f9 Resultatet med medie-moduler
85d4ca8 Kundeanmeldelser og filterbevidst projektnavigation
7eba609 Trin 11: Værktøjsbanner med styret bevægelse
39b3ce2 Trin 12: Responsiv finpudsning og oprydning i CSS
5def91c WebP-billeder og SEO til portfolio
3ebfc2a Klar til upload og Portfolio i menuen
```

**Hvad viste mine tests?**

- axe-core fandt 0 fejl ved 390 og 1440 px på forsiden, seks cases og 404-siden. En automatisk test kan ikke alene bevise, at alt er tilgængeligt.
- Jeg testede også tastatur, burgermenu, filtre, dialog, formular og banner. Ved de testede bredder fra 320 til 1440 px var der ingen uønsket vandret rulning på siden.
- De 14 konverterede billeder gik fra ca. 11,3 til 1,2 MB. Med portrættet var det 11,37 til 1,32 MB, en besparelse på 88,4 %. Det er filstørrelse, ikke en måling af indlæsningstid.

## E. Begrænsninger og næste skridt

- **Indhold.** Et PHP-array er overskueligt til seks cases. Hvis flere skal redigere ofte, vil jeg overveje en database med en redigeringsflade.
- **URL'er.** Jeg kan bruge Apache-regler i `.htaccess` til fx `/portfolio/tina-lau/`. Jeg skal også opdatere canonical og viderestille gamle links.
- **Kontakt.** `mailto` kræver et opsat mailprogram. Brugeren skal selv sende mailen, og jeg kan ikke bekræfte leveringen. En serverløsning kræver bl.a. validering og spambeskyttelse.
- **Medier.** Jeg mangler resultatbilleder til Salon Auralilja og lodret indhold til Hair by Knop. Jeg skjuler sektionen, indtil materialet er klar.
- **Vedligeholdelse.** Header og footer er fælles i portfolioen. For at dele dem med resten af sitet skal jeg også tage stilling til, hvordan den statiske forside kan bruge PHP.
