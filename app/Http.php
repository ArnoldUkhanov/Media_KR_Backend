<?php
declare(strict_types=1);

namespace Media;

final class Http
{
    public static function session(): void
    {
        session_name('media_session');
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
    }

    public static function token(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function validToken(mixed $received): bool
    {
        return is_string($received) && hash_equals(self::token(), $received);
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . $path, true, 303);
        exit;
    }

    public static function view(string $template, ?array $viewer, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store');
        header("Content-Security-Policy: default-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
        $escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $csrf = self::token();
        $notice = $_SESSION['notice'] ?? null;
        if ($notice !== null) {
            unset($_SESSION['notice']);
        }
        require __DIR__ . '/Views/layout.php';
    }

    public static function error(int $status, ?array $viewer, string $message): void
    {
        self::view('error', $viewer, ['title' => 'Ошибка ' . $status, 'message' => $message], $status);
    }
}
