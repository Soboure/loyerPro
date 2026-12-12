#!/usr/bin/env bash
# =============================================================================
# Installation complète de LoyerPro sur un VPS Ubuntu 24.04 neuf.
#
# À lancer UNE SEULE FOIS, connecté en root :
#   curl -fsSL https://raw.githubusercontent.com/Soboure/loyerPro/main/deploy/scripts/install-server.sh -o install.sh
#   bash install.sh votre-domaine.com vous@exemple.com
#
# Serveur de TEST (ex. Oracle Cloud gratuit) : ajoutez « test » en 3e argument.
# Le code SMS s'affiche alors à l'écran et un bandeau « Serveur de test » apparaît.
#   bash install.sh loyerpro-test.duckdns.org vous@exemple.com test
#
# Le script installe Nginx, PHP 8.3, MySQL, Redis, Node, Composer, Supervisor,
# Certbot, configure le pare-feu, crée l'utilisateur « loyerpro », la base de
# données, le fichier .env, et met l'application en ligne. Il peut être relancé
# sans danger : ce qui est déjà fait est conservé (mot de passe MySQL, .env…).
# =============================================================================
set -euo pipefail

DOMAIN="${1:-}"
EMAIL="${2:-}"
MODE="${3:-prod}"
REPO_URL="${REPO_URL:-https://github.com/Soboure/loyerPro.git}"
BRANCH="${BRANCH:-main}"
APP_USER="loyerpro"
APP_DIR="/var/www/loyerpro"
PHP_VERSION="8.3"
NODE_MAJOR="22"

step() { echo; echo "==> $*"; }
fail() { echo "ERREUR : $*" >&2; exit 1; }

[[ $EUID -eq 0 ]] || fail "lancez ce script en root (ou avec sudo)."
[[ -n "$DOMAIN" && -n "$EMAIL" ]] || fail "usage : bash install.sh votre-domaine.com vous@exemple.com [test]"
[[ "$MODE" == "prod" || "$MODE" == "test" ]] || fail "3e argument : « test » ou rien."
grep -q 'VERSION_ID="24.04"' /etc/os-release || echo "Attention : script prévu pour Ubuntu 24.04."

export DEBIAN_FRONTEND=noninteractive

# Écrit ou remplace une variable dans le .env (valeurs simples, sans espace).
set_env() {
    local key="$1" value="$2" file="$APP_DIR/.env"
    if grep -qE "^#? ?${key}=" "$file"; then
        sed -i -E "s|^#? ?${key}=.*|${key}=${value}|" "$file"
    else
        echo "${key}=${value}" >> "$file"
    fi
}
as_app() { sudo -u "$APP_USER" -H bash -c "cd $APP_DIR && $*"; }

# -----------------------------------------------------------------------------
step "1/12 Mise à jour du système et paquets de base"
apt-get update -q
apt-get upgrade -yq
apt-get install -yq software-properties-common curl git unzip fail2ban \
    unattended-upgrades ca-certificates gnupg acl dnsutils

# -----------------------------------------------------------------------------
step "2/12 Mémoire d'appoint (swap 2 Go)"
if ! swapon --show | grep -q .; then
    fallocate -l 2G /swapfile
    chmod 600 /swapfile
    mkswap /swapfile
    swapon /swapfile
    echo '/swapfile none swap sw 0 0' >> /etc/fstab
    echo 'vm.swappiness=10' > /etc/sysctl.d/99-swappiness.conf
    sysctl -p /etc/sysctl.d/99-swappiness.conf
fi

# -----------------------------------------------------------------------------
step "3/12 Pare-feu (SSH, HTTP, HTTPS seulement) et mises à jour de sécurité automatiques"
if [[ -f /etc/iptables/rules.v4 ]] && grep -q REJECT /etc/iptables/rules.v4; then
    # Images Ubuntu d'Oracle Cloud : pare-feu iptables déjà actif (tout est refusé sauf SSH).
    # On garde ce pare-feu et on ouvre 80 et 443 juste avant la règle de refus.
    for port in 80 443; do
        if ! iptables -C INPUT -p tcp -m state --state NEW --dport "$port" -j ACCEPT 2>/dev/null; then
            line="$(iptables -L INPUT --line-numbers -n | awk '/REJECT/ {print $1; exit}')"
            iptables -I INPUT "${line:-1}" -p tcp -m state --state NEW --dport "$port" -j ACCEPT
        fi
    done
    netfilter-persistent save
else
    apt-get install -yq ufw
    ufw allow OpenSSH
    ufw allow 80/tcp
    ufw allow 443/tcp
    ufw --force enable
fi
systemctl enable --now fail2ban
dpkg-reconfigure -f noninteractive unattended-upgrades

# -----------------------------------------------------------------------------
step "4/12 Nginx, PHP ${PHP_VERSION}, MySQL, Redis, Supervisor, Certbot"
apt-get install -yq nginx mysql-server redis-server supervisor certbot python3-certbot-nginx \
    "php${PHP_VERSION}-fpm" "php${PHP_VERSION}-cli" "php${PHP_VERSION}-mysql" "php${PHP_VERSION}-mbstring" \
    "php${PHP_VERSION}-xml" "php${PHP_VERSION}-curl" "php${PHP_VERSION}-zip" "php${PHP_VERSION}-gd" \
    "php${PHP_VERSION}-intl" "php${PHP_VERSION}-bcmath" "php${PHP_VERSION}-redis" "php${PHP_VERSION}-opcache"
systemctl enable --now nginx mysql redis-server supervisor "php${PHP_VERSION}-fpm"

# OPcache : PHP plus rapide en production.
cat > "/etc/php/${PHP_VERSION}/fpm/conf.d/99-loyerpro.ini" <<'INI'
opcache.enable=1
opcache.memory_consumption=128
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
INI

# -----------------------------------------------------------------------------
step "5/12 Node.js ${NODE_MAJOR} et Composer"
if ! command -v node >/dev/null || [[ "$(node -v | cut -d. -f1)" != "v${NODE_MAJOR}" ]]; then
    curl -fsSL "https://deb.nodesource.com/setup_${NODE_MAJOR}.x" | bash -
    apt-get install -yq nodejs
fi
if ! command -v composer >/dev/null; then
    curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
    php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer --quiet
    rm /tmp/composer-setup.php
fi

# -----------------------------------------------------------------------------
step "6/12 Utilisateur « ${APP_USER} » et clé SSH pour le déploiement automatique"
id "$APP_USER" >/dev/null 2>&1 || adduser --disabled-password --gecos "" "$APP_USER"
usermod -aG www-data "$APP_USER"
SSH_DIR="/home/${APP_USER}/.ssh"
install -d -m 700 -o "$APP_USER" -g "$APP_USER" "$SSH_DIR"
if [[ ! -f "$SSH_DIR/github_actions" ]]; then
    sudo -u "$APP_USER" ssh-keygen -t ed25519 -N "" -C "github-actions-loyerpro" -f "$SSH_DIR/github_actions" -q
    cat "$SSH_DIR/github_actions.pub" >> "$SSH_DIR/authorized_keys"
fi
chown "$APP_USER:$APP_USER" "$SSH_DIR/authorized_keys"
chmod 600 "$SSH_DIR/authorized_keys"

# -----------------------------------------------------------------------------
step "7/12 Base de données MySQL"
DB_PASS_FILE="/root/.loyerpro-db-password"
[[ -f "$DB_PASS_FILE" ]] || { openssl rand -hex 24 > "$DB_PASS_FILE"; chmod 600 "$DB_PASS_FILE"; }
DB_PASS="$(cat "$DB_PASS_FILE")"
mysql <<SQL
CREATE DATABASE IF NOT EXISTS loyerpro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'loyerpro'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER 'loyerpro'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON loyerpro.* TO 'loyerpro'@'localhost';
GRANT PROCESS ON *.* TO 'loyerpro'@'localhost';
FLUSH PRIVILEGES;
SQL

# -----------------------------------------------------------------------------
step "8/12 Récupération du code"
install -d -o "$APP_USER" -g www-data /var/www
if [[ ! -d "$APP_DIR/.git" ]]; then
    install -d -o "$APP_USER" -g www-data "$APP_DIR"
    sudo -u "$APP_USER" git clone --branch "$BRANCH" "$REPO_URL" "$APP_DIR"
fi
git config --system --add safe.directory "$APP_DIR" || true

# -----------------------------------------------------------------------------
step "9/12 Fichier .env de production"
if [[ ! -f "$APP_DIR/.env" ]]; then
    sudo -u "$APP_USER" cp "$APP_DIR/.env.example" "$APP_DIR/.env"
    set_env APP_ENV production
    set_env APP_DEBUG false
    set_env APP_URL "https://${DOMAIN}"
    set_env LOG_STACK daily
    set_env LOG_LEVEL info
    set_env DB_CONNECTION mysql
    set_env DB_HOST 127.0.0.1
    set_env DB_DATABASE loyerpro
    set_env DB_USERNAME loyerpro
    set_env DB_PASSWORD "$DB_PASS"
    set_env CACHE_STORE redis
    set_env QUEUE_CONNECTION redis
    set_env SESSION_DRIVER redis
    set_env SESSION_SECURE_COOKIE true
    set_env SESSION_ENCRYPT true
    set_env MAIL_FROM_ADDRESS "no-reply@${DOMAIN}"
    set_env BACKUP_MAIL_TO "$EMAIL"
    set_env BACKUP_ARCHIVE_PASSWORD "$(openssl rand -hex 16)"
    # Tant que les vrais comptes ne sont pas branchés, l'application reste en mode « test » :
    # OTP et WhatsApp écrits dans storage/logs, paiements simulés. Voir docs/DEPLOIEMENT.md.
    set_env PAYMENTS_FAKE true
    if [[ "$MODE" == "test" ]]; then
        set_env SMS_DRIVER screen   # code OTP affiché à l'écran : serveur de test uniquement
    else
        set_env SMS_DRIVER log
    fi
    set_env WHATSAPP_DRIVER log
    set_env WHATSAPP_VERIFY_TOKEN "$(openssl rand -hex 16)"
fi
chmod 640 "$APP_DIR/.env"
chown "$APP_USER:$APP_USER" "$APP_DIR/.env"

# -----------------------------------------------------------------------------
step "10/12 Installation de l'application (Composer, Vite, migrations)"
as_app "composer install --no-dev --optimize-autoloader --no-interaction --no-progress"
as_app "npm ci --no-audit --no-fund && npm run build"
grep -qE '^APP_KEY=base64:' "$APP_DIR/.env" || as_app "php artisan key:generate --force"
as_app "php artisan migrate --force"
as_app "php artisan storage:link" || true
as_app "php artisan optimize"
chmod -R ug+rwX "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
chmod +x "$APP_DIR/deploy/scripts/deploy.sh"

# -----------------------------------------------------------------------------
step "11/12 Nginx, PHP-FPM, file d'attente et planificateur"
cp "$APP_DIR/deploy/php/loyerpro-fpm.conf" "/etc/php/${PHP_VERSION}/fpm/pool.d/loyerpro.conf"
systemctl restart "php${PHP_VERSION}-fpm"

if [[ ! -f /etc/nginx/sites-available/loyerpro ]]; then
    sed "s/__DOMAIN__/${DOMAIN}/g" "$APP_DIR/deploy/nginx/loyerpro.conf" > /etc/nginx/sites-available/loyerpro
fi
ln -sf /etc/nginx/sites-available/loyerpro /etc/nginx/sites-enabled/loyerpro
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl reload nginx

cp "$APP_DIR/deploy/supervisor/loyerpro.conf" /etc/supervisor/conf.d/loyerpro.conf
supervisorctl reread
supervisorctl update
supervisorctl restart loyerpro-queue:* 2>/dev/null || supervisorctl restart loyerpro-queue || true

cp "$APP_DIR/deploy/cron/loyerpro" /etc/cron.d/loyerpro
chmod 644 /etc/cron.d/loyerpro

# -----------------------------------------------------------------------------
step "12/12 Certificat HTTPS (Let's Encrypt)"
SERVER_IP="$(curl -fsS4 https://api.ipify.org || hostname -I | awk '{print $1}')"
DOMAIN_IP="$(dig +short A "$DOMAIN" | tail -n1)"
WWW_IP="$(dig +short A "www.$DOMAIN" | tail -n1)"
HTTPS_OK=0
if [[ "$DOMAIN_IP" == "$SERVER_IP" ]]; then
    CERT_DOMAINS=(-d "$DOMAIN")
    [[ "$WWW_IP" == "$SERVER_IP" ]] && CERT_DOMAINS+=(-d "www.$DOMAIN")
    if certbot --nginx --non-interactive --agree-tos --redirect -m "$EMAIL" "${CERT_DOMAINS[@]}"; then
        HTTPS_OK=1
    fi
else
    echo "Le domaine ${DOMAIN} pointe vers « ${DOMAIN_IP:-rien} » au lieu de ${SERVER_IP}."
fi

# -----------------------------------------------------------------------------
echo
echo "============================================================================="
echo " LoyerPro est installé."
if [[ $HTTPS_OK -eq 1 ]]; then
    echo " Ouvrez : https://${DOMAIN}"
else
    echo " HTTPS pas encore actif. Quand le domaine pointera vers ${SERVER_IP}, lancez :"
    echo "   certbot --nginx --redirect -m ${EMAIL} -d ${DOMAIN} -d www.${DOMAIN}"
    echo " En attendant : http://${SERVER_IP}"
fi
echo
echo " NOTEZ en lieu sûr le mot de passe des sauvegardes (sans lui, impossible de les ouvrir) :"
echo "   $(grep '^BACKUP_ARCHIVE_PASSWORD=' "$APP_DIR/.env" | cut -d= -f2)"
echo
if [[ "$MODE" == "test" ]]; then
    echo " Serveur de test : le code SMS s'affiche à l'écran, WhatsApp et paiements sont simulés."
else
    echo " Mode test : OTP, WhatsApp et paiements sont simulés (voir docs/DEPLOIEMENT.md)."
    echo " Code OTP : tail -f ${APP_DIR}/storage/logs/laravel-\$(date +%F).log"
fi
echo
echo " Déploiement automatique : ajoutez ces 3 secrets dans GitHub"
echo " (dépôt > Settings > Secrets and variables > Actions > New repository secret) :"
echo "   DEPLOY_HOST = ${SERVER_IP}"
echo "   DEPLOY_USER = ${APP_USER}"
echo "   DEPLOY_SSH_KEY = tout le bloc ci-dessous, lignes BEGIN et END comprises :"
echo
cat "$SSH_DIR/github_actions"
echo "============================================================================="
