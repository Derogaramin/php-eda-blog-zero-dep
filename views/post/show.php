<?php
/** @var \App\Domain\Post $post */
/** @var string $bodyHtml */
/** @var array<\App\Domain\Comment> $comments */
/** @var bool $allowComments */
use App\Core\View;
use App\Support\TimeFormatter;
$appName = 'EDA Blog';
include __DIR__ . '/../layout/header.php';
?>

<article class="post-single">
  <header class="post-header">
    <time class="post-meta-date" datetime="<?= View::e($post->publishedAt ?? '') ?>">
      <?= View::e(TimeFormatter::dateTime((string) $post->publishedAt)) ?>
    </time>
    <h1 class="post-title"><?= View::e($post->title) ?></h1>
    <div class="post-meta">
      <?php if ($post->authorName !== null): ?>
        <span class="post-author">نوشتهٔ <strong><a href="/author/<?= (int) $post->authorId ?>"><?= View::e($post->authorName) ?></a></strong></span>
      <?php endif; ?>
      <span class="post-reading-time" title="زمان تخمینی مطالعه">
        <span aria-hidden="true">⏱</span> <?= (int) $readingMinutes ?> دقیقه
      </span>
      <span class="post-views" title="تعداد بازدید">
        <span aria-hidden="true">👁</span> <?= (int) $views ?> بازدید
      </span>
      <span class="post-comments-link">
        <a href="#comments"><?= count($comments) ?> نظر</a>
      </span>
    </div>
  </header>

  <?php if (!empty($toc)): ?>
    <nav class="post-toc" aria-label="فهرست مطالب">
      <h2 class="post-toc-title">فهرست مطالب</h2>
      <ul class="post-toc-list">
        <?php foreach ($toc as $h): ?>
          <li class="post-toc-item post-toc-level-<?= (int) $h['level'] ?>">
            <a href="#<?= e($h['id']) ?>"><?= e(html_entity_decode($h['title'], ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?></a>
          </li>
        <?php endforeach; ?>
      </ul>
    </nav>
  <?php endif; ?>

  <div class="post-body markdown-body">
    <?= $bodyHtml /* already sanitized in Markdown::toHtml */ ?>
  </div>

  <?php if (isset($postUrl)): ?>
    <aside class="post-share" aria-label="اشتراک‌گذاری">
      <span class="post-share-label">اشتراک‌گذاری:</span>
      <a href="https://twitter.com/intent/tweet?url=<?= rawurlencode($postUrl) ?>&text=<?= rawurlencode($post->title) ?>"
         target="_blank" rel="noopener" class="share-btn share-twitter" aria-label="اشتراک در توییتر">
        𝕏
      </a>
      <a href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode($postUrl) ?>"
         target="_blank" rel="noopener" class="share-btn share-facebook" aria-label="اشتراک در فیسبوک">
        f
      </a>
      <a href="https://t.me/share/url?url=<?= rawurlencode($postUrl) ?>&text=<?= rawurlencode($post->title) ?>"
         target="_blank" rel="noopener" class="share-btn share-telegram" aria-label="اشتراک در تلگرام">
        ✈
      </a>
      <a href="https://wa.me/?text=<?= rawurlencode($post->title . ' ' . $postUrl) ?>"
         target="_blank" rel="noopener" class="share-btn share-whatsapp" aria-label="اشتراک در واتساپ">
        ✓
      </a>
      <a href="mailto:?subject=<?= rawurlencode($post->title) ?>&body=<?= rawurlencode($postUrl) ?>"
         class="share-btn share-email" aria-label="ارسال با ایمیل">
        ✉
      </a>
      <button type="button" class="share-btn share-copy" data-url="<?= e($postUrl) ?>"
              aria-label="کپی لینک">
        ⎘
      </button>
    </aside>
  <?php endif; ?>

  <?php if (!empty($tags)): ?>
    <footer class="post-tags">
      <span class="post-tags-label">تگ‌ها:</span>
      <ul class="tag-list">
        <?php foreach ($tags as $tag): ?>
          <li><a href="/tag/<?= rawurlencode($tag->slug) ?>" class="tag-pill"><?= e($tag->name) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </footer>
  <?php endif; ?>

  <?php if (!empty($related)): ?>
    <section class="related-posts" aria-label="پست‌های مرتبط">
      <h2 class="related-title">پست‌های مرتبط</h2>
      <div class="related-grid">
        <?php foreach ($related as $rel): ?>
          <a href="/post/<?= rawurlencode($rel->slug) ?>" class="related-card">
            <span class="related-date"><?= e(\App\Support\TimeFormatter::date((string) $rel->publishedAt)) ?></span>
            <span class="related-title-text"><?= e($rel->title) ?></span>
            <span class="related-excerpt"><?= e(mb_substr($rel->excerpt, 0, 100)) ?>...</span>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <footer class="post-footer">
    <a href="/" class="back-link">→ بازگشت به فهرست</a>
  </footer>
</article>

<section id="comments" class="comments-section" aria-label="نظرات">
  <h2 class="comments-title">نظرات (<?= count($comments) ?>)</h2>

  <?php if ($comments === []): ?>
    <p class="empty">هنوز نظری ثبت نشده است. اولین نفر باشید!</p>
  <?php else: ?>
    <ul class="comment-list">
      <?php foreach ($comments as $comment): ?>
        <li class="comment" id="comment-<?= (int) $comment->id ?>">
          <header class="comment-header">
            <span class="comment-author"><?= View::e($comment->authorName) ?></span>
            <time class="comment-date" datetime="<?= View::e($comment->createdAt) ?>">
              <?= View::e(TimeFormatter::ago($comment->createdAt)) ?>
            </time>
          </header>
          <div class="comment-body"><?= View::e($comment->body) ?></div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <?php if ($allowComments): ?>
    <?php
      $currentUser = $user;
    ?>
    <form method="post" action="/post/<?= rawurlencode($post->slug) ?>/comment" class="comment-form">
      <?= $csrf?->field() ?? '' ?>
      <h3>ثبت نظر</h3>
      <?php if ($currentUser === null): ?>
        <label>
          <span>نام شما</span>
          <input type="text" name="author_name" required maxlength="80" autocomplete="name">
        </label>
      <?php else: ?>
        <p class="form-hint">در حال ورود به‌عنوان <strong><?= View::e($currentUser['name']) ?></strong></p>
      <?php endif; ?>
      <label>
        <span>متن نظر</span>
        <textarea name="body" rows="5" required minlength="3" maxlength="2000"></textarea>
      </label>
      <button type="submit" class="btn btn-primary">ارسال نظر</button>
    </form>
  <?php else: ?>
    <p class="empty">ثبت نظر غیرفعال است.</p>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/../layout/footer.php'; ?>
