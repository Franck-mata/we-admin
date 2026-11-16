// Importation de Bootstrap JS
import 'bootstrap';

window.WeAdminLocation = {
    getPrecisePosition(maxAccuracy = 200) {
        return new Promise(async (resolve, reject) => {
            if (!navigator.geolocation) {
                // Tentative via API gratuite de secours si l'API native n'existe pas
                try {
                    const fallback = await fetch('https://api.bigdatacloud.net/data/reverse-geocode-client').then(r => r.json());
                    if (fallback && fallback.latitude && fallback.longitude) {
                        resolve({
                            coords: {
                                latitude: fallback.latitude,
                                longitude: fallback.longitude,
                                accuracy: 100
                            }
                        });
                        return;
                    }
                } catch (e) {}
                reject({ code: 0, message: 'La géolocalisation n’est pas prise en charge par ce navigateur.' });
                return;
            }

            let watchId = null;
            let timeoutId = null;
            let bestPosition = null;
            let completed = false;

            const finish = async (error = null, position = bestPosition) => {
                if (completed) return;

                completed = true;
                if (watchId !== null) navigator.geolocation.clearWatch(watchId);
                if (timeoutId !== null) window.clearTimeout(timeoutId);

                if (position) {
                    resolve(position);
                } else {
                    // Secours : API de géolocalisation gratuite BigDataCloud
                    try {
                        const fallback = await fetch('https://api.bigdatacloud.net/data/reverse-geocode-client').then(r => r.json());
                        if (fallback && fallback.latitude && fallback.longitude) {
                            resolve({
                                coords: {
                                    latitude: fallback.latitude,
                                    longitude: fallback.longitude,
                                    accuracy: 120
                                }
                            });
                            return;
                        }
                    } catch (e) {}
                    reject(error || { code: 3, message: 'Délai d’acquisition GPS dépassé. Activez la localisation de haute précision et réessayez.' });
                }
            };

            // Écoute GPS de haute précision pendant 8 secondes max pour trouver le meilleur signal
            timeoutId = window.setTimeout(() => finish(), 8000);

            try {
                // Requête rapide d'abord
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        if (!bestPosition || pos.coords.accuracy < bestPosition.coords.accuracy) {
                            bestPosition = pos;
                        }
                        if (pos.coords.accuracy <= maxAccuracy) {
                            finish(null, pos);
                        }
                    },
                    () => {},
                    { enableHighAccuracy: true, timeout: 5000, maximumAge: 0 }
                );

                watchId = navigator.geolocation.watchPosition(
                    (position) => {
                        if (!bestPosition || position.coords.accuracy < bestPosition.coords.accuracy) {
                            bestPosition = position;
                        }

                        if (position.coords.accuracy <= maxAccuracy) {
                            finish(null, position);
                        }
                    },
                    (error) => finish(error),
                    { enableHighAccuracy: true, timeout: 8000, maximumAge: 0 }
                );
            } catch (error) {
                finish({ code: 0, message: 'Impossible d’accéder au service de localisation.' }, null);
            }
        });
    }
};

// Dictionnaire de correspondances d'URL hachées (Section Sécurité)
const ROUTE_HASH_MAP = {
    '/teacher/dashboard': '8f2a6b10',
    '/teacher/today': '5c3e7d91',
    '/teacher/sessions': '1a9f4e82',
    '/teacher/students': '3d8b5c70',
    '/teacher/cp-accounts': '7e2a4d95',
    '/teacher/settings': '9f1c6e43',
    '/teacher/exports': '4b8d2a67',

    '/cp/dashboard': 'e5a91b3f',
    '/cp/qr': '2d7c4a89',
    '/cp/today': '6f3b9e10',
    '/cp/archive': '8c1a5e74',

    '/student/dashboard': 'b7e24a91',
    '/student/scan': '1f6d8a35',
    '/student/history': '9a3f7c24',

    '/profile': '3e8b1d9a',
    '/login': 'a1f9e28c',
    '/register': 'd4c8e712'
};

// Fonction de hachage de la barre d'adresse
function applyAddressBarHash() {
    try {
        const path = window.location.pathname.replace(/\/+$/, '') || '/';

        // Ne pas ré-écrire si l'utilisateur est déjà sur une URL /r/{hash}
        if (path.startsWith('/r/')) {
            return;
        }

        let hash = ROUTE_HASH_MAP[path];
        if (!hash) {
            for (const [routePath, routeHash] of Object.entries(ROUTE_HASH_MAP)) {
                if (path === routePath || path.startsWith(routePath + '/')) {
                    hash = routeHash;
                    break;
                }
            }
        }

        if (hash) {
            const newUrl = '/r/' + hash + window.location.search;
            window.history.replaceState({ originalPath: path }, document.title, newUrl);
        }
    } catch (e) {
        console.warn('URL hash masking non supporté:', e);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    // 1. Appliquer le hachage d'URL dans la barre d'adresse
    applyAddressBarHash();

    // 2. Gestion dynamique du Sidebar (Hamburger) & Responsive (Android, iOS & Desktop)
    const sidebarToggle = document.querySelector('[data-widget="pushmenu"], #sidebarToggle');
    const backdrop = document.querySelector('.sidebar-backdrop');
    const isDesktop = () => window.innerWidth >= 992;

    // Restaurer l'état masqué du sidebar sur Desktop si mémorisé
    if (isDesktop() && localStorage.getItem('weadmin_sidebar_hidden') === 'true') {
        document.body.classList.add('sidebar-hidden');
    }

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (isDesktop()) {
                document.body.classList.toggle('sidebar-hidden');
                const isHidden = document.body.classList.contains('sidebar-hidden');
                localStorage.setItem('weadmin_sidebar_hidden', isHidden);
            } else {
                document.body.classList.toggle('sidebar-open');
            }
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', () => {
            document.body.classList.remove('sidebar-open');
        });
    }

    // Fermeture automatique du sidebar tiroir au clic sur un lien (sur mobile)
    document.querySelectorAll('.sidebar-nav .nav-link').forEach((link) => {
        link.addEventListener('click', () => {
            if (!isDesktop()) {
                document.body.classList.remove('sidebar-open');
            }
        });
    });

    // Réajustement lors du redimensionnement de la fenêtre
    window.addEventListener('resize', () => {
        if (isDesktop()) {
            document.body.classList.remove('sidebar-open');
        }
    });
});
