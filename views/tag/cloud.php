<?php
/** @var array<\App\Domain\Tag> $tags */
use App\Core\View;
$appName = 'EDA Blog';
$activeNav = '';
include __DIR__ . '/../layout/header.php';
?>
<section class="page-content">
  <header class="page-header">
    <h1>تگ‌ها</h1>
    <p class="page-subtitle">فهرست تمام تگ‌های استفاده‌شده در پست‌ها</p>
  </header>

  <?php if ($tags === []): ?>
    <p class="empty">هنوز تگی تعریف نشده است.</p>
  <?php else: ?>
    <ul class="tag-cloud">
      <?php
      // Find min/max for relative sizing
      $max = 0; $min = PHP_INT_MAX;
      foreach ($tags as $t) {
          if ($t->postCount > $max) $max = $t->postCount;
          if ($t->postCount < $min) $min = $t->postCount;
      }
      if ($max === 0) $max = 1;
      ?>
      <?php foreach ($tags as $tag): ?>
        <?php
        $ratio = $max > 0 ? $tag->postCount / $max : 0;
        $sizeClass = $ratio > 0.75 ? 'tag-xl'
                   : ($ratio > 0.5 ? 'tag-l'
                   : ($ratio > 0.25 ? 'tag-m' : 'tag-s'));
        ?>
        <li class="<?= $sizeClass ?>">
          <a href="/tag/<?= rawurlencode($tag->slug) ?>">
            <?= e($tag->name) ?>
            <span class="tag-count"><?= (int) $tag->postCount ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php include __DIR__ . '/../layout/footer.php'; ?>
