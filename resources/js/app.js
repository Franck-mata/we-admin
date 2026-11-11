// Importation de Bootstrap JS
import 'bootstrap';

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
