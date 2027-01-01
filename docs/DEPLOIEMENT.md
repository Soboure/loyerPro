# Mettre LoyerPro en ligne

Guide pas à pas, de zéro à `https://votre-domaine` avec mise à jour automatique à chaque fusion dans `main`.
Durée : environ 1 heure, plus l'attente du domaine (quelques minutes à quelques heures).

> Pour éviter d'administrer un serveur : [Laravel Cloud](LARAVEL-CLOUD.md).
>
> Pas encore de budget ? Mettez l'appli en ligne [depuis votre PC](EN-LIGNE-DEPUIS-MON-PC.md) (sans carte bancaire), ou sur le [serveur de test gratuit](SERVEUR-TEST-GRATUIT.md) Oracle Cloud (carte demandée).

Les fichiers serveur sont dans le dossier [`deploy/`](../deploy) :

| Fichier | Rôle |
|---|---|
| `deploy/scripts/install-server.sh` | installe tout le serveur en une commande (une seule fois) |
| `deploy/scripts/deploy.sh` | met à jour l'application (lancé par GitHub Actions) |
| `deploy/nginx/loyerpro.conf` | site Nginx |
| `deploy/php/loyerpro-fpm.conf` | PHP-FPM sous l'utilisateur `loyerpro` |
| `deploy/supervisor/loyerpro.conf` | file d'attente (WhatsApp, PDF…) toujours active |
| `deploy/cron/loyerpro` | planificateur (échéances, rappels, sauvegardes) |
| `.github/workflows/ci.yml` | tests à chaque PR, puis déploiement après fusion dans `main` |

---

## 0. Budget

| Poste | Choix conseillé | Prix (déc. 2026) |
|---|---|---|
| Serveur | **OVHcloud VPS-1** : 2 vCPU, 4 Go, 40 Go NVMe, datacenter en France | 4,57 € TTC / mois (≈ 3 000 FCFA) |
| Domaine | `.com` chez OVHcloud (même compte), ou `.bj` chez Afriregister | ≈ 10 à 15 € / an, ou ≈ 19,50 $ / an |
| Sauvegardes externes | Cloudflare R2 ou Backblaze B2 | gratuit jusqu'à 10 Go |
| HTTPS | Let's Encrypt | gratuit |

Pourquoi OVHcloud : entreprise française, interface en français, carte Visa/Mastercard ou PayPal acceptés, et la France est la meilleure position pour le Bénin (câbles sous-marins, environ 100 ms). Le cahier des charges demande 2 vCPU / 4 Go : c'est exactement le VPS-1.
Alternative : **Hetzner CX23** (2 vCPU, 4 Go, ≈ 6 € HT / mois, Allemagne/Finlande), souvent en rupture de stock en 2026.

---

## 1. Créer une clé SSH sur votre PC (Windows)

Dans PowerShell :

```powershell
ssh-keygen -t ed25519
# Appuyez sur Entrée 3 fois.
Get-Content $env:USERPROFILE\.ssh\id_ed25519.pub
```

Copiez la ligne affichée (elle commence par `ssh-ed25519`). C'est votre clé publique.

## 2. Commander le VPS

1. Sur ovhcloud.com : **VPS** › **VPS-1**.
2. Système : **Ubuntu 24.04**.
3. Localisation : **France** (Gravelines, Strasbourg ou Roubaix).
4. Collez votre clé SSH publique quand c'est proposé.
5. Payez. Vous recevez par e-mail **l'adresse IP** du serveur (ex. `51.75.12.34`) et le nom d'utilisateur (`ubuntu`).

## 3. Acheter le domaine et le faire pointer vers le serveur

1. Achetez le domaine (ex. `loyerpro.com`).
2. Dans la **zone DNS** du domaine, créez 2 enregistrements de type **A** :

| Type | Sous-domaine | Cible |
|---|---|---|
| A | *(vide, ou `@`)* | IP du VPS |
| A | `www` | IP du VPS |

3. Supprimez les anciens enregistrements A ou AAAA qui pointent ailleurs.
4. Vérifiez depuis PowerShell : `nslookup loyerpro.com` doit afficher l'IP du VPS. Cela peut prendre jusqu'à quelques heures.

## 4. Installer le serveur (une seule commande)

```powershell
ssh ubuntu@51.75.12.34
```

Puis, sur le serveur :

```bash
sudo -i
curl -fsSL https://raw.githubusercontent.com/Soboure/loyerPro/main/deploy/scripts/install-server.sh -o install.sh
bash install.sh loyerpro.com vous@exemple.com
```

Remplacez le domaine et l'e-mail par les vôtres. Comptez 10 à 15 minutes.
Le script installe Nginx, PHP 8.3, MySQL, Redis, Node 22, Composer, Supervisor, le pare-feu, crée la base de données et le `.env`, puis demande le certificat HTTPS si le domaine pointe déjà vers le serveur.

**À la fin, il affiche 3 choses à garder :**

- le **mot de passe des sauvegardes** : notez-le en lieu sûr, sans lui les sauvegardes sont illisibles ;
- les 3 **secrets GitHub** (étape 6) ;
- la commande HTTPS à relancer si le domaine n'était pas encore prêt :
  `certbot --nginx --redirect -m vous@exemple.com -d loyerpro.com -d www.loyerpro.com`

Le script peut être relancé sans danger s'il s'est arrêté en route.

## 5. Vérifier

1. Ouvrez `https://loyerpro.com` : la page de connexion s'affiche avec le cadenas.
2. Inscrivez-vous avec votre numéro. Tant qu'aucun fournisseur SMS n'est branché, le code OTP est écrit dans le journal :
   ```bash
   tail -n 50 /var/www/loyerpro/storage/logs/laravel-$(date +%F).log
   ```
3. Créez votre compte super-admin (back-office `/admin`) :
   ```bash
   sudo -u loyerpro php /var/www/loyerpro/artisan loyerpro:admin 01XXXXXXXX
   ```

> **Mode test** : à l'installation, l'OTP et WhatsApp sont écrits dans le journal et les paiements sont simulés (`SMS_DRIVER=log`, `WHATSAPP_DRIVER=log`, `PAYMENTS_FAKE=true`). Vous seul pouvez donc vous connecter. Passez en réel service par service (étape 7) avant d'inviter les propriétaires de la bêta.

## 6. Activer le déploiement automatique

Sur GitHub, dépôt **loyerPro** › **Settings** › **Secrets and variables** › **Actions** › **New repository secret**, créez :

| Nom | Valeur |
|---|---|
| `DEPLOY_HOST` | IP du VPS |
| `DEPLOY_USER` | `loyerpro` |
| `DEPLOY_SSH_KEY` | le bloc affiché par le script, de `-----BEGIN OPENSSH PRIVATE KEY-----` à `-----END OPENSSH PRIVATE KEY-----` inclus |

Ensuite, à chaque fusion dans `main` : GitHub lance les tests, puis, s'ils passent, exécute `deploy.sh` sur le serveur (maintenance de quelques secondes, migrations, caches, redémarrage de la file). Suivi dans l'onglet **Actions** du dépôt.

Mise à jour à la main si besoin :

```bash
sudo -u loyerpro bash /var/www/loyerpro/deploy/scripts/deploy.sh
```

## 7. Passer en réel, service par service

Modifiez le `.env` sur le serveur, puis rechargez les caches :

```bash
sudo -u loyerpro nano /var/www/loyerpro/.env
sudo -u loyerpro php /var/www/loyerpro/artisan optimize
sudo -u loyerpro php /var/www/loyerpro/artisan queue:restart
```

| Service | Variables | Où les obtenir |
|---|---|---|
| Sauvegardes externes (**à faire avant la bêta**) | `BACKUP_DISKS=s3`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_BUCKET`, `AWS_DEFAULT_REGION=auto`, `AWS_ENDPOINT`, `AWS_USE_PATH_STYLE_ENDPOINT=true` | Cloudflare R2 (« API token » du bucket, endpoint `https://<compte>.r2.cloudflarestorage.com`) ou Backblaze B2 |
| Quittances PDF hors serveur | `RECEIPTS_DISK=s3` (même bucket) | idem |
| Paiements des propriétaires | `PAYMENTS_FAKE=false` (chaque propriétaire saisit ses clés dans **Encaissement**) | FedaPay / KKiaPay |
| Abonnements LoyerPro | `PLATFORM_PAYMENT_PROVIDER`, `PLATFORM_PAYMENT_SECRET_KEY`, `PLATFORM_PAYMENT_PUBLIC_KEY`, `PLATFORM_PAYMENT_WEBHOOK_SECRET`, `PLATFORM_PAYMENT_SANDBOX=false` | votre compte marchand [SasPay](https://app.saspay.me) (`saspay`), FedaPay ou KKiaPay |
| WhatsApp | `WHATSAPP_DRIVER=cloud`, `WHATSAPP_PHONE_NUMBER_ID`, `WHATSAPP_TOKEN` (jeton permanent d'utilisateur système), `WHATSAPP_APP_SECRET`. `WHATSAPP_VERIFY_TOKEN` est déjà généré : recopiez-le chez Meta | Meta Business, 8 modèles à faire valider |
| SMS (OTP) | `SMS_DRIVER=beem`, `BEEM_SMS_USERNAME`, `BEEM_SMS_PASSWORD`, `BEEM_SMS_SENDER=LoyerPro` | [Beem Africa](https://login.beem.africa/), compte « Multicountry SMS » (port sortant 8443). Secours : [KYA SMS](https://app.kyasms.com/auth/signup/) avec `SMS_DRIVER=kya`, `KYA_SMS_API_KEY`, `KYA_SMS_SENDER`. Test : `php artisan loyerpro:sms 01XXXXXXXX` |
| E-mails d'alerte des sauvegardes | `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | Brevo, Mailjet… (offres gratuites) |

Testez une sauvegarde après avoir branché le stockage :

```bash
sudo -u loyerpro php /var/www/loyerpro/artisan backup:run --only-db
sudo -u loyerpro php /var/www/loyerpro/artisan backup:list
```

### Webhooks à déclarer

| Où | URL |
|---|---|
| SasPay (ou FedaPay / KKiaPay) du compte LoyerPro | `https://votre-domaine/webhooks/abonnements` |
| FedaPay / KKiaPay de chaque propriétaire | affichée dans **Encaissement** (`/webhooks/paiements/{fournisseur}/{compte}`) |
| Meta (WhatsApp › Configuration) | `https://votre-domaine/webhooks/whatsapp`, champ `messages` |

Les 8 modèles WhatsApp à soumettre sont listés dans le back-office (`/admin/modeles-whatsapp`) et dans `config/whatsapp.php`.

---

## Ce qui tourne sur le serveur

- **Nginx** sert `/var/www/loyerpro/public`, HTTPS Let's Encrypt renouvelé automatiquement (`certbot renew` via systemd).
- **PHP-FPM** : pool dédié `loyerpro` (socket `/run/php/loyerpro.sock`).
- **MySQL** : base et utilisateur `loyerpro` (mot de passe dans `/root/.loyerpro-db-password` et le `.env`).
- **Redis** : cache, sessions, file d'attente.
- **Supervisor** : `loyerpro-queue` (`queue:work redis`).
- **Cron** : `schedule:run` chaque minute. Échéances le 1er à 6 h, rappels à 8 h, résumé le 10, sauvegarde à 2 h, contrôle à 7 h (heure de Porto-Novo).
- **Sécurité** : pare-feu `ufw` (22, 80, 443), `fail2ban`, mises à jour de sécurité automatiques, 2 Go de swap.

## Dépannage

| Problème | Commande |
|---|---|
| Erreur 500 | `tail -n 100 /var/www/loyerpro/storage/logs/laravel-$(date +%F).log` |
| Messages qui ne partent pas | `sudo supervisorctl status` puis `tail /var/www/loyerpro/storage/logs/queue.log` |
| Tâches planifiées | `sudo -u loyerpro php /var/www/loyerpro/artisan schedule:list` |
| Nginx | `sudo nginx -t` et `sudo tail /var/log/nginx/error.log` |
| Application bloquée en maintenance | `sudo -u loyerpro php /var/www/loyerpro/artisan up` |
| Santé | `curl -I https://votre-domaine/up` doit répondre `200` |

## Restaurer une sauvegarde (à tester une fois par mois)

```bash
unzip -P 'MOT_DE_PASSE_DES_SAUVEGARDES' sauvegarde.zip
mysql -u loyerpro -p loyerpro < db-dumps/mysql-loyerpro.sql
```

## Avant le lancement public

- Déclaration du traitement auprès de l'APDP (Bénin).
- CGU et politique de confidentialité.
- Grille tarifaire Meta pour le Bénin, à vérifier avant de fixer les prix.
- Le dépôt GitHub est **public** : si vous le passez en privé, ajoutez une *Deploy key* (clé publique de `loyerpro` sur le serveur, `ssh-keygen` puis GitHub › Settings › Deploy keys) et remplacez l'URL du dépôt par `git@github.com:Soboure/loyerPro.git` (`git -C /var/www/loyerpro remote set-url origin ...`).
