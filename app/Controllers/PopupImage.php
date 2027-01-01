<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;

/** Shows popup images and videos kept in the shared folder, outside public/. */
class PopupImage extends BaseController
{
    public function show(string $name)
    {
        $root = rtrim((string) env('AJOBMART_SHARED_UPLOAD_PATH'), '/\\');
        $path = $root . '/popup-banners/' . $name;

        // Plain media file names only, so no other folder can be reached
        if ($root === '' || ! preg_match('/^[\w-]+\.(jpe?g|png|webp|gif|mp4|webm)$/i', $name) || ! is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }

        // Drop any stray blank lines already printed by other files; they corrupt images
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $size  = filesize($path);
        $start = 0;
        $end   = $size - 1;

        $this->response
            ->setContentType(mime_content_type($path))
            ->setHeader('Cache-Control', 'public, max-age=86400')
            ->setHeader('Accept-Ranges', 'bytes');

        // Video players (especially on iPhone) ask for the file in parts
        if (preg_match('/^bytes=(\d+)-(\d*)$/', $this->request->getHeaderLine('Range'), $m)) {
            $start = (int) $m[1];
            $end   = $m[2] === '' ? $end : min((int) $m[2], $end);

            if ($start > $end) {
                return $this->response->setStatusCode(416)->setHeader('Content-Range', "bytes */{$size}");
            }

            $this->response->setStatusCode(206)->setHeader('Content-Range', "bytes {$start}-{$end}/{$size}");
        }

        return $this->response->setBody(file_get_contents($path, false, null, $start, $end - $start + 1));
    }
}
