<?php
/**
 * Storefront Controller for LeydiLand (لیدیلند)
 */

class StoreController
{
    private Database $db;
    private SmsService $sms;

    public function __construct(Database $db)
    {
        $this->db = $db;
        $this->sms = new SmsService($db);
    }

    private function buildCartSummary(): array
    {
        $cart = $_SESSION['cart'] ?? [];
        $items = [];
        $subtotal = 0;
        $count = 0;

        foreach ($cart as $key => $entry) {
            $pid = (int)($entry['product_id'] ?? 0);
            $size = (string)($entry['size'] ?? '');
            $color = (string)($entry['color'] ?? '');
            $qty = max(1, (int)($entry['qty'] ?? 1));
            $product = $this->db->find('products', $pid);
            if (!$product || (int)($product['is_active'] ?? 1) !== 1) {
                continue;
            }
            $pricing = getEffectiveProductPricing($product);
            $unitPrice = $pricing['effective_price'];
            $sizes = parseProductSizes($product);
            $maxStock = ($size !== '' && isset($sizes[$size])) ? (int)$sizes[$size] : (int)$product['stock'];
            if ($maxStock <= 0) {
                continue;
            }
            if ($qty > $maxStock) {
                $qty = $maxStock;
            }
            $lineTotal = $unitPrice * $qty;
            $subtotal += $lineTotal;
            $count += $qty;
            $items[] = [
                'key' => $key,
                'product' => $product,
                'size' => $size,
                'color' => $color ?: (parseProductColors($product)[0] ?? ''),
                'qty' => $qty,
                'max_stock' => $maxStock,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ];
        }

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'count' => $count,
            'note' => (string)($_SESSION['checkout_note'] ?? ''),
        ];
    }

    public function home(): void
    {
        $allProducts = array_values(array_filter($this->db->all('products', 'id', 'DESC'), fn($p) => (int)($p['is_active'] ?? 1) === 1));
        $newDrops = array_slice(array_values(array_filter($allProducts, fn($p) => (int)($p['is_new'] ?? 0) === 1 && (int)$p['stock'] > 0)), 0, 8);
        $featured = array_slice(array_values(array_filter($allProducts, fn($p) => (int)($p['is_featured'] ?? 0) === 1)), 0, 10);
        $showcaseAll = array_slice($allProducts, 0, 10);
        $categoryTree = getCategoryTree($this->db, true);

        $pageTitle = 'لیدی‌لند | LeydiLand_866 — فروشگاه تخصصی پوشاک زنانه، مینیمال و کاربردی';
        $pageDesc = 'لیدی‌لند (LeydiLand_866): مجموعه تخصصی پوشاک زنانه؛ خرید آنلاین تیشرت، شومیز، بلوز آستین بلند، دورس، شلوار، لگ، یقه اسکی، ست، هودی و سویشرت، کراپ و بافت با قیمت منطقی.';
        $pageKeywords = 'لیدی‌لند, لیدی لند, LeydiLand_866, leydiland_866, پوشاک زنانه, شومیز, لباس ورزشی زنانه, لگ فاق بلند, هودی اورسایز, دورس';

        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/store/home.php';
        require BASE_PATH . '/views/layouts/footer.php';
    }

    public function about(): void
    {
        $storeManager = $this->db->getSetting('store_manager', 'خانم اسکندرلو');
        $storePhone = $this->db->getSetting('store_phone', '۰۹۰۵۹۶۲۸۷۸۴');
        $storeAddress = $this->db->getSetting('store_address', 'ساری و ارسال به سراسر ایران');
        $instaHandle = $this->db->getSetting('instagram_handle', '@leydiland_866');
        $instaUrl = $this->db->getSetting('instagram_url', 'https://www.instagram.com/leydiland_866/');
        $baleUrl = $this->db->getSetting('bale_url', 'https://ble.ir/leydiland866');

        $pageTitle = 'درباره ما و ارتباط با ما | لیدی‌لند (LeydiLand_866)';
        $pageDesc = 'آشنایی با برند لیدی‌لند (LeydiLand_866)، اطلاعات تماس خانم اسکندرلو، کانال بله، اینستاگرام و شرایط ارسال سفارش‌ها.';

        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/store/about.php';
        require BASE_PATH . '/views/layouts/footer.php';
    }

    public function catalog(?string $categorySlug = null): void
    {
        $allProducts = array_values(array_filter($this->db->all('products', 'id', 'DESC'), fn($p) => (int)($p['is_active'] ?? 1) === 1));
        $allCategories = $this->db->all('categories', 'sort_order', 'ASC');
        $catBySlug = [];
        $catById = [];
        foreach ($allCategories as $c) {
            $catBySlug[$c['slug']] = $c;
            $catById[(int)$c['id']] = $c;
        }

        $q = trim((string)($_GET['q'] ?? ''));
        $activeCatSlug = $categorySlug ?: trim((string)($_GET['category'] ?? ''));
        $sizeFilter = trim((string)($_GET['size'] ?? ''));
        $colorFilter = trim((string)($_GET['color'] ?? ''));
        $minPriceRaw = trim((string)($_GET['min_price'] ?? ''));
        $maxPriceRaw = trim((string)($_GET['max_price'] ?? ''));
        $minPrice = $minPriceRaw !== '' ? max(0, (int)toEnglishDigits($minPriceRaw)) : null;
        $maxPrice = $maxPriceRaw !== '' ? max(0, (int)toEnglishDigits($maxPriceRaw)) : null;
        $inStockOnly = !empty($_GET['in_stock']);
        $newOnly = !empty($_GET['new']);
        $sort = (string)($_GET['sort'] ?? 'newest');

        $allColors = [];
        $globalMinPrice = null;
        $globalMaxPrice = null;
        foreach ($allProducts as $ap) {
            foreach (parseProductColors($ap) as $ac) {
                $allColors[$ac] = true;
            }
            $ep = getEffectiveProductPricing($ap)['effective_price'];
            $globalMinPrice = $globalMinPrice === null ? $ep : min($globalMinPrice, $ep);
            $globalMaxPrice = $globalMaxPrice === null ? $ep : max($globalMaxPrice, $ep);
        }
        $globalMinPrice = $globalMinPrice ?? 0;
        $globalMaxPrice = $globalMaxPrice ?? 3000000;
        $availableColors = array_keys($allColors);

        $activeCategory = ($activeCatSlug !== '' && isset($catBySlug[$activeCatSlug])) ? $catBySlug[$activeCatSlug] : null;
        $selectedRootId = $activeCategory
            ? (!empty($activeCategory['parent_id']) ? (int)$activeCategory['parent_id'] : (int)$activeCategory['id'])
            : null;
        $allowedCatIds = $activeCategory ? getCategoryAndDescendantIds($this->db, (int)$activeCategory['id']) : null;

        $filtered = array_values(array_filter($allProducts, function ($p) use ($q, $allowedCatIds, $sizeFilter, $colorFilter, $minPrice, $maxPrice, $inStockOnly, $newOnly) {
            if ($allowedCatIds !== null && !in_array((int)$p['category_id'], $allowedCatIds, true)) {
                return false;
            }
            $effPrice = getEffectiveProductPricing($p)['effective_price'];
            if ($minPrice !== null && $effPrice < $minPrice) {
                return false;
            }
            if ($maxPrice !== null && $effPrice > $maxPrice) {
                return false;
            }
            if ($inStockOnly && (int)$p['stock'] <= 0) {
                return false;
            }
            if ($newOnly && (int)($p['is_new'] ?? 0) !== 1) {
                return false;
            }
            if ($sizeFilter !== '') {
                $sizes = parseProductSizes($p);
                if (!isset($sizes[$sizeFilter]) || (int)$sizes[$sizeFilter] <= 0) {
                    return false;
                }
            }
            if ($colorFilter !== '') {
                $pColors = parseProductColors($p);
                $matchedColor = false;
                foreach ($pColors as $pc) {
                    if (str_contains(normalizePersianText($pc), normalizePersianText($colorFilter))) {
                        $matchedColor = true;
                        break;
                    }
                }
                if (!$matchedColor) {
                    return false;
                }
            }
            if ($q !== '') {
                $needle = mb_strtolower($q, 'UTF-8');
                $haystack = mb_strtolower(
                    ($p['title_fa'] ?? '') . ' ' . ($p['title_en'] ?? '') . ' ' . ($p['sku'] ?? '') . ' ' . ($p['color_fa'] ?? '') . ' ' . ($p['fabric'] ?? '') . ' ' . ($p['description'] ?? ''),
                    'UTF-8'
                );
                if (!str_contains($haystack, $needle)) {
                    return false;
                }
            }
            return true;
        }));

        usort($filtered, function ($a, $b) use ($sort) {
            $pa = getEffectiveProductPricing($a)['effective_price'];
            $pb = getEffectiveProductPricing($b)['effective_price'];
            return match ($sort) {
                'price_asc'  => $pa <=> $pb,
                'price_desc' => $pb <=> $pa,
                'popular'    => (int)($b['sales_count'] ?? 0) <=> (int)($a['sales_count'] ?? 0),
                default      => (int)$b['id'] <=> (int)$a['id'],
            };
        });

        $categoryTree = getCategoryTree($this->db, true);

        if ($activeCategory) {
            $pageTitle = $activeCategory['name_fa'] . ' (' . ($activeCategory['name_en'] ?? '') . ') | لیدی‌لند LeydiLand_866';
            $pageDesc = $activeCategory['description'] ?: ('خرید انواع ' . $activeCategory['name_fa'] . ' از فروشگاه لیدی‌لند LeydiLand_866');
        } elseif ($q !== '') {
            $pageTitle = 'جستجو: ' . $q . ' | لیدی‌لند LeydiLand_866';
            $pageDesc = 'نتایج جستجو برای ' . $q . ' در فروشگاه لیدی‌لند';
        } else {
            $pageTitle = 'فروشگاه پوشاک زنانه | لیدی‌لند (LeydiLand_866)';
            $pageDesc = 'مشاهده و خرید پوشاک روزمره، مینیمال و اسپورت زنانه در فروشگاه لیدی‌لند (LeydiLand_866).';
        }

        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/store/catalog.php';
        require BASE_PATH . '/views/layouts/footer.php';
    }

    public function liveSearch(): void
    {
        $q = trim((string)($_GET['q'] ?? ''));
        if (mb_strlen($q, 'UTF-8') < 1) {
            jsonResponse(['ok' => true, 'items' => []]);
        }

        $needle = mb_strtolower($q, 'UTF-8');
        $all = $this->db->all('products', 'id', 'DESC');
        $matches = [];
        foreach ($all as $p) {
            if ((int)($p['is_active'] ?? 1) !== 1) continue;
            $haystack = mb_strtolower(($p['title_fa'] ?? '') . ' ' . ($p['title_en'] ?? '') . ' ' . ($p['sku'] ?? '') . ' ' . ($p['color_fa'] ?? ''), 'UTF-8');
            if (str_contains($haystack, $needle)) {
                $effectivePrice = getEffectiveProductPricing($p)['effective_price'];
                $matches[] = [
                    'id' => (int)$p['id'],
                    'title_fa' => $p['title_fa'],
                    'title_en' => $p['title_en'],
                    'slug' => $p['slug'],
                    'price_formatted' => formatPrice($effectivePrice),
                    'in_stock' => (int)$p['stock'] > 0,
                    'image' => $p['main_image'],
                    'url' => url('/product/' . $p['slug']),
                ];
                if (count($matches) >= 8) break;
            }
        }
        jsonResponse(['ok' => true, 'items' => $matches]);
    }

    public function productDetail(string $slug): void
    {
        $product = $this->db->findWhere('products', ['slug' => $slug]);
        if (!$product || (int)($product['is_active'] ?? 1) !== 1) {
            http_response_code(404);
            $pageTitle = 'محصول یافت نشد | لیدی‌لند LeydiLand_866';
            require BASE_PATH . '/views/layouts/header.php';
            echo '<section class="container section-pad text-center"><h1>محصول مورد نظر یافت نشد</h1><p class="muted mt-2">ممکن است این محصول حذف یا ناموجود شده باشد.</p><a href="' . url('/shop') . '" class="btn btn-dark mt-3">بازگشت به فروشگاه</a></section>';
            require BASE_PATH . '/views/layouts/footer.php';
            return;
        }

        $category = !empty($product['category_id']) ? $this->db->find('categories', (int)$product['category_id']) : null;
        $parentCategory = ($category && !empty($category['parent_id'])) ? $this->db->find('categories', (int)$category['parent_id']) : null;
        $gallery = parseProductGallery($product);
        $sizes = parseProductSizes($product);
        $colors = parseProductColors($product);

        $related = array_slice(array_values(array_filter(
            $this->db->where('products', ['category_id' => $product['category_id']], 'id', 'DESC'),
            fn($r) => (int)$r['id'] !== (int)$product['id'] && (int)($r['is_active'] ?? 1) === 1
        )), 0, 4);
        if (count($related) < 4) {
            foreach ($this->db->all('products', 'id', 'DESC') as $cand) {
                if ((int)$cand['id'] !== (int)$product['id'] && (int)($cand['is_active'] ?? 1) === 1 && !in_array($cand['id'], array_column($related, 'id'))) {
                    $related[] = $cand;
                    if (count($related) >= 4) break;
                }
            }
        }

        $pageTitle = $product['title_fa'] . ' (' . ($product['title_en'] ?? '') . ') | لیدی‌لند LeydiLand_866';
        $pageDesc = mb_substr(strip_tags((string)$product['description']), 0, 155, 'UTF-8');
        $ogImage = BASE_URL . $product['main_image'];
        $schemaProduct = $product;

        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/store/product.php';
        require BASE_PATH . '/views/layouts/footer.php';
    }

    public function cartPage(): void
    {
        $cartData = $this->buildCartSummary();
        $pageTitle = 'سبد خرید | لیدی‌لند (LeydiLand_866)';
        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/store/cart.php';
        require BASE_PATH . '/views/layouts/footer.php';
    }

    public function cartApiGet(): void
    {
        $summary = $this->buildCartSummary();
        $formattedItems = array_map(function ($it) {
            return [
                'key' => $it['key'],
                'product_id' => (int)$it['product']['id'],
                'title_fa' => $it['product']['title_fa'],
                'image' => $it['product']['main_image'],
                'url' => url('/product/' . $it['product']['slug']),
                'size' => $it['size'],
                'color' => $it['color'],
                'qty' => $it['qty'],
                'max_stock' => $it['max_stock'],
                'unit_price_formatted' => formatPrice($it['unit_price']),
                'line_total_formatted' => formatPrice($it['line_total']),
            ];
        }, $summary['items']);

        jsonResponse([
            'ok' => true,
            'items' => $formattedItems,
            'count' => $summary['count'],
            'subtotal' => $summary['subtotal'],
            'subtotal_formatted' => formatPrice($summary['subtotal']),
            'note' => $summary['note'],
        ]);
    }

    public function cartAdd(): void
    {
        if (!verifyCsrf()) {
            jsonResponse(['ok' => false, 'message' => 'خطای امنیتی'], 403);
        }
        $pid = (int)($_POST['product_id'] ?? 0);
        $size = trim((string)($_POST['size'] ?? ''));
        $color = trim((string)($_POST['color'] ?? ''));
        $qty = max(1, (int)($_POST['qty'] ?? 1));

        $product = $this->db->find('products', $pid);
        if (!$product || (int)($product['is_active'] ?? 1) !== 1) {
            jsonResponse(['ok' => false, 'message' => 'محصول یافت نشد.'], 404);
        }
        if ((int)$product['stock'] <= 0) {
            jsonResponse(['ok' => false, 'message' => 'این محصول در حال حاضر ناموجود است.'], 422);
        }

        $sizes = parseProductSizes($product);
        if ($sizes) {
            if ($size === '' || !isset($sizes[$size])) {
                // pick first available size if not specified
                foreach ($sizes as $sName => $sQty) {
                    if ((int)$sQty > 0) {
                        $size = (string)$sName;
                        break;
                    }
                }
            }
            $avail = (int)($sizes[$size] ?? 0);
            if ($avail <= 0) {
                jsonResponse(['ok' => false, 'message' => "سایز {$size} ناموجود است."], 422);
            }
        } else {
            $avail = (int)$product['stock'];
        }

        $productColors = parseProductColors($product);
        if ($color === '' || !in_array($color, $productColors, true)) {
            $color = $productColors[0] ?? 'مشکی';
        }

        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        $key = $pid . '_' . ($size ?: 'free') . '_' . substr(md5($color), 0, 6);
        $currentQty = (int)($_SESSION['cart'][$key]['qty'] ?? 0);
        $newQty = min($avail, $currentQty + $qty);

        $_SESSION['cart'][$key] = [
            'product_id' => $pid,
            'size' => $size,
            'color' => $color,
            'qty' => $newQty,
        ];

        $summary = $this->buildCartSummary();
        jsonResponse([
            'ok' => true,
            'message' => 'محصول به سبد خرید اضافه شد.',
            'count' => $summary['count'],
            'subtotal_formatted' => formatPrice($summary['subtotal']),
        ]);
    }

    public function cartUpdate(): void
    {
        if (!verifyCsrf()) {
            jsonResponse(['ok' => false, 'message' => 'خطای امنیتی'], 403);
        }
        $key = (string)($_POST['key'] ?? '');
        $qty = (int)($_POST['qty'] ?? 1);

        if (isset($_SESSION['cart'][$key])) {
            if ($qty <= 0) {
                unset($_SESSION['cart'][$key]);
            } else {
                $_SESSION['cart'][$key]['qty'] = $qty;
            }
        }
        $this->cartApiGet();
    }

    public function cartSaveNote(): void
    {
        if (!verifyCsrf()) {
            jsonResponse(['ok' => false, 'message' => 'خطای امنیتی'], 403);
        }
        $_SESSION['checkout_note'] = mb_substr(trim((string)($_POST['note'] ?? '')), 0, 1000, 'UTF-8');
        jsonResponse(['ok' => true, 'note' => $_SESSION['checkout_note']]);
    }

    public function checkoutPage(): void
    {
        $cartData = $this->buildCartSummary();
        if (empty($cartData['items'])) {
            setFlash('warning', 'سبد خرید شما خالی است.');
            redirect('/shop');
        }
        $shippingOptions = getShippingOptions($this->db);
        $user = currentUser();
        $pageTitle = 'تکمیل خرید و ارسال | لیدی‌لند (LeydiLand_866)';

        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/store/checkout.php';
        require BASE_PATH . '/views/layouts/footer.php';
    }

    public function placeOrder(): void
    {
        if (!verifyCsrf()) {
            setFlash('danger', 'نشست امنیتی منقضی شده است.');
            redirect('/checkout');
        }

        $cartData = $this->buildCartSummary();
        if (empty($cartData['items'])) {
            setFlash('warning', 'سبد خرید شما خالی است.');
            redirect('/shop');
        }

        $user = currentUser();
        if (!$user) {
            setFlash('warning', 'برای ثبت سفارش لطفا ابتدا شماره موبایل خود را با کد پیامکی تایید کنید تا سفارش در حساب کاربری شما ثبت شود.');
            redirect('/checkout');
        }

        $customerName = trim((string)($_POST['customer_name'] ?? ($user['full_name'] ?? '')));
        $province = trim((string)($_POST['province'] ?? ''));
        $city = trim((string)($_POST['city'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));
        $postalCode = preg_replace('/\D+/', '', toEnglishDigits((string)($_POST['postal_code'] ?? '')));
        $shippingKey = (string)($_POST['shipping_method'] ?? 'post');
        $note = mb_substr(trim((string)($_POST['customer_note'] ?? ($_SESSION['checkout_note'] ?? ''))), 0, 1000, 'UTF-8');
        $_SESSION['checkout_note'] = $note;

        $shippingOptions = getShippingOptions($this->db);
        if (!isset($shippingOptions[$shippingKey])) {
            $shippingKey = 'post';
        }
        if ($shippingKey === 'intracity' && !isEligibleForSariCourier($province, $city, $postalCode)) {
            setFlash('danger', 'ارسال با پیک شهری فقط برای استان مازندران، شهر ساری و کد پستی ۴۸۱۱ تا ۴۸۱۹ امکان‌پذیر است.');
            redirect('/checkout');
        }
        $selectedShipping = $shippingOptions[$shippingKey];

        if (mb_strlen($customerName, 'UTF-8') < 2 || $province === '' || $city === '' || mb_strlen($address, 'UTF-8') < 8) {
            setFlash('danger', 'لطفا نام و نام خانوادگی، استان، شهر و آدرس کامل را وارد کنید.');
            redirect('/checkout');
        }

        // Re-validate stock before creating order
        foreach ($cartData['items'] as $it) {
            $fresh = $this->db->find('products', (int)$it['product']['id']);
            if (!$fresh || (int)$fresh['stock'] < $it['qty']) {
                setFlash('danger', 'موجودی محصول «' . $it['product']['title_fa'] . '» کافی نیست.');
                redirect('/cart');
            }
        }

        // Update user profile address for convenience on future orders
        $this->db->update('users', (int)$user['id'], [
            'full_name' => $customerName,
            'province' => $province,
            'city' => $city,
            'address' => $address,
            'postal_code' => $postalCode,
        ]);

        $orderCode = 'LL-' . random_int(10500, 99999);
        $subtotal = $cartData['subtotal'];
        $shippingCost = (int)$selectedShipping['cost'];
        $totalAmount = $subtotal + $shippingCost;

        $orderId = $this->db->insert('orders', [
            'order_code' => $orderCode,
            'user_id' => (int)$user['id'],
            'customer_name' => $customerName,
            'customer_mobile' => $user['mobile'],
            'province' => $province,
            'city' => $city,
            'address' => $address,
            'postal_code' => $postalCode,
            'shipping_method' => $selectedShipping['key'],
            'shipping_title' => $selectedShipping['title'],
            'shipping_cost' => $shippingCost,
            'subtotal' => $subtotal,
            'total_amount' => $totalAmount,
            'customer_note' => $note,
            'status' => 'pending',
            'payment_status' => 'paid',
        ]);

        $lowThreshold = (int)$this->db->getSetting('low_stock_threshold', (string)LOW_STOCK_DEFAULT);

        foreach ($cartData['items'] as $it) {
            $prod = $this->db->find('products', (int)$it['product']['id']);
            $this->db->insert('order_items', [
                'order_id' => $orderId,
                'product_id' => (int)$prod['id'],
                'product_title' => $prod['title_fa'],
                'size' => $it['size'],
                'color' => $it['color'],
                'unit_price' => $it['unit_price'],
                'quantity' => $it['qty'],
                'line_total' => $it['line_total'],
            ]);

            // Deduct size & total stock
            $sizes = parseProductSizes($prod);
            if ($sizes && $it['size'] !== '' && isset($sizes[$it['size']])) {
                $sizes[$it['size']] = max(0, (int)$sizes[$it['size']] - $it['qty']);
                $newStock = calculateTotalStockFromSizes($sizes);
            } else {
                $newStock = max(0, (int)$prod['stock'] - $it['qty']);
            }

            $this->db->update('products', (int)$prod['id'], [
                'stock' => $newStock,
                'sizes_json' => $sizes ? json_encode($sizes, JSON_UNESCAPED_UNICODE) : $prod['sizes_json'],
                'sales_count' => (int)($prod['sales_count'] ?? 0) + $it['qty'],
            ]);

            // Stock Alerts (In-Panel + SMS)
            if ($newStock === 0) {
                $alertTitle = "اتمام موجودی: {$prod['title_fa']}";
                $alertMsg = "موجودی کالای {$prod['sku']} ({$prod['title_fa']}) پس از سفارش {$orderCode} به صفر رسید و در سایت به صورت «ناموجود» نمایش داده می‌شود.";
                $smsSent = $this->sms->sendAdminAlert('out_of_stock', "هشدار لیدی‌لند: موجودی {$prod['title_fa']} ({$prod['sku']}) تمام شد!");
                $this->db->insert('notifications', [
                    'type' => 'out_of_stock',
                    'title' => $alertTitle,
                    'message' => $alertMsg,
                    'reference_id' => (int)$prod['id'],
                    'sms_sent' => $smsSent ? 1 : 0,
                    'is_read' => 0,
                ]);
            } elseif ($newStock <= $lowThreshold) {
                $alertTitle = "کاهش موجودی: {$prod['title_fa']}";
                $alertMsg = "موجودی کالای {$prod['sku']} به " . toPersianDigits($newStock) . " عدد کاهش یافت.";
                $smsSent = $this->sms->sendAdminAlert('low_stock', "لیدی‌لند: موجودی {$prod['title_fa']} به {$newStock} عدد رسید.");
                $this->db->insert('notifications', [
                    'type' => 'low_stock',
                    'title' => $alertTitle,
                    'message' => $alertMsg,
                    'reference_id' => (int)$prod['id'],
                    'sms_sent' => $smsSent ? 1 : 0,
                    'is_read' => 0,
                ]);
            }
        }

        // New Order Notification (In-Panel + SMS)
        $orderAlertMsg = "سفارش جدید #{$orderCode} توسط {$customerName} ({$user['mobile']}) به مبلغ " . formatPrice($totalAmount) . " ({$selectedShipping['title']}) ثبت شد.";
        $orderSmsSent = $this->sms->sendAdminAlert('new_order', "لیدی‌لند | سفارش جدید {$orderCode} به مبلغ " . number_format($totalAmount) . " تومان ثبت شد.");
        $this->db->insert('notifications', [
            'type' => 'new_order',
            'title' => "سفارش جدید #{$orderCode} ثبت شد",
            'message' => $orderAlertMsg,
            'reference_id' => $orderId,
            'sms_sent' => $orderSmsSent ? 1 : 0,
            'is_read' => 0,
        ]);

        // Customer order SMS
        $this->sms->sendCustomerOrderSms($user['mobile'], $orderCode, $totalAmount);

        // Clear cart
        unset($_SESSION['cart'], $_SESSION['checkout_note']);

        setFlash('success', "سفارش شما با کد پیگیری {$orderCode} با موفقیت ثبت شد! سفارش‌ها پس از ثبت نهایی و واریزی ظرف ۲ تا ۴ روز کاری ارسال می‌شوند و بسته به شهر شما طی ۳ تا ۵ روز کاری تحویل خواهند شد.");
        redirect('/account?order=' . urlencode($orderCode));
    }

    public function accountPage(): void
    {
        $user = currentUser();
        if (!$user) {
            redirect('/login?next=/account');
        }

        $orders = $this->db->where('orders', ['user_id' => (int)$user['id']], 'id', 'DESC');
        foreach ($orders as &$ord) {
            $ord['items'] = $this->db->where('order_items', ['order_id' => (int)$ord['id']], 'id', 'ASC');
        }
        unset($ord);

        $wishlistIds = getWishlistIds($user);
        $wishlistProducts = [];
        foreach ($wishlistIds as $wid) {
            $wp = $this->db->find('products', (int)$wid);
            if ($wp && (int)($wp['is_active'] ?? 1) === 1) {
                $wishlistProducts[] = $wp;
            }
        }

        $pageTitle = 'حساب کاربری و پیگیری سفارش‌ها | لیدی‌لند (LeydiLand_866)';
        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/store/account.php';
        require BASE_PATH . '/views/layouts/footer.php';
    }

    public function updateProfile(): void
    {
        $user = currentUser();
        if (!$user || !verifyCsrf()) {
            redirect('/login');
        }
        $this->db->update('users', (int)$user['id'], [
            'full_name' => trim((string)($_POST['full_name'] ?? $user['full_name'])),
            'province' => trim((string)($_POST['province'] ?? '')),
            'city' => trim((string)($_POST['city'] ?? '')),
            'address' => trim((string)($_POST['address'] ?? '')),
            'postal_code' => preg_replace('/\D+/', '', toEnglishDigits((string)($_POST['postal_code'] ?? ''))),
        ]);
        setFlash('success', 'اطلاعات حساب کاربری به‌روزرسانی شد.');
        redirect('/account');
    }

    public function toggleWishlist(): void
    {
        if (!verifyCsrf()) {
            jsonResponse(['ok' => false, 'message' => 'خطای امنیتی'], 403);
        }
        $pid = (int)($_POST['product_id'] ?? 0);
        if (!$this->db->find('products', $pid)) {
            jsonResponse(['ok' => false, 'message' => 'محصول یافت نشد'], 404);
        }

        $user = currentUser();
        $list = getWishlistIds($user);
        if (in_array($pid, $list, true)) {
            $list = array_values(array_filter($list, fn($id) => (int)$id !== $pid));
            $added = false;
        } else {
            $list[] = $pid;
            $list = array_values(array_unique($list));
            $added = true;
        }

        $_SESSION['wishlist'] = $list;
        if ($user) {
            $this->db->update('users', (int)$user['id'], [
                'wishlist_json' => json_encode($list),
            ]);
        }

        jsonResponse([
            'ok' => true,
            'added' => $added,
            'count' => count($list),
            'message' => $added ? 'به علاقه‌مندی‌ها اضافه شد.' : 'از علاقه‌مندی‌ها حذف شد.',
        ]);
    }

    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        $cats = array_filter($this->db->all('categories', 'id', 'ASC'), fn($c) => (int)($c['is_active'] ?? 1) === 1);
        $prods = array_filter($this->db->all('products', 'id', 'DESC'), fn($p) => (int)($p['is_active'] ?? 1) === 1);

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        echo "  <url><loc>" . e(BASE_URL . '/') . "</loc><priority>1.0</priority></url>\n";
        echo "  <url><loc>" . e(BASE_URL . '/shop') . "</loc><priority>0.9</priority></url>\n";
        echo "  <url><loc>" . e(BASE_URL . '/about') . "</loc><priority>0.7</priority></url>\n";
        foreach ($cats as $c) {
            echo "  <url><loc>" . e(BASE_URL . '/category/' . $c['slug']) . "</loc><priority>0.8</priority></url>\n";
        }
        foreach ($prods as $p) {
            echo "  <url><loc>" . e(BASE_URL . '/product/' . $p['slug']) . "</loc><priority>0.8</priority></url>\n";
        }
        echo '</urlset>';
        exit;
    }
}
