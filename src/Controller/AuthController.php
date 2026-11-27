<?php

declare(strict_types=1);

/**
 * AuthController — login/register/logout.
 *
 * @package App\Controller
 */

namespace App\Controller;

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Service\AuthService;

final class AuthController
{
    public function __construct(
        private AuthService $auth,
        private View $view,
        private Config $config,
    ) {
    }

    public function loginForm(array $ctx): Response
    {
        $body = $this->view->render('auth/login', [
            'title' => 'ورود — ' . $this->config->get('app.name'),
            'user'  => AuthService::current(),
            'flash' => [
                'success' => Session::flash('success'),
                'error'   => Session::flash('error'),
            ],
            'csrf'  => $ctx['_csrf'] ?? null,
        ]);
        return (new Response())->html($body);
    }

    public function login(array $ctx): Response
    {
        $csrf = $ctx['_csrf'] ?? null;
        if (!$csrf->verify((string) ($_POST['_csrf'] ?? ''))) {
            Session::flash('error', 'توکن CSRF نامعتبر است');
            return (new Response())->redirect('/login');
        }
        $v = new Validator($_POST);
        $v->required('email')->email('email')
          ->required('password')->length('password', 8, 200);
        if ($v->fails()) {
            Session::flash('error', implode(' | ', $v->errors()));
            return (new Response())->redirect('/login');
        }
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        $user = $this->auth->attempt(
            (string) $_POST['email'],
            (string) $_POST['password'],
            $ip,
            $ua,
        );
        if ($user === null) {
            Session::flash('error', 'ایمیل یا رمز عبور اشتباه است');
            return (new Response())->redirect('/login');
        }
        Session::flash('success', 'خوش آمدید، ' . $user['name']);
        return (new Response())->redirect('/admin');
    }

    public function registerForm(array $ctx): Response
    {
        $body = $this->view->render('auth/register', [
            'title' => 'ثبت‌نام — ' . $this->config->get('app.name'),
            'user'  => AuthService::current(),
            'flash' => [
                'success' => Session::flash('success'),
                'error'   => Session::flash('error'),
            ],
            'csrf'  => $ctx['_csrf'] ?? null,
        ]);
        return (new Response())->html($body);
    }

    public function register(array $ctx): Response
    {
        $csrf = $ctx['_csrf'] ?? null;
        if (!$csrf->verify((string) ($_POST['_csrf'] ?? ''))) {
            Session::flash('error', 'توکن CSRF نامعتبر است');
            return (new Response())->redirect('/register');
        }
        $v = new Validator($_POST);
        $v->required('name')->length('name', 2, 80)
          ->required('email')->email('email')
          ->required('password')->length('password', 8, 200)
          ->required('password_confirm');
        if ($_POST['password'] !== $_POST['password_confirm']) {
            $v->errors()['password_confirm'] = 'رمز عبور و تکرار آن یکسان نیستند';
        }
        if ($v->fails()) {
            Session::flash('error', implode(' | ', $v->errors()));
            return (new Response())->redirect('/register');
        }
        try {
            $this->auth->register(
                name:     trim((string) $_POST['name']),
                email:    trim((string) $_POST['email']),
                password: (string) $_POST['password'],
                role:     'reader',
            );
            Session::flash('success', 'ثبت‌نام موفق بود. اکنون وارد شوید.');
            return (new Response())->redirect('/login');
        } catch (\DomainException $e) {
            Session::flash('error', $e->getMessage());
            return (new Response())->redirect('/register');
        }
    }

    public function logout(array $ctx): Response
    {
        $csrf = $ctx['_csrf'] ?? null;
        if (!$csrf->verify((string) ($_POST['_csrf'] ?? ''))) {
            Session::flash('error', 'توکن CSRF نامعتبر است');
            return (new Response())->redirect('/');
        }
        $this->auth->logout();
        Session::flash('success', 'با موفقیت خارج شدید');
        return (new Response())->redirect('/');
    }
}
