<?php
/** @var array<\App\Domain\Post> $posts */
use App\Core\View;
use App\Support\TimeFormatter;
$appName = 'EDA Blog';
$activeNav = 'admin';
include __DIR__ . '/../layout/header.php';
?>
<section class="admin-page">
  <header class="page-header">
    <h1>مدیریت پست‌ها</h1>
    <a href="/admin/posts/new" class="btn btn-primary">+ پست جدید</a>
  </header>

  <?php if ($posts === []): ?>
    <p class="empty">هیچ پستی وجود ندارد. اولین پست را بسازید!</p>
  <?php else: ?>
    <table class="admin-table">
      <thead>
        <tr>
          <th>عنوان</th>
          <th>وضعیت</th>
          <th>نظرات</th>
          <th>به‌روزرسانی</th>
          <th>عملیات</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($posts as $post): ?>
          <tr>
            <td>
              <a href="/post/<?= rawurlencode($post->slug) ?>" class="table-link"><?= View::e($post->title) ?></a>
              <small class="slug-slug">/<?= View::e($post->slug) ?></small>
            </td>
            <td>
              <span class="badge badge-<?= $post->status === 'published' ? 'success' : 'warning' ?>">
                <?= View::e($post->status === 'published' ? 'منتشرشده' : ($post->status === 'deleted' ? 'حذف‌شده' : 'پیش‌نویس')) ?>
              </span>
            </td>
            <td><?= (int) $post->commentCount ?></td>
            <td><?= View::e(TimeFormatter::ago($post->updatedAt)) ?></td>
            <td class="actions-cell">
              <a href="/admin/posts/<?= (int) $post->id ?>/edit" class="btn btn-sm">ویرایش</a>
              <form method="post" action="/admin/posts/<?= (int) $post->id ?>/delete" class="inline-form"
                    onsubmit="return confirm('پست «<?= View::e($post->title) ?>» حذف شود؟')">
                <?= $csrf?->field() ?? '' ?>
                <button type="submit" class="btn btn-sm btn-danger">حذف</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</section>
<?php include __DIR__ . '/../layout/footer.php'; ?>
