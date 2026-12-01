<?php
declare(strict_types=1);

namespace Media\Controllers;

use Media\Http;
use Media\Models\MediaLibrary;
use Media\VideoResponse;

final class MediaController
{
    public function __construct(private MediaLibrary $library)
    {
    }

    public function catalog(?array $viewer): void
    {
        Http::view('catalog', $viewer, [
            'title' => 'Каталог',
            'items' => $this->library->catalog($viewer),
        ]);
    }

    public function view(int $id, ?array $viewer, bool $file, bool $head = false): void
    {
        $media = $this->library->find($id);
        if ($media === null) {
            Http::error(404, $viewer, 'Материал не найден.');
            return;
        }
        if (!$this->library->canView($media, $viewer)) {
            Http::error(403, $viewer, 'У этой учётной записи нет доступа к материалу.');
            return;
        }

        if ($file) {
            VideoResponse::send($media, $head, ($_GET['download'] ?? null) === '1');
            return;
        }

        Http::view('media', $viewer, ['title' => $media['title'], 'media' => $media]);
    }
}
