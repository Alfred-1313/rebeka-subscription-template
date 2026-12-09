<?php

/**
 * پروکسی معکوس برای نقاط پایانی اشتراک Rebecca — نسخه‌ی اصلاح‌شده
 *
 * رفع مشکل خطای 400 (نیاز به پاک کردن کوکی/دیتا هر چند روز یک‌بار):
 *   ۱) کوکی‌های مرورگر دیگر به پنل ارسال نمی‌شوند.
 *   ۲) هیچ Set-Cookie‌ای از سمت پنل به مرورگر نمی‌رسد؛ در نتیجه روی دامنه‌ی
 *      هاست هیچ کوکی‌ای ساخته نمی‌شود و حجم هدر درخواست‌ها هرگز زیاد نمی‌شود.
 *   ۳) کوکی‌هایی که قبلاً روی مرورگر کاربر ذخیره شده‌اند، به‌صورت خودکار
 *      منقضی و پاک می‌شوند (قابل غیرفعال‌سازی با کلید clear_cookies در config).
 *
 * رفع‌های جانبی:
 *   ۴) هدرهای پاسخ قبل از ارسال trim می‌شوند. نسخه‌ی قبلی به‌خاطر \r\n تهِ
 *      خطوط، عملاً هیچ هدری از پنل به مرورگر نمی‌رساند؛ از جمله هدرهای مهم
 *      subscription-userinfo و profile-update-interval که حالا درست کار می‌کنند.
 *   ۵) هدرهای hop-by-hop فیلتر و Location بازنویسی می‌شود تا آدرس واقعی
 *      پنل در ریدایرکت‌ها لو نرود.
 */

/**
 * ارسال پاسخ خطا و توقف اجرا.
 */
function abort($code, $message)
{
    http_response_code($code);
    header('Content-Type: text/plain; charset=utf-8');
    echo $message;
    exit;
}

// پلی‌فیل getallheaders برای محیط‌هایی که Apache/LiteSpeed نیستند
if (!function_exists('getallheaders')) {
    function getallheaders()
    {
        $headers = [];
        foreach ($_SERVER as $name => $value) {
            if (substr($name, 0, 5) === 'HTTP_') {
                $key = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))));
                $headers[$key] = $value;
            }
        }
        return $headers;
    }
}

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    abort(503, 'تنظیمات اتصال به پنل هنوز تکمیل نشده است.');
}
$config = require $configFile;
$clearCookies = (bool) ($config['clear_cookies'] ?? true);

$panelBase = rtrim($config['panel_url'] ?? '', '/');
$panelAddress = parse_url($panelBase);
if (!filter_var($panelBase, FILTER_VALIDATE_URL)
    || !in_array($panelAddress['scheme'] ?? '', ['https', 'http'], true)
    || isset($panelAddress['user'])
    || isset($panelAddress['pass'])
    || isset($panelAddress['path'])
    || isset($panelAddress['query'])
    || isset($panelAddress['fragment'])
) {
    abort(503, 'آدرس پنل مقصد نامعتبر است.');
}

// فقط درخواست‌های زیر مسیر اشتراک را به پنل بفرست.
$subscriptionPath = '/' . trim($config['subscription_path'] ?? '/sub', '/');
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$requestPath = explode('?', $requestUri, 2)[0];
$decodedPath = rawurldecode($requestPath);
if ($subscriptionPath === '/'
    || ($decodedPath !== $subscriptionPath && strpos($decodedPath, $subscriptionPath . '/') !== 0)
    || strpbrk($decodedPath, "%\\") !== false
    || preg_match('~(?:^|/)\.{1,2}(?:/|$)|[\x00-\x20\x7f]~', $decodedPath)
) {
    abort(404, 'مسیر اشتراک پیدا نشد.');
}
$targetUrl = $panelBase . $requestUri;

if (!function_exists('curl_init')) {
    abort(503, 'افزونه cURL برای PHP فعال نیست.');
}

$ch = curl_init();
if ($ch === false) {
    abort(500, 'راه‌اندازی cURL با شکست مواجه شد.');
}

curl_setopt($ch, CURLOPT_URL, $targetUrl);
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $_SERVER['REQUEST_METHOD']);
curl_setopt($ch, CURLOPT_NOBODY, $_SERVER['REQUEST_METHOD'] === 'HEAD');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, $config['timeout']);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false); // ریدایرکت‌ها را خودمان مدیریت می‌کنیم
$verifySsl = (bool) ($config['verify_ssl'] ?? true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $verifySsl);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $verifySsl ? 2 : 0);
// فشرده‌سازی (gzip و ...) را خود cURL مذاکره و رمزگشایی می‌کند
curl_setopt($ch, CURLOPT_ENCODING, '');

// ارسال بدنه درخواست (برای POST، PUT و غیره)
if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'HEAD') {
    $body = file_get_contents('php://input');
    if ($body !== false) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
}

// هدرهایی که هرگز نباید به پنل برسند
$skipRequestHeaders = [
    'host', 'connection', 'content-length', 'expect',
    'cookie',            // ← علت اصلی خطای 400: کوکی به پنل نمی‌رسد
    'accept-encoding',   // cURL خودش مدیریت می‌کند
    'x-forwarded-for', 'x-real-ip', 'x-forwarded-proto', 'x-forwarded-host', 'x-forwarded-port',
];

$forwardHeaders = [];
foreach (getallheaders() as $name => $value) {
    if (in_array(strtolower($name), $skipRequestHeaders, true)) {
        continue;
    }
    $forwardHeaders[] = $name . ': ' . $value;
}

// IP واقعی بازدیدکننده — فقط یک‌بار (نسخه‌ی قبلی دوباره‌کاری می‌کرد)
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '';
if ($clientIp !== '') {
    $forwardHeaders[] = 'X-Forwarded-For: ' . $clientIp;
    $forwardHeaders[] = 'X-Real-IP: ' . $clientIp;
}

curl_setopt($ch, CURLOPT_HTTPHEADER, $forwardHeaders);

// دریافت هدرهای پاسخ؛ trim با حفظ طول اصلی خط (الزامِ cURL برای مقدار برگشتی)
$responseHeaders = [];
curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($curl, $headerLine) use (&$responseHeaders) {
    $length = strlen($headerLine);
    $headerLine = trim($headerLine);
    if ($headerLine !== '') {
        $responseHeaders[] = $headerLine;
    }
    return $length;
});

// اجرای درخواست
$responseBody = curl_exec($ch);
$statusCode   = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$errno        = curl_errno($ch);
curl_close($ch);

if ($errno) {
    abort(502, 'ارتباط با پنل اشتراک برقرار نشد.');
}

// ارسال همان کد وضعیت
if ($statusCode > 0) {
    http_response_code($statusCode);
}

// آدرس خود پروکسی برای بازنویسی Location
$scheme    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$proxyBase = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? '');

// هدرهایی که نباید به مرورگر برسند
$skipResponseHeaders = [
    'set-cookie',        // ← هیچ کوکی‌ای روی دامنه‌ی هاست ساخته نمی‌شود
    'transfer-encoding', 'connection', 'keep-alive', 'upgrade', 'trailer',
    'content-encoding',  // بدنه توسط cURL رمزگشایی شده است
    'content-length',    // ممکن است با خروجی نهایی متفاوت باشد
];

foreach ($responseHeaders as $headerLine) {
    if (stripos($headerLine, 'HTTP/') === 0) {
        continue; // خط وضعیت
    }
    $colonPos = strpos($headerLine, ':');
    if ($colonPos === false) {
        continue;
    }
    $name = strtolower(substr($headerLine, 0, $colonPos));

    if (in_array($name, $skipResponseHeaders, true)) {
        continue;
    }

    // بازنویسی Location تا آدرس واقعی پنل لو نرود
    if ($name === 'location' && $proxyBase !== '' && $panelBase !== '') {
        $location = trim(substr($headerLine, $colonPos + 1));
        if (preg_match('~^' . preg_quote($panelBase, '~') . '(?:[/?#]|$)~i', $location)) {
            $location = $proxyBase . substr($location, strlen($panelBase));
        }
        header('Location: ' . $location, false);
        continue;
    }

    header($headerLine, false);
}

// پاک‌سازی خودکار کوکی‌های قدیمیِ ذخیره‌شده روی مرورگر کاربر
if ($clearCookies && !empty($_COOKIE)) {
    $past = gmdate('D, d M Y H:i:s', time() - 31536000) . ' GMT';

    $host = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
    $isIp = filter_var($host, FILTER_VALIDATE_IP) !== false;

    // دامنه‌ها: host-only + خود هاست + دامنه‌ی والد (برای کوکی‌های قدیمی با Domain)
    $domains = [''];
    if (!$isIp && $host !== '' && strpos($host, '.') !== false) {
        $domains[] = '; Domain=' . $host;
        $parts  = explode('.', $host);
        $parent = count($parts) > 2 ? implode('.', array_slice($parts, 1)) : $host;
        if ($parent !== $host) {
            $domains[] = '; Domain=' . $parent;
        }
    }

    // مسیرها: ریشه + مسیر نصب اسکریپت (مثل /sub)
    $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
    $scriptDir = $scriptDir === '\\' || $scriptDir === '.' ? '/' : $scriptDir;
    $paths = array_unique(['/', rtrim($scriptDir, '/') . '/']);

    foreach ($_COOKIE as $cookieName => $cookieValue) {
        foreach ($paths as $path) {
            foreach ($domains as $domain) {
                header(
                    'Set-Cookie: ' . $cookieName . '=deleted; Expires=' . $past . '; Max-Age=0; Path=' . $path . $domain,
                    false
                );
            }
        }
    }
}

// خروجی بدنه پاسخ
echo $responseBody;