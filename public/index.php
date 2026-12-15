<?php

use App\Kernel;

// Apache ignore le .htaccess sur ce serveur (AllowOverride None) : les adresses sans
// « index.php » renvoient 404. On ramène donc l'entrée « …/public/ » sur « …/public/index.php/ »
// pour que tous les liens générés par Symfony contiennent index.php.
$script = $_SERVER['SCRIPT_NAME'] ?? '';
$uri = $_SERVER['REQUEST_URI'] ?? '';
if (str_ends_with($script, '/index.php') && !str_starts_with($uri, $script)) {
    $base = substr($script, 0, -\strlen('/index.php'));
    $rest = str_starts_with($uri, $base) ? substr($uri, \strlen($base)) : '/';
    header('Location: '.$script.('' === $rest ? '/' : $rest), true, 302);
    exit;
}

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return static function (array $context) {
    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
