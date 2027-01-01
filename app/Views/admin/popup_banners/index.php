<!-- <!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Popup Banners - Ajobmart Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    
</head>
<body> -->

<?= $this->extend('shipping_admin/layouts/main') ?>

<?= $this->section('content') ?>

<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Popup Banners</h1>
        <a href="<?= site_url('admin/popup-banners/create') ?>" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Add Banner
        </a>
    </div>

    <?php if (session('success')): ?>
        <div class="alert alert-success"><?= esc(session('success')) ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Banner</th><th>Title</th><th>Order</th>
                        <th>Schedule</th><th>Status</th><th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($banners)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No banners yet.</td></tr>
                <?php endif; ?>

                <?php foreach ($banners as $b): ?>
                    <tr>
                        <td style="min-width:180px">
                            <?php
                            $file = basename($b['image']);
                            $src  = site_url('popup-image/' . $file);
                            $disk = rtrim((string) env('AJOBMART_SHARED_UPLOAD_PATH'), '/\\') . '/popup-banners/' . $file;
                            $ext  = strtolower(pathinfo($file, PATHINFO_EXTENSION));

                            [$type, $icon] = match (true) {
                                in_array($ext, ['mp4', 'webm'], true) => ['Video', 'bi-camera-video'],
                                $ext === 'gif'                        => ['GIF', 'bi-filetype-gif'],
                                default                               => ['Image', 'bi-image'],
                            };
                            ?>

                            <?php if (! is_file($disk)): ?>
                                <div class="text-danger small">File not found:<br><?= esc($disk) ?></div>
                            <?php elseif ($type === 'Video'): ?>
                                <video src="<?= $src ?>" width="160" class="rounded" muted controls preload="metadata"></video>
                            <?php else: ?>
                                <img src="<?= $src ?>" alt="Preview failed" width="160" class="rounded">
                            <?php endif; ?>

                            <div class="small mt-1">
                                <i class="bi <?= $icon ?>"></i> <?= $type ?>
                                &middot; <a href="<?= $src ?>" target="_blank">Open</a>
                            </div>
                        </td>
                        <td><?= esc($b['title']) ?></td>
                        <td><?= (int) $b['sort_order'] ?></td>
                        <td><?= esc($b['start_date'] ?: 'Any') ?> to <?= esc($b['end_date'] ?: 'Any') ?></td>
                        <td>
                            <span class="badge <?= $b['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                                <?= $b['is_active'] ? 'Active' : 'Hidden' ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="<?= site_url('admin/popup-banners/edit/' . $b['id']) ?>"
                               class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                            <form action="<?= site_url('admin/popup-banners/delete/' . $b['id']) ?>"
                                  method="post" class="d-inline"
                                  onsubmit="return confirm('Delete this banner?')">
                                <?= csrf_field() ?>
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>


<!-- </body>
</html> -->