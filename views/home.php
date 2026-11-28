<?php
/** @var string $title */
/** @var array<\App\Domain\Post> $posts */
/** @var int $page */
/** @var int $totalPages */
/** @var array|null $user */
/** @var array $flash */
/** @var \App\Core\Csrf|null $csrf */
use App\Core\View;
use App\Support\TimeFormatter;
$appName = 'EDA Blog';
$activeNav = 'home';
include __DIR__ . '/layout/header.php';
?>

<section class="hero">
  <div class="hero-inner">
    <h1>یک وبلاگ <span class="accent">رویدادمحور</span> با PHP خالص</h1>
    <p class="hero-sub">
      ساخت‌شده بدون Composer و بدون پکیج خارجی.
      هر تغییری در پست یا نظر، رویداد منتشر می‌کند و handlerها واکنش نشان می‌دهند:
      کش پاک می‌شود، خوراک بازسازی می‌گردد، و ممیزی ثبت می‌شود.
    </p>
    <div class="hero-cta">
      <a href="/about" class="btn btn-primary">آشنایی با معماری</a>
      <?php if ($user !== null && in_array($user['role'], ['admin', 'author'], true)): ?>
        <a href="/admin/posts/new" class="btn btn-ghost">نوشتن پست جدید</a>
      <?php else: ?>
        <a href="/register" class="btn btn-ghost">ثبت‌نام</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="post-list" aria-label="آخرین پست‌ها">
  <h2 class="section-title">آخرین پست‌ها</h2>
  <?php if ($posts === []): ?>
    <p class="empty">هنوز پستی منتشر نشده است.</p>
  <?php else: ?>
    <div class="post-grid">
      <?php foreach ($posts as $post): ?>
        <article class="post-card">
          <header class="post-card-header">
            <time class="post-date" datetime="<?= View::e($post->publishedAt ?? '') ?>">
              <?= View::e(TimeFormatter::date((string) $post->publishedAt)) ?>
            </time>
            <span class="post-comment-count" title="تعداد نظرات">
              <span aria-hidden="true">💬</span> <?= View::e((string) $post->commentCount) ?>
            </span>
          </header>
          <h3 class="post-card-title">
            <a href="/post/<?= rawurlencode($post->slug) ?>"><?= View::e($post->title) ?></a>
          </h3>
          <p class="post-card-excerpt"><?= View::e($post->excerpt) ?></p>
          <footer class="post-card-footer">
            <?php if ($post->authorName !== null): ?>
              <span class="post-author">نوشتهٔ <?= View::e($post->authorName) ?></span>
            <?php endif; ?>
            <a href="/post/<?= rawurlencode($post->slug) ?>" class="read-more">ادامه مطلب ←</a>
          </footer>
        </article>
      <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
      <nav class="pagination" aria-label="صفحه‌بندی">
        <?php if ($page > 1): ?>
          <a href="/page/<?= $page - 1 ?>" rel="prev">→ قبلی</a>
        <?php endif; ?>
        <span class="page-info">صفحه <?= $page ?> از <?= $totalPages ?></span>
        <?php if ($page < $totalPages): ?>
          <a href="/page/<?= $page + 1 ?>" rel="next">بعدی ←</a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/layout/footer.php'; ?>
