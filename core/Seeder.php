<?php
/**
 * Seeder & Studio White-Background Asset Generator for LeydiLand (لیدیلند)
 * Seeds 10 categories + subcategories, 44 sportswear products, admin account, settings, and demo data.
 */

class Seeder
{
    public static function ensureSeeded(Database $db): void
    {
        $cats = $db->all('categories');
        if (count($cats) > 0) {
            return;
        }
        self::run($db);
    }

    public static function run(Database $db): void
    {
        // 1. Settings
        $defaults = [
            'shipping_post_cost' => '65000',
            'shipping_tipax_cost' => '95000',
            'shipping_intracity_cost' => '80000',
            'low_stock_threshold' => (string)LOW_STOCK_DEFAULT,
            'sms_provider' => 'sandbox',
            'sms_api_key' => '',
            'sms_sender' => '2000500666',
            'sms_otp_pattern' => '',
            'admin_alert_mobiles' => DEFAULT_ADMIN_MOBILE,
            'enamad_code' => '',
            'store_manager' => 'خانم اسکندرلو',
            'store_phone' => '۰۹۰۵۹۶۲۸۷۸۴',
            'store_address' => 'ساری و ارسال به سراسر ایران',
            'instagram_handle' => '@leydiland_866',
            'instagram_url' => 'https://www.instagram.com/leydiland_866/',
            'bale_url' => 'https://ble.ir/leydiland866',
        ];
        foreach ($defaults as $k => $v) {
            if ($db->getSetting($k, '__missing__') === '__missing__') {
                $db->setSetting($k, $v);
            }
        }

        // 2. Users (Admin + Demo Customer)
        if (!$db->findWhere('users', ['mobile' => DEFAULT_ADMIN_MOBILE])) {
            $db->insert('users', [
                'username' => DEFAULT_ADMIN_USERNAME,
                'mobile' => DEFAULT_ADMIN_MOBILE,
                'full_name' => 'مدیر فروشگاه لیدی‌لند',
                'email' => 'admin@leydiland.ir',
                'role' => 'admin',
                'password_hash' => password_hash(DEFAULT_ADMIN_PASSWORD, PASSWORD_DEFAULT),
            ]);
        }
        $demoCustomer = $db->findWhere('users', ['mobile' => '09121112233']);
        if (!$demoCustomer) {
            $demoCustomerId = $db->insert('users', [
                'mobile' => '09121112233',
                'full_name' => 'سارا محمدی',
                'province' => 'تهران',
                'city' => 'تهران',
                'address' => 'خیابان ولیعصر، بالاتر از پارک ساعی، پلاک ۲۴، واحد ۵',
                'postal_code' => '1511943811',
                'role' => 'customer',
            ]);
        } else {
            $demoCustomerId = (int)$demoCustomer['id'];
        }

        // 3. Categories & Nested Subcategories
        $catDefinitions = [
            ['tshirt', 'تیشرت', 'T-Shirt', [
                ['tshirt-oversize', 'تیشرت اورسایز', 'Oversize T-Shirt'],
                ['tshirt-gym', 'تیشرت باشگاهی', 'Gym T-Shirt'],
            ]],
            ['long-sleeve', 'بلوز آستین بلند', 'Long Sleeve', [
                ['long-sleeve-fit', 'بلوز جذب ورزشی', 'Fitted Long Sleeve'],
                ['long-sleeve-crew', 'بلوز یقه گرد', 'Crewneck Long Sleeve'],
            ]],
            ['dors', 'دورس', 'Sweatshirt', [
                ['dors-cotton', 'دورس نخ‌پنبه', 'Cotton Sweatshirt'],
                ['dors-sport', 'دورس اسپورت', 'Sport Sweatshirt'],
            ]],
            ['pants', 'شلوار', 'Pants', [
                ['pants-jogger', 'شلوار جاگر', 'Jogger Pants'],
                ['pants-baggy', 'شلوار بگ اسپورت', 'Baggy Sport Pants'],
            ]],
            ['leggings', 'لگ', 'Leggings', [
                ['leggings-highwaist', 'لگ فاق بلند', 'High-Waist Leggings'],
                ['leggings-ribbed', 'لگ کبریتی', 'Ribbed Leggings'],
            ]],
            ['turtleneck', 'یقه اسکی', 'Turtleneck', [
                ['turtleneck-ribbed', 'یقه اسکی کبریتی', 'Ribbed Turtleneck'],
                ['turtleneck-baselayer', 'یقه اسکی بیس‌لایر', 'Base Layer Turtleneck'],
            ]],
            ['sets', 'ست', 'Sport Sets', [
                ['sets-gym', 'ست باشگاهی', 'Gym Sets'],
                ['sets-hoodie', 'ست هودی و شلوار', 'Hoodie & Pants Sets'],
            ]],
            ['hoodie', 'هودی و سویشرت', 'Hoodie & Sweatshirt', [
                ['hoodie-oversize', 'هودی اورسایز', 'Oversize Hoodie'],
                ['sweatshirt-zip', 'سویشرت زیپ‌دار', 'Zip Sweatshirt'],
            ]],
            ['crop', 'کراپ', 'Crop Top', [
                ['crop-sport', 'کراپ تاپ ورزشی', 'Sport Crop Top'],
                ['crop-longsleeve', 'کراپ آستین بلند', 'Long Sleeve Crop'],
            ]],
            ['knitwear', 'بافت', 'Knitwear', [
                ['knitwear-sport', 'بافت اسپورت', 'Sport Knitwear'],
                ['knitwear-minimal', 'پلیور بافت مینیمال', 'Minimal Pullover'],
            ]],
            ['shomiz', 'شومیز', 'Shomiz & Blouse', [
                ['shomiz-daily', 'شومیز روزمره', 'Daily Shomiz'],
                ['shomiz-linen', 'شومیز لینن و نخی', 'Linen & Cotton Shomiz'],
            ]],
        ];

        $catSlugToId = [];
        $order = 1;
        foreach ($catDefinitions as [$slug, $nameFa, $nameEn, $subs]) {
            $parentId = $db->insert('categories', [
                'parent_id' => null,
                'name_fa' => $nameFa,
                'name_en' => $nameEn,
                'slug' => $slug,
                'description' => "کلکسیون {$nameFa} لیدی‌لند ({$nameEn})",
                'sort_order' => $order++,
                'is_active' => 1,
            ]);
            $catSlugToId[$slug] = $parentId;
            $subOrder = 1;
            foreach ($subs as [$subSlug, $subFa, $subEn]) {
                $subId = $db->insert('categories', [
                    'parent_id' => $parentId,
                    'name_fa' => $subFa,
                    'name_en' => $subEn,
                    'slug' => $subSlug,
                    'description' => "{$subFa} — {$nameFa} لیدی‌لند",
                    'sort_order' => $subOrder++,
                    'is_active' => 1,
                ]);
                $catSlugToId[$subSlug] = $subId;
            }
        }

        // 4. Generate clean studio white-background SVG product images
        $imgDir = BASE_PATH . '/assets/images/products';
        if (!is_dir($imgDir)) {
            @mkdir($imgDir, 0755, true);
        }

        // 44 realistic Persian sportswear products across all 10 categories
        $catalog = [
            // T-shirts (5)
            ['tshirt-oversize', 'تیشرت اورسایز مونوکروم اسنشیال', 'Monochrome Essential Oversize Tee', 680000, 590000, 'مشکی جت', 'نخ سوپر پنبه ۲۴۰ گرم', ['S'=>5,'M'=>8,'L'=>7,'XL'=>4], 1, 1, 'tshirt'],
            ['tshirt-oversize', 'تیشرت باکسی استودیو وایت', 'Studio White Boxy Tee', 650000, null, 'سفید خالص', 'نخ پنبه ارگانیک', ['S'=>6,'M'=>9,'L'=>5,'XL'=>3], 1, 0, 'tshirt'],
            ['tshirt-gym', 'تیشرت تنفس‌پذیر ایرفلو پرو', 'Airflow Pro Breathable Tee', 740000, null, 'ذغالی', 'میکروفایبر تنفس‌پذیر', ['S'=>4,'M'=>6,'L'=>6,'XL'=>2], 0, 1, 'tshirt'],
            ['tshirt-gym', 'تیشرت ورزشی سیم‌لس پاور', 'Seamless Power Sport Tee', 790000, 690000, 'طوسی سنگی', 'پلی‌آمید کشسان', ['S'=>3,'M'=>5,'L'=>4,'XL'=>2], 0, 0, 'tshirt'],
            ['tshirt-oversize', 'تیشرت لانگ اسلیت اسپورت', 'Long Slit Sport Tee', 620000, null, 'شیری', 'نخ پنبه لاکرادار', ['S'=>2,'M'=>0,'L'=>0,'XL'=>0], 0, 0, 'tshirt'],

            // Long sleeve (4)
            ['long-sleeve-fit', 'بلوز آستین بلند فیت مدل آلو', 'Fitted Studio Long Sleeve', 890000, null, 'مشکی مات', 'اسپندکس نرم ۴طرفه', ['S'=>5,'M'=>7,'L'=>4,'XL'=>2], 1, 1, 'longsleeve'],
            ['long-sleeve-fit', 'بلوز آستین بلند انگشتی رانر', 'Thumbhole Runner Long Sleeve', 940000, 840000, 'سفید استخوانی', 'درای‌فیت کشسان', ['S'=>4,'M'=>6,'L'=>5,'XL'=>3], 1, 0, 'longsleeve'],
            ['long-sleeve-crew', 'بلوز یقه گرد اسپورت کلاسیک', 'Minimal Crewneck Top', 820000, null, 'طوسی ملانژ', 'ویسکوز نخ‌پنبه', ['S'=>3,'M'=>4,'L'=>4,'XL'=>2], 0, 0, 'longsleeve'],
            ['long-sleeve-fit', 'بلوز فشاری کمپرس اسلیم', 'Compression Slim Long Sleeve', 980000, null, 'مشکی', 'نایلون فشرده ورزشی', ['S'=>0,'M'=>0,'L'=>0,'XL'=>0], 0, 0, 'longsleeve'],

            // Dors / Sweatshirt (4)
            ['dors-cotton', 'دورس نخ‌پنبه بدون کلاه مینیمال', 'Minimal Cotton Sweatshirt', 1350000, 1190000, 'مشکی', 'دورس ۳ نخ توکرکی', ['S'=>4,'M'=>8,'L'=>6,'XL'=>4], 1, 1, 'dors'],
            ['dors-cotton', 'دورس باکسی یقه گرد کرم استخوانی', 'Bone Boxy Sweatshirt', 1320000, null, 'کرم روشن', 'دورس ۳ نخ پنبه', ['S'=>5,'M'=>6,'L'=>5,'XL'=>3], 1, 0, 'dors'],
            ['dors-sport', 'دورس اسپورت خط‌دوزی استودیو', 'Studio Seam Sport Sweatshirt', 1420000, null, 'ذغالی تیره', 'دورس لاکرادار ۴۰۰ گرم', ['S'=>2,'M'=>1,'L'=>0,'XL'=>0], 0, 0, 'dors'],
            ['dors-sport', 'دورس زیپ‌دار نیم‌یقه اتلتیک', 'Half-Zip Athletic Sweatshirt', 1480000, null, 'سفید و مشکی', 'دورس دو نخ اعلا', ['S'=>4,'M'=>5,'L'=>5,'XL'=>2], 0, 1, 'dors'],

            // Pants (5)
            ['pants-jogger', 'شلوار جاگر دمپا کش اسپورت', 'Essential Tapered Jogger', 1290000, 1150000, 'مشکی', 'بنگالین و دورس سبک', ['S'=>6,'M'=>9,'L'=>7,'XL'=>4], 1, 1, 'pants'],
            ['pants-baggy', 'شلوار بگ واید اسلش استریت', 'Wide Street Track Pants', 1450000, null, 'طوسی تیره', 'پنبه دورس بدون پرز', ['S'=>4,'M'=>6,'L'=>6,'XL'=>3], 1, 0, 'pants'],
            ['pants-jogger', 'شلوار جاگر کارگو تک‌جیب', 'Minimal Cargo Jogger', 1520000, null, 'ذغالی', 'تنسل کشسان اسپورت', ['S'=>3,'M'=>5,'L'=>4,'XL'=>2], 0, 0, 'pants'],
            ['pants-baggy', 'شلوار اسپورت راسته پیلوت', 'Straight Studio Lounge Pant', 1380000, null, 'سفید شیری', 'نخ پنبه تنفس‌پذیر', ['S'=>4,'M'=>4,'L'=>3,'XL'=>2], 0, 0, 'pants'],
            ['pants-jogger', 'شلوار دویدن ضدآب رفلکتیو', 'Reflective Run Track Pant', 1590000, 1390000, 'مشکی', 'پلی‌استر ضد باد سبک', ['S'=>2,'M'=>0,'L'=>1,'XL'=>0], 0, 0, 'pants'],

            // Leggings (5)
            ['leggings-highwaist', 'لگ فاق بلند مجسمه‌ای لیفت', 'Sculpt High-Waist Legging', 1180000, 990000, 'مشکی مات', 'پلی‌آمید مات ضد دید', ['S'=>8,'M'=>10,'L'=>8,'XL'=>4], 1, 1, 'leggings'],
            ['leggings-ribbed', 'لگ کبریتی بدون درز سیم‌لس', 'Seamless Ribbed Legging', 1240000, null, 'ذغالی', 'بافت کبریتی کشسان', ['S'=>6,'M'=>7,'L'=>5,'XL'=>3], 1, 1, 'leggings'],
            ['leggings-highwaist', 'لگ جیب‌دار پیلاتس و دویدن', 'Pocket Studio Run Legging', 1290000, null, 'مشکی', 'فایبر فشرده تنفس‌پذیر', ['S'=>4,'M'=>6,'L'=>5,'XL'=>2], 0, 0, 'leggings'],
            ['leggings-ribbed', 'لگ فاق بلند شیاردار کرم', 'Bone Ribbed Contour Legging', 1220000, null, 'کرم روشن', 'اسپندکس دولایه', ['S'=>3,'M'=>4,'L'=>3,'XL'=>1], 0, 0, 'leggings'],
            ['leggings-highwaist', 'لگ دمپا چاک‌دار فلیر استودیو', 'Split Flare Yoga Legging', 1340000, null, 'مشکی', 'اسپندکس نرم کره‌ای', ['S'=>0,'M'=>0,'L'=>0,'XL'=>0], 0, 0, 'leggings'],

            // Turtleneck (4)
            ['turtleneck-ribbed', 'یقه اسکی کبریتی اسلیم اسپورت', 'Slim Ribbed Turtleneck', 780000, 690000, 'مشکی', 'ریپ‌استر پنبه‌ای', ['S'=>5,'M'=>7,'L'=>5,'XL'=>3], 1, 0, 'turtleneck'],
            ['turtleneck-ribbed', 'یقه اسکی کبریتی سفید برفی', 'Pure White Ribbed Turtleneck', 780000, null, 'سفید', 'ریپ‌استر پنبه‌ای', ['S'=>4,'M'=>6,'L'=>4,'XL'=>2], 0, 1, 'turtleneck'],
            ['turtleneck-baselayer', 'یقه اسکی حرارتی بیس‌لایر زمستانه', 'Thermal Base Layer Turtleneck', 920000, null, 'ذغالی', 'ترمال تنفس‌پذیر', ['S'=>3,'M'=>5,'L'=>4,'XL'=>2], 1, 0, 'turtleneck'],
            ['turtleneck-baselayer', 'یقه اسکی آستین شست‌دار اسکای', 'Thumbhole Sport Turtleneck', 860000, null, 'طوسی روشن', 'ویسکوز لاکرا', ['S'=>2,'M'=>2,'L'=>2,'XL'=>1], 0, 0, 'turtleneck'],

            // Sets (5)
            ['sets-gym', 'ست باشگاهی کراپ و لگ فاق بلند مونو', 'Mono Sculpt Crop & Legging Set', 1980000, 1790000, 'مشکی', 'پلی‌آمید سیم‌لس ۲۷۰ گرم', ['S'=>5,'M'=>8,'L'=>6,'XL'=>3], 1, 1, 'sets'],
            ['sets-gym', 'ست ۲ تیکه تاپ و لگ کبریتی', 'Ribbed 2-Piece Studio Set', 2050000, null, 'سفید و مشکی', 'کبریتی کشسان ضد دید', ['S'=>4,'M'=>6,'L'=>4,'XL'=>2], 1, 1, 'sets'],
            ['sets-hoodie', 'ست هودی اورسایز و جاگر لیدی‌لند', 'LeydiLand_866 Oversize Hoodie & Jogger Set', 2680000, 2450000, 'مشکی ذغالی', 'دورس ۳ نخ پنبه سنگین', ['S'=>4,'M'=>7,'L'=>5,'XL'=>3], 1, 1, 'sets'],
            ['sets-hoodie', 'ست سویشرت زیپ‌دار و شلوار بگ', 'Zip Jacket & Wide Pant Set', 2790000, null, 'طوسی سنگی', 'دورس لاکرادار اعلا', ['S'=>3,'M'=>4,'L'=>4,'XL'=>2], 0, 0, 'sets'],
            ['sets-gym', 'ست سه‌تیکه آستین بلند، کراپ و شورتک', '3-Piece Pro Active Set', 2390000, null, 'مشکی', 'میکروفایبر ورزشی', ['S'=>1,'M'=>1,'L'=>1,'XL'=>0], 0, 0, 'sets'],

            // Hoodie & Sweatshirt (4)
            ['hoodie-oversize', 'هودی اورسایز سنگین کلاه‌دار باکسی', 'Heavyweight Boxy Hoodie', 1680000, 1490000, 'مشکی جت', 'دورس ۴۲۰ گرم ۳ نخ', ['S'=>5,'M'=>8,'L'=>7,'XL'=>4], 1, 1, 'hoodie'],
            ['hoodie-oversize', 'هودی مینیمال استودیو سفید صدفی', 'Pearl White Studio Hoodie', 1650000, null, 'سفید صدفی', 'دورس ۳ نخ پنبه', ['S'=>4,'M'=>5,'L'=>4,'XL'=>2], 1, 0, 'hoodie'],
            ['sweatshirt-zip', 'سویشرت زیپ‌دار یقه ایستاده اسپورت', 'Stand Collar Zip Sweatshirt', 1540000, null, 'ذغالی', 'غواصی سبک و پنبه', ['S'=>3,'M'=>6,'L'=>5,'XL'=>3], 0, 1, 'hoodie'],
            ['sweatshirt-zip', 'سویشرت کراپ زیپ‌دار رانینگ', 'Cropped Zip Running Jacket', 1490000, null, 'مشکی', 'لاکرا تنفس‌پذیر', ['S'=>3,'M'=>4,'L'=>3,'XL'=>1], 0, 0, 'hoodie'],

            // Crop (4)
            ['crop-sport', 'کراپ تاپ ورزشی پشت ضربدری', 'Cross-Back Sport Crop Top', 690000, 590000, 'مشکی', 'پلی‌آمید پددار', ['S'=>6,'M'=>8,'L'=>5,'XL'=>2], 1, 1, 'crop'],
            ['crop-sport', 'کراپ یقه قایقی فیت پیلاتس', 'Pilates Sculpt Crop Top', 640000, null, 'سفید خالص', 'میکروفایبر دولایه', ['S'=>5,'M'=>6,'L'=>4,'XL'=>2], 1, 0, 'crop'],
            ['crop-longsleeve', 'کراپ آستین بلند زیپ جلو', 'Front-Zip Long Sleeve Crop', 840000, null, 'ذغالی', 'اسپندکس ورزشی', ['S'=>4,'M'=>5,'L'=>4,'XL'=>2], 0, 0, 'crop'],
            ['crop-longsleeve', 'کراپ کبریتی آستین بلند مینیمال', 'Minimal Ribbed Long Crop', 790000, null, 'طوسی روشن', 'نخ کبریتی کشسان', ['S'=>3,'M'=>4,'L'=>3,'XL'=>1], 0, 0, 'crop'],

            // Knitwear (4)
            ['knitwear-sport', 'بافت اسپورت زیپ نیمه استریت', 'Half-Zip Sport Knit Sweater', 1580000, 1390000, 'مشکی', 'نخ مرینوس و اکریلیک سبک', ['S'=>4,'M'=>6,'L'=>5,'XL'=>3], 1, 1, 'knitwear'],
            ['knitwear-minimal', 'پلیور بافت ظریف یقه گرد وایت', 'Minimal Fine Knit Pullover', 1480000, null, 'سفید شیری', 'پنبه بافت ظریف', ['S'=>4,'M'=>5,'L'=>4,'XL'=>2], 0, 0, 'knitwear'],
            ['knitwear-sport', 'بافت اورسایز راهبردی دو رنگ', 'Monochrome Oversize Knit', 1620000, null, 'مشکی و طوسی', 'کاموا پنبه ضد پرز', ['S'=>3,'M'=>4,'L'=>4,'XL'=>2], 1, 0, 'knitwear'],
            ['knitwear-minimal', 'بافت کراپ اسپورت استودیو', 'Studio Cropped Knit Top', 1290000, null, 'ذغالی', 'نخ بافت کشسان', ['S'=>2,'M'=>1,'L'=>0,'XL'=>0], 0, 0, 'knitwear'],
            // Shomiz (2)
            ['shomiz-linen', 'شومیز نخی مینیمال استودیو', 'Minimal Cotton Shomiz', 1180000, null, 'سفید خالص', 'نخ و لینن سبک تنفس‌پذیر', ['S'=>5,'M'=>7,'L'=>5,'XL'=>3], 1, 1, 'tshirt'],
            ['shomiz-daily', 'شومیز آستین‌دار روزمره کژوال', 'Daily Casual Button Shomiz', 1250000, 1090000, 'شیری', 'پوپلین پنبه‌ای لطیف', ['S'=>4,'M'=>6,'L'=>4,'XL'=>2], 1, 0, 'tshirt'],
        ];

        $photoSets = [
            'tshirt' => [
                'light' => [
                    ['/assets/images/products/wtee_39457678.jpg', '/assets/images/products/wtee_6786616.jpg', '/assets/images/products/wact_3_4998814.jpg'],
                    ['/assets/images/products/wtee_6786616.jpg', '/assets/images/products/wtee_39457678.jpg', '/assets/images/products/wact_2_11494755.jpg'],
                ],
                'dark' => [
                    ['/assets/images/products/sport_6550847.jpg', '/assets/images/products/sport_6550841.jpg', '/assets/images/products/p2_active_woman.jpg'],
                    ['/assets/images/products/sport_6550841.jpg', '/assets/images/products/sport_6550847.jpg', '/assets/images/products/p6_black_sweater.jpg'],
                ],
            ],
            'longsleeve' => [
                'light' => [
                    ['/assets/images/products/wact_1_20379141.jpg', '/assets/images/products/knit_7691251.jpg', '/assets/images/products/wact_3_4998814.jpg'],
                    ['/assets/images/products/knit_7691251.jpg', '/assets/images/products/wact_1_20379141.jpg', '/assets/images/products/turt_3746283.jpg'],
                ],
                'dark' => [
                    ['/assets/images/products/turt_11033796.jpg', '/assets/images/products/p6_black_sweater.jpg', '/assets/images/products/bhoodie_1_8346215.jpg'],
                    ['/assets/images/products/p6_black_sweater.jpg', '/assets/images/products/turt_11033796.jpg', '/assets/images/products/p4_black_hoodie.jpg'],
                ],
            ],
            'dors' => [
                'light' => [
                    ['/assets/images/products/p8_sweatpants.jpg', '/assets/images/products/p5_white_hoodie.jpg', '/assets/images/products/p9_tracksuit.jpg'],
                    ['/assets/images/products/p5_white_hoodie.jpg', '/assets/images/products/p7_white_hoodie2.jpg', '/assets/images/products/p8_sweatpants.jpg'],
                ],
                'dark' => [
                    ['/assets/images/products/p9_tracksuit.jpg', '/assets/images/products/p1_hoodie_gray.jpg', '/assets/images/products/p6_black_sweater.jpg'],
                    ['/assets/images/products/p6_black_sweater.jpg', '/assets/images/products/bhoodie_1_8346215.jpg', '/assets/images/products/p12_unsplash_tee.jpg'],
                ],
            ],
            'pants' => [
                'light' => [
                    ['/assets/images/products/p8_sweatpants.jpg', '/assets/images/products/p1_hoodie_gray.jpg', '/assets/images/products/p9_tracksuit.jpg'],
                ],
                'dark' => [
                    ['/assets/images/products/p1_hoodie_gray.jpg', '/assets/images/products/p9_tracksuit.jpg', '/assets/images/products/p8_sweatpants.jpg'],
                    ['/assets/images/products/p9_tracksuit.jpg', '/assets/images/products/p8_sweatpants.jpg', '/assets/images/products/wact_1_20379141.jpg'],
                ],
            ],
            'leggings' => [
                'light' => [
                    ['/assets/images/products/wact_3_4998814.jpg', '/assets/images/products/wact_2_11494755.jpg', '/assets/images/products/crop_5012078.jpg'],
                    ['/assets/images/products/crop_5012078.jpg', '/assets/images/products/wact_3_4998814.jpg', '/assets/images/products/crop_8483369.jpg'],
                ],
                'dark' => [
                    ['/assets/images/products/p2_active_woman.jpg', '/assets/images/products/leg_4534661.jpg', '/assets/images/products/leg_3822690.jpg'],
                    ['/assets/images/products/leg_4534661.jpg', '/assets/images/products/p2_active_woman.jpg', '/assets/images/products/leg_3822690.jpg'],
                    ['/assets/images/products/leg_3822690.jpg', '/assets/images/products/p2_active_woman.jpg', '/assets/images/products/leg_4534661.jpg'],
                ],
            ],
            'turtleneck' => [
                'light' => [
                    ['/assets/images/products/turt_3746283.jpg', '/assets/images/products/knit_7691251.jpg', '/assets/images/products/wact_1_20379141.jpg'],
                ],
                'dark' => [
                    ['/assets/images/products/turt_11033796.jpg', '/assets/images/products/p6_black_sweater.jpg', '/assets/images/products/turt_3746283.jpg'],
                ],
            ],
            'sets' => [
                'light' => [
                    ['/assets/images/products/crop_5012078.jpg', '/assets/images/products/wact_3_4998814.jpg', '/assets/images/products/wact_2_11494755.jpg'],
                    ['/assets/images/products/wact_3_4998814.jpg', '/assets/images/products/wact_2_11494755.jpg', '/assets/images/products/crop_5012078.jpg'],
                ],
                'dark' => [
                    ['/assets/images/products/p2_active_woman.jpg', '/assets/images/products/leg_3822690.jpg', '/assets/images/products/crop_8483369.jpg'],
                    ['/assets/images/products/p9_tracksuit.jpg', '/assets/images/products/p1_hoodie_gray.jpg', '/assets/images/products/p8_sweatpants.jpg'],
                    ['/assets/images/products/p1_hoodie_gray.jpg', '/assets/images/products/p9_tracksuit.jpg', '/assets/images/products/p6_black_sweater.jpg'],
                ],
            ],
            'hoodie' => [
                'light' => [
                    ['/assets/images/products/p5_white_hoodie.jpg', '/assets/images/products/p7_white_hoodie2.jpg', '/assets/images/products/p1_hoodie_gray.jpg'],
                ],
                'dark' => [
                    ['/assets/images/products/bhoodie_1_8346215.jpg', '/assets/images/products/bhoodie_2_3851283.jpg', '/assets/images/products/p6_black_sweater.jpg'],
                    ['/assets/images/products/p4_black_hoodie.jpg', '/assets/images/products/bhoodie_1_8346215.jpg', '/assets/images/products/p6_black_sweater.jpg'],
                    ['/assets/images/products/p12_unsplash_tee.jpg', '/assets/images/products/p1_hoodie_gray.jpg', '/assets/images/products/p9_tracksuit.jpg'],
                ],
            ],
            'crop' => [
                'light' => [
                    ['/assets/images/products/wact_3_4998814.jpg', '/assets/images/products/crop_5012078.jpg', '/assets/images/products/wact_2_11494755.jpg'],
                    ['/assets/images/products/wact_1_20379141.jpg', '/assets/images/products/wact_3_4998814.jpg', '/assets/images/products/crop_8483369.jpg'],
                ],
                'dark' => [
                    ['/assets/images/products/crop_5012078.jpg', '/assets/images/products/crop_8483369.jpg', '/assets/images/products/p2_active_woman.jpg'],
                    ['/assets/images/products/crop_8483369.jpg', '/assets/images/products/leg_3822690.jpg', '/assets/images/products/p2_active_woman.jpg'],
                ],
            ],
            'knitwear' => [
                'light' => [
                    ['/assets/images/products/knit_7691251.jpg', '/assets/images/products/turt_3746283.jpg', '/assets/images/products/p8_sweatpants.jpg'],
                ],
                'dark' => [
                    ['/assets/images/products/knit_7691251.jpg', '/assets/images/products/turt_11033796.jpg', '/assets/images/products/p6_black_sweater.jpg'],
                ],
            ],
        ];

        $idx = 1;
        foreach ($catalog as [$catSlug, $titleFa, $titleEn, $price, $discount, $colorFa, $fabric, $sizes, $isNew, $isFeatured, $type]) {
            $slug = 'll-' . $idx . '-' . slugify($titleEn);
            $sku = 'LL-' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
            $stock = calculateTotalStockFromSizes($sizes);

            $isLight = str_contains($colorFa, 'سفید') || str_contains($colorFa, 'شیری') || str_contains($colorFa, 'کرم');
            $toneKey = $isLight ? 'light' : 'dark';
            $pool = $photoSets[$type][$toneKey] ?? $photoSets['tshirt']['dark'];
            $chosen = $pool[$idx % count($pool)];

            $mainImgRel = $chosen[0];
            $gal2Rel    = $chosen[1];
            $gal3Rel    = $chosen[2];

            $discMode = 'permanent';
            $discStart = null;
            $discEnd = null;
            if ($discount !== null && in_array($idx, [1, 41], true)) {
                $discMode = 'hourly';
                $discStart = date('Y-m-d H:i:s');
                $discEnd = date('Y-m-d H:i:s', time() + 12 * 3600);
            } elseif ($discount !== null && in_array($idx, [19, 30], true)) {
                $discMode = 'daily';
                $discStart = date('Y-m-d H:i:s');
                $discEnd = date('Y-m-d H:i:s', time() + 3 * 86400);
            }

            $extraPalette = str_contains($colorFa, 'سفید') || str_contains($colorFa, 'کرم') || str_contains($colorFa, 'شیری')
                ? ['مشکی', 'طوسی روشن']
                : ['سفید خالص', 'ذغالی'];
            $colorsArr = array_values(array_unique(array_merge([$colorFa], $extraPalette)));

            $db->insert('products', [
                'category_id' => $catSlugToId[$catSlug] ?? 1,
                'title_fa' => $titleFa,
                'title_en' => $titleEn,
                'slug' => $slug,
                'sku' => $sku,
                'price' => $price,
                'discount_price' => $discount,
                'discount_mode' => $discMode,
                'discount_start_at' => $discStart,
                'discount_end_at' => $discEnd,
                'stock' => $stock,
                'sizes_json' => json_encode($sizes, JSON_UNESCAPED_UNICODE),
                'color_fa' => implode('، ', $colorsArr),
                'colors_json' => json_encode($colorsArr, JSON_UNESCAPED_UNICODE),
                'fabric' => $fabric,
                'description' => "{$titleFa} ({$titleEn}) از کلکسیون اختصاصی پوشاک زنانه لیدی‌لند. دوخته شده با {$fabric} با تن‌خور مدرن و راحت، مناسب استایل مینیمال و استفاده روزمره.",
                'main_image' => $mainImgRel,
                'gallery_json' => json_encode([$gal2Rel, $gal3Rel], JSON_UNESCAPED_UNICODE),
                'is_new' => $isNew,
                'is_featured' => $isFeatured,
                'is_active' => 1,
                'sales_count' => ($idx % 5) * 7 + 4,
            ]);
            $idx++;
        }

        // 5. Seed 2 sample orders & notifications so Admin Panel is immediately informative
        $orderId1 = $db->insert('orders', [
            'order_code' => 'LL-10421',
            'user_id' => $demoCustomerId,
            'customer_name' => 'سارا محمدی',
            'customer_mobile' => '09121112233',
            'province' => 'تهران',
            'city' => 'تهران',
            'address' => 'خیابان ولیعصر، بالاتر از پارک ساعی، پلاک ۲۴، واحد ۵',
            'postal_code' => '1511943811',
            'shipping_method' => 'intracity',
            'shipping_title' => 'ارسال داخل شهری (پیک)',
            'shipping_cost' => 80000,
            'subtotal' => 1580000,
            'total_amount' => 1660000,
            'customer_note' => 'لطفا بین ساعت ۱۴ تا ۱۸ ارسال شود و بسته کادویی مشکی داشته باشد.',
            'status' => 'processing',
            'payment_status' => 'paid',
        ]);
        $db->insert('order_items', [
            'order_id' => $orderId1,
            'product_id' => 1,
            'product_title' => 'تیشرت اورسایز مونوکروم اسنشیال',
            'size' => 'M',
            'color' => 'مشکی جت',
            'unit_price' => 590000,
            'quantity' => 1,
            'line_total' => 590000,
        ]);
        $db->insert('order_items', [
            'order_id' => $orderId1,
            'product_id' => 19,
            'product_title' => 'لگ فاق بلند مجسمه‌ای لیفت',
            'size' => 'M',
            'color' => 'مشکی مات',
            'unit_price' => 990000,
            'quantity' => 1,
            'line_total' => 990000,
        ]);

        $db->insert('notifications', [
            'type' => 'new_order',
            'title' => 'سفارش جدید #LL-10421 ثبت شد',
            'message' => 'سفارش سارا محمدی (09121112233) به مبلغ ۱,۶۶۰,۰۰۰ تومان با ارسال داخل شهری ثبت شد.',
            'reference_id' => $orderId1,
            'sms_sent' => 1,
            'is_read' => 0,
        ]);
        $db->insert('notifications', [
            'type' => 'out_of_stock',
            'title' => 'اتمام موجودی: بلوز فشاری کمپرس اسلیم',
            'message' => 'موجودی کالای LL-009 به صفر رسید و در سایت به صورت «ناموجود» نمایش داده می‌شود.',
            'reference_id' => 9,
            'sms_sent' => 1,
            'is_read' => 0,
        ]);
        $db->insert('notifications', [
            'type' => 'low_stock',
            'title' => 'هشدار کاهش موجودی: تیشرت لانگ اسلیت اسپورت',
            'message' => 'موجودی کالای LL-005 به ۲ عدد رسیده است.',
            'reference_id' => 5,
            'sms_sent' => 1,
            'is_read' => 0,
        ]);
    }

    private static function generateProductSvg(string $destPath, string $type, string $titleFa, string $subtitle, string $meta, string $viewLabel, int $variant): void
    {
        if (str_contains($meta, 'سفید') || str_contains($meta, 'شیری') || str_contains($meta, 'کرم')) {
            $gradTop = '#FBFBFB';
            $gradBot = '#EAEAEA';
            $stroke  = '#D4D4D8';
            $seam    = '#C4C4C9';
        } elseif (str_contains($meta, 'طوسی') || str_contains($meta, 'ذغالی')) {
            $gradTop = '#4B4B52';
            $gradBot = '#2B2B30';
            $stroke  = '#1F1F23';
            $seam    = '#63636B';
        } else {
            $gradTop = '#1E1E22';
            $gradBot = '#0A0A0C';
            $stroke  = '#000000';
            $seam    = '#3A3A42';
        }

        $silhouette = self::garmentPath($type, 'url(#fabricGrad)', $stroke, $seam, $variant);

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 1000" width="800" height="1000">
  <defs>
    <linearGradient id="fabricGrad" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="{$gradTop}"/>
      <stop offset="100%" stop-color="{$gradBot}"/>
    </linearGradient>
    <radialGradient id="floorShadow" cx="50%" cy="50%" r="50%">
      <stop offset="0%" stop-color="#000000" stop-opacity="0.13"/>
      <stop offset="100%" stop-color="#000000" stop-opacity="0"/>
    </radialGradient>
    <filter id="softDrop" x="-15%" y="-10%" width="130%" height="125%">
      <feDropShadow dx="0" dy="18" stdDeviation="16" flood-color="#000000" flood-opacity="0.09"/>
    </filter>
  </defs>
  <rect width="800" height="1000" fill="#FFFFFF"/>
  <ellipse cx="400" cy="875" rx="185" ry="24" fill="url(#floorShadow)"/>
  <g filter="url(#softDrop)" transform="translate(0, 36)">
    {$silhouette}
  </g>
</svg>
SVG;
        file_put_contents($destPath, $svg);
    }

    private static function garmentPath(string $type, string $fill, string $stroke, string $seam, int $variant): string
    {
        if ($variant === 3) {
            return <<<SVG
<rect x="190" y="190" width="420" height="520" rx="14" fill="{$fill}" stroke="{$stroke}" stroke-width="2"/>
<path d="M230 260 L570 260 M230 330 L570 330 M230 400 L570 400 M230 470 L570 470 M230 540 L570 540 M230 610 L570 610" stroke="{$seam}" stroke-opacity="0.35" stroke-width="1.2"/>
<path d="M280 220 L280 680 M360 220 L360 680 M440 220 L440 680 M520 220 L520 680" stroke="{$seam}" stroke-opacity="0.25" stroke-width="1.2"/>
<circle cx="400" cy="450" r="95" fill="none" stroke="{$seam}" stroke-width="1.5" stroke-dasharray="5 5"/>
SVG;
        }

        $backNote = $variant === 2 ? '<path d="M350 185 L450 185" stroke="' . $seam . '" stroke-width="2" stroke-linecap="round"/>' : '';

        return match ($type) {
            'tshirt' => <<<SVG
<path d="M268 185 L344 162 Q400 202 456 162 L532 185 L635 288 L572 355 L522 308 L522 705 Q400 715 278 705 L278 308 L228 355 L165 288 Z" fill="{$fill}" stroke="{$stroke}" stroke-width="2" stroke-linejoin="round"/>
<path d="M346 164 Q400 218 454 164" fill="none" stroke="{$seam}" stroke-width="3"/>
<path d="M278 688 L522 688" fill="none" stroke="{$seam}" stroke-width="1.4" stroke-dasharray="4 4"/>
{$backNote}
SVG,
            'longsleeve', 'turtleneck' => <<<SVG
<path d="M292 172 L352 150 Q400 186 448 150 L508 172 L658 492 L598 522 L512 316 L512 700 Q400 710 288 700 L288 316 L202 522 L142 492 Z" fill="{$fill}" stroke="{$stroke}" stroke-width="2" stroke-linejoin="round"/>
<path d="M288 682 L512 682" fill="none" stroke="{$seam}" stroke-width="1.5"/>
{$backNote}
SVG . ($type === 'turtleneck' ? '<path d="M352 152 L352 110 Q400 104 448 110 L448 152 Q400 170 352 152 Z" fill="' . $fill . '" stroke="' . $stroke . '" stroke-width="2"/>' : '<path d="M352 152 Q400 198 448 152" fill="none" stroke="' . $seam . '" stroke-width="2.5"/>'),
            'dors', 'knitwear' => <<<SVG
<path d="M276 176 L346 154 Q400 196 454 154 L524 176 L656 508 L592 534 L516 328 L516 704 L284 704 L284 328 L208 534 L144 508 Z" fill="{$fill}" stroke="{$stroke}" stroke-width="2" stroke-linejoin="round"/>
<rect x="284" y="668" width="232" height="36" fill="none" stroke="{$seam}" stroke-width="1.8"/>
<path d="M346 156 Q400 206 454 156" fill="none" stroke="{$seam}" stroke-width="2.5"/>
{$backNote}
SVG,
            'hoodie' => <<<SVG
<path d="M322 118 Q400 72 478 118 L518 176 L656 508 L592 534 L518 332 L518 708 L282 708 L282 332 L208 534 L144 508 L282 176 Z" fill="{$fill}" stroke="{$stroke}" stroke-width="2" stroke-linejoin="round"/>
<path d="M332 135 Q400 185 468 135" fill="none" stroke="{$seam}" stroke-width="2"/>
<path d="M328 518 L472 518 L496 632 L304 632 Z" fill="none" stroke="{$seam}" stroke-width="1.8"/>
<rect x="282" y="672" width="236" height="36" fill="none" stroke="{$seam}" stroke-width="1.6"/>
{$backNote}
SVG,
            'pants' => <<<SVG
<path d="M272 148 Q400 160 528 148 L566 742 L442 742 L400 398 L358 742 L234 742 Z" fill="{$fill}" stroke="{$stroke}" stroke-width="2" stroke-linejoin="round"/>
<path d="M274 188 Q400 198 526 188" fill="none" stroke="{$seam}" stroke-width="2"/>
<path d="M400 160 L400 295" fill="none" stroke="{$seam}" stroke-width="1.6"/>
SVG,
            'leggings' => <<<SVG
<path d="M286 148 Q400 156 514 148 L532 752 L444 752 L400 382 L356 752 L268 752 Z" fill="{$fill}" stroke="{$stroke}" stroke-width="2" stroke-linejoin="round"/>
<path d="M288 214 Q400 224 512 214" fill="none" stroke="{$seam}" stroke-width="2"/>
<path d="M400 155 L400 290" fill="none" stroke="{$seam}" stroke-width="1.4"/>
SVG,
            'crop' => <<<SVG
<path d="M292 210 L342 210 L348 282 Q400 315 452 282 L458 210 L508 210 L534 480 Q400 492 266 480 Z" fill="{$fill}" stroke="{$stroke}" stroke-width="2" stroke-linejoin="round"/>
<path d="M270 444 Q400 456 530 444" fill="none" stroke="{$seam}" stroke-width="2"/>
SVG,
            'sets' => <<<SVG
<path d="M306 130 L348 130 L354 186 Q400 210 446 186 L452 130 L494 130 L512 346 Q400 356 288 346 Z" fill="{$fill}" stroke="{$stroke}" stroke-width="2" stroke-linejoin="round"/>
<path d="M294 382 Q400 390 506 382 L524 754 L436 754 L400 508 L364 754 L276 754 Z" fill="{$fill}" stroke="{$stroke}" stroke-width="2" stroke-linejoin="round"/>
<path d="M296 426 Q400 434 504 426" fill="none" stroke="{$seam}" stroke-width="1.8"/>
SVG,
            default => <<<SVG
<rect x="275" y="175" width="250" height="475" rx="18" fill="{$fill}" stroke="{$stroke}" stroke-width="2"/>
SVG,
        };
    }
}
