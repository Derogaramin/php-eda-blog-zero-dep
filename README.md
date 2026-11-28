# EDA Blog — وبلاگ حرفه‌ای PHP با معماری رویدادمحور

> یک وبلاگ کامل و قابل استفاده در محیط پروداکشن، ساخته‌شده با **PHP خالص** بدون هیچ وابستگی خارجی (بدون Composer، بدون `vendor/`) و فقط با معماری **Event-Driven Architecture (EDA)**.

[![PHP Version](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](./LICENSE)
[![Zero Dependency](https://img.shields.io/badge/dependencies-0-brightgreen)](#)
[![Architecture: EDA](https://img.shields.io/badge/architecture-EDA-orange)](#معماری-eda)
[![Persian RTL](https://img.shields.io/badge/lang-Farsi%20RTL-success)](#)
[![Tests](https://img.shields.io/badge/tests-71%20passing-brightgreen)](#تست‌ها)

---

## نویسنده

**Amin Derogar** — توسعه‌دهندهٔ Full-Stack

- 🌐 وب‌سایت: [derogaramin.ir](https://derogaramin.ir)
- 🐙 GitHub: [@Derogaramin](https://github.com/Derogaramin)
- ✉️ ایمیل: [derogaramin@gmail.com](mailto:derogaramin@gmail.com)

این پروژه بر اساس فلسفهٔ [php-zero-dep](https://github.com/andrbi102/php-zero-dep) ساخته شده: «بازآفرینی آگاهانهٔ چرخ» — هر کامپوننت (اتولودر، روتر، DI، Event Bus، View، Logger) دست‌نویس است.

> **مخزن خواهر:** نسخهٔ MVC همین وبلاگ → [php-mvc-blog-zero-dep](https://github.com/Derogaramin/php-mvc-blog-zero-dep)
> دو معماری متفاوت، همان فلسفهٔ Zero-Dependency، مقایسهٔ عملی EDA vs MVC در پروژه‌های واقعی.

## ویژگی‌ها

### معماری EDA
- **EventDispatcher** سبک PSR-14 (~۷۰ خط)
- **EventStore** برای ثبت append-only تمام رویدادها (ممیزی)
- **Domain Events**: `PostCreated`, `PostUpdated`, `PostPublished`, `PostDeleted`, `CommentPosted`, `UserRegistered`, `UserLoggedIn`, `UserLoggedOut`
- **Event Handlers** مستقل:
  - `AuditLogHandler` — ثبت در EventStore
  - `CacheInvalidateHandler` — پاک‌سازی کش صفحه‌ها
  - `FeedRegenerateHandler` — بازسازی RSS و sitemap
  - `SearchIndexHandler` — نگهداری FTS5
  - `NotificationHandler` — لاگ notif برای ارسال بعدی
  - `RateLimitHandler` — ردیابی IP برای جلوگیری از اسپم

### امنیت
- تمام کوئری‌های SQL با Prepared Statement
- تمام خروجی‌های HTML با `htmlspecialchars()` به‌صورت خودکار escape می‌شوند
- توکن CSRF امضاشده با HMAC-SHA256 (بدون ذخیره‌سازی سمت سرور)
- هش رمز عبور با **Argon2id** (memory_cost=64MB، time_cost=4)
- کوکی نشست با `HttpOnly` + `SameSite=Strict` + `strict_mode`
- `Session::regenerate()` پس از login (ضد Session Fixation)
- Rate-limit برای نظرات (۳ نظر در دقیقه برای هر IP)
- Sanitization داخلی Markdown با DOM whitelist

### پایگاه داده
- SQLite با **WAL mode** (خواندن‌ها هرگز نویسنده را مسدود نمی‌کنند)
- `PRAGMA foreign_keys=ON` (cascade delete نظرات هنگام حذف پست)
- Busy timeout برای جلوگیری از `database is locked`
- Transaction با rollback خودکار

### عملکرد
- OPcache فعال (به‌صورت پیش‌فرض در بیلد استاتیک PHP)
- کش صفحه‌های فهرست، RSS و sitemap در `storage/cache/`
- FTS5 برای جستجوی全文 (با fallback به LIKE)
- نمایشگر کمکی خودکار برای متن Markdown

### رابط کاربری
- طراحی RTL فارسی کامل
- پشتیبانی از Dark mode (با `prefers-color-scheme`)
- تایپوگرافی سیال با `clamp()`
- CSS Grid + Flexbox بدون فریمورک
- دسترسی‌پذیری: skip link، focus-visible، ARIA labels، `prefers-reduced-motion`
- نسخه چاپ قابل‌استفاده

## ساختار پروژه

```
eda-blog/
├── public/
│   ├── index.php          # Front controller (نقطه ورود)
│   └── assets/
│       ├── style.css      # طراحی کامل (۴۰۰+ خط)
│       └── script.js      # enhancementهای کلاینت (vanilla JS)
├── src/
│   ├── Core/              # scaffolds (Router, View, DB, ...)
│   ├── Event/             # Dispatcher, Event base, EventStore
│   │   └── Domain/        # Domain events readonly
│   ├── Domain/            # Post, User, Comment entities
│   ├── Repository/        # data access (PostgreSQL/MySQL-ready)
│   ├── Service/           # Auth, Post, Comment (domain commands)
│   ├── Handler/           # EDA subscribers (6 handlers)
│   ├── Controller/        # Home, Post, Auth, Admin, Feed
│   ├── Support/           # Slugify, Markdown, TimeFormatter
│   ├── bootstrap.php      # composition root (wiring)
│   └── routes.php         # explicit route registration
├── views/                 # PHP templates with auto-escape
├── migrations/            # SQL files (5 migrations)
├── storage/               # logs, cache, SQLite file
├── config/app.php         # configuration
└── scripts/               # serve.sh, migrate.sh, screenshot.sh
```

## نصب و راه‌اندازی

### پیش‌نیازها
- PHP **8.2+** (توصیه: 8.4)
- اکستنشن‌های: `ext-sqlite3`, `ext-mbstring`, `ext-openssl`, `ext-sodium`, `ext-session`, `ext-json`, `ext-filter`, `ext-dom`
- (اختیاری) `ext-intl` برای slug بهتر فارسی

### مرحله ۱: کلون و پیکربندی
```bash
cd /path/to/eda-blog
cp .env.example .env
# فایل .env را ویرایش کنید — حداقل APP_KEY را تنظیم کنید:
#   APP_KEY را با 32 بایت هگز تصادفی پر کنید:
#   php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

### مرحله ۲: راه‌اندازی محیط توسعه

پروژه از بیلد استاتیک PHP استفاده می‌کند. برای راه‌اندازی محیط کامل، به سند `PHP_DEV_ENV_SETUP.md` مراجعه کنید.

### مرحله ۳: اجرای سرور توسعه
```bash
bash scripts/serve.sh 8000
# → http://127.0.0.1:8000
```

سرور توسعه به‌طور خودکار:
- مهاجرت‌های دیتابیس را اجرا می‌کند (در صورت نبود فایل SQLite)
- یک کاربر مدیر seed می‌سازد: `admin@example.com` / `ChangeMe!2026`
- دو پست نمونه منتشر می‌کند

### مرحله ۴: ورود و استفاده
- به `/login` بروید
- با `admin@example.com` / `ChangeMe!2026` وارد شوید
- **رمز را فوراً تغییر دهید** (به‌روزرسانی رمز فعلی از طریق داشبورد در نسخه‌های بعدی)

## استقرار در پروداکشن

### nginx + PHP-FPM (توصیه)
```nginx
server {
    listen 80;
    server_name blog.example.com;
    root /var/www/eda-blog/public;
    index index.php;

    location / {
        try_files $uri /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param APP_ENV production;
        fastcgi_param APP_DEBUG false;
        fastcgi_param APP_KEY your-production-key-here;
        fastcgi_param APP_URL https://blog.example.com;
        fastcgi_param SESSION_SECURE true;
    }

    # Cache static assets
    location ~* \.(css|js|png|jpg|svg)$ {
        expires 1d;
        add_header Cache-Control "public, immutable";
    }
}
```

### متغیرهای محیطی پروداکشن
| متغیر | مقدار نمونه | توضیح |
|---|---|---|
| `APP_ENV` | `production` | محیط اجرا |
| `APP_DEBUG` | `false` | هرگز در پروداکشن `true` نباشد |
| `APP_KEY` | (32 بایت هگز تصادفی) | کلید امضای CSRF |
| `APP_URL` | `https://blog.example.com` | URL پایه برای RSS/sitemap |
| `SESSION_SECURE` | `true` | برای HTTPS روی `true` |
| `DB_PATH` | `/var/www/eda-blog/storage/blog.sqlite` | مسیر دیتابیس |

### چک‌لیست قبل از استقرار
- [ ] `.env` حذف شده و متغیرها از طریق PHP-FPM pool تزریق می‌شوند
- [ ] `APP_DEBUG=false`
- [ ] `APP_KEY` یک رشته تصادفی حداقل ۳۲ بایتی است
- [ ] `storage/logs/` و `storage/cache/` برای کاربر PHP-FPM قابل نوشتن‌اند
- [ ] `storage/blog.sqlite` قابل نوشتن است (و WAL/journal هم در همان دایرکتوری)
- [ ] HTTPS فعال است و `SESSION_SECURE=true`
- [ ] هدرهای امنیتی: `Strict-Transport-Security`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`
- [ ] پس از اولین ورود، رمز مدیر را تغییر دهید

## تست با Playwright / Chromium

پروژه شامل اسکریپت تست بصری است:

```bash
# ابتدا سرور را اجرا کنید
bash scripts/serve.sh 8000 &

# سپس اسکرین‌شات بگیرید
bash scripts/screenshot.sh http://127.0.0.1:8000/ download/preview.png

# یا با agent-browser مستقیماً تعامل کنید:
agent-browser open http://127.0.0.1:8000/
agent-browser snapshot -i           # DOM snapshot با ref ها
agent-browser click @e1             # کلیک روی عنصر
agent-browser screenshot download/page.png
agent-browser close
```

برای تست E2E کامل، می‌توانید از Playwright Python یا Node استفاده کنید (این پروژه به‌صورت سیاست، Composer برای Playwright نصب نمی‌کند).

## ممیزی و عیب‌یابی

### مشاهده رویدادهای منتشرشده
به `/admin/events` بروید تا آخرین رویدادها در EventStore را ببینید.

### لاگ‌های اپلیکیشن
```bash
tail -f storage/logs/app.log
```

### دیتابیس SQLite
```bash
sqlite3 storage/blog.sqlite
.tables
SELECT * FROM events ORDER BY id DESC LIMIT 20;
SELECT * FROM posts WHERE status='published';
```

## فلسفه طراحی

### چرا EDA؟
- **جدا شدن مفاهیم**: سرویس ایجاد پست نمی‌داند چه کسی به آن گوش می‌دهد
- **توسعه‌پذیری**: افزودن قابلیت جدید فقط نوشتن یک handler جدید است
- **ممیزی**: تمام تغییرات به‌صورت خودکار در EventStore ثبت می‌شوند
- **کاهش کوپلینگ**: handlerها مستقل و قابل تست به‌تنهایی‌اند

### چرا Zero-Dependency؟
- **کنترل کامل**: هر خط کد در پروژه است، در `vendor/` نیست
- **امنیت قابل ممیزی**: می‌توان کل کد را خواند و فهمید
- **زمان بارگذاری پایین**: بدون اتولودر Composer و ثابت‌های کلاسِ پکیج‌ها
- **پایداری**: بدون وابستگی به نسخه‌های متغیر پکیج‌های خارجی

### چرا SQLite؟
- **بدون سرور لازم**: یک فایل، نصب ندارد
- **عملکرد عالی**: برای ترافیک متوسط، سریع‌تر از MySQL است
- **WAL**: خواننده‌ها نویسنده را مسدود نمی‌کنند
- **انتقال ساده**: کپی فایل = بک‌آپ کامل

## مجوز

این پروژه تحت مجوز **MIT** منتشر شده است. کپی‌رایت © 2026 [Amin Derogar](https://derogaramin.ir). برای جزئیات به فایل [LICENSE](LICENSE) مراجعه کنید.

## منابع

- [php-zero-dep](https://github.com/andrbi102/php-zero-dep) — فریمورک مرجع
- [ADR-0010: EDA](https://github.com/andrbi102/php-zero-dep/blob/main/ADR/0010-eda.md) — تصمیم معماری
- [OWASP Top 10](https://owasp.org/www-project-top-ten/) — امنیت
- [PSR-14](https://www.php-fig.org/psr/psr-14/) — Event Dispatcher
- [نسخهٔ MVC همین وبلاگ](https://github.com/Derogaramin/php-mvc-blog-zero-dep) — مقایسهٔ عملی دو معماری

## نویسنده

<table>
  <tr>
    <td width="80" valign="top">
      <img src="https://avatars.githubusercontent.com/u/198945388?v=4" width="64" height="64" alt="Amin Derogar" style="border-radius: 50%;">
    </td>
    <td valign="top">
      <strong>Amin Derogar</strong><br>
      توسعه‌دهندهٔ Full-Stack · وب‌سایت: <a href="https://derogaramin.ir">derogaramin.ir</a><br>
      GitHub: <a href="https://github.com/Derogaramin">@Derogaramin</a> ·
      ایمیل: <a href="mailto:derogaramin@gmail.com">derogaramin@gmail.com</a>
    </td>
  </tr>
</table>

اگر این پروژه برایتان مفید بود، در GitHub یک ⭐ بدهید. Feedback و Pull Request هم خوش‌آمد است.
