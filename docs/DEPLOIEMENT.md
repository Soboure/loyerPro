# Mise en production (VPS 2 vCPU / 4 Go, Ubuntu 24.04)

## 1. Serveur

- Paquets : Nginx, PHP 8.3+ FPM (extensions mysql, mbstring, intl, gd, zip, redis, bcmath), MySQL 8, Redis, Supervisor, Certbot, `mysql-client` (pour les sauvegardes).
- Code : `git clone`, `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`.
- `php artisan key:generate`, `php artisan migrate --force`, `php artisan storage:link`.
- Caches : `php artisan config:cache && php artisan route:cache && php artisan view:cache` (à relancer à chaque déploiement).

## 2. `.env` de production (valeurs à changer)

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://votre-domaine.bj
CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true

PAYMENTS_FAKE=false
PLATFORM_PAYMENT_PROVIDER=fedapay        # compte marchand LoyerPro (abonnements)
PLATFORM_PAYMENT_SECRET_KEY=...
PLATFORM_PAYMENT_PUBLIC_KEY=...
PLATFORM_PAYMENT_WEBHOOK_SECRET=...
PLATFORM_PAYMENT_SANDBOX=false

WHATSAPP_DRIVER=cloud
WHATSAPP_PHONE_NUMBER_ID=...
WHATSAPP_TOKEN=...                       # jeton permanent (utilisateur système)
WHATSAPP_APP_SECRET=...
WHATSAPP_VERIFY_TOKEN=...                # chaîne au choix, recopiée chez Meta

SMS_DRIVER=...                           # fournisseur SMS à brancher (voir App\Contracts\SmsSender)

RECEIPTS_DISK=s3                         # + AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, AWS_BUCKET, AWS_DEFAULT_REGION
BACKUP_DISKS=s3
BACKUP_ARCHIVE_PASSWORD=...              # sauvegardes chiffrées
BACKUP_MAIL_TO=vous@exemple.com
```

Le disque `s3` demande `composer require league/flysystem-aws-s3-v3`. Tout stockage compatible S3 convient (AWS, Backblaze B2, Cloudflare R2…).

## 3. Webhooks à déclarer

| Où | URL |
|---|---|
| FedaPay / KKiaPay du compte LoyerPro | `https://votre-domaine.bj/webhooks/abonnements` |
| FedaPay / KKiaPay de chaque propriétaire | affichée dans **Encaissement** (`/webhooks/paiements/{fournisseur}/{compte}`) |
| Meta (WhatsApp › Configuration) | `https://votre-domaine.bj/webhooks/whatsapp`, champs `messages` |

Les 8 modèles WhatsApp à soumettre sont listés dans le back-office (`/admin/modeles-whatsapp`) et dans `config/whatsapp.php`.

## 4. Processus permanents

Supervisor (`/etc/supervisor/conf.d/loyerpro.conf`) :

```
[program:loyerpro-queue]
command=php /var/www/loyerpro/artisan queue:work --sleep=3 --tries=3 --max-time=3600
user=www-data
numprocs=1
autostart=true
autorestart=true
stdout_logfile=/var/www/loyerpro/storage/logs/queue.log
```

Cron (`crontab -u www-data -e`) :

```
* * * * * cd /var/www/loyerpro && php artisan schedule:run >> /dev/null 2>&1
```

Après chaque déploiement : `php artisan queue:restart`.

## 5. HTTPS et Nginx

- `certbot --nginx -d votre-domaine.bj` (Let's Encrypt, renouvellement automatique).
- Racine Nginx : `/var/www/loyerpro/public`, `try_files $uri $uri/ /index.php?$query_string;`, redirection 80 → 443.
- L'application ajoute déjà les en-têtes de sécurité (HSTS en HTTPS, nosniff, X-Frame-Options, Referrer-Policy) et force les URL en `https` en production.

## 6. Sauvegardes et reprise

- Base sauvegardée chaque nuit à 2 h (`spatie/laravel-backup`), chiffrée, vers `BACKUP_DISKS`. Rétention : 7 jours, 4 semaines, 3 mois.
- Contrôle chaque matin (`backup:monitor`, alerte par e-mail).
- Une fois par mois : restaurer la dernière sauvegarde sur un serveur de test (`unzip`, puis `mysql loyerpro < db-dumps/mysql-loyerpro.sql`).

## 7. Avant le lancement

- Déclaration du traitement auprès de l'APDP (Bénin).
- CGU et politique de confidentialité.
- Grille tarifaire Meta pour le Bénin, à vérifier avant de fixer les prix.
- Créer le super-admin : `php artisan loyerpro:admin 01XXXXXXXX`.
