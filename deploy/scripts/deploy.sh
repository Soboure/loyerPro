#!/usr/bin/env bash
# =============================================================================
# Met à jour LoyerPro sur le serveur avec la dernière version de main.
# Lancé automatiquement par GitHub Actions (.github/workflows/deploy.yml),
# ou à la main, connecté en tant que « loyerpro » :
#   bash /var/www/loyerpro/deploy/scripts/deploy.sh
# =============================================================================
set -euo pipefail

# Tout est dans une fonction : bash lit le script en entier avant de l'exécuter,
# donc le « git reset » qui remplace ce fichier en cours de route est sans risque.
main() {
APP_DIR="${APP_DIR:-/var/www/loyerpro}"
BRANCH="${BRANCH:-main}"
cd "$APP_DIR"

[[ "$(id -un)" != "root" ]] || { echo "Lancez ce script en tant que « loyerpro », pas root : sudo -u loyerpro bash $0"; exit 1; }

echo "==> Récupération de ${BRANCH}"
git fetch --quiet origin "$BRANCH"
OLD_REV="$(git rev-parse HEAD)"
NEW_REV="$(git rev-parse FETCH_HEAD)"
if [[ "$OLD_REV" == "$NEW_REV" && "${FORCE:-0}" != "1" ]]; then
    echo "Déjà à jour (${NEW_REV:0:12}). FORCE=1 pour redéployer quand même."
    exit 0
fi

# Si une étape échoue, l'application sort quand même du mode maintenance.
trap 'php artisan up >/dev/null 2>&1 || true' EXIT

php artisan down --retry=15 --refresh=15 || true
git reset --hard --quiet FETCH_HEAD

echo "==> Dépendances PHP"
composer install --no-dev --optimize-autoloader --no-interaction --no-progress

if [[ "$OLD_REV" == "$NEW_REV" ]] || ! git diff --quiet "$OLD_REV" "$NEW_REV" -- package.json package-lock.json resources vite.config.js; then
    echo "==> Construction des fichiers CSS/JS"
    npm ci --no-audit --no-fund
    npm run build
fi

echo "==> Base de données"
php artisan migrate --force

echo "==> Caches"
php artisan optimize:clear >/dev/null
php artisan optimize

php artisan queue:restart
php artisan up
trap - EXIT

echo "==> Version en ligne : $(git log -1 --format='%h %s')"
}

main "$@"
exit
