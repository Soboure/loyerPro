# LoyerPro

SaaS de gestion des loyers pour les petits propriétaires béninois : encaissement en Mobile Money,
quittances automatiques sur WhatsApp et suivi des arriérés.

Stack : Laravel 13, Blade + Livewire 4, Tailwind CSS 4, MySQL, Redis (files d'attente et cache).

## Installation en local

Prérequis : PHP 8.3+ (extensions pdo_mysql, mbstring, intl), Composer 2, Node.js 20+ et MySQL 8.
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

Compte de démo (après `migrate --seed`) : **01 90 00 00 01** / **password**.

En développement, les SMS ne partent pas : avec `SMS_DRIVER=log`, le code OTP est écrit dans
`storage/logs/laravel.log` (et s'affiche dans le terminal de `composer run dev`).

En local, le cache et les files d'attente utilisent la base de données (`CACHE_STORE=database`,
`QUEUE_CONNECTION=database`) : Redis n'est pas nécessaire. En production, passer ces deux valeurs à
`redis` (extension PHP phpredis et serveur Redis requis).

## Échéances mensuelles

Les échéances du mois sont créées le 1er à 6 h par le planificateur Laravel. En local :

```bash
php artisan loyers:echeances               # mois en cours
php artisan loyers:echeances --mois=2027-01
php artisan schedule:work                  # lance le planificateur en continu
```

En production, une seule entrée cron : `* * * * * cd /chemin/du/projet && php artisan schedule:run >> /dev/null 2>&1`.

Après toute modification de `.env` : `php artisan config:clear`, puis relancer `composer run dev`.
