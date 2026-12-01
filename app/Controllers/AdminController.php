<?php
declare(strict_types=1);

namespace Media\Controllers;

use Media\Http;
use Media\Models\MediaLibrary;
use Media\Models\Users;
use finfo;
use Throwable;

final class AdminController
{
    private const MAX_BYTES = 50 * 1024 * 1024;
    private const FORMATS = ['video/mp4' => 'mp4', 'video/webm' => 'webm'];

    public function __construct(private MediaLibrary $library, private Users $users)
    {
    }

    public function index(array $viewer): void
    {
        Http::view('admin', $viewer, ['title' => 'Управление', 'items' => $this->library->catalog($viewer)]);
    }

    public function createViewer(array $viewer, bool $submitted): void
    {
        $login = '';
        $displayName = '';
        $error = null;
        if ($submitted) {
            $login = is_string($_POST['login'] ?? null) ? trim($_POST['login']) : '';
            $displayName = is_string($_POST['display_name'] ?? null) ? trim($_POST['display_name']) : '';
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            if (!preg_match('/^[a-zA-Z0-9_]{3,40}$/D', $login)
                || !preg_match('/^.{1,80}$/uD', $displayName)
                || !preg_match('/^.{12,}$/usD', $password) || strlen($password) > 72 || str_contains($password, "\0")) {
                $error = 'Проверьте логин, имя и длину пароля.';
            } elseif (!$this->users->createViewer($login, $displayName, $password)) {
                $error = 'Этот логин уже занят.';
            } else {
                $_SESSION['notice'] = 'Пользователь добавлен. Ему можно выдать доступ к видео.';
                Http::redirect('/admin');
            }
        }

        Http::view('user', $viewer, [
            'title' => 'Добавить пользователя',
            'login' => $login,
            'display_name' => $displayName,
            'error' => $error,
        ], $error === null ? 200 : 422);
    }

    public function upload(array $viewer, bool $submitted): void
    {
        $fields = ['title' => '', 'description' => '', 'visibility' => 'restricted'];
        $error = null;

        if ($submitted) {
            foreach ($fields as $key => $default) {
                $fields[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : $default;
            }
            $file = $_FILES['video'] ?? [];
            $error = $this->uploadError($fields, $file);

            if ($error === null) {
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
                if (!isset(self::FORMATS[$mime])) {
                    $error = 'Поддерживаются только файлы MP4 и WebM.';
                } else {
                    $this->save($viewer, $fields, $file, $mime);
                }
            }
        }

        Http::view('upload', $viewer, ['title' => 'Добавить видео', 'fields' => $fields, 'error' => $error], $error === null ? 200 : 422);
    }

    public function access(int $id, array $viewer): void
    {
        $media = $this->library->find($id);
        if ($media === null || $media['visibility'] !== 'restricted') {
            Http::error(404, $viewer, 'Закрытый материал не найден.');
            return;
        }

        Http::view('access', $viewer, [
            'title' => 'Права доступа',
            'media' => $media,
            'users' => $this->users->viewers(),
            'grants' => $this->library->grants($id),
        ]);
    }

    public function changeAccess(int $id, array $viewer, bool $grant): void
    {
        $media = $this->library->find($id);
        if ($media === null || $media['visibility'] !== 'restricted') {
            Http::error(404, $viewer, 'Закрытый материал не найден.');
            return;
        }

        $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($userId === false || !$this->users->isViewer($userId)) {
            Http::error(422, $viewer, 'Выберите существующего пользователя.');
            return;
        }

        if ($grant) {
            $this->library->grant($id, $userId);
        } else {
            $this->library->revoke($id, $userId);
        }
        $_SESSION['notice'] = $grant ? 'Доступ выдан.' : 'Доступ отозван.';
        Http::redirect('/admin/media/' . $id . '/access');
    }

    private function uploadError(array $fields, array $file): ?string
    {
        if (!preg_match('/^.{1,120}$/usD', $fields['title']) || !preg_match('/^.{0,1000}$/usD', $fields['description'])) {
            return 'Укажите название до 120 символов и описание до 1000 символов.';
        }
        if (!in_array($fields['visibility'], ['public', 'restricted'], true)) {
            return 'Выберите режим доступа.';
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_int($file['size']) || $file['size'] < 1 || $file['size'] > self::MAX_BYTES) {
            return 'Выберите видео размером до 50 МБ.';
        }

        return null;
    }

    private function save(array $viewer, array $fields, array $file, string $mime): never
    {
        $name = bin2hex(random_bytes(24)) . '.' . self::FORMATS[$mime];
        $path = MEDIA_STORAGE . '/' . $name;
        if (!move_uploaded_file($file['tmp_name'], $path)) {
            throw new \RuntimeException('Could not store uploaded video');
        }
        try {
            $id = $this->library->create($fields + [
                'storage_name' => $name,
                'mime_type' => $mime,
                'created_by' => $viewer['id'],
            ]);
        } catch (Throwable $error) {
            unlink($path);
            throw $error;
        }

        $_SESSION['notice'] = 'Видео добавлено в медиатеку.';
        Http::redirect($fields['visibility'] === 'restricted' ? "/admin/media/{$id}/access" : "/media/{$id}");
    }
}
