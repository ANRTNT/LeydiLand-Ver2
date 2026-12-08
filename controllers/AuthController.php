<?php
/**
 * Authentication Controller (Customer SMS OTP + Admin Login)
 */

class AuthController
{
    private Database $db;
    private SmsService $sms;

    public function __construct(Database $db)
    {
        $this->db = $db;
        $this->sms = new SmsService($db);
    }

    public function loginPage(): void
    {
        if (currentUser()) {
            $next = $_GET['next'] ?? '/account';
            redirect(str_starts_with($next, '/') ? $next : '/account');
        }
        $next = $_GET['next'] ?? '/account';
        $pageTitle = 'ورود و ثبت‌نام با کد پیامکی | لیدی‌لند (LeydiLand_866)';
        $pageDesc = 'ورود سریع و امن به حساب کاربری فروشگاه پوشاک زنانه لیدی‌لند با تایید پیامکی شماره موبایل.';
        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/store/login.php';
        require BASE_PATH . '/views/layouts/footer.php';
    }

    public function sendOtp(): void
    {
        if (!verifyCsrf()) {
            jsonResponse(['ok' => false, 'message' => 'نشست امنیتی منقضی شده است. صفحه را تازه‌سازی کنید.'], 403);
        }

        $mobile = normalizeMobile($_POST['mobile'] ?? '');
        if (!isValidIranMobile($mobile)) {
            jsonResponse(['ok' => false, 'message' => 'شماره موبایل معتبر وارد کنید (مثال: ۰۹۱۲۳۴۵۶۷۸۹).'], 422);
        }

        $targetUser = $this->db->findWhere('users', ['mobile' => $mobile]);
        if ($targetUser && ($targetUser['role'] ?? '') === 'admin') {
            jsonResponse(['ok' => false, 'message' => 'ورود مدیران فقط از طریق صفحه ورود مدیر و با رمز عبور امکان‌پذیر است.'], 403);
        }

        // Check cooldown (prevent spam within 30 seconds)
        $existing = $this->db->where('otp_codes', ['mobile' => $mobile], 'id', 'DESC', 1);
        if (!empty($existing[0])) {
            $lastCreated = strtotime($existing[0]['created_at'] ?? '');
            if ($lastCreated && (time() - $lastCreated) < 30 && empty($existing[0]['used_at'])) {
                $wait = 30 - (time() - $lastCreated);
                jsonResponse(['ok' => false, 'message' => "لطفا " . toPersianDigits($wait) . " ثانیه دیگر برای ارسال مجدد صبر کنید."], 429);
            }
        }

        $code = (string)random_int(100000, 999999);
        $expiresAt = date('Y-m-d H:i:s', time() + OTP_EXPIRY_SECONDS);

        $this->db->insert('otp_codes', [
            'mobile' => $mobile,
            'code_hash' => password_hash($code, PASSWORD_DEFAULT),
            'attempts' => 0,
            'expires_at' => $expiresAt,
            'used_at' => null,
        ]);

        $res = $this->sms->sendOtp($mobile, $code);
        if (!$res['ok']) {
            jsonResponse(['ok' => false, 'message' => $res['message'] ?? 'خطا در ارسال پیامک'], 500);
        }

        jsonResponse([
            'ok' => true,
            'message' => 'کد تایید ۶ رقمی به شماره ' . toPersianDigits($mobile) . ' ارسال شد.',
            'expires_in' => OTP_EXPIRY_SECONDS,
            'sandbox' => $res['sandbox'] ?? false,
            'demo_code' => ($res['sandbox'] ?? false) ? $code : null,
        ]);
    }

    public function verifyOtp(): void
    {
        if (!verifyCsrf()) {
            jsonResponse(['ok' => false, 'message' => 'توکن امنیتی نامعتبر است.'], 403);
        }

        $mobile = normalizeMobile($_POST['mobile'] ?? '');
        $code = preg_replace('/\D+/', '', toEnglishDigits($_POST['code'] ?? ''));

        if (!isValidIranMobile($mobile) || strlen($code) !== 6) {
            jsonResponse(['ok' => false, 'message' => 'شماره موبایل یا کد ۶ رقمی معتبر نیست.'], 422);
        }

        $records = $this->db->where('otp_codes', ['mobile' => $mobile], 'id', 'DESC', 1);
        $otp = $records[0] ?? null;

        if (!$otp || !empty($otp['used_at'])) {
            jsonResponse(['ok' => false, 'message' => 'کد تایید یافت نشد یا قبلا استفاده شده است.'], 400);
        }
        if (strtotime($otp['expires_at']) < time()) {
            jsonResponse(['ok' => false, 'message' => 'مهلت این کد تایید به پایان رسیده است. کد جدید درخواست دهید.'], 400);
        }
        if ((int)$otp['attempts'] >= OTP_MAX_ATTEMPTS) {
            jsonResponse(['ok' => false, 'message' => 'تعداد تلاش‌های اشتباه بیش از حد مجاز بود. کد جدید دریافت کنید.'], 429);
        }

        if (!password_verify($code, $otp['code_hash'])) {
            $this->db->update('otp_codes', (int)$otp['id'], ['attempts' => (int)$otp['attempts'] + 1]);
            jsonResponse(['ok' => false, 'message' => 'کد وارد شده صحیح نیست.'], 422);
        }

        // Mark OTP used
        $this->db->update('otp_codes', (int)$otp['id'], ['used_at' => date('Y-m-d H:i:s')]);

        // Find or create user
        $user = $this->db->findWhere('users', ['mobile' => $mobile]);
        if ($user && ($user['role'] ?? '') === 'admin') {
            jsonResponse(['ok' => false, 'message' => 'ورود مدیران از طریق کد تایید پیامکی مجاز نیست. از صفحه ورود مدیر استفاده کنید.'], 403);
        }
        $isNew = false;
        if (!$user) {
            $isNew = true;
            $userId = $this->db->insert('users', [
                'mobile' => $mobile,
                'full_name' => '',
                'role' => 'customer',
                'last_login_at' => date('Y-m-d H:i:s'),
            ]);
            $user = $this->db->find('users', $userId);
        } else {
            $this->db->update('users', (int)$user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);
            $isNew = empty(trim((string)($user['full_name'] ?? '')));
        }

        $_SESSION['user_id'] = (int)$user['id'];
        session_regenerate_id(true);

        $next = $_POST['next'] ?? '/account';
        if (!str_starts_with($next, '/')) {
            $next = '/account';
        }

        jsonResponse([
            'ok' => true,
            'is_new_user' => $isNew,
            'user' => [
                'id' => (int)$user['id'],
                'mobile' => $user['mobile'],
                'full_name' => $user['full_name'] ?? '',
            ],
            'redirect' => $next,
            'message' => 'ورود با موفقیت انجام شد.',
        ]);
    }

    public function completeProfile(): void
    {
        if (!verifyCsrf()) {
            jsonResponse(['ok' => false, 'message' => 'خطای امنیتی'], 403);
        }
        $user = currentUser();
        if (!$user) {
            jsonResponse(['ok' => false, 'message' => 'ابتدا وارد شوید'], 401);
        }

        $fullName = trim($_POST['full_name'] ?? '');
        $city = trim($_POST['city'] ?? '');
        if (mb_strlen($fullName, 'UTF-8') < 2) {
            jsonResponse(['ok' => false, 'message' => 'نام و نام خانوادگی خود را وارد کنید.'], 422);
        }

        $this->db->update('users', (int)$user['id'], [
            'full_name' => $fullName,
            'city' => $city ?: ($user['city'] ?? ''),
        ]);

        $next = $_POST['next'] ?? '/account';
        jsonResponse([
            'ok' => true,
            'redirect' => str_starts_with($next, '/') ? $next : '/account',
            'message' => 'حساب کاربری شما تکمیل شد.',
        ]);
    }

    public function adminLoginPage(): void
    {
        if (isAdmin()) {
            redirect('/admin');
        }
        require BASE_PATH . '/views/admin/login.php';
    }

    public function adminLoginSubmit(): void
    {
        if (!verifyCsrf()) {
            setFlash('danger', 'نشست امنیتی نامعتبر است.');
            redirect('/admin/login');
        }

        $username = strtolower(trim((string)($_POST['username'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $rateKey = $this->adminRateLimitKey($username !== '' ? $username : 'empty');

        $lockedSeconds = $this->getAdminLockoutRemaining($rateKey);
        if ($lockedSeconds > 0) {
            $mins = max(1, (int)ceil($lockedSeconds / 60));
            setFlash('danger', 'تعداد تلاش‌های ناموفق بیش از حد مجاز است. لطفا ' . toPersianDigits($mins) . ' دقیقه دیگر مجددا تلاش کنید.');
            redirect('/admin/login');
        }

        $user = $username !== '' ? $this->db->findWhere('users', ['username' => $username, 'role' => 'admin']) : null;
        if (!$user && $username === strtolower(DEFAULT_ADMIN_USERNAME)) {
            $legacyAdmin = $this->db->findWhere('users', ['mobile' => DEFAULT_ADMIN_MOBILE, 'role' => 'admin']);
            if ($legacyAdmin && empty($legacyAdmin['username'])) {
                $user = $legacyAdmin;
            }
        }
        if (!$user || empty($user['password_hash']) || !password_verify($password, $user['password_hash'])) {
            $attemptsLeft = $this->recordAdminFailedAttempt($rateKey);
            if ($attemptsLeft <= 0) {
                setFlash('danger', 'تعداد تلاش‌های ناموفق به حد نصاب رسید. ورود به مدت ۱۵ دقیقه مسدود شد.');
            } else {
                setFlash('danger', 'نام کاربری یا رمز عبور مدیر اشتباه است. (' . toPersianDigits($attemptsLeft) . ' تلاش باقی‌مانده)');
            }
            redirect('/admin/login');
        }

        $this->clearAdminRateLimit($rateKey);
        $_SESSION['user_id'] = (int)$user['id'];
        session_regenerate_id(true);
        $this->db->update('users', (int)$user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);
        redirect('/admin');
    }

    private function adminRateLimitKey(string $mobile): string
    {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        return hash('sha256', $ip . '|' . $mobile);
    }

    private function updateAdminRateLimitStore(callable $callback)
    {
        $file = STORAGE_PATH . '/admin_rate_limit.json';
        if (!is_dir(STORAGE_PATH)) {
            @mkdir(STORAGE_PATH, 0755, true);
        }
        $fp = fopen($file, 'c+');
        if (!$fp) {
            return null;
        }
        flock($fp, LOCK_EX);
        $raw = stream_get_contents($fp);
        $data = is_string($raw) && $raw !== '' ? (json_decode($raw, true) ?: []) : [];
        $now = time();
        foreach ($data as $k => $entry) {
            $exp = max((int)($entry['locked_until'] ?? 0), (int)($entry['last_attempt'] ?? 0) + 900);
            if ($exp < $now) {
                unset($data[$k]);
            }
        }
        $result = $callback($data, $now);
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($data, JSON_UNESCAPED_UNICODE));
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
        return $result;
    }

    private function getAdminLockoutRemaining(string $key): int
    {
        $rem = $this->updateAdminRateLimitStore(function (array $data, int $now) use ($key) {
            $lockedUntil = (int)($data[$key]['locked_until'] ?? 0);
            return max(0, $lockedUntil - $now);
        });
        return (int)($rem ?? 0);
    }

    private function recordAdminFailedAttempt(string $key): int
    {
        $maxAttempts = 5;
        $lockSeconds = 900;
        $left = $this->updateAdminRateLimitStore(function (array &$data, int $now) use ($key, $maxAttempts, $lockSeconds) {
            $entry = $data[$key] ?? ['count' => 0, 'last_attempt' => $now, 'locked_until' => 0];
            if (($now - (int)$entry['last_attempt']) > $lockSeconds) {
                $entry['count'] = 0;
            }
            $entry['count']++;
            $entry['last_attempt'] = $now;
            if ($entry['count'] >= $maxAttempts) {
                $entry['locked_until'] = $now + $lockSeconds;
            }
            $data[$key] = $entry;
            return max(0, $maxAttempts - $entry['count']);
        });
        return (int)($left ?? 0);
    }

    private function clearAdminRateLimit(string $key): void
    {
        $this->updateAdminRateLimitStore(function (array &$data) use ($key) {
            unset($data[$key]);
            return true;
        });
    }

    public function logout(): void
    {
        unset($_SESSION['user_id']);
        session_regenerate_id(true);
        setFlash('success', 'از حساب کاربری خود خارج شدید.');
        redirect('/');
    }
}
