<?php use App\Core\View; ?>
</main>

<footer class="site-footer">
  <div class="container">
    <div class="footer-cols">
      <div class="footer-col">
        <h3><?= e($appName ?? 'EDA Blog') ?></h3>
        <p>یک وبلاگ رویدادمحور با PHP خالص — بدون Composer، بدون vendor/.</p>
      </div>
      <div class="footer-col">
        <h3>پیوندها</h3>
        <ul>
          <li><a href="/">خانه</a></li>
          <li><a href="/about">درباره</a></li>
          <li><a href="/feed.xml">خوراک RSS</a></li>
          <li><a href="/sitemap.xml">نقشهٔ سایت</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h3>معماری</h3>
        <ul>
          <li>Event-Driven</li>
          <li>Zero-Dependency</li>
          <li>SQLite + WAL</li>
          <li>Argon2id</li>
        </ul>
      </div>
      <div class="footer-col">
        <h3>نویسنده</h3>
        <ul>
          <li><a href="https://github.com/Derogaramin" target="_blank" rel="noopener">Amin Derogar</a></li>
          <li><a href="https://derogaramin.ir" target="_blank" rel="noopener">derogaramin.ir</a></li>
          <li><a href="mailto:derogaramin@gmail.com">ایمیل</a></li>
          <li><a href="https://github.com/Derogaramin/php-eda-blog-zero-dep" target="_blank" rel="noopener">سورس پروژه</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <?= date('Y') ?> <?= e($appName ?? 'EDA Blog') ?> — توسعه‌یافته توسط <a href="https://github.com/Derogaramin" target="_blank" rel="noopener">Amin Derogar</a> با PHP <?= PHP_VERSION ?></span>
    </div>
  </div>
</footer>

<script src="/assets/script.js" defer></script>
</body>
</html>
