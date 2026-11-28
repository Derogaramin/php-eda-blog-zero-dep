<?php
/** @var string $label */
/** @var array<\App\Domain\Post> $posts */
use App\Core\View;
use App\Support\TimeFormatter;
$appName = 'EDA Blog';
$activeNav = 'archive';
include __DIR__ . '/../layout/header.php';
?>
<section class="page-content">
  <header class="page-header">
    <h1>آرشیو: <?= e($label) ?></h1>
    <p class="page-subtitle"><?= count($posts) ?> پست در این ماه</p>
  </header>

  <?php if ($posts === []): ?>
    <p class="empty">هیچ پستی در این ماه منتشر نشده است.</p>
  <?php else: ?>
    <ul class="archive-month-posts expanded">
      <?php foreach ($posts as $post): ?>
        <li>
          <time datetime="<?= e($post->publishedAt ?? '') ?>">
            <?= e(TimeFormatter::date((string) $post->publishedAt)) ?>
          </time>
          <a href="/post/<?= rawurlencode($post->slug) ?>"><?= e($post->title) ?></a>
          <p class="archive-excerpt"><?= e($post->excerpt) ?></p>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <p class="back-link"><a href="/archive">→ همه آرشیو</a></p>
</section>
<?php include __DIR__ . '/../layout/footer.php'; ?>
