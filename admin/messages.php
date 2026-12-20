<?php
/**
 * LUXE FASHION - Admin: Contact Messages
 */
require_once 'auth.php';
requireAdmin();

$adminTitle   = 'Messages';
$adminCurrent = 'messages';

// Mark read / delete
if (isset($_GET['read'])) {
    $pdo->prepare("UPDATE contact_messages SET is_read=1 WHERE id=?")->execute([(int)$_GET['read']]);
    redirect(SITE_URL.'/admin/messages.php?view='.(int)$_GET['read']);
}
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM contact_messages WHERE id=?")->execute([(int)$_GET['delete']]);
    setFlash('success','Message deleted.');
    redirect(SITE_URL.'/admin/messages.php');
}

$page    = max(1,(int)($_GET['page'] ?? 1));
$perPage = 25;
$offset  = ($page-1)*$perPage;

$total = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages")->fetchColumn();
$totalPages = ceil($total / $perPage);

$messages = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT $perPage OFFSET $offset")->fetchAll();

// Single view
$viewMsg = null;
if (isset($_GET['view'])) {
    $vStmt = $pdo->prepare("SELECT * FROM contact_messages WHERE id=?");
    $vStmt->execute([(int)$_GET['view']]);
    $viewMsg = $vStmt->fetch();
    if ($viewMsg && !$viewMsg['is_read']) {
        $pdo->prepare("UPDATE contact_messages SET is_read=1 WHERE id=?")->execute([$viewMsg['id']]);
    }
}

require_once 'layout-header.php';
?>

<div class="admin-page-header-row">
    <div class="admin-page-header" style="margin-bottom:0">
        <h1>Contact Messages</h1>
        <p><?= number_format($total) ?> messages</p>
    </div>
    <?php if ($viewMsg): ?>
    <a href="messages.php" class="btn btn-outline-admin"><i class="fas fa-arrow-left"></i> Back</a>
    <?php endif; ?>
</div>

<?php if ($viewMsg): ?>
<div class="admin-card">
    <div class="admin-card-header">
        <h3><?= e($viewMsg['subject'] ?: '(No subject)') ?></h3>
        <a href="?delete=<?= $viewMsg['id'] ?>" class="btn btn-xs btn-danger" onclick="return confirm('Delete this message?')">
            <i class="fas fa-trash"></i> Delete
        </a>
    </div>
    <div class="admin-card-body">
        <div style="margin-bottom:20px">
            <p><strong>From:</strong> <?= e($viewMsg['name']) ?> &lt;<a href="mailto:<?= e($viewMsg['email']) ?>"><?= e($viewMsg['email']) ?></a>&gt;</p>
            <p><strong>Date:</strong> <?= date('M j, Y g:i A', strtotime($viewMsg['created_at'])) ?></p>
        </div>
        <div style="background:var(--admin-surface-2);border-radius:var(--radius);padding:20px;line-height:1.7;white-space:pre-wrap;font-size:0.925rem">
            <?= nl2br(e($viewMsg['message'])) ?>
        </div>
        <div style="margin-top:16px">
            <a href="mailto:<?= e($viewMsg['email']) ?>?subject=Re: <?= urlencode($viewMsg['subject'] ?? '') ?>" class="btn btn-primary">
                <i class="fas fa-reply"></i> Reply via Email
            </a>
        </div>
    </div>
</div>

<?php else: ?>
<div class="admin-card">
    <div class="admin-card-body no-padding">
        <table class="admin-table">
            <thead><tr><th></th><th>Name</th><th>Email</th><th>Subject</th><th>Date</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($messages as $msg): ?>
            <tr style="<?= !$msg['is_read'] ? 'font-weight:600' : '' ?>">
                <td style="width:12px">
                    <?php if (!$msg['is_read']): ?>
                    <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--admin-gold)"></span>
                    <?php endif; ?>
                </td>
                <td><?= e($msg['name']) ?></td>
                <td><?= e($msg['email']) ?></td>
                <td><?= e($msg['subject'] ?: '—') ?></td>
                <td><?= date('M j, Y', strtotime($msg['created_at'])) ?></td>
                <td>
                    <div class="d-flex gap-8">
                        <a href="?view=<?= $msg['id'] ?>" class="btn btn-xs btn-outline-admin">Read</a>
                        <a href="?delete=<?= $msg['id'] ?>" class="btn btn-xs btn-danger" onclick="return confirm('Delete?')"><i class="fas fa-trash"></i></a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$messages): ?><tr><td colspan="6" style="text-align:center;padding:40px;color:var(--admin-muted)">No messages.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($totalPages > 1): ?>
<div class="admin-pagination">
    <?php for ($i=1;$i<=$totalPages;$i++): ?>
    <a href="?page=<?= $i ?>" class="admin-page-link <?= $i===$page?'active':'' ?>"><?= $i ?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<?php require_once 'layout-footer.php'; ?>
