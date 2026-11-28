<?php
/** @var \App\Domain\Post|null $post */
/** @var array<string,string> $errors */
/** @var array<string,mixed> $old */
use App\Core\View;
$appName = 'EDA Blog';
include __DIR__ . '/../layout/header.php';
?>
<section class="page-content">
  <h1><?= $post === null ? 'پست جدید' : 'ویرایش پست' ?></h1>

  <?php if (!empty($errors)): ?>
    <div class="flash flash-error" role="alert">
      <strong>خطاها:</strong>
      <ul>
        <?php foreach ($errors as $field => $err): ?>
          <li><?= View::e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= $post === null ? '/admin/posts' : '/admin/posts/' . (int) $post->id ?>" class="post-form">
    <?= $csrf?->field() ?? '' ?>

    <label>
      <span>عنوان *</span>
      <input type="text" name="title" required minlength="3" maxlength="200"
             value="<?= View::e($old['title'] ?? '') ?>">
    </label>

    <label>
      <span>خلاصه (اختیاری — در صورت خالی بودن، خودکار تولید می‌شود)</span>
      <textarea name="excerpt" rows="3" maxlength="500"><?= View::e($old['excerpt'] ?? '') ?></textarea>
    </label>

    <label>
      <span>متن (Markdown) *</span>
      <textarea name="body" rows="18" required minlength="10" maxlength="50000"
                class="markdown-input"><?= View::e($old['body'] ?? '') ?></textarea>
      <small>می‌توانید از Markdown استفاده کنید: **bold**, *italic*, `code`, [لینک](url), ## سرفصل</small>
    </label>

    <label>
      <span>وضعیت</span>
      <select name="status">
        <option value="draft" <?= ($old['status'] ?? '') === 'draft' ? 'selected' : '' ?>>پیش‌نویس</option>
        <option value="published" <?= ($old['status'] ?? '') === 'published' ? 'selected' : '' ?>>منتشرشده</option>
      </select>
    </label>

    <label>
      <span>تگ‌ها (با کاما جدا کنید، حداکثر ۱۰ تگ)</span>
      <input type="text" name="tags" maxlength="500"
             value="<?= e($old['tags'] ?? '') ?>"
             placeholder="مثال: PHP, معماری, EDA">
      <small>تگ‌ها به‌صورت خودکار به اسلاگ URL-friendly تبدیل می‌شوند.</small>
    </label>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">
        <?= $post === null ? 'ایجاد پست' : 'ذخیره تغییرات' ?>
      </button>
      <a href="/admin" class="btn btn-ghost">انصراف</a>
    </div>
  </form>
</section>
<?php include __DIR__ . '/../layout/footer.php'; ?>
