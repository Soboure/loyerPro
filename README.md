# LoyerPro

SaaS de gestion des loyers pour les petits propriétaires béninois : encaissement en Mobile Money,
quittances automatiques sur WhatsApp et suivi des arriérés.

Stack : Laravel 13, Blade + Livewire 4, Tailwind CSS 4, MySQL, Redis (files d'attente et cache).

## Installation en local

Prérequis : PHP 8.3+ (extensions pdo_mysql, mbstring, intl, gd, zip), Composer 2, Node.js 22+ et MySQL 8.
Redis n'est utile qu'en production.

```bash
git clone https://github.com/Soboure/loyerPro.git
cd loyerPro
composer install
cp .env.example .env
php artisan key:generate

# Créer la base (adapter utilisateur et mot de passe dans .env)
mysql -u root -p -e "CREATE DATABASE loyerpro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

php artisan migrate
npm install
composer run dev   # serveur + file d'attente + logs + Vite
```

L'application tourne sur http://localhost:8000.

Comptes de démo (après `php artisan migrate:fresh --seed`) :
- propriétaire (plan Pro) : **01 90 00 00 01** / **password**
- super-admin (back-office `/admin`) : **01 90 00 00 00** / **password**

On s'inscrit puis on se connecte avec son numéro et son mot de passe, sans code SMS (`AUTH_OTP=false`).
Mot de passe perdu : `php artisan loyerpro:mot-de-passe 01XXXXXXXX` crée un lien pour en choisir un nouveau.

En local, le cache et les files d'attente utilisent la base de données (`CACHE_STORE=database`,
`QUEUE_CONNECTION=database`) : Redis n'est pas nécessaire. En production, passer ces deux valeurs à
`redis` (extension PHP phpredis et serveur Redis requis).

## Tester sans aucun compte externe

Tout fonctionne en local sans clé :
- **Paiement en ligne** : `PAYMENTS_FAKE=true` remplace FedaPay / KKiaPay par une page « Simuler un paiement réussi / refusé ».
  Ouvrez un bail, copiez le **lien de paiement du locataire** et ouvrez-le dans une fenêtre privée.
- **WhatsApp** : `WHATSAPP_DRIVER=log`, chaque message (rappel, quittance, résumé) est écrit dans `storage/logs/laravel.log`.
- **Codes SMS (OTP)** : coupés par défaut. `AUTH_OTP=true` les rallume ; avec `SMS_DRIVER=log`, ils sont écrits dans le même fichier.
- **Quittances PDF** : stockées dans `storage/app/private/receipts`.

Les quittances et messages sont envoyés par la file d'attente : `composer run dev` lance déjà `queue:listen`.

## Tâches planifiées

| Quand | Commande | Rôle |
|---|---|---|
| le 1er à 6 h | `loyers:echeances` | crée les échéances du mois |
| chaque jour à 8 h | `loyers:rappels` | passe les échéances dépassées en retard, rappels J-3 / J / J+3 / J+7 |
| le 10 à 9 h | `loyers:resume` | résumé mensuel WhatsApp aux propriétaires |
| chaque nuit | `notifications:relancer`, `backup:run --only-db`, `abonnements:expirer` | relances, sauvegarde (hors Laravel Cloud), abonnements échus |

Créer le super-admin en production : `php artisan loyerpro:admin 0190000000`.

Se repérer dans le code : [docs/CODE.md](docs/CODE.md).

Mise en production : [Laravel Cloud](docs/LARAVEL-CLOUD.md) (sans serveur à gérer) ou [VPS](docs/DEPLOIEMENT.md).

## Échéances mensuelles

Les échéances du mois sont créées le 1er à 6 h par le planificateur Laravel. En local :

```bash
php artisan loyers:echeances               # mois en cours
php artisan loyers:echeances --mois=2027-01
php artisan schedule:work                  # lance le planificateur en continu
```

En production, une seule entrée cron : `* * * * * cd /chemin/du/projet && php artisan schedule:run >> /dev/null 2>&1`.

Après toute modification de `.env` : `php artisan config:clear`, puis relancer `composer run dev`.

## Vérifier le code

```bash
php artisan test       # tests
vendor/bin/pint        # style du code
composer audit         # failles connues des dépendances
```

`composer audit` signale encore `openspout` : ces failles concernent la lecture de fichiers Excel, or l'application ne fait
qu'en écrire. La version corrigée demande PHP 8.4.
