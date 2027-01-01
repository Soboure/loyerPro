# Mettre LoyerPro en ligne depuis votre PC (gratuit, sans carte bancaire)

Votre PC sert de serveur, et **Cloudflare Tunnel** lui donne une adresse publique en HTTPS (`https://xxxx.trycloudflare.com`), que vous pouvez ouvrir sur n'importe quel téléphone.
Aucun compte ni carte bancaire n'est nécessaire.

**Limites :** le PC doit rester allumé et connecté pendant les tests, et l'adresse change à chaque lancement.

## Première fois

Dans PowerShell, depuis le dossier du projet :

```powershell
git pull
composer install
npm install
```

## Mettre en ligne (à chaque fois)

```powershell
powershell -ExecutionPolicy Bypass -File scripts\en-ligne.ps1
```

Le script fait tout :

1. il installe `cloudflared` la première fois (avec winget) ;
2. il passe en mode test (`SMS_DRIVER=screen` dans `.env`) : un bandeau « Serveur de test » s'affiche, et les codes SMS aussi si `AUTH_OTP=true` ;
3. il compile le CSS et le JS (`npm run build`) ;
4. il démarre l'application et la file d'attente (quittances PDF, messages) ;
5. il ouvre le tunnel.

Cherchez dans le cadre affiché la ligne qui ressemble à :

```
https://mot-mot-mot-mot.trycloudflare.com
```

Ouvrez-la sur votre téléphone, ou envoyez-la à un testeur. **Ctrl+C** arrête tout.

## Bon à savoir

- **N'utilisez pas `composer run dev` en même temps** : le CSS ne s'afficherait pas sur le téléphone. Le script supprime `public\hot` pour cela.
- Les messages WhatsApp et les SMS ne partent pas : ils sont écrits dans `storage\logs\laravel.log`. Les paiements en ligne sont simulés.
- Si `winget` est introuvable : installez « App Installer » depuis le Microsoft Store, ou téléchargez `cloudflared-windows-amd64.msi` sur la page GitHub `cloudflare/cloudflared` (Releases).
- Pour revenir au mode habituel en local, remettez `SMS_DRIVER=log` dans `.env` (ou laissez `screen`, c'est pratique aussi en local).
- Optionnel : pour que les liens des messages WhatsApp (dans le journal) utilisent l'adresse du tunnel, mettez-la dans `APP_URL` du `.env`, puis `php artisan config:clear`.

## Plus tard

En janvier, avec le budget : VPS OVH + domaine, voir [DEPLOIEMENT.md](DEPLOIEMENT.md).
