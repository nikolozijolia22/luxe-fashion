<?php
/**
 * LUXE FASHION - Admin: Banners
 */
require_once 'auth.php';
requireAdmin();

$adminTitle = 'Banners';
$adminCurrent = 'banners';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_banner'])) {
    $id = (int)($_POST['banner_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $buttonText = trim($_POST['button_text'] ?? '');
    $buttonLink = trim($_POST['button_link'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if (!$id || $title === '') {
        setFlash('error', 'Banner ID or title is missing.');
        redirect(SITE_URL . '/admin/banners.php');
    }

    $uploadedImage = null;
    if (!empty($_FILES['image']['name']) && isset($_FILES['image']['tmp_name'])) {
        $file = $_FILES['image'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            setFlash('error', 'Banner image upload failed.');
            redirect(SITE_URL . '/admin/banners.php');
        }
        if ((int)$file['size'] > MAX_UPLOAD_SIZE) {
            setFlash('error', 'Banner image is too large (max 5MB).');
            redirect(SITE_URL . '/admin/banners.php');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, ALLOWED_IMAGE_TYPES, true)) {
            setFlash('error', 'Invalid image type. Use JPG, PNG, WEBP, AVIF or GIF.');
            redirect(SITE_URL . '/admin/banners.php');
        }

        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/avif' => 'avif',
            'image/gif'  => 'gif',
        ];
        $ext = $extMap[$mime] ?? 'jpg';

        $filename = 'banner-hero-' . $id . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        $targetDir = dirname(__DIR__) . '/assets/images/';
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }

        if (!move_uploaded_file($file['tmp_name'], $targetDir . $filename)) {
            setFlash('error', 'Could not save banner image.');
            redirect(SITE_URL . '/admin/banners.php');
        }

        $uploadedImage = $filename;
    }

    if ($uploadedImage) {
        $stmt = $pdo->prepare('UPDATE banners SET title=?, subtitle=?, button_text=?, button_link=?, sort_order=?, is_active=?, image=? WHERE id=?');
        $stmt->execute([$title, $subtitle, $buttonText, $buttonLink, $sortOrder, $isActive, $uploadedImage, $id]);
    } else {
        $stmt = $pdo->prepare('UPDATE banners SET title=?, subtitle=?, button_text=?, button_link=?, sort_order=?, is_active=? WHERE id=?');
        $stmt->execute([$title, $subtitle, $buttonText, $buttonLink, $sortOrder, $isActive, $id]);
    }

    setFlash('success', 'Banner updated.');
    redirect(SITE_URL . '/admin/banners.php');
}

$banners = $pdo->query("SELECT * FROM banners WHERE position='hero' ORDER BY sort_order ASC, id ASC")->fetchAll();

require_once 'layout-header.php';
?>

<div class="admin-page-header" style="margin-bottom:18px">
    <h1>Hero Banners</h1>
    <p>Update homepage slider images, text and buttons from here.</p>
</div>

<?php if (!$banners): ?>
    <div class="admin-card"><div class="admin-card-body">No hero banners found.</div></div>
<?php endif; ?>

<?php foreach ($banners as $b): ?>
<div class="admin-card" style="margin-bottom:16px;">
    <div class="admin-card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="save_banner" value="1">
            <input type="hidden" name="banner_id" value="<?= (int)$b['id'] ?>">

            <div class="form-row">
                <div class="form-group" style="grid-column:span 2">
                    <label class="form-label">Title</label>
                    <input type="text" name="title" class="form-control" required value="<?= e($b['title']) ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Subtitle</label>
                <input type="text" name="subtitle" class="form-control" value="<?= e($b['subtitle'] ?? '') ?>">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Button Text</label>
                    <input type="text" name="button_text" class="form-control" value="<?= e($b['button_text'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Button Link</label>
                    <input type="text" name="button_link" class="form-control" placeholder="/pages/products.php" value="<?= e($b['button_link'] ?? '') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Sort Order</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= (int)$b['sort_order'] ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Replace Image</label>
                    <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp,image/avif,image/gif">
                    <small class="text-muted">Optional. Max 5MB.</small>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:12px;">
                <?php if (!empty($b['image']) && is_file(dirname(__DIR__) . '/assets/images/' . basename((string)$b['image']))): ?>
                <img src="<?= e(SITE_URL . '/assets/images/' . $b['image']) ?>" alt="Banner <?= (int)$b['id'] ?>" style="width:100%;max-width:560px;border-radius:8px;border:1px solid var(--admin-border);display:block;">
                <?php else: ?>
                <div style="width:100%;max-width:560px;padding:28px 16px;border-radius:8px;border:1px dashed var(--admin-border);text-align:center;font-size:13px;opacity:.75;">
                    Image file not found. Demo photos are not included in the repository &mdash; upload your own above.
                </div>
                <?php endif; ?>
                <small class="text-muted">Current file: <?= e($b['image']) ?></small>
            </div>

            <label class="form-check" style="margin-bottom:14px;">
                <input type="checkbox" name="is_active" <?= (int)$b['is_active'] ? 'checked' : '' ?>> Active
            </label>

            <button type="submit" class="btn btn-primary">Save Banner</button>
        </form>
    </div>
</div>
<?php endforeach; ?>

<?php require_once 'layout-footer.php'; ?>
