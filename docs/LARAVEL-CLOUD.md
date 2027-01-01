# Mettre LoyerPro sur Laravel Cloud

Laravel Cloud héberge l'application sans serveur à gérer : pas de Nginx, pas de SSH, pas de mises à jour système.
Chaque fusion dans `main` met le site à jour. Durée : environ 30 minutes.

> L'autre option, un VPS à administrer soi-même, est décrite dans [DEPLOIEMENT.md](DEPLOIEMENT.md).

## 0. Budget (tarifs officiels relevés le 31/12/2026, 1 $ ≈ 619 FCFA)

Région **Europe (Francfort)**, plan **Starter** :

| Poste | Prix par mois | Remarque |
|---|---|---|
| Plan Starter | 5 $ | **31 premiers jours offerts** |
| Application Flex 512 Mo | 0 à 7 $ | facturée seulement quand le site est utilisé |
| MySQL Flex 512 Mo + 5 Go | 0,60 à 8,30 $ | idem, le stockage est toujours facturé |
| File d'attente | environ 0,15 $ | |
| Stockage des quittances | quelques centimes | 0,02 $ par Go |
| Crédit inclus | − 5 $ | chaque mois |

**Total : de 5 $ (≈ 3 100 FCFA) avec peu de trafic à environ 16 $ (≈ 10 000 FCFA) si le site est actif 24 h/24**, hors taxes et hors nom de domaine.
Tarifs à jour : <https://laravel.com/cloud/pricing>.

**Une carte est demandée à l'inscription**, même pour le mois offert. La documentation ne dit pas si les cartes virtuelles prépayées
(MTN MoMo Mastercard, par exemple) sont acceptées : essayez avec un petit solde avant tout le reste.

## 1. Créer l'application

1. Créez un compte sur <https://cloud.laravel.com/sign-up>, choisissez **Starter** et ajoutez la carte.
2. **New application** › connectez **GitHub** › autorisez le dépôt `loyerPro`.
3. Région : **Europe (Frankfurt)** (`eu-central-1`). Branche : `main`.

> Le dépôt GitHub utilise le format SHA-256, plus récent que le format habituel. La documentation de Laravel Cloud ne dit pas s'il est géré.
> Si l'import ou le premier déploiement échoue à l'étape « clone », c'est la première piste : il faudra recopier le code dans un dépôt classique (SHA-1).

## 2. Ajouter les ressources (schéma de l'environnement)

| Bouton | Réglage |
|---|---|
| **Add database** | Laravel MySQL, taille **Flex 512 MiB**, 5 Go, même région. Sauvegardes activées, **7 jours** |
| **Add bucket** | Laravel Object Storage, **privé**, nom de disque `quittances`, coché comme disque **par défaut** |
| **Add compute › Managed queue** | nom `default`, standard, Flex 256 MiB, 0 à 1 worker |
| **App cluster** | Flex 512 MiB, **Scale to Zero** activé, **Scheduler activé** |

Sans le bucket, les quittances sont effacées à chaque déploiement. Sans le Scheduler, aucune échéance ni aucun rappel ne part.

## 3. Commandes de déploiement

**Settings › Deployments**, PHP **8.4**.

Build commands :

```bash
composer install --no-dev
npm ci --audit false
npm run build
php artisan optimize
```

Deploy commands :

```bash
php artisan migrate --force
```

## 4. Variables d'environnement

Laravel Cloud fournit déjà la base, la file d'attente, le bucket, `APP_KEY` et `APP_URL` : ne les saisissez pas.
Vérifiez qu'`APP_KEY` est bien présente (sinon : `php artisan key:generate --show`) et **ne la changez jamais** : elle chiffre les clés FedaPay / KKiaPay des propriétaires et signe les liens de paiement.

```ini
APP_NAME=LoyerPro
APP_ENV=production
APP_DEBUG=false
APP_TIMEZONE=Africa/Porto-Novo
APP_LOCALE=fr
APP_FALLBACK_LOCALE=fr
CACHE_STORE=database
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true

# Mode test : à changer avant d'ouvrir le site au public (étape 6)
SMS_DRIVER=log
WHATSAPP_DRIVER=log
PAYMENTS_FAKE=true
```

## 5. Premier déploiement

1. **Deploy**, puis ouvrez l'adresse en `.laravel.cloud`.
2. Inscrivez-vous avec votre numéro et un mot de passe (pas de code SMS tant que `AUTH_OTP` n'est pas à `true`).
3. Onglet **Commands › Open console** : `php artisan loyerpro:admin 01XXXXXXXX` crée le compte super-admin.
4. Créez un bien, un locataire et un bail, encaissez un loyer, ouvrez la quittance PDF.
5. **Settings › Billing** : fixez une limite de dépense (*spending limit*).

Le lendemain, vérifiez dans **Logs** que `loyers:rappels` est passé à 8 h (heure de Porto-Novo). Sinon, désactivez **Scale to Zero**.

Ne lancez pas `db:seed` : il crée des comptes de démonstration dont le mot de passe est public.

## 6. Avant d'ouvrir au public

| À faire | Variables |
|---|---|
| **SMS** : compte [Beem Africa](https://login.beem.africa/) « Multicountry SMS » (envoi dans plusieurs pays), avec le nom « LoyerPro » validé. Secours : [KYA SMS](https://app.kyasms.com/auth/signup/), avec `SMS_DRIVER=kya`, `KYA_SMS_API_KEY`, `KYA_SMS_SENDER`. Une fois les SMS reçus, `AUTH_OTP=true` demande un code à l'inscription. Après redéploiement, testez dans **Commands** : `php artisan loyerpro:sms 01XXXXXXXX` | `AUTH_OTP=true`, `SMS_DRIVER=beem`, `BEEM_SMS_USERNAME`, `BEEM_SMS_PASSWORD`, `BEEM_SMS_SENDER=LoyerPro` (tous les pays ; pour restreindre : `SMS_COUNTRIES=229,225`) |
| Couper les paiements simulés, qui permettent à n'importe qui de valider un loyer ou un abonnement sans payer | `PAYMENTS_FAKE=false` |
| Compte marchand [SasPay](https://app.saspay.me) pour les abonnements. Webhook : `https://votre-domaine/webhooks/abonnements`, événement `transaction.success` | `PLATFORM_PAYMENT_PROVIDER=saspay`, `PLATFORM_PAYMENT_SECRET_KEY` (clé `sk_live_…`, portée PAYIN), `PLATFORM_PAYMENT_WEBHOOK_SECRET`, `PLATFORM_PAYMENT_SANDBOX=false` |
| WhatsApp (8 modèles à faire valider par Meta) | `WHATSAPP_DRIVER=cloud`, `WHATSAPP_*` |
| Nom de domaine | **Settings › Domains** (inclus dans Starter, le nom s'achète à part) |

Mot de passe perdu tant que `AUTH_OTP=false` : dans **Commands**, `php artisan loyerpro:mot-de-passe 01XXXXXXXX` affiche un lien à envoyer à la personne (7 jours, une seule utilisation).

Ne mettez jamais `SMS_DRIVER=screen` sur un site accessible au public : le code affiché permet de prendre le contrôle de n'importe quel compte.

Après un changement de variables, redéployez. Webhooks à déclarer : voir [DEPLOIEMENT.md](DEPLOIEMENT.md#webhooks-à-déclarer).

## Ce qui change par rapport au VPS

- **Sauvegardes** : celles de Laravel MySQL remplacent `backup:run`, que l'application désactive d'elle-même sur Laravel Cloud.
- **HTTPS, adresse IP des visiteurs, disque des quittances** : reconnus automatiquement.
- **GitHub Actions** : les tests continuent de tourner. L'étape de déploiement par SSH reste inactive tant que ses secrets n'existent pas.
