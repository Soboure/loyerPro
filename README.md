# LoyerPro

SaaS de gestion des loyers pour les petits propriétaires béninois : encaissement en Mobile Money,
quittances automatiques sur WhatsApp et suivi des arriérés.

Stack : Laravel 13, Blade + Livewire 4, Tailwind CSS 4, MySQL, Redis (files d'attente et cache).

## Installation en local

Prérequis : PHP 8.3+ (extensions pdo_mysql, mbstring, intl, redis ou predis), Composer 2, Node.js 20+,
MySQL 8 et Redis.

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

Sans Redis en local, mettre `QUEUE_CONNECTION=database` et `CACHE_STORE=database` dans `.env`.
