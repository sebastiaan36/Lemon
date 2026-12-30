# Lemon Scented Tea

Laravel 13, Vue 3 met Inertia en Filament op `/admin`. De publieke site draait zonder SSR. De repository bevat de productiebuild in `public/build` en de gepubliceerde Filament-bestanden. Lever alle nieuwe bestanden en het bijbehorende manifest samen op.

## Controleren en bouwen

Gebruik PHP 8.4 of hoger met de extensies die Composer vereist, Composer 2 en Node 22.19 of hoger uit de 22-reeks. Gebruik voor ontwikkeling een eigen database en een lokale `.env` op basis van `.env.example`. Genereer alleen bij een nieuwe installatie een app-sleutel.

```sh
composer install
npm ci
npm run build
composer ci:check
composer audit --locked
npm audit
```

Draai de tests buiten productie. Controleer na de build ook nieuwe en verwijderde bestanden met `git status`. Vite laadt de HLS-speler dynamisch wanneer een video die nodig heeft.

## Livegang

1. Maak een herstelbare back-up van database, uploads en configuratie. Bewaar de vorige release. Controleer welke database en mediabibliotheek de actuele inhoud bevatten. Een lege installatie bevat niet de volledige site. Zet een eventuele SQLite-export eerst op een testomgeving over naar MySQL en controleer aantallen, UUID’s, JSON-velden en mediapaden.
2. Gebruik HTTPS, PHP-FPM, MySQL 8 met utf8mb4, GD of Imagick met WebP en bij voorkeur AVIF. Zet de documentroot op `public/`. Gebruik de meegeleverde Apache-regels of equivalente Nginx-regels. Sta geen PHP-uitvoering in uploads toe. Laat de webserver en PHP uploads van 256 MB verwerken. De standaardlimiet van het CMS is 128 MB per bestand.
3. Koppel de blijvende opslag met alle originelen, varianten en posters onder `storage/app/public`. Geef PHP schrijfrechten op `storage` en `bootstrap/cache`. Gebruik een aparte productieconfiguratie en bewaar de bestaande `APP_KEY` bij updates. Neem geen lokale `.env`, `public/hot` of lokale caches over.
4. Stel `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` met het HTTPS-domein, `SESSION_SECURE_COOKIE=true` en `INERTIA_SSR_ENABLED=false` in. Configureer MySQL, databasegestuurde sessies, cache en queue, de mailprovider voor wachtwoordherstel en een eigen `CURATOR_GLIDE_TOKEN`. Stel eventueel `GOOGLE_ANALYTICS_ID`, `GOOGLE_TAG_MANAGER_ID` en `BUNNY_CDN_URL` in.
5. Vul `BUNNY_STREAM_API_KEY`, `BUNNY_STREAM_LIBRARY_ID` en `BUNNY_STREAM_CDN_HOSTNAME` in voor de juiste bibliotheek. Controleer het toegestane domein en de webhook op `/webhooks/bunny-stream`. De geplande synchronisatie uploadt ook ontbrekende video's. Controleer de bibliotheek en bestaande koppelingen vóór het starten van de scheduler om dubbele uploads te voorkomen.
6. Voer vanuit de nieuwe release met de productieconfiguratie de volgende opdrachten uit. Maak de opslaglink alleen aan als deze ontbreekt. Controleer bij een bestaande link of hij naar de juiste opslag wijst.

```sh
composer install --no-dev --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
php artisan migrate --force
php artisan storage:link
php artisan optimize
php artisan schedule:list
php artisan site:check
```

Laat cron elke minuut vanuit de actieve release `php artisan schedule:run` uitvoeren. De scheduler verwerkt de databasequeue iedere minuut en synchroniseert Bunny iedere vijf minuten. Houd bij de eerste synchronisatie rekening met uploadtijd en verwerkingskosten.

## Vrijgave en herstel

- Herhaal `php artisan site:check` na de synchronisatie. De opdracht leest configuratie, build, accounts, publieke originelen en opgeslagen videostatussen. Bij een afwijking is de exitcode 1. De opdracht maakt geen verbinding met Bunny en controleert geen DNS, TLS, mailbezorging of cronuitvoering.
- Controleer de beheerderslijst. Elk account heeft toegang tot het CMS. Test inloggen, wachtwoordherstel, een upload en de mediakiezer.
- Test op het echte domein `/up`, home, cases, blog, vacatures, contact, een oude WordPress-link en een onbekend pad. Controleer op mobiel en desktop de daadwerkelijke videostreams, afbeeldingen, cookietoestemming en de netwerkbelasting. Controleer logs en mislukte taken.
- Houd de vorige assets beschikbaar voor open browsertabs. Schakel bij problemen terug naar de vorige release en vernieuw de caches. Herstel bij incompatibele schemawijzigingen de bijbehorende back-up na het veiligstellen van nieuwe gegevens. Controleer daarna opnieuw de site en scheduler.
