<?php
/** @var array $events */
use App\Core\View;
use App\Support\TimeFormatter;
$appName = 'EDA Blog';
$activeNav = 'admin';
include __DIR__ . '/../layout/header.php';
?>
<section class="admin-page">
  <header class="page-header">
    <h1>رویدادها</h1>
    <p class="page-subtitle">
      نمایش آخرین رویدادهای ثبت‌شده در EventStore. هر تغییری در دامنه یک رکورد اینجا می‌سازد.
    </p>
  </header>

  <?php if ($events === []): ?>
    <p class="empty">هیچ رویدادی ثبت نشده است. با ایجاد یک پست یا ثبت یک نظر شروع کنید.</p>
  <?php else: ?>
    <table class="admin-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>نوع رویداد</th>
          <th>زمان</th>
          <th>IP بازیگر</th>
          <th>کاربر</th>
          <th>Payload</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($events as $evt): ?>
          <tr>
            <td>#<?= (int) $evt['id'] ?></td>
            <td><code><?= View::e($evt['event_type']) ?></code></td>
            <td><?= View::e(TimeFormatter::dateTime($evt['occurred_at'])) ?></td>
            <td><?= View::e($evt['actor_ip'] ?? '—') ?></td>
            <td><?= isset($evt['actor_user_id']) ? '#' . (int) $evt['actor_user_id'] : '—' ?></td>
            <td>
              <details class="event-payload-cell">
                <summary>نمایش</summary>
                <pre class="event-payload-pre"><?= View::e(
                    is_array($evt['payload'])
                        ? json_encode($evt['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                        : (string) $evt['payload']
                ) ?></pre>
              </details>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</section>
<?php include __DIR__ . '/../layout/footer.php'; ?>
