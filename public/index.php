<?php

use App\Kernel;

// Deux situations, une seule règle : une page = une adresse.
//  - Le serveur réécrit les adresses (serveur de développement PHP, ou Apache qui lit le .htaccess,
//    lequel définit alors FOODGALAXY_CLEAN_URLS) : adresses propres, sans « index.php ».
//  - Apache ignore le .htaccess (serveur pédagogique, AllowOverride None) : une adresse sans
//    « index.php » y renvoie 404. On ramène donc « …/public/ » sur « …/public/index.php/ »
//    pour que tous les liens générés par Symfony contiennent index.php.
(static function (): void {
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    if (!str_ends_with($script, '/index.php')) {
        return;
    }

    $base = substr($script, 0, -\strlen('/index.php'));
    $hasIndex = 1 === preg_match('#^'.preg_quote($script, '#').'(?=[/?]|$)#', $uri);
    $cleanUrls = 'cli-server' === \PHP_SAPI
        || isset($_SERVER['FOODGALAXY_CLEAN_URLS'])
        || isset($_SERVER['REDIRECT_FOODGALAXY_CLEAN_URLS']);

    if ($cleanUrls !== $hasIndex) {
        return;
    }

    $rest = str_starts_with($uri, $hasIndex ? $script : $base) ? substr($uri, \strlen($hasIndex ? $script : $base)) : '';
    // Un seul « / » au début : « //site.com » serait compris comme un autre site.
    $target = ($hasIndex ? $base : $script).'/'.ltrim($rest, '/');
    // 307 : un formulaire envoyé (POST) garde sa méthode et ses données.
    header('Location: '.$target, true, \in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true) ? 302 : 307);
    exit;
})();

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return static function (array $context) {
    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
