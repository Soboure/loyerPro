# =============================================================================
# Met LoyerPro en ligne depuis votre PC Windows, gratuitement, avec Cloudflare Tunnel.
# Aucune carte bancaire ni compte Cloudflare n'est necessaire.
#
# Depuis le dossier du projet, dans PowerShell :
#   powershell -ExecutionPolicy Bypass -File scripts\en-ligne.ps1
#
# Une adresse https://xxxx.trycloudflare.com s'affiche : ouvrez-la sur votre telephone.
# Ctrl+C pour tout arreter. Le PC doit rester allume et connecte pendant les tests.
# =============================================================================
$ErrorActionPreference = 'Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)

function Etape($texte) { Write-Host ""; Write-Host "==> $texte" -ForegroundColor Green }

if (-not (Test-Path 'artisan')) { throw "Lancez ce script depuis le dossier du projet LoyerPro." }
if (-not (Test-Path '.env'))    { throw "Fichier .env introuvable : copiez .env.example en .env et lancez php artisan key:generate." }

# 1. Cloudflare Tunnel (cloudflared)
Etape "1/5 Verification de cloudflared"
if (-not (Get-Command cloudflared -ErrorAction SilentlyContinue)) {
    Write-Host "Installation de cloudflared avec winget..."
    winget install --id Cloudflare.cloudflared -e --accept-source-agreements --accept-package-agreements
    # Recharge le PATH sans redemarrer PowerShell.
    $env:Path = [Environment]::GetEnvironmentVariable('Path', 'Machine') + ';' + [Environment]::GetEnvironmentVariable('Path', 'User')
    if (-not (Get-Command cloudflared -ErrorAction SilentlyContinue)) {
        throw "cloudflared installe mais introuvable : fermez PowerShell, rouvrez-le et relancez le script."
    }
}

# 2. Mode test : le code SMS s'affiche a l'ecran (sinon il faudrait lire storage\logs\laravel.log).
Etape "2/5 Mode test (code SMS affiche a l'ecran)"
$envFile = Get-Content '.env' -Encoding UTF8
if ($envFile -match '^SMS_DRIVER=') {
    $envFile = $envFile -replace '^SMS_DRIVER=.*', 'SMS_DRIVER=screen'
} else {
    $envFile += 'SMS_DRIVER=screen'
}
# Ecriture en UTF-8 sans BOM (un BOM casserait la premiere ligne du .env).
[IO.File]::WriteAllLines((Resolve-Path '.env').Path, [string[]]$envFile, (New-Object System.Text.UTF8Encoding $false))
php artisan optimize:clear | Out-Null

# 3. CSS/JS compiles : le serveur Vite (composer run dev) n'est pas joignable depuis Internet.
Etape "3/5 Construction des fichiers CSS/JS"
Remove-Item 'public\hot' -ErrorAction SilentlyContinue
npm run build
if ($LASTEXITCODE -ne 0) { throw "npm run build a echoue (lancez d'abord : npm install)." }

# 4. Application + file d'attente (quittances PDF, messages)
Etape "4/5 Demarrage de l'application"
php artisan migrate --force
$serveur = Start-Process php -ArgumentList 'artisan', 'serve', '--host=127.0.0.1', '--port=8000' -NoNewWindow -PassThru
$file    = Start-Process php -ArgumentList 'artisan', 'queue:work', '--tries=3' -NoNewWindow -PassThru
Start-Sleep -Seconds 3

# 5. Tunnel HTTPS public
Etape "5/5 Ouverture du tunnel"
Write-Host "Cherchez la ligne  https://....trycloudflare.com  dans le cadre ci-dessous et ouvrez-la sur votre telephone." -ForegroundColor Yellow
Write-Host "Ctrl+C pour tout arreter." -ForegroundColor Yellow
try {
    cloudflared tunnel --no-autoupdate --url http://127.0.0.1:8000
}
finally {
    Write-Host ""
    Write-Host "Arret de l'application..."
    foreach ($p in @($serveur, $file)) {
        if ($p -and -not $p.HasExited) { taskkill /PID $p.Id /T /F | Out-Null }
    }
}
