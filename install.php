<?php
/**
 * One-Click MySQL Installer for ParsPack Hosting
 * Upload files, edit config/config.php with your MySQL database info, then visit /install.php once.
 * Delete install.php after installation in production!
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Helpers.php';
require_once __DIR__ . '/core/Seeder.php';

header('Content-Type: text/html; charset=utf-8');

$db = Database::getInstance();
if ($db->getMode() !== 'mysql') {
    echo '<div style="font-family:Tahoma;direction:rtl;max-width:600px;margin:40px auto;padding:24px;border:1px solid #ddd">';
    echo '<h2>حالت پایگاه داده: فایل لوکال (JSON)</h2>';
    echo '<p>در حال حاضر فروشگاه بدون نیاز به MySQL آماده اجرا است.</p>';
    echo '<p>برای نصب روی MySQL در هاست پارس‌پک، ابتدا در فایل <code>config/config.php</code> مقدار <code>DB_DRIVER</code> را روی <code>mysql</code> قرار دهید و نام دیتابیس، یوزر و رمز عبور را وارد کنید.</p>';
    echo '<a href="/">ورود به فروشگاه لیدیلند</a>';
    echo '</div>';
    exit;
}

$sql = file_get_contents(__DIR__ . '/database.sql');
$pdo = $db->getPdo();
$pdo->exec($sql);
Seeder::ensureSeeded($db);

echo '<div style="font-family:Tahoma;direction:rtl;max-width:600px;margin:40px auto;padding:24px;border:1px solid #111">';
echo '<h2>نصب لیدیلند (LeydiLand) با موفقیت انجام شد</h2>';
echo '<p>جداول MySQL ایجاد و ۴۴ محصول نمونه به همراه دسته‌بندی‌ها ثبت شدند.</p>';
echo '<p><strong>توصیه امنیتی:</strong> فایل <code>install.php</code> را پس از نصب حذف کنید و رمز پنل مدیریت را تغییر دهید.</p>';
echo '<p><a href="/">مشاهده فروشگاه</a> | <a href="/admin">ورود به پنل مدیریت</a></p>';
echo '</div>';
