/**
 * Application installable (PWA) :
 * - enregistre le service worker (public/sw.js) ;
 * - affiche un bandeau quand la connexion est coupée ;
 * - propose discrètement l'installation (Android : bouton natif ; iPhone : explication Partager › Écran d'accueil).
 * Fonctionne aussi avec wire:navigate (le corps de page est remplacé : on réapplique l'état à chaque navigation).
 */

const DISMISS_KEY = 'loyerpro.install.dismissed';
const DISMISS_DAYS = 21;
const BANNER_DELAY_MS = 4000;

let deferredPrompt = null;
let bannerTimer = null;

const ua = navigator.userAgent;
const isIos = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
const isMobile = isIos || /android|mobile/i.test(ua) || window.matchMedia('(pointer: coarse)').matches;

const isStandalone = () => window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

const all = (selector) => document.querySelectorAll(selector);
const show = (selector, visible) => all(selector).forEach((el) => (el.hidden = !visible));

function recentlyDismissed() {
    const at = Number(localStorage.getItem(DISMISS_KEY) || 0);
    return Date.now() - at < DISMISS_DAYS * 24 * 3600 * 1000;
}

function canInstall() {
    return !isStandalone() && (deferredPrompt !== null || isIos);
}

function refreshInstallUi() {
    // Entrée « Installer l'app » du menu Plus : visible tant que l'app n'est pas installée.
    show('[data-pwa-install-menu]', !isStandalone());
    show('[data-pwa-banner-ios]', isIos);
    show('[data-pwa-banner-android]', !isIos);
    show('[data-pwa-help-ios]', isIos);
    show('[data-pwa-help-android]', !isIos);
    show('[data-pwa-help-desktop]', !isMobile);

    clearTimeout(bannerTimer);
    if (!isMobile || !canInstall() || recentlyDismissed()) {
        show('[data-pwa-banner]', false);
        return;
    }
    bannerTimer = setTimeout(() => show('[data-pwa-banner]', canInstall() && !recentlyDismissed()), BANNER_DELAY_MS);
}

async function install() {
    if (deferredPrompt) {
        deferredPrompt.prompt();
        const { outcome } = await deferredPrompt.userChoice;
        deferredPrompt = null;
        if (outcome !== 'accepted') localStorage.setItem(DISMISS_KEY, String(Date.now()));
        refreshInstallUi();
        return;
    }
    // Navigateur sans installation directe (iPhone, Firefox…) : aide pas à pas.
    all('[data-pwa-help]').forEach((dialog) => dialog.showModal?.());
}

function refreshOnlineUi() {
    show('[data-pwa-offline]', !navigator.onLine);
}

function rememberPalette() {
    // La page hors ligne (statique) reprend les couleurs de la palette choisie.
    const palette = document.documentElement.dataset.theme;
    if (palette) localStorage.setItem('loyerpro.palette', palette);
}

function refreshAll() {
    refreshInstallUi();
    refreshOnlineUi();
    rememberPalette();
}

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault(); // on remplace la mini-barre de Chrome par notre bandeau, plus discret
    deferredPrompt = event;
    refreshInstallUi();
});

window.addEventListener('appinstalled', () => {
    deferredPrompt = null;
    refreshInstallUi();
});

window.addEventListener('online', refreshOnlineUi);
window.addEventListener('offline', refreshOnlineUi);
document.addEventListener('DOMContentLoaded', refreshAll);
document.addEventListener('livewire:navigated', refreshAll);

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-pwa-install], [data-pwa-install-menu]')) {
        install();
    } else if (event.target.closest('[data-pwa-dismiss]')) {
        localStorage.setItem(DISMISS_KEY, String(Date.now()));
        show('[data-pwa-banner]', false);
    }
});

if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
    });
}
