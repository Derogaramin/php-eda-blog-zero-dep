<?php
/** @var \App\Domain\Tag $tag */
/** @var array<\App\Domain\Post> $posts */
use App\Core\View;
use App\Support\TimeFormatter;
$appName = 'EDA Blog';
$activeNav = '';
include __DIR__ . '/../layout/header.php';
?>
<section class="page-content">
  <header class="page-header">
    <h1>تگ: <?= e($tag->name) ?></h1>
    <p class="page-subtitle"><?= count($posts) ?> پست با این تگ</p>
  </header>

  <?php if ($posts === []): ?>
    <p class="empty">هیچ پستی با این تگ وجود ندارد.</p>
  <?php else: ?>
    <div class="post-grid">
      <?php foreach ($posts as $post): ?>
        <article class="post-card">
          <header class="post-card-header">
            <time class="post-date" datetime="<?= e($post->publishedAt ?? '') ?>">
              <?= e(TimeFormatter::date((string) $post->publishedAt)) ?>
            </time>
            <span class="post-comment-count" title="نظرات">
              <span aria-hidden="true">💬</span> <?= (int) $post->commentCount ?>
            </span>
          </header>
          <h3 class="post-card-title">
            <a href="/post/<?= rawurlencode($post->slug) ?>"><?= e($post->title) ?></a>
          </h3>
          <p class="post-card-excerpt"><?= e($post->excerpt) ?></p>
          <footer class="post-card-footer">
            <?php if ($post->authorName !== null): ?>
              <span class="post-author"><?= e($post->authorName) ?></span>
            <?php endif; ?>
            <a href="/post/<?= rawurlencode($post->slug) ?>" class="read-more">ادامه ←</a>
          </footer>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <p class="back-link"><a href="/tags">→ همه تگ‌ها</a></p>
</section>
<?php include __DIR__ . '/../layout/footer.php'; ?>
