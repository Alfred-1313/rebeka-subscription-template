# قواعد تغییر و انتشار

- `index.html` منبع تمپلیت است. هر تغییر صفحه باید هم در فایل HTML سرور و هم در `index.html` داخل بستهٔ هاست دیده شود. کد پراکسی هاست در `hosting/` است.
- هر آپدیت تأییدشده را با نسخهٔ بعدی و به‌عنوان `Latest` در GitHub Releases منتشر کنید. فایل HTML سرور و بستهٔ هاست را از همان کامیتی بسازید که تگ ریلیز به آن اشاره می‌کند.
- فایل‌های پیوست ریلیز `index.html` و `hosting.zip` هستند. برای ساخت `hosting.zip`، فایل‌های `index.html`، `LICENSE-Aurora`، `hosting/.htaccess`، `hosting/config.example.php` و `hosting/index.php` را در ریشهٔ ZIP بگذارید.
- دستور نصب در `README.md`، اسکریپت `install.sh` را از شاخهٔ `main` می‌گیرد. اسکریپت و لینک نصب دستی از `releases/latest/download/index.html` استفاده می‌کنند و لینک دانلود هاست از `releases/latest/download/hosting.zip` استفاده می‌کند.
- `hosting/config.php`، آدرس‌های خصوصی و اطلاعات حساس فقط در محیط نصب نگهداری می‌شوند. در بستهٔ هاست از `config.example.php` استفاده کنید.
- پیش از انتشار، یکسان بودن بایت‌های HTML در دو خروجی و سالم بودن ZIP را بررسی کنید. بعد از انتشار، تگ `Latest` و هر دو لینک دانلود را بررسی کنید.
