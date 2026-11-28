<?php
/** @var string $query */
/** @var array<\App\Domain\Post> $results */
/** @var int $count */
use App\Core\View;
use App\Support\TimeFormatter;
$appName = 'EDA Blog';
$activeNav = '';
include __DIR__ . '/../layout/header.php';
?>
<section class="page-content">
  <header class="page-header">
    <h1>جستجو</h1>
  </header>

  <form method="get" action="/search" class="search-form" role="search">
    <input type="search" name="q" value="<?= e($query) ?>" placeholder="عبارت موردنظر..."
           autofocus aria-label="عبارت جستجو" class="search-input">
    <button type="submit" class="btn btn-primary">جستجو</button>
  </form>

  <?php if ($query !== ''): ?>
    <p class="search-meta">
      <?php if ($count === 0): ?>
        هیچ نتیجه‌ای برای «<?= e($query) ?>» یافت نشد.
      <?php else: ?>
        <?= (int) $count ?> نتیجه برای «<?= e($query) ?>»
      <?php endif; ?>
    </p>

    <?php if ($results !== []): ?>
      <ul class="search-results">
        <?php foreach ($results as $post): ?>
          <li class="search-result-item">
            <h3 class="search-result-title">
              <a href="/post/<?= rawurlencode($post->slug) ?>"><?= e($post->title) ?></a>
            </h3>
            <?php if (!empty($post->excerpt_highlighted)): ?>
              <p class="search-result-excerpt"><?= /* already escaped via snippet() output + sanitizer */ $post->excerpt_highlighted ?></p>
            <?php else: ?>
              <p class="search-result-excerpt"><?= e($post->excerpt) ?></p>
            <?php endif; ?>
            <div class="search-result-meta">
              <?php if ($post->authorName !== null): ?>
                <span><?= e($post->authorName) ?></span>
              <?php endif; ?>
              <time datetime="<?= e($post->publishedAt ?? '') ?>">
                <?= e(TimeFormatter::date((string) $post->publishedAt)) ?>
              </time>
              <a href="/post/<?= rawurlencode($post->slug) ?>" class="read-more">ادامه مطلب ←</a>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  <?php endif; ?>
</section>
<?php include __DIR__ . '/../layout/footer.php'; ?>
