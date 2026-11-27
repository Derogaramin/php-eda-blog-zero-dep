<?php
use App\Core\View;
$appName = 'EDA Blog';
$activeNav = 'login';
include __DIR__ . '/../layout/header.php';
?>
<section class="auth-page">
  <div class="auth-card">
    <h1>ورود</h1>
    <form method="post" action="/login" class="auth-form">
      <?= $csrf?->field() ?? '' ?>
      <label>
        <span>ایمیل</span>
        <input type="email" name="email" required autocomplete="email" autofocus>
      </label>
      <label>
        <span>رمز عبور</span>
        <input type="password" name="password" required minlength="8" maxlength="200" autocomplete="current-password">
      </label>
      <button type="submit" class="btn btn-primary">ورود</button>
    </form>
    <p class="auth-alt">
      حساب کاربری ندارید؟ <a href="/register">ثبت‌نام کنید</a>
    </p>
    <details class="auth-hint">
      <summary>راهنمای ورود آزمایشی</summary>
      <p>
        برای ورود به‌عنوان مدیر از حساب زیر استفاده کنید (در صورتی که migration را اجرا کرده‌اید):
      </p>
      <ul>
        <li>ایمیل: <code>admin@example.com</code></li>
        <li>رمز: <code>ChangeMe!2026</code></li>
      </ul>
      <p><strong>توجه:</strong> این رمز را پس از اولین ورود تغییر دهید.</p>
    </details>
  </div>
</section>
<?php include __DIR__ . '/../layout/footer.php'; ?>
