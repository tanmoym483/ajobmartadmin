<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\PopupBannerModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\Exceptions\PageNotFoundException;

class PopupBannerController extends BaseController
{
    private const UPLOAD_DIR = 'popup-banners';

    protected $layout = 'shipping_admin/layouts/main';

    protected $helpers = ['url', 'form'];

    private PopupBannerModel $banners;

    public function __construct()
    {
        $this->banners = new PopupBannerModel();
    }

    public function index()
    {
        return view('admin/popup_banners/index', [
            'banners' => $this->banners->orderBy('sort_order')->orderBy('id', 'DESC')->findAll(),
        ]);
    }

    public function create()
    {
        return view('admin/popup_banners/form', ['banner' => null]);
    }

    public function edit(int $id)
    {
        return view('admin/popup_banners/form', ['banner' => $this->findOrFail($id)]);
    }

    public function store()
    {
        return $this->save();
    }

    public function update(int $id)
    {
        return $this->save($this->findOrFail($id));
    }

    public function delete(int $id)
    {
        $banner = $this->findOrFail($id);
        $this->banners->delete($id);
        $this->removeImage($banner['image']);

        return redirect()->to(site_url('admin/popup-banners'))->with('success', 'Banner deleted.');
    }

    private function save(?array $banner = null)
    {
        $file    = $this->request->getFile('image');
        $hasFile = $file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE;

        $rules = [
            'title'      => 'required|max_length[150]',
            'frequency'  => 'required|in_list[always,session,day]',
            'link_url'   => 'permit_empty|max_length[255]',
            'sort_order' => 'permit_empty|integer',
            'start_date' => 'permit_empty|valid_date[Y-m-d]',
            'end_date'   => 'permit_empty|valid_date[Y-m-d]',
        ];

        // A file is required for a new popup, optional when editing
        $isStill = false;

        if ($banner === null || $hasFile) {
            $ext     = $file !== null ? strtolower($file->getClientExtension()) : '';
            $isStill = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
            $maxKb   = in_array($ext, ['mp4', 'webm'], true) ? 20480 : ($ext === 'gif' ? 5120 : 2048);

            $rules['image'] = 'uploaded[image]'
                . '|mime_in[image,image/jpg,image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm]'
                . '|ext_in[image,jpg,jpeg,png,webp,gif,mp4,webm]'
                . "|max_size[image,{$maxKb}]"
                . ($isStill ? '|max_dims[image,4000,4000]' : '');
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $link  = trim((string) $this->request->getPost('link_url'));
        $start = $this->request->getPost('start_date') ?: null;
        $end   = $this->request->getPost('end_date') ?: null;

        // Only full web addresses or site paths (blocks javascript: links)
        if ($link !== '' && ! preg_match('#^(https?://|/(?!/))#i', $link)) {
            return redirect()->back()->withInput()
                ->with('errors', ['Link must start with https:// or / (example: /products)']);
        }

        if ($start && $end && $end < $start) {
            return redirect()->back()->withInput()
                ->with('errors', ['End date cannot be before start date.']);
        }

        $data = [
            'title'      => trim((string) $this->request->getPost('title')),
            'link_url'   => $link ?: null,
            'frequency'  => $this->request->getPost('frequency'),
            'sort_order' => (int) $this->request->getPost('sort_order'),
            'is_active'  => $this->request->getPost('is_active') ? 1 : 0,
            'start_date' => $start,
            'end_date'   => $end,
        ];

        if ($hasFile) {
            // Animated WebP cannot be re-encoded by GD, so it is kept as uploaded
            $animated = $file->getMimeType() === 'image/webp'
                && str_contains((string) file_get_contents($file->getTempName(), false, null, 0, 64), 'ANIM');

            $path = $isStill && ! $animated ? $this->saveAsWebp($file) : $this->saveAsIs($file);

            if ($path === null) {
                return redirect()->back()->withInput()
                    ->with('errors', ['The file could not be saved. Try another file.']);
            }

            $data['image'] = $path;
        }

        if ($banner === null) {
            $this->banners->insert($data);
        } else {
            $this->banners->update($banner['id'], $data);

            if ($hasFile) {
                $this->removeImage($banner['image']);
            }
        }

        return redirect()->to(site_url('admin/popup-banners'))->with('success', 'Banner saved.');
    }

    /** Saves GIF, video and animated WebP files without changing them. */
    private function saveAsIs(UploadedFile $file): string
    {
        $name = bin2hex(random_bytes(16)) . '.' . $file->guessExtension();
        $file->move($this->sharedPath(self::UPLOAD_DIR), $name);

        return self::UPLOAD_DIR . '/' . $name;
    }

    /** Converts the upload to WebP; returns the stored path, or null on failure. */
    private function saveAsWebp(UploadedFile $file): ?string
    {
        if (! function_exists('imagewebp')) {
            throw new \RuntimeException('Enable the GD extension (with WebP support) in php.ini');
        }

        $source = $file->getTempName();
        $image  = @imagecreatefromstring((string) file_get_contents($source));

        if ($image === false) {
            return null;
        }

        // Keep PNG transparency
        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        // WebP output drops the camera's rotation tag, so apply it to the pixels
        if ($file->getMimeType() === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif  = @exif_read_data($source);
            $angle = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;

            if ($angle !== 0) {
                $image = imagerotate($image, $angle, 0);
            }
        }

        $folder = $this->sharedPath(self::UPLOAD_DIR);

        if (! is_dir($folder) && ! mkdir($folder, 0755, true)) {
            return null;
        }

        $name = bin2hex(random_bytes(16)) . '.webp';

        if (! imagewebp($image, $folder . '/' . $name, 82)) {
            return null;
        }

        return self::UPLOAD_DIR . '/' . $name;
    }

    private function findOrFail(int $id): array
    {
        $banner = $this->banners->find($id);

        if (! $banner) {
            throw PageNotFoundException::forPageNotFound('Banner not found');
        }

        return $banner;
    }

    private function removeImage(string $path): void
    {
        $file = $this->sharedPath(self::UPLOAD_DIR . '/' . basename($path));

        if (is_file($file)) {
            unlink($file);
        }
    }

    private function sharedPath(string $sub): string
    {
        $root = rtrim((string) env('AJOBMART_SHARED_UPLOAD_PATH'), '/\\');

        if ($root === '') {
            throw new \RuntimeException('AJOBMART_SHARED_UPLOAD_PATH is not set in .env');
        }

        return $root . '/' . $sub;
    }
}
