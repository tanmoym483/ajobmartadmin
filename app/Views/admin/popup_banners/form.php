<?php
$isEdit = $banner !== null;
$action = $isEdit ? 'admin/popup-banners/update/' . $banner['id'] : 'admin/popup-banners/store';
// After a failed submit, keep the checkbox as the user left it
$active = old('title') !== null ? (bool) old('is_active') : (bool) ($banner['is_active'] ?? 1);
?>
<?php
$src     = $isEdit ? site_url('popup-image/' . basename($banner['image'])) : '';
$isVideo = $isEdit && preg_match('/\.(mp4|webm)$/i', $banner['image']);
?>
<!-- <!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isEdit ? 'Edit' : 'Add' ?> Banner - Ajobmart Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    
</head>
<body> -->

<?= $this->extend('shipping_admin/layouts/main') ?>

<?= $this->section('content') ?>

<div class="container-fluid py-3">
    <h1 class="h4 mb-3"><?= $isEdit ? 'Edit' : 'Add' ?> Banner</h1>

    <?php if (session('errors')): ?>
        <div class="alert alert-danger">
            <?php foreach (session('errors') as $error): ?>
                <div><?= esc($error) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="<?= site_url($action) ?>" method="post" enctype="multipart/form-data"
          class="card card-body" style="max-width:640px">
        <?= csrf_field() ?>

        <label class="form-label">Title</label>
        <input type="text" name="title" class="form-control mb-3" maxlength="150" required
               value="<?= esc(old('title', $banner['title'] ?? '', false)) ?>">

        <label class="form-label">Image, GIF or video</label>
        <input type="file" name="image" id="image" class="form-control"
               accept=".jpg,.jpeg,.png,.webp,.gif,.mp4,.webm" <?= $isEdit ? '' : 'required' ?>>
        <div class="form-text mb-2">
            Recommended 800 x 800 px. Image max 2 MB, GIF max 5 MB, video (MP4 or WEBM) max 20 MB.
        </div>
        <img id="preview" class="img-fluid rounded mb-3 <?= $isEdit && ! $isVideo ? '' : 'd-none' ?>" alt="Preview"
             src="<?= $isVideo ? '' : $src ?>">
        <video id="previewVideo" class="w-100 rounded mb-3 <?= $isVideo ? '' : 'd-none' ?>" muted controls
               src="<?= $isVideo ? $src : '' ?>"></video>

        <label class="form-label">Link (optional)</label>
        <input type="text" name="link_url" class="form-control mb-3" placeholder="/products or https://..."
               value="<?= esc(old('link_url', $banner['link_url'] ?? '', false)) ?>">

        <label class="form-label">How often should a customer see it?</label>
        <?php $frequency = old('frequency', $banner['frequency'] ?? 'day', false); ?>
        <select name="frequency" class="form-select mb-3">
            <?php foreach (['day' => 'Once a day', 'session' => 'Once per visit', 'always' => 'Every page load'] as $value => $label): ?>
                <option value="<?= $value ?>" <?= $frequency === $value ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>

        <label class="form-label">Priority (only the lowest active number pops up)</label>
        <input type="number" name="sort_order" class="form-control mb-3"
               value="<?= esc(old('sort_order', $banner['sort_order'] ?? 0, false)) ?>">

        <div class="row mb-3">
            <div class="col">
                <label class="form-label">Start date (optional)</label>
                <input type="date" name="start_date" class="form-control"
                       value="<?= esc(old('start_date', $banner['start_date'] ?? '', false)) ?>">
            </div>
            <div class="col">
                <label class="form-label">End date (optional)</label>
                <input type="date" name="end_date" class="form-control"
                       value="<?= esc(old('end_date', $banner['end_date'] ?? '', false)) ?>">
            </div>
        </div>

        <div class="form-check form-switch mb-3">
            <input type="checkbox" class="form-check-input" name="is_active" value="1" id="active"
                   <?= $active ? 'checked' : '' ?>>
            <label class="form-check-label" for="active">Show to customers</label>
        </div>

        <div>
            <button class="btn btn-primary">Save Banner</button>
            <a href="<?= site_url('admin/popup-banners') ?>" class="btn btn-link">Cancel</a>
        </div>
    </form>
</div>

<script>
document.getElementById('image').addEventListener('change', function () {
    const img = document.getElementById('preview');
    const video = document.getElementById('previewVideo');
    const file = this.files[0];
    if (!file) return;

    const isVideo = file.type.startsWith('video/');
    const url = URL.createObjectURL(file);
    (isVideo ? video : img).src = url;
    video.classList.toggle('d-none', !isVideo);
    img.classList.toggle('d-none', isVideo);
});
</script>
<?= $this->endSection() ?>
