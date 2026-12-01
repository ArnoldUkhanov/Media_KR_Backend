<?php
declare(strict_types=1);

namespace Media\Controllers;

use Media\Http;
use Media\Models\Users;

final class AuthController
{
    public function __construct(private Users $users)
    {
    }

    public function login(bool $submitted, ?array $viewer): void
    {
        if ($viewer !== null) {
            Http::redirect('/');
        }

        $login = '';
        if ($submitted) {
            $login = is_string($_POST['login'] ?? null) ? trim($_POST['login']) : '';
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $account = strlen($login) <= 40 ? $this->users->findByLogin($login) : null;
            $fallback = '$2y$12$4GKmG2hcKoxSThiyRg1t2u7zHyGspEnkVqxF/lpJ0eycNfYmgGv0K';
            $valid = strlen($password) <= 72 && password_verify($password, $account['password_hash'] ?? $fallback);
            if ($valid && $account !== null) {
                session_regenerate_id(true);
                $_SESSION = ['user_id' => (int) $account['id']];
                Http::redirect('/');
            }
        }

        Http::view('login', null, [
            'title' => 'Вход',
            'login' => $login,
            'error' => $submitted ? 'Проверьте логин и пароль.' : null,
        ], $submitted ? 422 : 200);
    }

    public function logout(): never
    {
        $_SESSION = [];
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $cookie['path'],
            'secure' => $cookie['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_destroy();
        Http::redirect('/');
    }
}
