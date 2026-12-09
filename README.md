# تمپلیت سابسکریپشن ربکا

فایل [`index.html`](index.html) بر پایهٔ تمپلیت تک‌فایلی [Aurora v3.6.0](https://github.com/Ho3einK84/Aurora/releases/tag/v3.6.0) برای Rebecca است. مجوز تمپلیت در [`LICENSE-Aurora`](LICENSE-Aurora) آمده است.

## نصب روی سرور Rebecca

روی سروری که Rebecca روی آن نصب است، اسکریپت را دانلود و اجرا کنید. نصب‌کننده فایل HTML آخرین ریلیز را دریافت می‌کند. نصب‌کننده به Bash، `curl` و ابزارهای معمول لینوکس نیاز دارد. قبل از جایگزینی فایل قبلی، یک نسخهٔ پشتیبان می‌سازد.

```bash
curl -fsSL https://raw.githubusercontent.com/Alfred-1313/rebeka-subscription-template/main/install.sh -o rebeka-install.sh && sudo bash rebeka-install.sh
```

مسیر پیش‌فرض `/var/lib/rebecca/templates/subscription/index.html` است. اگر Rebecca از مسیر دیگری استفاده می‌کند، دایرکتوری تمپلیت را به‌عنوان آرگومان به اسکریپت بدهید. برای نصب دستی هم می‌توانید [فایل HTML را مستقیم دانلود کنید](https://github.com/Alfred-1313/rebeka-subscription-template/releases/latest/download/index.html). در تنظیمات پنل مسیر پوشهٔ تمپلیت‌ها را `/var/lib/rebecca/templates/` و فایل صفحهٔ اشتراک را `subscription/index.html` قرار دهید، یا مقادیر معادل نصب خودتان را انتخاب کنید. اگر پنل هنوز نسخهٔ قبلی را نشان می‌دهد، تنظیمات را اعمال کنید و سرویس را در صورت نیاز بازآغاز کنید.

## نصب روی هاست PHP

1. ابتدا فایل HTML را روی سرور Rebecca نصب کنید. داده‌های اشتراک هنگام نمایش صفحه روی پنل پر می‌شوند.
2. [بستهٔ هاست را دانلود کنید](https://github.com/Alfred-1313/rebeka-subscription-template/releases/latest/download/hosting.zip) و محتوای آن را در `public_html/sub/` قرار دهید. هاست باید PHP با افزونهٔ `curl` و Apache یا LiteSpeed با `mod_rewrite` داشته باشد. در File Manager نمایش فایل‌های مخفی را روشن کنید تا `.htaccess` را ببینید.
3. روی هاست از `config.example.php` یک نسخه به نام `config.php` بسازید و `panel_url` را به آدرس پنل خودتان، شامل پورت در صورت نیاز، تغییر دهید. نمونهٔ ساختار `https://panel.example.com:8443` است. مقدار `subscription_path` باید با مسیر اشتراک پنل و پوشهٔ روی هاست هماهنگ باشد.
4. آدرس عمومی یکی از اشتراک‌ها را از دامنهٔ هاست امتحان کنید. اگر می‌خواهید پنل هم لینک‌های جدید را با دامنهٔ هاست بسازد، پیشوند لینک اشتراک را در تنظیمات Rebecca روی دامنهٔ هاست بگذارید.

### ریدایرکت اختیاری لینک‌های قدیمی

برای هدایت لینک‌های قدیمی `sub/username/key` به `sub/key`، خط زیر را بعد از `RewriteEngine On` در `.htaccess` قرار دهید و دامنهٔ نمونه را با دامنهٔ مقصد عوض کنید. این قانون فقط کلیدهای ۳۲ کاراکتری و UUID را پوشش می‌دهد.

```apache
RewriteRule ^[^/]+/([a-f0-9]{32}|[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12})$ https://subscriptions.example.com/sub/$1 [R=302,L]
```

فایل `hosting/config.php` محلی است و Git آن را نادیده می‌گیرد.
