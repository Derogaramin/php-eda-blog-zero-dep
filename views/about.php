<?php
use App\Core\View;
$appName = 'EDA Blog';
$activeNav = 'about';
include __DIR__ . '/layout/header.php';
?>
<section class="page-content">
  <h1>دربارهٔ این پروژه</h1>
  <p>
    این یک وبلاگ کامل و قابل استفاده در محیط پروداکشن است که بر پایهٔ دو اصل بنا شده:
    <strong>معماری رویدادمحور (EDA)</strong> و <strong>PHP بدون وابستگی خارجی</strong>.
  </p>

  <h2>معماری رویدادمحور</h2>
  <p>
    در EDA، اجزای سیستم از طریق رویداد با یکدیگر صحبت می‌کنند، نه با فراخوانی مستقیم.
    وقتی یک پست جدید ساخته می‌شود، سرویس <code>PostService</code> یک رویداد <code>PostCreated</code>
    منتشر می‌کند. چندین handler به این رویداد گوش می‌دهند — بدون آنکه سرویس بداند چه کسی گوش می‌دهد:
  </p>
  <ul>
    <li><code>AuditLogHandler</code> — رویداد را در EventStore ثبت می‌کند</li>
    <li><code>CacheInvalidateHandler</code> — کش صفحه‌های فهرست را پاک می‌کند</li>
    <li><code>FeedRegenerateHandler</code> — کش RSS و sitemap را حذف می‌کند</li>
    <li><code>SearchIndexHandler</code> — نمایهٔ FTS5 را به‌روز می‌کند</li>
    <li><code>NotificationHandler</code> — یک رکورد notif لاگ می‌کند</li>
  </ul>
  <p>
    این جداسازی به این معناست که افزودن یک قابلیت جدید (مثلاً ارسال ایمیل به مشترکین)
    فقط نوشتن یک handler جدید است، بدون تغییر در کد پست.
  </p>

  <h2>بدون وابستگی خارجی</h2>
  <p>
    هیچ <code>composer.json</code> وجود ندارد. هیچ <code>vendor/</code> وجود ندارد.
    اتولودر، روتر، DI، Event Bus، View، Validator، Logger — همه دست‌نویس‌اند.
  </p>

  <h2>امنیت</h2>
  <ul>
    <li>تمام کوئری‌های SQL از نوع Prepared Statement</li>
    <li>تمام خروجی‌های HTML با <code>htmlspecialchars()</code> escape می‌شوند</li>
    <li>توکن CSRF امضاشده با HMAC-SHA256 (بدون ذخیره‌سازی سمت سرور)</li>
    <li>هش رمز عبور با <strong>Argon2id</strong></li>
    <li>کوکی نشست با HttpOnly + SameSite=Strict + strict_mode</li>
    <li>WAL mode برای دیتابیس SQLite با busy timeout</li>
  </ul>

  <h2>تکنولوژی‌ها</h2>
  <ul>
    <li>PHP <?= PHP_VERSION ?> (بدون Composer)</li>
    <li>SQLite (بدون سرور دیتابیس لازم)</li>
    <li>ext-sodium برای رمزنگاری</li>
    <li>FTS5 برای جستجوی全文</li>
  </ul>

  <h2>دربارهٔ نویسنده</h2>
  <div class="author-card">
    <img src="https://avatars.githubusercontent.com/u/198945388?v=4"
         alt="Amin Derogar" class="author-avatar" width="96" height="96">
    <div class="author-info">
      <h3>Amin Derogar</h3>
      <p class="author-bio">توسعه‌دهندهٔ Full-Stack و علاقه‌مند به معماری نرم‌افزار، PHP خالص، و سیستم‌های Zero-Dependency.</p>
      <ul class="author-links">
        <li><a href="https://github.com/Derogaramin" target="_blank" rel="noopener">GitHub — @Derogaramin</a></li>
        <li><a href="https://derogaramin.ir" target="_blank" rel="noopener">وب‌سایت — derogaramin.ir</a></li>
        <li><a href="mailto:derogaramin@gmail.com">ایمیل — derogaramin@gmail.com</a></li>
      </ul>
    </div>
  </div>

  <h2>پروژه‌های مرتبط</h2>
  <ul>
    <li>
      <a href="https://github.com/Derogaramin/php-mvc-blog-zero-dep" target="_blank" rel="noopener">
        php-mvc-blog-zero-dep
      </a> — نسخهٔ MVC همین وبلاگ برای مقایسهٔ عملی دو معماری EDA و MVC.
    </li>
    <li>
      <a href="https://github.com/andrbi102/php-zero-dep" target="_blank" rel="noopener">
        php-zero-dep
      </a> — فریمورک مرجع فلسفهٔ Zero-Dependency.
    </li>
  </ul>
</section>
<?php include __DIR__ . '/layout/footer.php'; ?>
