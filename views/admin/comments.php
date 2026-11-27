<?php
/** @var array<\App\Domain\Comment> $comments */
use App\Core\View;
use App\Support\TimeFormatter;
$appName = 'EDA Blog';
$activeNav = 'admin';
include __DIR__ . '/../layout/header.php';
?>
<section class="admin-page">
  <header class="page-header">
    <h1>مدیریت نظرات</h1>
  </header>

  <?php if ($comments === []): ?>
    <p class="empty">هیچ نظری وجود ندارد.</p>
  <?php else: ?>
    <ul class="comment-admin-list">
      <?php foreach ($comments as $comment): ?>
        <li class="comment-admin-item">
          <header class="comment-admin-header">
            <span class="comment-author"><?= View::e($comment->authorName) ?></span>
            <span class="comment-ip" title="IP">IP: <?= View::e($comment->ip) ?></span>
            <time class="comment-date"><?= View::e(TimeFormatter::dateTime($comment->createdAt)) ?></time>
            <span class="badge badge-<?= $comment->status === 'approved' ? 'success' : ($comment->status === 'pending' ? 'warning' : 'danger') ?>">
              <?= View::e($comment->status) ?>
            </span>
          </header>
          <div class="comment-body"><?= View::e($comment->body) ?></div>
          <footer class="comment-admin-actions">
            <?php if ($comment->status !== 'approved'): ?>
              <form method="post" action="/admin/comments/<?= (int) $comment->id ?>/approve" class="inline-form">
                <?= $csrf?->field() ?? '' ?>
                <button type="submit" class="btn btn-sm btn-primary">تأیید</button>
              </form>
            <?php endif; ?>
            <?php if ($comment->status !== 'spam'): ?>
              <form method="post" action="/admin/comments/<?= (int) $comment->id ?>/spam" class="inline-form">
                <?= $csrf?->field() ?? '' ?>
                <button type="submit" class="btn btn-sm btn-ghost">اسپم</button>
              </form>
            <?php endif; ?>
            <form method="post" action="/admin/comments/<?= (int) $comment->id ?>/delete" class="inline-form"
                  onsubmit="return confirm('این نظر حذف شود؟')">
              <?= $csrf?->field() ?? '' ?>
              <button type="submit" class="btn btn-sm btn-danger">حذف</button>
            </form>
          </footer>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php include __DIR__ . '/../layout/footer.php'; ?>
