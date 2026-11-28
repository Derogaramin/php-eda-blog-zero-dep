<?php
/** @var \App\Domain\User $author */
/** @var array<\App\Domain\Post> $posts */
use App\Core\View;
use App\Support\TimeFormatter;
$appName = 'EDA Blog';
$activeNav = '';
include __DIR__ . '/../layout/header.php';
?>
<section class="page-content">
  <header class="page-header">
    <h1><?= e($author->name) ?></h1>
    <p class="page-subtitle">
      نقش: <?= e($author->role === 'admin' ? 'مدیر' : ($author->role === 'author' ? 'نویسنده' : 'کاربر')) ?>
      · <?= count($posts) ?> پست منتشرشده
    </p>
  </header>

  <?php if ($posts === []): ?>
    <p class="empty">این نویسنده هنوز پستی منتشر نکرده است.</p>
  <?php else: ?>
    <div class="post-grid">
      <?php foreach ($posts as $post): ?>
        <article class="post-card">
          <header class="post-card-header">
            <time class="post-date" datetime="<?= e($post->publishedAt ?? '') ?>">
              <?= e(TimeFormatter::date((string) $post->publishedAt)) ?>
            </time>
            <span class="post-comment-count">
              <span aria-hidden="true">💬</span> <?= (int) $post->commentCount ?>
            </span>
          </header>
          <h3 class="post-card-title">
            <a href="/post/<?= rawurlencode($post->slug) ?>"><?= e($post->title) ?></a>
          </h3>
          <p class="post-card-excerpt"><?= e($post->excerpt) ?></p>
          <footer class="post-card-footer">
            <a href="/post/<?= rawurlencode($post->slug) ?>" class="read-more">ادامه ←</a>
          </footer>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php include __DIR__ . '/../layout/footer.php'; ?>
