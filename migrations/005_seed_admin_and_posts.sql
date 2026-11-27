-- Migration 005: Bootstrap admin user and sample posts
-- This migration inserts an admin user and two sample posts so the blog
-- is immediately usable after a fresh install.
--
-- IMPORTANT: The password below is the Argon2id hash of the literal string
-- "ChangeMe!2026". You MUST change it on first login. The hash was
-- generated with default Argon2id cost parameters.

INSERT INTO users (name, email, password_hash, role, created_at)
SELECT 'مدیر وبلاگ', 'admin@example.com',
       '$argon2id$v=19$m=65536,t=4,p=2$5EtxWyp3+SEu8GGRoHKfmQ$DquZ0MDjgcF3xc1U3f9YUMxeXDigloCSDO8CbLGzIaI',
       'admin', datetime('now')
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@example.com');

-- Insert sample posts only if the posts table is empty
INSERT INTO posts (slug, title, excerpt, body_markdown, author_id, status, published_at, created_at, updated_at)
SELECT 'eda-memari-roodriven-hast',
       'معماری رویدادمحور (EDA): چرا و چگونه؟',
       'نگاهی عملی به Event-Driven Architecture در PHP بدون وابستگی خارجی.',
       '# معرفی

**Event-Driven Architecture (EDA)** رویکردی است که در آن اجزای سیستم از طریق رویداد با یکدیگر ارتباط برقرار می‌کنند، نه با فراخوانی مستقیم.

## مزایا

- **جدا شدن مفاهیم**: تولیدکنندهٔ رویداد نمی‌داند چه کسی به آن گوش می‌دهد.
- **مقیاس‌پذیری**: می‌توان handlerها را به صورت ناهمگام اجرا کرد.
- **توسعه‌پذیری**: افزودن قابلیت جدید بدون تغییر کد موجود.

## پیاده‌سازی در این پروژه

این وبلاگ از یک `EventDispatcher` سبک PSR-14 استفاده می‌کند که حدود ۷۰ خط کد است.

```php
$dispatcher->subscribe(PostCreated::class, new AuditLogHandler($store));
$dispatcher->subscribe(PostCreated::class, new CacheInvalidateHandler($cacheDir));
```

## مثال واقعی

وقتی یک پست جدید ایجاد می‌شود، رویداد `PostCreated` منتشر می‌شود. سه handler به آن گوش می‌دهند:
1. ثبت در `event_store` برای ممیزی
2. پاک کردن کش صفحه‌های فهرست
3. به‌روزرسانی نمایهٔ جستجو',
       (SELECT id FROM users WHERE email = 'admin@example.com'),
       'published', datetime('now'), datetime('now'), datetime('now')
WHERE NOT EXISTS (SELECT 1 FROM posts WHERE slug = 'eda-memari-roodriven-hast');

INSERT INTO posts (slug, title, excerpt, body_markdown, author_id, status, published_at, created_at, updated_at)
SELECT 'zero-dependency-php-falsfe',
       'PHP بدون وابستگی: فلسفه و عمل',
       'چرا Composer نصب نکنیم؟ چه چیزی به دست می‌آید و چه چیزی از دست می‌رود؟',
       '# مقدمه

فلسفهٔ **Zero-Dependency** به معنای نصب نکردن هیچ پکیج خارجی نیست؛ به معنای بازآفرینی آگاهانه چرخ است.

## اصول

1. **بدون Composer** — اتولودر دست‌نویس
2. **بدون vendor/** — همه چیز در `src/`
3. **امنیت‌محور** — Prepared Statements، escape خودکار، CSRF، Argon2id
4. **پایداری** — بدون نسخه‌های متغیر پکیج‌ها

## چه چیزی به دست می‌آید

- کنترل کامل روی هر خط کد
- بدون وابستگی به منبع خارجی
- زمان بارگذاری پایین
- امنیت قابل ممیزی

## چه چیزی از دست می‌رود

- اکوسیستم پکیج‌های آماده
- به‌روزرسانی خودکار

## جمع‌بندی

برای پروژه‌های کوچک تا متوسط که اولویت با امنیت و کنترل است، این رویکرد عالی است.',
       (SELECT id FROM users WHERE email = 'admin@example.com'),
       'published', datetime('now'), datetime('now'), datetime('now')
WHERE NOT EXISTS (SELECT 1 FROM posts WHERE slug = 'zero-dependency-php-falsfe');
