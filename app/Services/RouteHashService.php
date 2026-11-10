<?php

namespace App\Services;

class RouteHashService
{
    /**
     * Table de correspondance bidirectionnelle des routes hachées.
     * Associe un hash unique de lettres et chiffres à chaque page de l'application.
     *
     * @var array<string, string>
     */
    protected static array $routeMap = [
        // Espace Titulaire
        'teacher.dashboard' => '8f2a6b10',
        'teacher.today' => '5c3e7d91',
        'teacher.sessions.index' => '1a9f4e82',
        'teacher.students.index' => '3d8b5c70',
        'teacher.cp-accounts.index' => '7e2a4d95',
        'teacher.settings.edit' => '9f1c6e43',
        'teacher.exports.index' => '4b8d2a67',

        // Espace Chef de Promotion
        'cp.dashboard' => 'e5a91b3f',
        'cp.qr' => '2d7c4a89',
        'cp.today' => '6f3b9e10',
        'cp.archive' => '8c1a5e74',

        // Espace Étudiant
        'student.dashboard' => 'b7e24a91',
        'student.scan' => '1f6d8a35',
        'student.history' => '9a3f7c24',

        // Profil & Authentification
        'profile.show' => '3e8b1d9a',
        'login' => 'a1f9e28c',
        'register' => 'd4c8e712',
    ];

    /**
     * Retourne le hash hexadécimal pour un nom de route ou une URL.
     */
    public static function getHashForRoute(string $routeName): string
    {
        return self::$routeMap[$routeName] ?? substr(hash('crc32b', $routeName), 0, 8);
    }

    /**
     * Retrouve le nom de la route à partir de son hash.
     */
    public static function getRouteByHash(string $hash): ?string
    {
        $flipped = array_flip(self::$routeMap);

        return $flipped[$hash] ?? null;
    }

    /**
     * Dictionnaire complet exportable en JSON pour le JavaScript frontend.
     *
     * @return array<string, string>
     */
    public static function getAllMappings(): array
    {
        return self::$routeMap;
    }
}

