<?php

declare(strict_types=1);

/**
 * Configuration centralisée du blog.
 *
 * Toutes les valeurs sensibles sont lues depuis l'environnement (.env local
 * en développement, variables d'environnement du serveur en production).
 * Aucune valeur sensible n'est codée en dur.
 *
 * @package App\Core
 */

return [
    'app' => [
        'name'        => getenv('APP_NAME')        ?: 'EDA Blog',
        'env'         => getenv('APP_ENV')         ?: 'production',
        'debug'       => filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOL),
        'url'         => getenv('APP_URL')         ?: 'http://localhost:8000',
        'key'         => getenv('APP_KEY')         ?: '',
        'locale'      => getenv('APP_LOCALE')      ?: 'fa_IR',
        'timezone'    => getenv('APP_TIMEZONE')    ?: 'Asia/Tehran',
    ],

    'database' => [
        // SQLite only — embedded in PHP via ext-sqlite3, no server required.
        // Default path is absolute (relative to project root) so it works
        // regardless of CWD when PHP built-in server sets docroot=public/.
        'path'      => getenv('DB_PATH') ?: __DIR__ . '/../storage/blog.sqlite',
        // If DB_PATH is a relative path (from .env), resolve it against the
        // project root so it works under any CWD.
        'base'      => dirname(__DIR__),
        // Busy timeout in ms — avoids "database is locked" under concurrent reads.
        'timeout'   => 5000,
        // WAL: readers never block writers; recommended for production.
        'journal'   => 'WAL',
        // Foreign keys enforced (needed for cascade deletes of comments).
        'foreign'   => true,
    ],

    'session' => [
        'name'      => getenv('SESSION_NAME') ?: 'eda_blog',
        'lifetime'  => 0,
        'path'      => '/',
        'domain'    => '',
        'secure'    => filter_var(getenv('SESSION_SECURE') ?: 'false', FILTER_VALIDATE_BOOL),
        'httponly'  => true,
        'samesite'  => 'Strict',
    ],

    'blog' => [
        'posts_per_page'  => (int) (getenv('BLOG_PER_PAGE') ?: 6),
        'excerpt_length'  => 280,
        'allow_comments'  => filter_var(getenv('BLOG_COMMENTS') ?: 'true', FILTER_VALIDATE_BOOL),
        'comment_rate'    => 3,   // max 3 comments per minute per IP
        'rss_items'       => 20,
    ],

    'security' => [
        'argon_cost'   => [
            'memory_cost' => 1 << 16, // 64 MB
            'time_cost'   => 4,
            'threads'     => 2,
        ],
    ],
];
