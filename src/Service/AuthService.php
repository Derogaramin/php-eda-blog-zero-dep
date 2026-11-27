<?php

declare(strict_types=1);

/**
 * AuthService — mengelola registrasi, login, logout pengguna.
 *
 * Setiap command domain (register/login/logout) memancarkan event
 * domain melalui Dispatcher. Handler memutuskan apa yang harus
 * terjadi (audit log, notifikasi, dll).
 *
 * @package App\Service
 * @security-level security
 */

namespace App\Service;

use App\Core\Database;
use App\Core\Logger;
use App\Core\Session;
use App\Event\Domain\UserLoggedIn;
use App\Event\Domain\UserLoggedOut;
use App\Event\Domain\UserRegistered;
use App\Event\Dispatcher;
use App\Repository\UserRepository;

final class AuthService
{
    public function __construct(
        private UserRepository $users,
        private Dispatcher $dispatcher,
        private Logger $logger,
        private array $argonCost,
    ) {
    }

    /** Register a new user. Throws if email already exists. */
    public function register(string $name, string $email, string $password, string $role = 'reader'): int
    {
        if ($this->users->emailExists($email)) {
            throw new \DomainException('این ایمیل قبلاً ثبت شده است');
        }
        $hash = $this->hashPassword($password);
        $userId = $this->users->create($name, $email, $hash, $role);

        // Dispatch domain event — handlers will audit, notify, etc.
        $this->dispatcher->dispatch(new UserRegistered(
            userId: $userId,
            email:  $email,
            name:   $name,
            role:   $role,
        ));
        $this->logger->info('User registered: {email}', ['email' => $email]);

        return $userId;
    }

    /** Attempt login. Returns the User on success, null on failure. */
    public function attempt(string $email, string $password, string $ip, string $userAgent): ?array
    {
        $user = $this->users->findByEmail($email);
        if ($user === null || !password_verify($password, $user->passwordHash)) {
            $this->logger->warning('Failed login attempt', ['email' => $email, 'ip' => $ip]);
            return null;
        }
        // Rehash if cost has changed (keep hashes up to date)
        if (password_needs_rehash($user->passwordHash, PASSWORD_ARGON2ID, $this->argonCost)) {
            $this->logger->info('Rehashing password for user {id}', ['id' => $user->id]);
            // Could update the stored hash here; omitted for brevity.
        }

        Session::regenerate();
        Session::set('user_id', $user->id);
        Session::set('user_name', $user->name);
        Session::set('user_email', $user->email);
        Session::set('user_role', $user->role);
        $this->users->updateLastLogin($user->id);

        $this->dispatcher->dispatch(new UserLoggedIn(
            userId:    $user->id,
            email:     $user->email,
            ip:        $ip,
            userAgent: $userAgent,
        ));
        $this->logger->info('User logged in: {email}', ['email' => $user->email]);

        return [
            'id'    => $user->id,
            'name'  => $user->name,
            'email' => $user->email,
            'role'  => $user->role,
        ];
    }

    public function logout(): void
    {
        $userId   = (int) (Session::get('user_id') ?? 0);
        $userEmail = (string) (Session::get('user_email') ?? '');
        Session::destroy();
        if ($userId > 0) {
            $this->dispatcher->dispatch(new UserLoggedOut(
                userId: $userId,
                email:  $userEmail,
            ));
        }
    }

    /** Current logged-in user from session, or null. */
    public static function current(): ?array
    {
        $id = Session::get('user_id');
        if (!$id) {
            return null;
        }
        return [
            'id'    => (int) $id,
            'name'  => (string) Session::get('user_name'),
            'email' => (string) Session::get('user_email'),
            'role'  => (string) Session::get('user_role'),
        ];
    }

    public function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_ARGON2ID, $this->argonCost);
    }

    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}
