<?php
declare(strict_types=1);

use Media\Controllers\AdminController;
use Media\Controllers\AuthController;
use Media\Controllers\MediaController;
use Media\Database;
use Media\Http;
use Media\Models\MediaLibrary;
use Media\Models\Users;

require dirname(__DIR__) . '/app/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$viewer = null;
try {
    $db = Database::connect();
    if ($method === 'GET' && $path === '/healthz') {
        $db->query('SELECT 1 FROM media LIMIT 1');
        header('Content-Type: text/plain');
        echo 'ok';
        return;
    }

    Http::session();
    $users = new Users($db);
    $sessionId = $_SESSION['user_id'] ?? null;
    $viewer = is_int($sessionId) ? $users->findById($sessionId) : null;

    if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
        header('Allow: GET, HEAD, POST');
        Http::error(405, $viewer, 'Метод запроса не поддерживается.');
        return;
    }
    if ($method === 'POST' && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 52 * 1024 * 1024) {
        Http::error(413, $viewer, 'Размер запроса превышает допустимый предел.');
        return;
    }
    if ($method === 'POST' && !Http::validToken($_POST['csrf'] ?? null)) {
        Http::error(403, $viewer, 'Обновите страницу и повторите действие.');
        return;
    }
    if (str_starts_with((string) $path, '/admin') && ($viewer['role'] ?? null) !== 'admin') {
        Http::error(403, $viewer, 'Этот раздел доступен администратору.');
        return;
    }

    $read = $method === 'GET' || $method === 'HEAD';
    $library = new MediaLibrary($db);
    $auth = new AuthController($users);
    $media = new MediaController($library);
    $admin = new AdminController($library, $users);

    if ($read && $path === '/') {
        $media->catalog($viewer);
    } elseif ($path === '/login') {
        $auth->login($method === 'POST', $viewer);
    } elseif ($method === 'POST' && $path === '/logout') {
        $auth->logout();
    } elseif ($read && preg_match('~^/media/([1-9][0-9]{0,17})(/file)?$~D', (string) $path, $parts)) {
        $media->view((int) $parts[1], $viewer, isset($parts[2]), $method === 'HEAD');
    } elseif ($read && $path === '/admin') {
        $admin->index($viewer);
    } elseif ($path === '/admin/users/new') {
        $admin->createViewer($viewer, $method === 'POST');
    } elseif ($path === '/admin/upload') {
        $admin->upload($viewer, $method === 'POST');
    } elseif (preg_match('~^/admin/media/([1-9][0-9]{0,17})/(access|grant|revoke)$~D', (string) $path, $parts)) {
        $id = (int) $parts[1];
        $action = $parts[2];
        if ($read && $action === 'access') {
            $admin->access($id, $viewer);
        } elseif ($method === 'POST' && $action !== 'access') {
            $admin->changeAccess($id, $viewer, $action === 'grant');
        } else {
            header('Allow: ' . ($action === 'access' ? 'GET, HEAD' : 'POST'));
            Http::error(405, $viewer, 'Метод запроса не поддерживается.');
        }
    } else {
        Http::error(404, $viewer, 'Страница не найдена.');
    }
} catch (Throwable $error) {
    error_log((string) $error);
    if ($path === '/healthz' || session_status() !== PHP_SESSION_ACTIVE) {
        http_response_code(503);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Сервис временно недоступен.';
        return;
    }
    Http::error(500, $viewer, 'При обработке запроса возникла ошибка.');
}
