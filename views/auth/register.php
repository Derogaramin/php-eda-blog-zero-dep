<?php
use App\Core\View;
$appName = 'EDA Blog';
$activeNav = 'register';
include __DIR__ . '/../layout/header.php';
?>
<section class="auth-page">
  <div class="auth-card">
    <h1>ثبت‌نام</h1>
    <form method="post" action="/register" class="auth-form">
      <?= $csrf?->field() ?? '' ?>
      <label>
        <span>نام</span>
        <input type="text" name="name" required minlength="2" maxlength="80" autocomplete="name">
      </label>
      <label>
        <span>ایمیل</span>
        <input type="email" name="email" required autocomplete="email">
      </label>
      <label>
        <span>رمز عبور (حداقل ۸ کاراکتر)</span>
        <input type="password" name="password" required minlength="8" maxlength="200" autocomplete="new-password">
      </label>
      <label>
        <span>تکرار رمز عبور</span>
        <input type="password" name="password_confirm" required minlength="8" maxlength="200" autocomplete="new-password">
      </label>
      <button type="submit" class="btn btn-primary">ثبت‌نام</button>
    </form>
    <p class="auth-alt">
      قبلاً ثبت‌نام کرده‌اید؟ <a href="/login">وارد شوید</a>
    </p>
  </div>
</section>
<?php include __DIR__ . '/../layout/footer.php'; ?>
