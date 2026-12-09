// Importation de Bootstrap JS et exposition globale pour les modales
import * as bootstrap from 'bootstrap';
import { WeAdminGeo } from './geolocation';

window.bootstrap = bootstrap;
window.WeAdminGeo = WeAdminGeo;

/**
 * Service de géolocalisation pour WeAdmin (ISIPA Shaumba).
 * Optimisé pour les téléphones mobiles et les environnements fermés (campus universitaire).
 */
window.WeAdminLocation = {
    /**
     * Complète une position GPS avec une altitude exploitable.
     *
     * Le navigateur renvoie souvent `coords.altitude = null` (Android, postes
     * de bureau). Dans ce cas on interroge l'API gratuite Open-Meteo, qui donne
     * l'altitude au-dessus du niveau de la mer pour un couple lat/lng.
     */
    async withAltitude(position) {
        if (!position || !position.coords) return position;

        const coords = position.coords;
        const enriched = {
            coords: {
                latitude: coords.latitude,
                longitude: coords.longitude,
                accuracy: coords.accuracy,
                altitude: coords.altitude,
                altitudeAccuracy: coords.altitudeAccuracy,
                heading: coords.heading,
                speed: coords.speed
            },
            timestamp: position.timestamp,
            altitudeSource: 'gps'
        };

        const hasGpsAltitude = typeof coords.altitude === 'number' && Number.isFinite(coords.altitude);
        if (hasGpsAltitude) {
            return enriched;
        }

        const fallback = await window.WeAdminLocation.fetchOrthometricAltitude(coords.latitude, coords.longitude);
        if (fallback !== null) {
            enriched.coords.altitude = fallback;
            // SRTM 30 m : erreur verticale typique de 10 à 16 m.
            enriched.coords.altitudeAccuracy = 15;
            enriched.altitudeSource = 'open-meteo';
        }

        return enriched;
    },

    /**
     * Altitude au-dessus du niveau de la mer via Open-Meteo (gratuit, sans clé).
     */
    async fetchOrthometricAltitude(latitude, longitude) {
        try {
            const url = 'https://api.open-meteo.com/v1/elevation?latitude='
                + encodeURIComponent(latitude)
                + '&longitude='
                + encodeURIComponent(longitude);
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) {
                return null;
            }
            const data = await response.json();
            const value = Array.isArray(data.elevation) ? data.elevation[0] : null;

            return typeof value === 'number' && Number.isFinite(value) ? value : null;
        } catch (error) {
            console.warn('[WeAdminLocation] Altitude indisponible (Open-Meteo) :', error);

            return null;
        }
    },

    /**
     * Tente de récupérer la position GPS précise de l'utilisateur avec la stratégie 2-temps de WeAdminGeo.
     * Propage l'erreur si `throwOnError` est true ou si l'utilisateur refuse explicitement la localisation.
     *
     * @param {number} maxAccuracy - Précision souhaitée en mètres (ex: 250m)
     * @param {number} timeoutMs - Temps d'attente maximum pour l'écoute GPS (défaut: 10s)
     * @param {boolean} throwOnError - Rejeter la promesse si le GPS échoue ou est refusé
     * @returns {Promise<GeolocationPosition|null>}
     */
    async getPrecisePosition(maxAccuracy = 250, timeoutMs = 10000, throwOnError = false) {
        try {
            const pos = await window.WeAdminGeo.acquirePosition({ maxAccuracy });
            if (pos) {
                return await window.WeAdminLocation.withAltitude(pos);
            }
            if (throwOnError) {
                const err = new Error('Position GPS indisponible.');
                err.code = 2;
                throw err;
            }
            return null;
        } catch (err) {
            console.warn('[WeAdminLocation] Échec acquisition GPS :', err);
            if (throwOnError || (err && err.code === 1)) {
                throw err;
            }
            return null;
        }
    }
};

// Dictionnaire de correspondances d'URL hachées (Section Sécurité)
const ROUTE_HASH_MAP = {
    '/teacher/dashboard': '8f2a6b10',
    '/teacher/today': '5c3e7d91',
    '/teacher/sessions': '3e4a5b67',
    '/teacher/students': '7f8a9b01',
    '/teacher/settings': '1b2c3d4e',
    '/teacher/exports': '9a0b1c2d',
    '/cp/dashboard': '2c3d4e5f',
    '/cp/qr': '6e7f8a9b',
    '/cp/manual': '4d5e6f7a',
    '/cp/archive': '0b1c2d3e',
    '/student/dashboard': 'a1b2c3d4',
    '/student/scan': 'e5f6a7b8',
    '/student/history': 'c9d0e1f2'
};

document.addEventListener('DOMContentLoaded', () => {
    // Bouton de masquage / affichage du menu latéral sur mobile et desktop
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
    const sidebar = document.querySelector('.main-sidebar');
    const backdrop = document.querySelector('.sidebar-backdrop');

    const closeSidebarMobile = () => {
        document.body.classList.remove('sidebar-open');
        if (sidebar) sidebar.classList.remove('show');
        if (backdrop) backdrop.classList.remove('show');
    };

    const openSidebarMobile = () => {
        document.body.classList.add('sidebar-open');
        if (sidebar) sidebar.classList.add('show');
        if (backdrop) backdrop.classList.add('show');
    };

    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', (e) => {
            e.preventDefault();
            if (window.innerWidth >= 992) {
                document.body.classList.toggle('sidebar-hidden');
            } else {
                if (document.body.classList.contains('sidebar-open') || sidebar.classList.contains('show')) {
                    closeSidebarMobile();
                } else {
                    openSidebarMobile();
                }
            }
        });

        if (sidebarCloseBtn) {
            sidebarCloseBtn.addEventListener('click', (e) => {
                e.preventDefault();
                closeSidebarMobile();
            });
        }

        if (backdrop) {
            backdrop.addEventListener('click', closeSidebarMobile);
        }

        // Fermeture automatique lors du clic sur un lien du menu latéral sur mobile
        const navLinks = sidebar.querySelectorAll('.sidebar-nav a');
        navLinks.forEach((link) => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 992) {
                    closeSidebarMobile();
                }
            });
        });

        // Fermeture à la touche Échap
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && document.body.classList.contains('sidebar-open')) {
                closeSidebarMobile();
            }
        });
    }

    // Gestion du mode plein écran (PWA / affichage du QR dynamique en cours)
    const fullscreenToggle = document.getElementById('fullscreenToggle');
    if (fullscreenToggle) {
        fullscreenToggle.addEventListener('click', () => {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(() => {});
            } else if (document.exitFullscreen) {
                document.exitFullscreen().catch(() => {});
            }
        });
    }
});
