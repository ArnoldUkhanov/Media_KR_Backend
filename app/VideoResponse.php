<?php
declare(strict_types=1);

namespace Media;

final class VideoResponse
{
    public static function send(array $media, bool $head, bool $download): void
    {
        $path = MEDIA_STORAGE . '/' . $media['storage_name'];
        $file = @fopen($path, 'rb');
        if ($file === false) {
            http_response_code(404);
            return;
        }

        // Release the session lock while the browser is receiving video bytes.
        session_write_close();
        $size = fstat($file)['size'];
        $rangeHeader = $head || isset($_SERVER['HTTP_IF_RANGE']) ? null : ($_SERVER['HTTP_RANGE'] ?? null);
        $range = self::range($rangeHeader, $size);
        header('Cache-Control: private, no-store');
        header('Accept-Ranges: bytes');

        if ($range === false) {
            http_response_code(416);
            header('Content-Range: bytes */' . $size);
            header('Content-Length: 0');
            fclose($file);
            return;
        }

        $extension = $media['mime_type'] === 'video/mp4' ? 'mp4' : 'webm';
        $name = sprintf('media-%d.%s', $media['id'], $extension);
        $disposition = $download ? 'attachment' : 'inline';
        header('Content-Type: ' . $media['mime_type']);
        header("Content-Disposition: {$disposition}; filename=\"{$name}\"");

        [$start, $end] = $range ?? [0, $size - 1];
        $remaining = $end - $start + 1;
        if ($range !== null) {
            http_response_code(206);
            header("Content-Range: bytes {$start}-{$end}/{$size}");
        }
        header('Content-Length: ' . $remaining);

        if (!$head && fseek($file, $start) === 0) {
            while ($remaining > 0 && !connection_aborted()) {
                $block = fread($file, min(65536, $remaining));
                if ($block === false || $block === '') {
                    break;
                }
                echo $block;
                $remaining -= strlen($block);
            }
        }
        fclose($file);
    }

    // null means the server will send the full file. false means an unsatisfiable range.
    public static function range(?string $header, int $size): array|false|null
    {
        if ($header === null || !preg_match('/^bytes=(\d*)-(\d*)$/iD', trim($header), $parts)) {
            return null;
        }
        [, $first, $last] = $parts;
        if ($first === '' && $last === '') {
            return null;
        }
        if ($first === '') {
            $length = (int) $last;
            return $length === 0 || $size === 0 ? false : [max(0, $size - $length), $size - 1];
        }

        $start = (int) $first;
        $end = $last === '' ? $size - 1 : (int) $last;
        if ($last !== '' && $end < $start) {
            return null;
        }
        return $start >= $size ? false : [$start, min($end, $size - 1)];
    }
}
