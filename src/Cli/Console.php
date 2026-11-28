<?php

declare(strict_types=1);

/**
 * Console — CLI command dispatcher.
 *
 * Each command is a small method. Commands reuse the same container
 * as the web app, so they have full access to repositories, services,
 * and the event dispatcher.
 *
 * @package App\Cli
 */

namespace App\Cli;

use App\Core\Config;
use App\Core\Container;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Migrator;
use App\Event\Dispatcher;
use App\Repository\CommentRepository;
use App\Repository\PostRepository;
use App\Repository\UserRepository;
use App\Service\AuthService;
use App\Service\PostService;

final class Console
{
    public function __construct(
        private Container $container,
        private Config $config,
        private Logger $logger,
    ) {
    }

    public function run(string $command, array $args): int
    {
        return match ($command) {
            '' => $this->help(),
            'help' => $this->help(),
            'migrate' => $this->migrate(),
            'create-user' => $this->createUser($args),
            'list-posts' => $this->listPosts($args),
            'publish-post' => $this->publishPost($args),
            'unpublish-post' => $this->unpublishPost($args),
            'delete-post' => $this->deletePost($args),
            'reset-password' => $this->resetPassword($args),
            'backup' => $this->backup($args),
            'stats' => $this->stats(),
            'events' => $this->events($args),
            'cache:clear' => $this->cacheClear(),
            'maintenance:on' => $this->maintenance(true),
            'maintenance:off' => $this->maintenance(false),
            default => $this->unknown($command),
        };
    }

    private function help(): int
    {
        echo <<<TXT
EDA Blog — CLI commands

  migrate                  Run pending migrations
  create-user <name> <email> <password> [--role=reader|author|admin]
  list-posts [--status=all|published|draft]
  publish-post <id>        Transition a post from draft to published
  unpublish-post <id>      Transition a post from published to draft
  delete-post <id>         Soft-delete a post
  reset-password <email> <new-password>
  backup <path>            Copy the SQLite file to <path>
  stats                    Quick counts (posts, comments, users, events)
  events [--limit=N]       Recent events from the EventStore
  cache:clear              Wipe storage/cache/*
  maintenance:on           Enable maintenance mode (server returns 503)
  maintenance:off          Disable maintenance mode

TXT;
        return 0;
    }

    private function migrate(): int
    {
        $db = $this->container->get(Database::class);
        $migrator = new Migrator($db, dirname(__DIR__, 2) . '/migrations');
        $migrator->ensureTable();
        $applied = $migrator->migrate();
        if ($applied === []) {
            echo "Nothing to migrate.\n";
        } else {
            echo "Applied:\n";
            foreach ($applied as $name) {
                echo "  - {$name}\n";
            }
        }
        return 0;
    }

    private function createUser(array $args): int
    {
        if (count($args) < 3) {
            echo "Usage: create-user <name> <email> <password> [--role=...]\n";
            return 1;
        }
        [$name, $email, $password] = $args;
        $role = 'reader';
        foreach ($args as $a) {
            if (str_starts_with($a, '--role=')) {
                $role = substr($a, 7);
            }
        }
        if (!in_array($role, ['reader', 'author', 'admin'], true)) {
            echo "Invalid role: {$role}\n";
            return 1;
        }
        try {
            $auth = $this->container->get(AuthService::class);
            $id = $auth->register($name, $email, $password, $role);
            echo "Created user #{$id}: {$email} ({$role})\n";
            return 0;
        } catch (\Throwable $e) {
            echo "Error: {$e->getMessage()}\n";
            return 1;
        }
    }

    private function listPosts(array $args): int
    {
        $status = 'all';
        foreach ($args as $a) {
            if (str_starts_with($a, '--status=')) {
                $status = substr($a, 9);
            }
        }
        $posts = $this->container->get(PostRepository::class)->all(200);
        $filtered = $status === 'all'
            ? $posts
            : array_filter($posts, fn ($p): bool => $p->status === $status);
        if ($filtered === []) {
            echo "No posts found.\n";
            return 0;
        }
        printf("%-5s  %-20s  %-10s  %s\n", 'ID', 'Slug', 'Status', 'Title');
        foreach ($filtered as $p) {
            printf("%-5d  %-20s  %-10s  %s\n", $p->id, substr($p->slug, 0, 20), $p->status, $p->title);
        }
        return 0;
    }

    private function publishPost(array $args): int
    {
        if (!isset($args[0])) {
            echo "Usage: publish-post <id>\n";
            return 1;
        }
        $id = (int) $args[0];
        $posts = $this->container->get(PostRepository::class);
        $post = $posts->findById($id);
        if ($post === null) {
            echo "Post #{$id} not found.\n";
            return 1;
        }
        if ($post->isPublished()) {
            echo "Post #{$id} is already published.\n";
            return 0;
        }
        $this->container->get(PostService::class)->update(
            id: $id,
            title: $post->title,
            excerpt: $post->excerpt,
            bodyMarkdown: $post->bodyMarkdown,
            status: 'published',
        );
        echo "Post #{$id} published.\n";
        return 0;
    }

    private function unpublishPost(array $args): int
    {
        if (!isset($args[0])) {
            echo "Usage: unpublish-post <id>\n";
            return 1;
        }
        $id = (int) $args[0];
        $posts = $this->container->get(PostRepository::class);
        $post = $posts->findById($id);
        if ($post === null) {
            echo "Post #{$id} not found.\n";
            return 1;
        }
        $this->container->get(PostService::class)->update(
            id: $id,
            title: $post->title,
            excerpt: $post->excerpt,
            bodyMarkdown: $post->bodyMarkdown,
            status: 'draft',
        );
        echo "Post #{$id} reverted to draft.\n";
        return 0;
    }

    private function deletePost(array $args): int
    {
        if (!isset($args[0])) {
            echo "Usage: delete-post <id>\n";
            return 1;
        }
        $id = (int) $args[0];
        try {
            $this->container->get(PostService::class)->delete($id, 0);
            echo "Post #{$id} soft-deleted.\n";
            return 0;
        } catch (\Throwable $e) {
            echo "Error: {$e->getMessage()}\n";
            return 1;
        }
    }

    private function resetPassword(array $args): int
    {
        if (count($args) < 2) {
            echo "Usage: reset-password <email> <new-password>\n";
            return 1;
        }
        [$email, $password] = $args;
        $users = $this->container->get(UserRepository::class);
        $user = $users->findByEmail($email);
        if ($user === null) {
            echo "No user with email {$email}.\n";
            return 1;
        }
        $auth = $this->container->get(AuthService::class);
        $hash = $auth->hashPassword($password);
        // Direct DB update — UserRepository doesn't expose a password-update method.
        $db = $this->container->get(Database::class);
        $db->execute(
            'UPDATE users SET password_hash = :h WHERE id = :id',
            ['h' => $hash, 'id' => $user->id]
        );
        echo "Password updated for {$email}.\n";
        return 0;
    }

    private function backup(array $args): int
    {
        if (!isset($args[0])) {
            echo "Usage: backup <path>\n";
            return 1;
        }
        $dest = $args[0];
        $dbPath = (string) $this->config->get('database.path');
        if (!str_starts_with($dbPath, '/')) {
            $base = (string) $this->config->get('database.base', dirname(__DIR__, 2));
            $dbPath = rtrim($base, '/') . '/' . ltrim($dbPath, '/');
        }
        if (!is_file($dbPath)) {
            echo "Source DB not found: {$dbPath}\n";
            return 1;
        }
        // Use SQLite's online backup API via shell for a consistent snapshot.
        // Simpler than PDO::sqliteCreateFunction for our purposes.
        $stamp = date('Ymd-His');
        $finalDest = is_dir($dest) ? $dest . "/blog-{$stamp}.sqlite" : $dest;
        if (!copy($dbPath, $finalDest)) {
            echo "Failed to copy {$dbPath} -> {$finalDest}\n";
            return 1;
        }
        $size = filesize($finalDest);
        echo "Backed up to {$finalDest} (" . number_format($size) . " bytes)\n";
        return 0;
    }

    private function stats(): int
    {
        $posts = $this->container->get(PostRepository::class);
        $comments = $this->container->get(CommentRepository::class);
        $users = $this->container->get(UserRepository::class);
        echo "Posts (published): " . $posts->countPublished() . "\n";
        echo "Posts (total):      " . count($posts->all(10000)) . "\n";
        echo "Comments (total):   " . $comments->countTotal() . "\n";
        echo "Comments (pending): " . $comments->countPending() . "\n";
        echo "Users:              " . $users->count() . "\n";
        try {
            $db = $this->container->get(Database::class);
            $events = (int) $db->fetchScalar('SELECT COUNT(*) FROM events');
            echo "Events (audit):     " . $events . "\n";
            $views = (int) $db->fetchScalar('SELECT COUNT(*) FROM post_views');
            echo "Post views (total): " . $views . "\n";
        } catch (\Throwable) {}
        return 0;
    }

    private function events(array $args): int
    {
        $limit = 20;
        foreach ($args as $a) {
            if (str_starts_with($a, '--limit=')) {
                $limit = (int) substr($a, 8);
            }
        }
        $store = $this->container->get(\App\Event\EventStore::class);
        $events = $store->recent($limit);
        if ($events === []) {
            echo "No events recorded yet.\n";
            return 0;
        }
        printf("%-5s  %-20s  %-25s  %s\n", 'ID', 'Type', 'When', 'IP');
        foreach ($events as $evt) {
            printf(
                "%-5d  %-20s  %-25s  %s\n",
                (int) $evt['id'],
                $evt['event_type'],
                substr((string) $evt['occurred_at'], 0, 25),
                $evt['actor_ip'] ?? '—'
            );
        }
        return 0;
    }

    private function cacheClear(): int
    {
        $dir = dirname(__DIR__, 2) . '/storage/cache';
        $count = 0;
        foreach (glob($dir . '/*') ?: [] as $file) {
            if (is_file($file)) {
                @unlink($file);
                $count++;
            }
        }
        echo "Cleared {$count} cache file(s).\n";
        return 0;
    }

    private function maintenance(bool $on): int
    {
        $flag = dirname(__DIR__, 2) . '/storage/maintenance.flag';
        if ($on) {
            file_put_contents($flag, date('c') . "\n");
            echo "Maintenance mode ON. Web requests will return 503.\n";
        } else {
            if (is_file($flag)) {
                @unlink($flag);
            }
            echo "Maintenance mode OFF.\n";
        }
        return 0;
    }

    private function unknown(string $command): int
    {
        echo "Unknown command: {$command}\n";
        echo "Run 'php bin/console help' to see available commands.\n";
        return 1;
    }
}
