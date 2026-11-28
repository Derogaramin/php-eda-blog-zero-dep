<?php
/** @var string $title */
/** @var array|null $user */
/** @var array $flash */
/** @var \App\Core\Csrf|null $csrf */
/** @var string $activeNav default '' */
/** @var \App\Support\SeoHelper|null $seo */
/** @var array $seoData */
use App\Core\View;
use App\Core\Config;
use App\Service\AuthService;
$appName = $appName ?? 'EDA Blog';
$activeNav = $activeNav ?? '';
$seo = $seo ?? null;
$seoData = $seoData ?? ['title' => $title ?? ''];
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="generator" content="EDA Blog (zero-dep PHP)">
  <meta name="csrf-token" content="<?= View::e($csrf?->token() ?? '') ?>">
  <title><?= View::e($title) ?></title>
  <?php if ($seo !== null): ?>
  <?= $seo->render($seoData) ?>
  <?php else: ?>
  <meta name="description" content="<?= View::e($seoData['description'] ?? 'وبلاگ رویدادمحور با PHP خالص') ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="/assets/style.css">
  <link rel="alternate" type="application/rss+xml" title="<?= View::e($appName) ?>" href="/feed.xml">
  <link rel="sitemap" type="application/xml" href="/sitemap.xml">
</head>
<body>
<a class="skip-link" href="#main">پرش به محتوا</a>
<header class="site-header">
  <div class="container">
    <a href="/" class="brand" aria-label="خانه">
      <span class="brand-mark" aria-hidden="true">◈</span>
      <span class="brand-name"><?= View::e($appName) ?></span>
    </a>
    <form method="get" action="/search" class="header-search" role="search">
      <input type="search" name="q" placeholder="جستجو..." aria-label="جستجو در وبلاگ"
             value="<?= isset($query) ? View::e($query) : '' ?>">
      <button type="submit" aria-label="جستجو">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="11" cy="11" r="7"></circle>
          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
      </button>
    </form>
    <nav class="site-nav" aria-label="اصلی">
      <a href="/" class="<?= $activeNav === 'home' ? 'active' : '' ?>">خانه</a>
      <a href="/archive" class="<?= $activeNav === 'archive' ? 'active' : '' ?>">آرشیو</a>
      <a href="/tags" class="<?= $activeNav === 'tags' ? 'active' : '' ?>">تگ‌ها</a>
      <a href="/about" class="<?= $activeNav === 'about' ? 'active' : '' ?>">درباره</a>
      <a href="/feed.xml" aria-label="خوراک RSS">RSS</a>
      <?php if ($user !== null): ?>
        <a href="/admin" class="<?= $activeNav === 'admin' ? 'active' : '' ?>">داشبورد</a>
        <form method="post" action="/logout" class="logout-form">
          <?= $csrf?->field() ?? '' ?>
          <button type="submit" class="link-button">خروج (<?= View::e($user['name']) ?>)</button>
        </form>
      <?php else: ?>
        <a href="/login" class="<?= $activeNav === 'login' ? 'active' : '' ?>">ورود</a>
        <a href="/register" class="<?= $activeNav === 'register' ? 'active' : '' ?>">ثبت‌نام</a>
      <?php endif; ?>
      <button type="button" class="theme-toggle" aria-label="تغییر تم">☾</button>
    </nav>
  </div>
</header>

<?php if (!empty($flash['success'])): ?>
  <div class="flash flash-success" role="alert"><?= View::e($flash['success']) ?></div>
<?php endif; ?>
<?php if (!empty($flash['error'])): ?>
  <div class="flash flash-error" role="alert"><?= View::e($flash['error']) ?></div>
<?php endif; ?>

<main id="main" class="container main-content">
