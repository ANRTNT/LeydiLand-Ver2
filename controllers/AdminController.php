<?php
/**
 * Admin Panel Controller for LeydiLand (لیدیلند)
 */

class AdminController
{
    private Database $db;
    private SmsService $sms;

    public function __construct(Database $db)
    {
        $this->db = $db;
        $this->sms = new SmsService($db);
    }

    private function requireAdmin(): void
    {
        if (!isAdmin()) {
            redirect('/admin/login');
        }
    }

    private function unreadNotificationCount(): int
    {
        return count($this->db->where('notifications', ['is_read' => 0]));
    }

    public function dashboard(): void
    {
        $this->requireAdmin();
        $products = $this->db->all('products', 'id', 'DESC');
        $orders = $this->db->all('orders', 'id', 'DESC');
        $users = $this->db->where('users', ['role' => 'customer']);
        $notifications = $this->db->all('notifications', 'id', 'DESC');
        $lowThreshold = (int)$this->db->getSetting('low_stock_threshold', (string)LOW_STOCK_DEFAULT);

        $totalRevenue = 0;
        foreach ($orders as $o) {
            if (($o['status'] ?? '') !== 'cancelled') {
                $totalRevenue += (int)$o['total_amount'];
            }
        }

        $outOfStock = array_values(array_filter($products, fn($p) => (int)$p['stock'] <= 0));
        $lowStock = array_values(array_filter($products, fn($p) => (int)$p['stock'] > 0 && (int)$p['stock'] <= $lowThreshold));
        $unreadCount = $this->unreadNotificationCount();
        $adminTab = 'dashboard';

        require BASE_PATH . '/views/admin/layout_top.php';
        require BASE_PATH . '/views/admin/dashboard.php';
        require BASE_PATH . '/views/admin/layout_bottom.php';
    }

    public function products(): void
    {
        $this->requireAdmin();
        $products = $this->db->all('products', 'id', 'DESC');
        $categories = $this->db->all('categories', 'sort_order', 'ASC');
        $catMap = [];
        foreach ($categories as $c) {
            $catMap[(int)$c['id']] = $c['name_fa'];
        }
        $lowThreshold = (int)$this->db->getSetting('low_stock_threshold', (string)LOW_STOCK_DEFAULT);
        $filter = (string)($_GET['stock'] ?? 'all');
        $q = trim((string)($_GET['q'] ?? ''));

        $products = array_values(array_filter($products, function ($p) use ($filter, $q, $lowThreshold) {
            $st = (int)$p['stock'];
            if ($filter === 'out' && $st > 0) return false;
            if ($filter === 'low' && ($st <= 0 || $st > $lowThreshold)) return false;
            if ($filter === 'in' && $st <= 0) return false;
            if ($q !== '') {
                $hay = mb_strtolower(($p['title_fa'] ?? '') . ' ' . ($p['title_en'] ?? '') . ' ' . ($p['sku'] ?? ''), 'UTF-8');
                if (!str_contains($hay, mb_strtolower($q, 'UTF-8'))) return false;
            }
            return true;
        }));

        $unreadCount = $this->unreadNotificationCount();
        $adminTab = 'products';

        require BASE_PATH . '/views/admin/layout_top.php';
        require BASE_PATH . '/views/admin/products.php';
        require BASE_PATH . '/views/admin/layout_bottom.php';
    }

    public function productForm(?int $id = null): void
    {
        $this->requireAdmin();
        $product = $id ? $this->db->find('products', $id) : null;
        $categoryTree = getCategoryTree($this->db, false);
        $unreadCount = $this->unreadNotificationCount();
        $adminTab = 'products';

        require BASE_PATH . '/views/admin/layout_top.php';
        require BASE_PATH . '/views/admin/product_form.php';
        require BASE_PATH . '/views/admin/layout_bottom.php';
    }

    public function productSave(): void
    {
        $this->requireAdmin();
        if (!verifyCsrf()) {
            setFlash('danger', 'خطای امنیتی');
            redirect('/admin/products');
        }

        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $existing = $id ? $this->db->find('products', $id) : null;

        $titleFa = trim((string)($_POST['title_fa'] ?? ''));
        $titleEn = trim((string)($_POST['title_en'] ?? ''));
        $sku = trim((string)($_POST['sku'] ?? ''));
        if ($sku === '') {
            $sku = 'LL-' . random_int(100, 9999);
        }
        $price = max(0, (int)toEnglishDigits((string)($_POST['price'] ?? '0')));
        $discountRaw = trim((string)($_POST['discount_price'] ?? ''));
        $discountPrice = $discountRaw !== '' ? max(0, (int)toEnglishDigits($discountRaw)) : null;

        $discountMode = (string)($_POST['discount_mode'] ?? 'permanent');
        $discountStartAt = null;
        $discountEndAt = null;

        if ($discountPrice !== null && $discountPrice > 0 && $discountPrice < $price) {
            if ($discountMode === 'hourly') {
                $hours = max(1, (int)toEnglishDigits((string)($_POST['discount_hours'] ?? '6')));
                $discountStartAt = date('Y-m-d H:i:s');
                $discountEndAt = date('Y-m-d H:i:s', time() + ($hours * 3600));
            } elseif ($discountMode === 'daily') {
                $days = max(1, (int)toEnglishDigits((string)($_POST['discount_days'] ?? '2')));
                $discountStartAt = date('Y-m-d H:i:s');
                $discountEndAt = date('Y-m-d H:i:s', time() + ($days * 86400));
            } elseif ($discountMode === 'date_range') {
                $sRaw = trim((string)($_POST['discount_start_at'] ?? ''));
                $eRaw = trim((string)($_POST['discount_end_at'] ?? ''));
                $sTs = $sRaw !== '' ? strtotime($sRaw) : false;
                $eTs = $eRaw !== '' ? strtotime($eRaw) : false;
                $discountStartAt = $sTs ? date('Y-m-d H:i:s', $sTs) : null;
                $discountEndAt = $eTs ? date('Y-m-d H:i:s', $eTs) : null;
            } else {
                $discountMode = 'permanent';
            }
        } else {
            $discountMode = 'permanent';
        }

        $categoryId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $colorFa = trim((string)($_POST['color_fa'] ?? ''));
        $colorsArr = array_values(array_filter(array_map('trim', preg_split('/[,،]+/u', $colorFa) ?: [])));
        if (!$colorsArr) {
            $colorsArr = ['مشکی'];
            $colorFa = 'مشکی';
        }
        $fabric = trim((string)($_POST['fabric'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $featuresText = trim((string)($_POST['features_text'] ?? ''));
        $careText = trim((string)($_POST['care_text'] ?? ''));

        // Custom per-product Size Guide table
        $sgHeadersRaw = (array)($_POST['sg_headers'] ?? ['دور سینه', 'دور کمر', 'دور باسن']);
        $sgHeaders = [
            trim((string)($sgHeadersRaw[0] ?? 'دور سینه')) ?: 'ستون ۱',
            trim((string)($sgHeadersRaw[1] ?? 'دور کمر')) ?: 'ستون ۲',
            trim((string)($sgHeadersRaw[2] ?? 'دور باسن')) ?: 'ستون ۳',
        ];
        $sgSizes = (array)($_POST['sg_size'] ?? []);
        $sgC1 = (array)($_POST['sg_c1'] ?? []);
        $sgC2 = (array)($_POST['sg_c2'] ?? []);
        $sgC3 = (array)($_POST['sg_c3'] ?? []);
        $sgRows = [];
        foreach ($sgSizes as $rIdx => $szLabel) {
            $szLabel = trim((string)$szLabel);
            $v1 = trim((string)($sgC1[$rIdx] ?? ''));
            $v2 = trim((string)($sgC2[$rIdx] ?? ''));
            $v3 = trim((string)($sgC3[$rIdx] ?? ''));
            if ($szLabel === '' && $v1 === '' && $v2 === '' && $v3 === '') {
                continue;
            }
            $sgRows[] = [
                'size' => $szLabel !== '' ? $szLabel : '-',
                'vals' => [$v1, $v2, $v3],
            ];
        }
        $sizeGuideJson = $sgRows
            ? json_encode(['headers' => $sgHeaders, 'rows' => $sgRows], JSON_UNESCAPED_UNICODE)
            : null;
        $isNew = !empty($_POST['is_new']) ? 1 : 0;
        $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        // Per-size stock
        $sizeKeys = ['S', 'M', 'L', 'XL', 'Free'];
        $sizes = [];
        foreach ($sizeKeys as $sk) {
            if (isset($_POST['size_qty'][$sk]) && $_POST['size_qty'][$sk] !== '') {
                $sizes[$sk] = max(0, (int)toEnglishDigits((string)$_POST['size_qty'][$sk]));
            }
        }
        $stock = $sizes ? calculateTotalStockFromSizes($sizes) : max(0, (int)toEnglishDigits((string)($_POST['stock'] ?? '0')));

        // Main photo upload
        $mainImage = $existing['main_image'] ?? '/assets/images/products/bhoodie_1_8346215.jpg';
        if (!empty($_FILES['main_image']['name'])) {
            $uploaded = $this->handleUpload($_FILES['main_image']);
            if ($uploaded) {
                $mainImage = $uploaded;
            }
        }

        // Gallery photos upload + removal
        $currentGallery = $existing ? (json_decode((string)($existing['gallery_json'] ?? '[]'), true) ?: []) : [];
        $removeGallery = $_POST['remove_gallery'] ?? [];
        if (is_array($removeGallery) && $removeGallery) {
            $currentGallery = array_values(array_filter($currentGallery, fn($g) => !in_array($g, $removeGallery, true)));
        }

        if (!empty($_FILES['gallery_images']['name'][0])) {
            $count = count($_FILES['gallery_images']['name']);
            for ($i = 0; $i < $count; $i++) {
                $file = [
                    'name' => $_FILES['gallery_images']['name'][$i],
                    'type' => $_FILES['gallery_images']['type'][$i],
                    'tmp_name' => $_FILES['gallery_images']['tmp_name'][$i],
                    'error' => $_FILES['gallery_images']['error'][$i],
                    'size' => $_FILES['gallery_images']['size'][$i],
                ];
                $up = $this->handleUpload($file);
                if ($up) {
                    $currentGallery[] = $up;
                }
            }
        }

        $slug = $existing['slug'] ?? (slugify($titleEn ?: $titleFa) . '-' . substr(md5($sku . microtime()), 0, 5));

        $payload = [
            'category_id' => $categoryId,
            'title_fa' => $titleFa,
            'title_en' => $titleEn,
            'slug' => $slug,
            'sku' => $sku,
            'price' => $price,
            'discount_price' => $discountPrice,
            'discount_mode' => $discountMode,
            'discount_start_at' => $discountStartAt,
            'discount_end_at' => $discountEndAt,
            'stock' => $stock,
            'sizes_json' => json_encode($sizes, JSON_UNESCAPED_UNICODE),
            'color_fa' => $colorFa,
            'colors_json' => json_encode($colorsArr, JSON_UNESCAPED_UNICODE),
            'fabric' => $fabric,
            'description' => $description,
            'features_text' => $featuresText,
            'care_text' => $careText,
            'size_guide_json' => $sizeGuideJson,
            'main_image' => $mainImage,
            'gallery_json' => json_encode($currentGallery, JSON_UNESCAPED_UNICODE),
            'is_new' => $isNew,
            'is_featured' => $isFeatured,
            'is_active' => $isActive,
        ];

        if ($existing) {
            $this->db->update('products', $id, $payload);
            $prodId = $id;
            setFlash('success', 'محصول با موفقیت ویرایش شد.');
        } else {
            $payload['sales_count'] = 0;
            $prodId = $this->db->insert('products', $payload);
            setFlash('success', 'محصول جدید به فروشگاه اضافه شد.');
        }

        $lowThreshold = (int)$this->db->getSetting('low_stock_threshold', (string)LOW_STOCK_DEFAULT);
        if ($stock === 0) {
            $smsSent = $this->sms->sendAdminAlert('out_of_stock', "لیدی‌لند: موجودی {$titleFa} ({$sku}) صفر شد.");
            $this->db->insert('notifications', [
                'type' => 'out_of_stock',
                'title' => "ناموجود شدن کالا: {$titleFa}",
                'message' => "موجودی {$titleFa} ({$sku}) برابر با صفر ثبت شد.",
                'reference_id' => $prodId,
                'sms_sent' => $smsSent ? 1 : 0,
                'is_read' => 0,
            ]);
        } elseif ($stock <= $lowThreshold) {
            $this->db->insert('notifications', [
                'type' => 'low_stock',
                'title' => "موجودی کم: {$titleFa}",
                'message' => "موجودی {$titleFa} ({$sku}) برابر با " . toPersianDigits($stock) . " عدد است.",
                'reference_id' => $prodId,
                'sms_sent' => 0,
                'is_read' => 0,
            ]);
        }

        redirect('/admin/products');
    }

    public function productDelete(int $id): void
    {
        $this->requireAdmin();
        if (verifyCsrf()) {
            $this->db->delete('products', $id);
            setFlash('success', 'محصول حذف شد.');
        }
        redirect('/admin/products');
    }

    public function categories(): void
    {
        $this->requireAdmin();
        $categoryTree = getCategoryTree($this->db, false);
        $allCategories = $this->db->all('categories', 'sort_order', 'ASC');
        $unreadCount = $this->unreadNotificationCount();
        $adminTab = 'categories';

        require BASE_PATH . '/views/admin/layout_top.php';
        require BASE_PATH . '/views/admin/categories.php';
        require BASE_PATH . '/views/admin/layout_bottom.php';
    }

    public function categorySave(): void
    {
        $this->requireAdmin();
        if (!verifyCsrf()) {
            redirect('/admin/categories');
        }
        $nameFa = trim((string)($_POST['name_fa'] ?? ''));
        $nameEn = trim((string)($_POST['name_en'] ?? ''));
        $parentId = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
        $sortOrder = (int)toEnglishDigits((string)($_POST['sort_order'] ?? '10'));

        if ($nameFa === '') {
            setFlash('danger', 'نام فارسی دسته‌بندی الزامی است.');
            redirect('/admin/categories');
        }

        $slug = slugify($nameEn ?: $nameFa);
        // Ensure unique slug
        if ($this->db->findWhere('categories', ['slug' => $slug])) {
            $slug .= '-' . random_int(10, 99);
        }

        $this->db->insert('categories', [
            'parent_id' => $parentId,
            'name_fa' => $nameFa,
            'name_en' => $nameEn,
            'slug' => $slug,
            'description' => trim((string)($_POST['description'] ?? '')),
            'sort_order' => $sortOrder,
            'is_active' => 1,
        ]);

        setFlash('success', 'دسته‌بندی جدید اضافه شد.');
        redirect('/admin/categories');
    }

    public function categoryDelete(int $id): void
    {
        $this->requireAdmin();
        if (verifyCsrf()) {
            // Detach children or reassign to root
            $children = $this->db->where('categories', ['parent_id' => $id]);
            foreach ($children as $ch) {
                $this->db->update('categories', (int)$ch['id'], ['parent_id' => null]);
            }
            $this->db->delete('categories', $id);
            setFlash('success', 'دسته‌بندی حذف شد.');
        }
        redirect('/admin/categories');
    }

    public function orders(): void
    {
        $this->requireAdmin();
        $orders = $this->db->all('orders', 'id', 'DESC');
        foreach ($orders as &$ord) {
            $ord['items'] = $this->db->where('order_items', ['order_id' => (int)$ord['id']], 'id', 'ASC');
        }
        unset($ord);
        $unreadCount = $this->unreadNotificationCount();
        $adminTab = 'orders';

        require BASE_PATH . '/views/admin/layout_top.php';
        require BASE_PATH . '/views/admin/orders.php';
        require BASE_PATH . '/views/admin/layout_bottom.php';
    }

    public function orderUpdateStatus(): void
    {
        $this->requireAdmin();
        if (!verifyCsrf()) {
            redirect('/admin/orders');
        }
        $orderId = (int)($_POST['order_id'] ?? 0);
        $status = (string)($_POST['status'] ?? 'pending');
        $allowed = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
        if (in_array($status, $allowed, true)) {
            $this->db->update('orders', $orderId, ['status' => $status]);
            setFlash('success', 'وضعیت سفارش به‌روزرسانی شد.');
        }
        redirect('/admin/orders');
    }

    public function notifications(): void
    {
        $this->requireAdmin();
        $notifications = $this->db->all('notifications', 'id', 'DESC');
        $smsLogs = array_slice($this->db->all('sms_logs', 'id', 'DESC'), 0, 40);
        $unreadCount = $this->unreadNotificationCount();
        $adminTab = 'notifications';

        require BASE_PATH . '/views/admin/layout_top.php';
        require BASE_PATH . '/views/admin/notifications.php';
        require BASE_PATH . '/views/admin/layout_bottom.php';
    }

    public function notificationsReadAll(): void
    {
        $this->requireAdmin();
        if (verifyCsrf()) {
            foreach ($this->db->where('notifications', ['is_read' => 0]) as $n) {
                $this->db->update('notifications', (int)$n['id'], ['is_read' => 1]);
            }
            setFlash('success', 'همه پیام‌ها به عنوان خوانده‌شده علامت خوردند.');
        }
        redirect('/admin/notifications');
    }

    public function settings(): void
    {
        $this->requireAdmin();
        $settings = $this->db->getSettings();
        $unreadCount = $this->unreadNotificationCount();
        $adminTab = 'settings';

        require BASE_PATH . '/views/admin/layout_top.php';
        require BASE_PATH . '/views/admin/settings.php';
        require BASE_PATH . '/views/admin/layout_bottom.php';
    }

    public function settingsSave(): void
    {
        $this->requireAdmin();
        if (!verifyCsrf()) {
            redirect('/admin/settings');
        }

        $keys = [
            'shipping_post_cost',
            'shipping_tipax_cost',
            'shipping_intracity_cost',
            'low_stock_threshold',
            'sms_provider',
            'sms_api_key',
            'sms_sender',
            'sms_otp_pattern',
            'admin_alert_mobiles',
            'enamad_code',
            'store_manager',
            'store_phone',
            'store_address',
            'instagram_handle',
            'instagram_url',
            'bale_url',
        ];

        foreach ($keys as $k) {
            if (isset($_POST[$k])) {
                $val = (string)$_POST[$k];
                if (str_ends_with($k, '_cost') || $k === 'low_stock_threshold') {
                    $val = (string)max(0, (int)toEnglishDigits($val));
                }
                $this->db->setSetting($k, trim($val));
            }
        }

        $admin = currentUser();
        $updates = [];
        $newUsername = strtolower(trim((string)($_POST['new_admin_username'] ?? '')));
        if ($newUsername !== '' && $admin) {
            if (!preg_match('/^[a-z0-9._-]{3,50}$/', $newUsername)) {
                setFlash('danger', 'نام کاربری باید بین ۳ تا ۵۰ کاراکتر و شامل حروف انگلیسی، عدد یا _ . - باشد.');
                redirect('/admin/settings');
            }
            $conflict = $this->db->findWhere('users', ['username' => $newUsername]);
            if ($conflict && (int)$conflict['id'] !== (int)$admin['id']) {
                setFlash('danger', 'این نام کاربری قبلا ثبت شده است.');
                redirect('/admin/settings');
            }
            $updates['username'] = $newUsername;
        }

        $newPass = trim((string)($_POST['new_admin_password'] ?? ''));
        if ($newPass !== '') {
            if (strlen($newPass) < 6) {
                setFlash('danger', 'رمز عبور جدید باید حداقل ۶ کاراکتر باشد.');
                redirect('/admin/settings');
            }
            $updates['password_hash'] = password_hash($newPass, PASSWORD_DEFAULT);
        }

        if ($admin && $updates) {
            $this->db->update('users', (int)$admin['id'], $updates);
        }

        setFlash('success', 'تنظیمات با موفقیت ذخیره شد.');
        redirect('/admin/settings');
    }

    private function handleUpload(array $file): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        if (($file['size'] ?? 0) > 6 * 1024 * 1024) {
            return null;
        }
        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
        if (!in_array($ext, $allowed, true)) {
            return null;
        }
        if (!is_dir(UPLOAD_PATH)) {
            @mkdir(UPLOAD_PATH, 0755, true);
        }
        $filename = 'prod-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = UPLOAD_PATH . '/' . $filename;
        if (@move_uploaded_file($file['tmp_name'], $dest)) {
            return '/assets/images/uploads/' . $filename;
        }
        return null;
    }
}
