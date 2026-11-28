<?php
/** @var array<string, array{label: string, posts: array<int, \App\Domain\Post>}> $grouped */
/** @var int $total */
use App\Core\View;
use App\Support\TimeFormatter;
$appName = 'EDA Blog';
$activeNav = 'archive';
include __DIR__ . '/../layout/header.php';
?>
<section class="page-content">
  <header class="page-header">
    <h1>آرشیو</h1>
    <p class="page-subtitle"><?= (int) $total ?> پست در <?= count($grouped) ?> ماه</p>
  </header>

  <?php if ($grouped === []): ?>
    <p class="empty">هنوز پستی منتشر نشده است.</p>
  <?php else: ?>
    <ul class="archive-tree">
      <?php foreach ($grouped as $monthKey => $group): ?>
        <li class="archive-month">
          <h2 class="archive-month-title">
            <a href="/archive/<?= e($monthKey) ?>"><?= e($group['label']) ?></a>
            <span class="archive-count">(<?= count($group['posts']) ?>)</span>
          </h2>
          <ul class="archive-month-posts">
            <?php foreach ($group['posts'] as $post): ?>
              <li>
                <time datetime="<?= e($post->publishedAt ?? '') ?>">
                  <?= e(TimeFormatter::date((string) $post->publishedAt)) ?>
                </time>
                <a href="/post/<?= rawurlencode($post->slug) ?>"><?= e($post->title) ?></a>
              </li>
            <?php endforeach; ?>
          </ul>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php include __DIR__ . '/../layout/footer.php'; ?>
