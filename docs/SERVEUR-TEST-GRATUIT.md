# Serveur de test gratuit (en attendant le VPS payant)

But : avoir LoyerPro en ligne, en HTTPS, pour tester depuis un téléphone et corriger les erreurs, sans rien payer.
On utilise **Oracle Cloud « Always Free »** + un sous-domaine gratuit **DuckDNS**. Le même script d'installation que pour la production (`deploy/scripts/install-server.sh`) sert ici : en janvier, le passage sur OVH sera une simple réinstallation.

Durée : environ 1 heure.

## Ce que vous obtenez

| | Oracle Always Free (Ampere A1) | VPS OVH prévu en janvier |
|---|---|---|
| Processeur / mémoire | 2 cœurs ARM, 12 Go | 2 vCPU, 4 Go |
| Disque | 50 Go | 40 Go |
| Prix | 0 € (sans limite de durée) | 4,57 € / mois |
| Adresse | `loyerpro-test.duckdns.org` (gratuit) | votre domaine |

## À savoir avant de commencer

- **Carte bancaire demandée à l'inscription**, pour vérifier votre identité. Oracle bloque une petite somme puis la rend ; rien n'est facturé tant que le compte reste « Free Tier ». **Ne cliquez jamais sur « Upgrade to Pay As You Go »**. Les cartes prépayées ou virtuelles sont souvent refusées : utilisez une carte Visa/Mastercard bancaire.
- **« Out of host capacity »** : les serveurs gratuits ARM sont parfois épuisés. Réessayez plus tard ou dans un autre « Availability Domain ». Solution de repli : la forme `VM.Standard.E2.1.Micro` (1 Go de mémoire, gratuite aussi), plus lente mais suffisante pour tester.
- **Serveur inactif 7 jours = arrêté par Oracle.** Il suffit de le redémarrer dans la console (Compute › Instances › Start). Rien n'est perdu.
- **Serveur de TEST uniquement** : le code SMS s'affiche à l'écran, donc n'y mettez pas de vrais locataires.

---

## 1. Créer le compte Oracle Cloud

1. Allez sur **oracle.com/cloud/free** › **Start for free**.
2. Remplissez le formulaire. **Home Region** : choisissez **France Central (Paris)** ou **France South (Marseille)**. Ce choix est définitif, et la France est la région la plus proche du Bénin.
3. Vérifiez votre e-mail, puis saisissez la carte bancaire.
4. Attendez l'e-mail « Your account is ready » (quelques minutes, parfois quelques heures).

## 2. Préparer votre clé SSH (si ce n'est pas déjà fait)

Dans PowerShell :

```powershell
ssh-keygen -t ed25519
Get-Content $env:USERPROFILE\.ssh\id_ed25519.pub
```

Gardez la ligne affichée (`ssh-ed25519 ...`), elle sert à l'étape 3.

## 3. Créer le serveur

Dans la console Oracle : menu ☰ › **Compute** › **Instances** › **Create instance**.

1. **Name** : `loyerpro-test`.
2. **Image and shape** › **Edit** :
   - Image : **Change image** › **Canonical Ubuntu** › **24.04**.
   - Shape : **Change shape** › **Ampere** › `VM.Standard.A1.Flex`, **2 OCPU**, **12 Go**. Le libellé « Always Free-eligible » doit apparaître.
3. **Networking** : laissez « Create new virtual cloud network » et vérifiez que **Assign a public IPv4 address** est coché.
4. **Add SSH keys** › **Paste public keys** : collez la ligne de l'étape 2.
5. **Create**. Après une à deux minutes, l'état passe à **Running**. Notez la **Public IP address** (ex. `141.145.1.2`).

## 4. Ouvrir les ports 80 et 443 chez Oracle

Oracle bloque le web par défaut, en plus du pare-feu du serveur (le script s'occupe de ce dernier).

1. Sur la page de l'instance : cliquez sur le lien du **Virtual cloud network** › **Security** (ou **Security Lists**) › **Default Security List**.
2. **Add Ingress Rules** :
   - Source CIDR : `0.0.0.0/0`
   - IP Protocol : `TCP`
   - Destination Port Range : `80,443`
3. **Add Ingress Rules** pour valider.

## 5. Obtenir une adresse gratuite (DuckDNS)

1. Allez sur **duckdns.org** et connectez-vous avec votre compte GitHub ou Google.
2. Dans **sub domain**, tapez `loyerpro-test` (ou un autre nom libre) › **add domain**.
3. Dans la colonne **current ip**, mettez l'IP du serveur › **update ip**.
4. Vérifiez dans PowerShell : `nslookup loyerpro-test.duckdns.org` doit afficher l'IP.

## 6. Installer LoyerPro (une commande)

```powershell
ssh ubuntu@141.145.1.2
```

Puis sur le serveur :

```bash
sudo -i
curl -fsSL https://raw.githubusercontent.com/Soboure/loyerPro/main/deploy/scripts/install-server.sh -o install.sh
bash install.sh loyerpro-test.duckdns.org vous@exemple.com test
```

Le mot **`test`** à la fin active le mode serveur de test : un bandeau jaune « Serveur de test » apparaît, et le code SMS d'inscription s'affiche directement à l'écran. Comptez 10 à 15 minutes.

À la fin, notez le mot de passe des sauvegardes et les 3 secrets GitHub affichés.

## 7. Tester

1. Ouvrez `https://loyerpro-test.duckdns.org` sur votre téléphone.
2. **Créer un compte** : le code à 6 chiffres apparaît dans un cadre jaune, recopiez-le.
3. Super-admin (back-office `/admin`) :
   ```bash
   sudo -u loyerpro php /var/www/loyerpro/artisan loyerpro:admin 01XXXXXXXX
   ```
4. Les paiements en ligne passent par la passerelle simulée et les messages WhatsApp sont écrits dans le journal :
   ```bash
   tail -n 50 /var/www/loyerpro/storage/logs/laravel-$(date +%F).log
   ```

## 8. Mise à jour automatique à chaque correction

Ajoutez les 3 secrets dans GitHub (dépôt › **Settings** › **Secrets and variables** › **Actions**) : `DEPLOY_HOST` (IP du serveur), `DEPLOY_USER` (`loyerpro`) et `DEPLOY_SSH_KEY` (le bloc de clé affiché par le script).
Ensuite, chaque correction fusionnée dans `main` arrive toute seule sur le serveur de test, environ 3 minutes après, si les tests passent.

## 9. En janvier : passer sur le VPS payant

1. Suivez [DEPLOIEMENT.md](DEPLOIEMENT.md) sur le nouveau serveur, **sans** le mot `test`.
2. Dans GitHub, remplacez les 3 secrets par ceux du nouveau serveur.
3. Supprimez l'instance Oracle (Compute › Instances › Terminate), ou gardez-la comme serveur de test.

---

## Dépannage

| Problème | Solution |
|---|---|
| La page ne s'ouvre pas du tout | Vérifiez l'étape 4 (ports 80/443 chez Oracle), puis `sudo iptables -L INPUT -n` sur le serveur |
| HTTPS pas actif | Le domaine ne pointait pas encore vers le serveur : `certbot --nginx --redirect -m vous@exemple.com -d loyerpro-test.duckdns.org` |
| Instance arrêtée | Console Oracle › Compute › Instances › **Start** |
| Erreur 500 | `tail -n 100 /var/www/loyerpro/storage/logs/laravel-$(date +%F).log` |

## Sans carte bancaire : votre PC + un tunnel

Pour une démonstration ponctuelle, vous pouvez exposer votre installation locale avec Cloudflare Tunnel (gratuit, sans compte) :

```powershell
winget install Cloudflare.cloudflared
npm run build
php artisan serve
# dans un 2e terminal :
cloudflared tunnel --url http://localhost:8000
```

Une adresse `https://xxxx.trycloudflare.com` s'affiche : mettez-la dans `APP_URL` du `.env`, puis lancez `php artisan config:clear`. Mettez aussi `SMS_DRIVER=screen` pour voir le code SMS à l'écran.
Limites : votre PC doit rester allumé, et l'adresse change à chaque lancement.
