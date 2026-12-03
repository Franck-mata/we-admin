/**
 * Module de géolocalisation haute fiabilité WeAdmin
 * Spécialement optimisé pour iPhone (iOS Safari / Chrome WebKit) et Android (Chrome / Samsung Internet).
 * Répond aux exigences de robustesse du Point 3 de prompt_agent_ia.md :
 * - Déclenchement synchrone au geste utilisateur
 * - Stratégie d'acquisition en 2 temps (HighAccuracy -> LowAccuracy + cache)
 * - Détection et guidage WebViews (WhatsApp, Instagram, Facebook...)
 * - Instructions guidées spécifiques par OS
 * - Réessai sans rechargement de page
 */
export const WeAdminGeo = {
    cachedPosition: null,
    cacheTimestamp: 0,
    CACHE_TTL_MS: 60000, // 60 secondes de validité en cache

    /**
     * Détection du système d'exploitation et des navigateurs intégrés (WebViews)
     */
    detectEnvironment() {
        const ua = navigator.userAgent || navigator.vendor || window.opera || '';
        const isIOS = /iPad|iPhone|iPod/.test(ua) && !window.MSStream;
        const isAndroid = /Android/.test(ua);

        // Détection WebViews applicatives courantes à Kinshasa / RDC
        const isFacebook = /FBAN|FBAV/i.test(ua);
        const isInstagram = /Instagram/i.test(ua);
        const isWhatsApp = /WhatsApp/i.test(ua);
        const isMessenger = /Messenger/i.test(ua);
        const isTikTok = /musical_ly|BytedanceWebview|TikTok/i.test(ua);
        const isGenericWebView = /WebView|wv/.test(ua);

        const inWebView = isFacebook || isInstagram || isWhatsApp || isMessenger || isTikTok || isGenericWebView;

        let appName = 'navigateur interne';
        if (isWhatsApp) appName = 'WhatsApp';
        else if (isInstagram) appName = 'Instagram';
        else if (isFacebook || isMessenger) appName = 'Facebook';
        else if (isTikTok) appName = 'TikTok';

        return {
            isIOS,
            isAndroid,
            inWebView,
            appName,
            recommendedBrowser: isIOS ? 'Safari' : 'Google Chrome',
            isSecure: window.isSecureContext || window.location.protocol === 'https:' || window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1'
        };
    },

    /**
     * Instructions pas à pas pour autoriser le GPS sans bloquer l'utilisateur
     */
    getTroubleshootingGuide(errorCode = null) {
        const env = this.detectEnvironment();

        if (env.inWebView) {
            return `
                <div class="alert alert-warning p-2 small mb-2 border-warning">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <strong>Navigateur intégré détecté (${env.appName}) :</strong><br>
                    Pour que votre appareil photo et votre GPS soient autorisés :<br>
                    1. Touchez les <strong>trois petits points (••• ou ⋮)</strong> en haut ou en bas.<br>
                    2. Choisissez <strong>« Ouvrir dans le navigateur externe »</strong> (${env.recommendedBrowser}).
                </div>
            `;
        }

        if (env.isIOS) {
            return `
                <div class="small text-start p-2 rounded bg-light border text-dark">
                    <strong class="text-primary"><i class="bi bi-apple me-1"></i>Activer le GPS sur iPhone (iOS) :</strong><br>
                    1. Ouvrez l'application <strong>Réglages</strong> de votre iPhone.<br>
                    2. Allez dans <strong>Confidentialité et sécurité › Service de localisation</strong>.<br>
                    3. Vérifiez que la localisation est activée tout en haut.<br>
                    4. Descendez jusqu'à <strong>Sites Safari</strong> (ou Chrome), choisissez <strong>« Lorsque l'app est active »</strong> et cochez <strong>« Position exacte »</strong>.<br>
                    5. Revenez ici et touchez simplement <strong>« Réessayer »</strong>.
                </div>
            `;
        }

        return `
            <div class="small text-start p-2 rounded bg-light border text-dark">
                <strong class="text-primary"><i class="bi bi-android2 me-1"></i>Activer le GPS sur Android :</strong><br>
                1. Touchez l'icône de cadenas ou de paramètres à gauche de l'adresse du site dans Chrome.<br>
                2. Touchez <strong>Autorisations</strong> puis activez <strong>Position</strong>.<br>
                3. Activez le bouton <strong>Localisation</strong> dans le volet déroulant de votre téléphone.<br>
                4. Revenez ici et touchez <strong>« Réessayer »</strong>.
            </div>
        `;
    },

    /**
     * Acquisition GPS en deux temps (synchrone dans le tick du clic utilisateur)
     * Étape 1 : enableHighAccuracy: true (timeout 8s)
     * Étape 2 : fallback enableHighAccuracy: false + maximumAge: 60s (timeout 7s)
     *
     * @param {Object} options { forceRefresh: boolean, maxAccuracy: number }
     * @returns {Promise<GeolocationPosition>}
     */
    acquirePosition(options = {}) {
        const forceRefresh = options.forceRefresh || false;
        const now = Date.now();

        // Réutiliser la position mémoire si récente (évite un nouveau dialogue iOS)
        if (!forceRefresh && this.cachedPosition && (now - this.cacheTimestamp < this.CACHE_TTL_MS)) {
            return Promise.resolve(this.cachedPosition);
        }

        if (!navigator.geolocation) {
            const err = new Error('La géolocalisation n\'est pas supportée par votre navigateur.');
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
                settled = true;
                cleanup();
                this.cachedPosition = pos;
                this.cacheTimestamp = Date.now();
                resolve(pos);
            };

            // Étape 1 : Haute précision immédiate
            const runStep1 = () => {
                try {
                    navigator.geolocation.getCurrentPosition(
                        (pos) => finishSuccess(pos),
                        (err1) => {
                            console.warn('[WeAdminGeo] Étape 1 GPS échouée :', err1.message);
                            // Si refus explicite de l'utilisateur (code 1), inutile d'insister sans changer les réglages
                            if (err1.code === 1) {
                                settled = true;
                                cleanup();
                                reject(err1);
                                return;
                            }
                            // Sinon (timeout ou indisponible), passage à l'étape 2
                            runStep2();
                        },
                        {
                            enableHighAccuracy: true,
                            timeout: 8000,
                            maximumAge: 15000
                        }
                    );
                } catch (e) {
                    runStep2();
                }
            };

            // Étape 2 : Repli tolérant antennes/réseau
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
                            timeout: 7000,
                            maximumAge: 60000
                        }
                    );
                } catch (e2) {
                    if (settled) return;
                    settled = true;
                    cleanup();
                    reject(e2);
                }
            };

            // Lancement synchrone dans le tick du clic
            runStep1();

            // Écoute de pré-chauffe courte en parallèle
            try {
                watchId = navigator.geolocation.watchPosition(
                    (pos) => {
                        if (pos && pos.coords && pos.coords.accuracy <= 100) {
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
