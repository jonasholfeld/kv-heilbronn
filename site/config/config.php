<?php

// Credentials live in a .env file (not in git, see .env.example); real
// environment variables take precedence. On the server it sits one folder
// above the website, out of reach of the web server; locally in the
// project folder.
$envFile = null;
foreach ([dirname(__DIR__, 3) . '/.env', dirname(__DIR__, 2) . '/.env'] as $candidate) {
    if (is_file($candidate) && is_readable($candidate)) {
        $envFile = $candidate;
        break;
    }
}
if ($envFile) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        if (getenv($key) === false) {
            putenv($key . '=' . trim($value, '"\''));
        }
    }
}

$debug = getenv('KIRBY_DEBUG');
$host = $_SERVER['HTTP_HOST'] ?? '';
$isLocalHost = in_array(explode(':', $host)[0], ['127.0.0.1', 'localhost'], true);
$isDebug = $debug !== false
    ? filter_var($debug, FILTER_VALIDATE_BOOL)
    : $isLocalHost;

return [
    'debug' => $isDebug,

    // Fixed base URL for links (also in Panel e-mails), so a forged Host
    // header can't change them and a proxy's port/scheme doesn't leak in.
    // Unknown hosts get the main address; locally and in CLI scripts the
    // address is detected.
    'url' => ($isLocalHost || PHP_SAPI === 'cli') ? null : ([
        'neu.kunstverein-heilbronn.de'    => 'https://neu.kunstverein-heilbronn.de',
        'kvheilbronn.jholfeld.uber.space' => 'https://kvheilbronn.jholfeld.uber.space',
    ][strtolower(explode(':', $host)[0])] ?? 'https://kunstverein-heilbronn.de'),

    // Rendered HTML is cached and flushed automatically on every Panel change
    'cache' => [
        'pages' => [
            'active' => !$isDebug,
            // home picks random items (archive exhibition, edition, catalogue) on every load
            'ignore' => fn ($page) => in_array($page->template()->name(), ['error', 'home'], true),
        ],
    ],

    'hooks' => [
        // These templates sort content by today's date (current/upcoming/archive;
        // trips only take registrations until they start), so their cached HTML
        // must not outlive the day
        'page.render:before' => function (string $contentType, array $data, Kirby\Cms\Page $page) {
            if (in_array($page->intendedTemplate()->name(), ['home', 'ausstellungen', 'termine', 'reisen', 'reise'], true)) {
                kirby()->response()->expires(strtotime('tomorrow'));
            }

            return $data;
        },
    ],

    // Form mails (site/plugins/kv-forms)
    'email' => [
        'transport' => [
            'type'     => 'smtp',
            'host'     => getenv('MAIL_HOST') ?: 'localhost',
            'port'     => (int)(getenv('MAIL_PORT') ?: 587),
            'security' => getenv('MAIL_SECURITY') ?: 'tls',
            'auth'     => true,
            'username' => getenv('MAIL_USERNAME') ?: '',
            'password' => getenv('MAIL_PASSWORD') ?: '',
        ],
    ],
    'kv.forms.from'     => getenv('MAIL_FROM') ?: '',
    'kv.forms.fromName' => getenv('MAIL_FROM_NAME') ?: 'Kunstverein Heilbronn',

    // These also apply to resizing uploads (file blueprint `create`), so the
    // WebP format is set per thumb in site/plugins/kv-images instead of here
    'thumbs' => [
        'quality' => 78,
        // Widths for the `image` snippet
        'srcsets' => [
            // 2500: the largest upload (file blueprint `create`), so the
            // zoomed images stay sharp on retina screens
            'default' => [400, 800, 1200, 1600, 2000, 2500],
        ],
    ],
];
