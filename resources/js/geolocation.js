/**
 * Module de géolocalisation haute fiabilité multi-navigateurs WeAdmin
 * Compatibilité stricte : Safari (iOS/macOS), Chrome, Microsoft Edge, Firefox,
 * Opera / Opera Mobile / Opera Mini, Phoenix Browser, Samsung Internet et WebViews.
 */
export const WeAdminGeo = {
    cachedPosition: null,
    cacheTimestamp: 0,
    CACHE_TTL_MS: 30000, // 30 secondes maximum pour éviter les positions obsolètes

    /**
     * Détection complète de l'OS, du navigateur et des WebViews intégrées.
     */
    detectEnvironment() {
        const ua = navigator.userAgent || navigator.vendor || window.opera || '';
        const isIOS = /iPad|iPhone|iPod/.test(ua) && !window.MSStream;
        const isAndroid = /Android/i.test(ua);

        // Détection WebViews applicatives
        const isFacebook = /FBAN|FBAV/i.test(ua);
        const isInstagram = /Instagram/i.test(ua);
        const isWhatsApp = /WhatsApp/i.test(ua);
        const isMessenger = /Messenger/i.test(ua);
        const isTikTok = /musical_ly|BytedanceWebview|TikTok/i.test(ua);
        const isGenericWebView = /\bwv\b|WebView/i.test(ua);

        const inWebView = isFacebook || isInstagram || isWhatsApp || isMessenger || isTikTok || isGenericWebView;

        let appName = 'navigateur intégré';
        if (isWhatsApp) appName = 'WhatsApp';
        else if (isInstagram) appName = 'Instagram';
        else if (isFacebook || isMessenger) appName = 'Facebook';
        else if (isTikTok) appName = 'TikTok';

        // Détection précise du navigateur
        const isPhoenix = /PHX|Phoenix/i.test(ua);
        const isOperaMini = /Opera Mini/i.test(ua);
        const isOpera = /OPR\/|Opera/i.test(ua);
        const isEdge = /EdgA|EdgiOS|Edg\//i.test(ua);
        const isFirefox = /Firefox|FxiOS/i.test(ua);
        const isSamsung = /SamsungBrowser/i.test(ua);
        const isChrome = (/Chrome|CriOS/i.test(ua)) && !isEdge && !isOpera && !isSamsung && !isPhoenix;
        const isSafari = /Safari/i.test(ua) && !isChrome && !isEdge && !isOpera && !isFirefox && !isSamsung && !isPhoenix;

        let browserName = 'votre navigateur';
        if (isPhoenix) browserName = 'Phoenix Browser';
        else if (isOperaMini) browserName = 'Opera Mini';
        else if (isOpera) browserName = 'Opera';
        else if (isEdge) browserName = 'Microsoft Edge';
        else if (isFirefox) browserName = 'Mozilla Firefox';
        else if (isSamsung) browserName = 'Samsung Internet';
        else if (isChrome) browserName = 'Google Chrome';
        else if (isSafari) browserName = 'Safari';

        return {
            isIOS,
            isAndroid,
            inWebView,
            appName,
            browserName,
            isPhoenix,
            isOperaMini,
            isOpera,
            isEdge,
            isFirefox,
            isSamsung,
            isChrome,
            isSafari,
            recommendedBrowser: isIOS ? 'Safari' : 'Google Chrome',
            isSecure: window.isSecureContext
                || window.location.protocol === 'https:'
                || window.location.hostname === 'localhost'
                || window.location.hostname === '127.0.0.1'
        };
    },

    /**
     * Vérifie l'état de permission via Permissions API si supporté par le navigateur.
     *
     * @returns {Promise<'granted'|'prompt'|'denied'|'unknown'>}
     */
    async getPermissionState() {
        try {
            if (navigator.permissions && typeof navigator.permissions.query === 'function') {
                const status = await navigator.permissions.query({ name: 'geolocation' });
                return status?.state || 'unknown';
            }
        } catch (_) {}
        return 'unknown';
    },

    /**
     * Guide détaillé selon l'OS et le navigateur exact (Safari, Chrome, Edge, Firefox, Opera, Phoenix...).
     */
    getTroubleshootingGuide(errorCode = null) {
        const env = this.detectEnvironment();

        if (!env.isSecure) {
            return `
                <div class="alert alert-danger p-2 small mb-2 border-danger">
                    <i class="bi bi-shield-lock-fill me-1"></i>
                    <strong>Connexion HTTPS requise (${env.browserName}) :</strong><br>
                    Les navigateurs bloquent strictement le GPS sur une adresse HTTP non sécurisée. Ouvrez le site en <strong>https://</strong>.
                </div>
            `;
        }

        if (env.inWebView) {
            return `
                <div class="alert alert-warning p-2 small mb-2 border-warning">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <strong>Navigateur intégré détecté (${env.appName}) :</strong><br>
                    La géolocalisation et la caméra sont bloquées dans ${env.appName}.<br>
                    1. Touchez les <strong>trois points (••• ou ⋮)</strong> en haut ou en bas.<br>
                    2. Choisissez <strong>« Ouvrir dans ${env.recommendedBrowser} »</strong>.
                </div>
            `;
        }

        if (env.isOperaMini) {
            return `
                <div class="alert alert-warning p-2 small mb-2 border-warning text-start">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i>
                    <strong>Opera Mini détecté :</strong><br>
                    Le mode d'économie de données extrême d'Opera Mini compresse la page via un serveur distant et bloque le GPS réel.<br>
                    Ouvrez ce lien dans <strong>Google Chrome, Microsoft Edge, Firefox ou Opera standard (avec Économiseur/VPN désactivé)</strong>.
                </div>
            `;
        }

        if (env.isPhoenix) {
            return `
                <div class="small text-start p-2 rounded bg-light border text-dark">
                    <strong class="text-primary"><i class="bi bi-compass me-1"></i>Activer le GPS dans Phoenix Browser :</strong><br>
                    1. Activez d'abord la <strong>Localisation</strong> de votre téléphone (Haute précision).<br>
                    2. Dans Phoenix, ouvrez <strong>Menu (≡) › Paramètres › Confidentialité / Paramètres du site › Localisation › Autoriser</strong>.<br>
                    3. Vérifiez dans les Réglages Android › Applications › Phoenix › Autorisations que <strong>Position</strong> est sur « Toujours / Lorsque l'app est active ».<br>
                    4. Revenez ici et touchez <strong>« Réessayer »</strong> (ou utilisez Chrome).
                </div>
            `;
        }

        if (env.isOpera) {
            return `
                <div class="small text-start p-2 rounded bg-light border text-dark">
                    <strong class="text-primary"><i class="bi bi-globe me-1"></i>Activer le GPS dans Opera :</strong><br>
                    1. Désactivez impérativement le <strong>VPN intégré d'Opera</strong> et l'Économiseur de données (sinon votre position est faussée).<br>
                    2. Touchez le <strong>cadenas 🔒</strong> dans la barre d'adresse › <strong>Autorisations › Position › Autoriser</strong>.<br>
                    3. Activez le GPS sur votre téléphone puis touchez <strong>« Réessayer »</strong>.
                </div>
            `;
        }

        if (env.isFirefox) {
            return `
                <div class="small text-start p-2 rounded bg-light border text-dark">
                    <strong class="text-primary"><i class="bi bi-browser-firefox me-1"></i>Activer le GPS dans Mozilla Firefox :</strong><br>
                    1. Touchez l'icône de <strong>cadenas 🔒</strong> à gauche de l'adresse du site.<br>
                    2. Effacez ou modifiez l'autorisation <strong>Position / Géolocalisation › Autoriser</strong>.<br>
                    3. Vérifiez que la localisation système de l'appareil est activée, puis touchez <strong>« Réessayer »</strong>.
                </div>
            `;
        }

        if (env.isEdge) {
            return `
                <div class="small text-start p-2 rounded bg-light border text-dark">
                    <strong class="text-primary"><i class="bi bi-browser-edge me-1"></i>Activer le GPS dans Microsoft Edge :</strong><br>
                    1. Touchez le <strong>cadenas 🔒</strong> à gauche de la barre d'adresse › <strong>Autorisations pour ce site</strong>.<br>
                    2. Réglez <strong>Emplacement</strong> sur <strong>Autoriser</strong>.<br>
                    3. Activez la localisation du système puis touchez <strong>« Réessayer »</strong>.
                </div>
            `;
        }

        if (env.isIOS) {
            return `
                <div class="small text-start p-2 rounded bg-light border text-dark">
                    <strong class="text-primary"><i class="bi bi-apple me-1"></i>Activer le GPS sur iPhone / iPad (${env.browserName}) :</strong><br>
                    1. Ouvrez l'application <strong>Réglages</strong> de l'iPhone.<br>
                    2. Allez dans <strong>Confidentialité et sécurité › Service de localisation</strong> (activé tout en haut).<br>
                    3. Descendez jusqu'à <strong>Sites ${env.browserName === 'Safari' ? 'Safari' : env.browserName}</strong>, choisissez <strong>« Lorsque l'app est active »</strong> et activez <strong>« Position exacte »</strong>.<br>
                    4. Revenez ici et touchez <strong>« Réessayer »</strong>.
                </div>
            `;
        }

        return `
            <div class="small text-start p-2 rounded bg-light border text-dark">
                <strong class="text-primary"><i class="bi bi-geo-alt-fill me-1"></i>Activer le GPS (${env.browserName}) :</strong><br>
                1. Touchez l'icône <strong>cadenas 🔒</strong> (ou paramètres du site) à gauche de l'adresse URL.<br>
                2. Touchez <strong>Autorisations › Position › Autoriser</strong>.<br>
                3. Activez la <strong>Localisation (Haute précision)</strong> dans les réglages rapides du téléphone.<br>
                4. Revenez ici et touchez <strong>« Réessayer »</strong>.
            </div>
        `;
    },

    /**
     * Acquisition GPS stricte en 2 temps (synchrone dans le tick du geste utilisateur).
     * Rejette systématiquement en cas de refus ou d'impossibilité (jamais de contournement silencieux).
     *
     * @param {Object} options { forceRefresh: boolean, maxAccuracy: number }
     * @returns {Promise<GeolocationPosition>}
     */
    acquirePosition(options = {}) {
        const forceRefresh = options.forceRefresh || false;
        const env = this.detectEnvironment();
        const now = Date.now();

        if (!env.isSecure) {
            const err = new Error('Connexion HTTPS sécurisée requise pour la géolocalisation.');
            err.code = 1;
            return Promise.reject(err);
        }

        if (env.isOperaMini) {
            const err = new Error('Opera Mini ne fournit pas la géolocalisation GPS réelle. Utilisez Chrome, Safari, Edge, Firefox ou Opera standard.');
            err.code = 2;
            return Promise.reject(err);
        }

        if (!forceRefresh && this.cachedPosition && (now - this.cacheTimestamp < this.CACHE_TTL_MS)) {
            return Promise.resolve(this.cachedPosition);
        }

        if (!navigator.geolocation) {
            const err = new Error('La géolocalisation n\'est pas supportée par ce navigateur.');
            err.code = 2;
            return Promise.reject(err);
        }

        return new Promise((resolve, reject) => {
            let settled = false;
            let watchId = null;

            const cleanup = () => {
                if (watchId !== null) {
                    try { navigator.geolocation.clearWatch(watchId); } catch (_) {}
                    watchId = null;
                }
            };

            const finishSuccess = (pos) => {
                if (settled) return;
                if (!pos || !pos.coords || typeof pos.coords.latitude !== 'number' || typeof pos.coords.longitude !== 'number') {
                    return;
                }
                settled = true;
                cleanup();
                this.cachedPosition = pos;
                this.cacheTimestamp = Date.now();
                resolve(pos);
            };

            // Étape 1 : Fix GPS frais haute précision (maximumAge = 0 pour imposer une lecture réelle)
            const runStep1 = () => {
                try {
                    navigator.geolocation.getCurrentPosition(
                        (pos) => finishSuccess(pos),
                        (err1) => {
                            if (err1 && err1.code === 1) {
                                settled = true;
                                cleanup();
                                reject(err1);
                                return;
                            }
                            runStep2();
                        },
                        {
                            enableHighAccuracy: true,
                            timeout: 9000,
                            maximumAge: 0
                        }
                    );
                } catch (e) {
                    runStep2();
                }
            };

            // Étape 2 : Repli Wi-Fi / réseau cellulaire récent (<= 15s) uniquement si le GPS pur expire en intérieur
            const runStep2 = () => {
                if (settled) return;
                try {
                    navigator.geolocation.getCurrentPosition(
                        (pos) => finishSuccess(pos),
                        (err2) => {
                            if (settled) return;
                            settled = true;
                            cleanup();
                            reject(err2);
                        },
                        {
                            enableHighAccuracy: false,
                            timeout: 8000,
                            maximumAge: 15000
                        }
                    );
                } catch (e2) {
                    if (settled) return;
                    settled = true;
                    cleanup();
                    reject(e2);
                }
            };

            // Exécution synchrone obligatoire dans le clic utilisateur
            runStep1();

            // Écoute parallèle courte pour capter le meilleur signal GPS rapide
            try {
                watchId = navigator.geolocation.watchPosition(
                    (pos) => {
                        if (pos && pos.coords && pos.coords.accuracy <= 120) {
                            finishSuccess(pos);
                        }
                    },
                    () => {},
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                );
            } catch (_) {}
        });
    }
};

window.WeAdminGeo = WeAdminGeo;
