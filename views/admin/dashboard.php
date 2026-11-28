<?php
/** @var array $user */
/** @var array<\App\Domain\Post> $recentPosts */
/** @var array<\App\Domain\Comment> $pendingComments */
/** @var array $recentEvents */
/** @var array<\App\Domain\Post> $popularPosts */
/** @var array<int, array{day: string, count: int}> $viewsSeries */
/** @var array $stats */
use App\Core\View;
use App\Support\TimeFormatter;
$appName = 'EDA Blog';
$activeNav = 'admin';
include __DIR__ . '/../layout/header.php';

// Compute max for chart scaling
$maxViews = 0;
foreach ($viewsSeries as $v) {
    if ($v['count'] > $maxViews) $maxViews = $v['count'];
}
if ($maxViews === 0) $maxViews = 1;
?>
<section class="admin-dashboard">
  <header class="page-header">
    <h1>داشبورد مدیریت</h1>
    <p>خوش آمدید، <strong><?= View::e($user['name']) ?></strong> (<?= View::e($user['role']) ?>)</p>
  </header>

  <div class="stats-grid">
    <div class="stat-card">
      <span class="stat-label">پست‌های منتشرشده</span>
      <span class="stat-value"><?= (int) $stats['posts'] ?></span>
    </div>
    <div class="stat-card">
      <span class="stat-label">نظرات کل</span>
      <span class="stat-value"><?= (int) $stats['commentsTotal'] ?></span>
    </div>
    <div class="stat-card">
      <span class="stat-label">نظرات در انتظار</span>
      <span class="stat-value"><?= (int) $stats['commentsPending'] ?></span>
    </div>
    <div class="stat-card">
      <span class="stat-label">کاربران</span>
      <span class="stat-value"><?= (int) $stats['users'] ?></span>
    </div>
    <div class="stat-card">
      <span class="stat-label">بازدید ۱۴ روز اخیر</span>
      <span class="stat-value"><?= (int) ($stats['totalViews'] ?? 0) ?></span>
    </div>
  </div>

  <?php if (!empty($viewsSeries)): ?>
    <section class="dashboard-section views-chart-section">
      <header class="section-header">
        <h2>بازدید روزانه (۱۴ روز اخیر)</h2>
      </header>
      <div class="views-chart" role="img" aria-label="نمودار بازدید روزانه">
        <?php foreach ($viewsSeries as $v): ?>
          <?php
          $height = max(2, (int) round(($v['count'] / $maxViews) * 100));
          $dayLabel = substr($v['day'], 5); // MM-DD
          ?>
          <div class="views-bar" style="height: <?= $height ?>%">
            <span class="views-bar-count"><?= (int) $v['count'] ?></span>
            <span class="views-bar-day"><?= View::e($dayLabel) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <div class="dashboard-grid">
    <section class="dashboard-section">
      <header class="section-header">
        <h2>پست‌های اخیر</h2>
        <a href="/admin/posts" class="btn btn-sm">همه پست‌ها</a>
        <a href="/admin/posts/new" class="btn btn-sm btn-primary">+ جدید</a>
      </header>
      <?php if ($recentPosts === []): ?>
        <p class="empty">هیچ پستی وجود ندارد.</p>
      <?php else: ?>
        <ul class="admin-list">
          <?php foreach ($recentPosts as $post): ?>
            <li class="admin-list-item">
              <a href="/post/<?= rawurlencode($post->slug) ?>" class="item-title"><?= View::e($post->title) ?></a>
              <span class="item-meta">
                <span class="badge badge-<?= $post->status === 'published' ? 'success' : 'warning' ?>">
                  <?= View::e($post->status === 'published' ? 'منتشرشده' : 'پیش‌نویس') ?>
                </span>
                <span><?= View::e(TimeFormatter::ago($post->updatedAt)) ?></span>
                <a href="/admin/posts/<?= (int) $post->id ?>/edit" class="item-action">ویرایش</a>
              </span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="dashboard-section">
      <header class="section-header">
        <h2>پست‌های محبوب</h2>
      </header>
      <?php if ($popularPosts === []): ?>
        <p class="empty">هنوز بازدیدی ثبت نشده است.</p>
      <?php else: ?>
        <ul class="admin-list">
          <?php foreach ($popularPosts as $i => $post): ?>
            <li class="admin-list-item">
              <span class="popular-rank"><?= (int) ($i + 1) ?></span>
              <a href="/post/<?= rawurlencode($post->slug) ?>" class="item-title"><?= View::e($post->title) ?></a>
              <span class="item-meta">
                <span>👁 <?= (int) ($post->viewCount ?? 0) ?> بازدید</span>
              </span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="dashboard-section">
      <header class="section-header">
        <h2>نظرات اخیر</h2>
        <a href="/admin/comments" class="btn btn-sm">همه نظرات</a>
      </header>
      <?php if ($pendingComments === []): ?>
        <p class="empty">هیچ نظری وجود ندارد.</p>
      <?php else: ?>
        <ul class="admin-list">
          <?php foreach ($pendingComments as $comment): ?>
            <li class="admin-list-item">
              <span class="item-title"><?= View::e(mb_substr($comment->body, 0, 80)) ?>...</span>
              <span class="item-meta">
                <span>— <?= View::e($comment->authorName) ?></span>
                <span class="badge badge-<?= $comment->status === 'approved' ? 'success' : ($comment->status === 'pending' ? 'warning' : 'danger') ?>">
                  <?= View::e($comment->status) ?>
                </span>
              </span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="dashboard-section dashboard-events">
      <header class="section-header">
        <h2>رویدادهای اخیر</h2>
        <a href="/admin/events" class="btn btn-sm">همه رویدادها</a>
      </header>
      <?php if ($recentEvents === []): ?>
        <p class="empty">هیچ رویدادی ثبت نشده است.</p>
      <?php else: ?>
        <ul class="event-list">
          <?php foreach ($recentEvents as $evt): ?>
            <li class="event-item">
              <span class="event-type"><?= View::e($evt['event_type']) ?></span>
              <time class="event-time"><?= View::e(TimeFormatter::ago($evt['occurred_at'])) ?></time>
              <?php if (is_array($evt['payload']) && !empty($evt['payload'])): ?>
                <details class="event-payload">
                  <summary>جزئیات</summary>
                  <pre><?= View::e(json_encode($evt['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                </details>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>
</section>
<?php include __DIR__ . '/../layout/footer.php'; ?>
