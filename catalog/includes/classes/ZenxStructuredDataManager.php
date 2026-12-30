<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
/**
 * zenX Structured Data: builds schema.org JSON-LD for the current page.
 *
 * Emits Product+Offer, BreadcrumbList, Organization, LocalBusiness,
 * FAQPage, Review/AggregateRating and WebSite SearchAction, each behind
 * its own Tools > Structured Data toggle. Nothing is invented: reviews
 * come from approved store reviews, FAQ from admin-entered lines, and
 * Call-for-Price / MAP-hidden prices are never exposed.
 */
class ZenxStructuredDataManager
{
    public static function setting(string $key, string $default = ''): string
    {
        if (defined($key)) return (string)constant($key);
        // Dual-read: pre-rename stores keep the legacy JNS_ configuration
        // key (settings/data preserved); fresh installs use ZENX_.
        if (strpos($key, 'ZENX_') === 0) {
            $legacy = 'JNS_' . substr($key, 5);
            if (defined($legacy)) return (string)constant($legacy);
        }
        return $default;
    }

    public static function enabled(string $key): bool
    {
        return self::setting($key, '1') === '1';
    }

    public static function render(): string
    {
        if (!self::enabled('ZENX_SD_ENABLED')) {
            return '';
        }
        $page = (string)($_GET['main_page'] ?? 'index');
        $graph = [];

        $isHome = $page === 'index'
            && empty($_GET['cPath']) && empty($_GET['manufacturers_id'])
            && empty($_GET['keyword']) && empty($_GET['typefilter']);
        $isContact = $page === 'contact_us';

        if ($isHome || $isContact) {
            if (self::enabled('ZENX_SD_ORGANIZATION')) {
                $graph[] = self::organization();
            }
            if (self::enabled('ZENX_SD_LOCAL_BUSINESS')) {
                $graph[] = self::localBusiness();
            }
            if ($isHome && self::enabled('ZENX_SD_WEBSITE_SEARCH')) {
                $graph[] = self::webSite();
            }
        }

        if ($page === 'product_info' && !empty($_GET['products_id'])) {
            $product = self::product((int)$_GET['products_id']);
            if ($product !== null) {
                if (self::enabled('ZENX_SD_PRODUCT')) {
                    $graph[] = $product['schema'];
                }
                if (self::enabled('ZENX_SD_BREADCRUMB')) {
                    $crumbs = self::breadcrumb($product['category_id'], $product['name'], $product['url']);
                    if ($crumbs !== null) {
                        $graph[] = $crumbs;
                    }
                }
            }
        } elseif ($page === 'index' && !empty($_GET['cPath'])) {
            if (self::enabled('ZENX_SD_BREADCRUMB')) {
                $parts = explode('_', (string)$_GET['cPath']);
                $crumbs = self::breadcrumb((int)end($parts));
                if ($crumbs !== null) {
                    $graph[] = $crumbs;
                }
            }
        } elseif ($page === 'index' && !empty($_GET['manufacturers_id'])) {
            if (self::enabled('ZENX_SD_BREADCRUMB')) {
                $crumbs = self::manufacturerBreadcrumb((int)$_GET['manufacturers_id']);
                if ($crumbs !== null) {
                    $graph[] = $crumbs;
                }
            }
        }

        if (self::enabled('ZENX_SD_FAQ')) {
            $faqPages = array_filter(array_map('trim', explode(',', self::setting('ZENX_SD_FAQ_PAGES', 'index,contact_us'))));
            if (in_array($page, $faqPages, true) && ($page !== 'index' || $isHome)) {
                $faq = self::faq();
                if ($faq !== null) {
                    $graph[] = $faq;
                }
            }
        }

        $graph = array_values(array_filter($graph));
        if ($graph === []) {
            return '';
        }
        $payload = count($graph) === 1
            ? array_merge(['@context' => 'https://schema.org'], $graph[0])
            : ['@context' => 'https://schema.org', '@graph' => $graph];
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return '';
        }
        // Never let content break out of the script tag.
        $json = str_replace('</', '<\\/', $json);
        return '<script type="application/ld+json">' . $json . '</script>' . "\n";
    }

    // ---------- identity ----------

    public static function businessName(): string
    {
        $name = trim(self::setting('ZENX_SD_BUSINESS_NAME'));
        if ($name === '') {
            $name = defined('STORE_NAME') ? (string)STORE_NAME : '';
            $name = trim((string)preg_replace('/\s*\((STAGING|TEST|DEV)\)\s*$/i', '', $name));
        }
        return $name;
    }

    public static function homeUrl(): string
    {
        $base = defined('HTTPS_SERVER') ? HTTPS_SERVER : (defined('HTTP_SERVER') ? HTTP_SERVER : '');
        $path = defined('DIR_WS_CATALOG') ? DIR_WS_CATALOG : '/';
        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }

    public static function absoluteUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '' || preg_match('#^https?://#i', $url)) {
            return $url;
        }
        return self::homeUrl() . ltrim($url, '/');
    }

    protected static function lines(string $key): array
    {
        $raw = self::setting($key);
        if (trim($raw) === '') {
            return [];
        }
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw))));
    }

    protected static function address(): ?array
    {
        $street = trim(self::setting('ZENX_SD_STREET'));
        $city = trim(self::setting('ZENX_SD_CITY'));
        if ($street === '' && $city === '') {
            return null;
        }
        $address = ['@type' => 'PostalAddress'];
        if ($street !== '') {
            $address['streetAddress'] = $street;
        }
        if ($city !== '') {
            $address['addressLocality'] = $city;
        }
        if (trim(self::setting('ZENX_SD_REGION')) !== '') {
            $address['addressRegion'] = trim(self::setting('ZENX_SD_REGION'));
        }
        if (trim(self::setting('ZENX_SD_POSTAL')) !== '') {
            $address['postalCode'] = trim(self::setting('ZENX_SD_POSTAL'));
        }
        $address['addressCountry'] = trim(self::setting('ZENX_SD_COUNTRY', 'US')) ?: 'US';
        return $address;
    }

    protected static function organization(): array
    {
        $org = [
            '@type' => 'Organization',
            '@id' => self::homeUrl() . '#organization',
            'name' => self::businessName(),
            'url' => self::homeUrl(),
        ];
        $logo = self::absoluteUrl(self::setting('ZENX_SD_LOGO_URL'));
        if ($logo !== '') {
            $org['logo'] = $logo;
        }
        $sameAs = self::lines('ZENX_SD_SAME_AS');
        if ($sameAs !== []) {
            $org['sameAs'] = $sameAs;
        }
        $phone = trim(self::setting('ZENX_SD_PHONE'));
        $email = trim(self::setting('ZENX_SD_EMAIL'));
        if ($phone !== '' || $email !== '') {
            $contact = ['@type' => 'ContactPoint', 'contactType' => 'customer service'];
            if ($phone !== '') {
                $contact['telephone'] = $phone;
            }
            if ($email !== '') {
                $contact['email'] = $email;
            }
            $org['contactPoint'] = $contact;
        }
        $address = self::address();
        if ($address !== null) {
            $org['address'] = $address;
        }
        return $org;
    }

    protected static function localBusiness(): array
    {
        $type = trim(self::setting('ZENX_SD_BUSINESS_TYPE', 'LocalBusiness'));
        $allowed = ['LocalBusiness', 'Store', 'HomeAndConstructionBusiness', 'HardwareStore',
            'FurnitureStore', 'GeneralContractor', 'ProfessionalService'];
        if (!in_array($type, $allowed, true)) {
            $type = 'LocalBusiness';
        }
        $biz = [
            '@type' => $type,
            '@id' => self::homeUrl() . '#localbusiness',
            'name' => self::businessName(),
            'url' => self::homeUrl(),
            'parentOrganization' => ['@id' => self::homeUrl() . '#organization'],
        ];
        $logo = self::absoluteUrl(self::setting('ZENX_SD_LOGO_URL'));
        if ($logo !== '') {
            $biz['logo'] = $logo;
            $biz['image'] = $logo;
        }
        if (trim(self::setting('ZENX_SD_PHONE')) !== '') {
            $biz['telephone'] = trim(self::setting('ZENX_SD_PHONE'));
        }
        if (trim(self::setting('ZENX_SD_EMAIL')) !== '') {
            $biz['email'] = trim(self::setting('ZENX_SD_EMAIL'));
        }
        $address = self::address();
        if ($address !== null) {
            $biz['address'] = $address;
        }
        $lat = trim(self::setting('ZENX_SD_GEO_LAT'));
        $lng = trim(self::setting('ZENX_SD_GEO_LNG'));
        if (is_numeric($lat) && is_numeric($lng)) {
            $biz['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float)$lat, 'longitude' => (float)$lng];
        }
        $hours = self::lines('ZENX_SD_OPENING_HOURS');
        if ($hours !== []) {
            $biz['openingHours'] = $hours;
        }
        if (trim(self::setting('ZENX_SD_PRICE_RANGE')) !== '') {
            $biz['priceRange'] = trim(self::setting('ZENX_SD_PRICE_RANGE'));
        }
        $areas = self::lines('ZENX_SD_AREA_SERVED');
        if ($areas !== []) {
            $biz['areaServed'] = $areas;
        }
        $sameAs = self::lines('ZENX_SD_SAME_AS');
        if ($sameAs !== []) {
            $biz['sameAs'] = $sameAs;
        }
        return $biz;
    }

    protected static function webSite(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => self::homeUrl() . '#website',
            'name' => self::businessName(),
            'url' => self::homeUrl(),
            'publisher' => ['@id' => self::homeUrl() . '#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => self::homeUrl() . 'index.php?main_page=advanced_search_result&keyword={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    // ---------- FAQ ----------

    protected static function faq(): ?array
    {
        $items = [];
        foreach (self::lines('ZENX_SD_FAQ_ITEMS') as $line) {
            $parts = explode('|', $line, 2);
            if (count($parts) !== 2) {
                continue;
            }
            $q = trim($parts[0]);
            $a = trim($parts[1]);
            if ($q === '' || $a === '') {
                continue;
            }
            $items[] = [
                '@type' => 'Question',
                'name' => $q,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a],
            ];
        }
        if ($items === []) {
            return null;
        }
        return ['@type' => 'FAQPage', 'mainEntity' => $items];
    }

    // ---------- breadcrumb ----------

    protected static function categoryPath(int $categoryId): array
    {
        global $db;
        $languageId = (int)($_SESSION['languages_id'] ?? 1);
        $path = [];
        $guard = 0;
        while ($categoryId > 0 && $guard++ < 20) {
            $row = $db->Execute(
                "SELECT c.parent_id, cd.categories_name FROM " . TABLE_CATEGORIES . " c"
                . " JOIN " . TABLE_CATEGORIES_DESCRIPTION . " cd"
                . " ON cd.categories_id = c.categories_id AND cd.language_id = " . $languageId
                . " WHERE c.categories_id = " . $categoryId . " LIMIT 1"
            );
            if ($row->EOF) {
                break;
            }
            array_unshift($path, ['id' => $categoryId, 'name' => self::cleanText((string)$row->fields['categories_name'])]);
            $categoryId = (int)$row->fields['parent_id'];
        }
        return $path;
    }

    protected static function breadcrumb(int $categoryId, string $leafName = '', string $leafUrl = ''): ?array
    {
        $items = [[
            '@type' => 'ListItem',
            'position' => 1,
            'name' => 'Home',
            'item' => self::homeUrl(),
        ]];
        $path = $categoryId > 0 ? self::categoryPath($categoryId) : [];
        $ids = [];
        foreach ($path as $node) {
            $ids[] = $node['id'];
            $items[] = [
                '@type' => 'ListItem',
                'position' => count($items) + 1,
                'name' => $node['name'],
                'item' => zen_href_link('index', 'cPath=' . implode('_', $ids), 'SSL', false),
            ];
        }
        if ($leafName !== '') {
            $item = [
                '@type' => 'ListItem',
                'position' => count($items) + 1,
                'name' => $leafName,
            ];
            if ($leafUrl !== '') {
                $item['item'] = $leafUrl;
            }
            $items[] = $item;
        }
        if (count($items) < 2) {
            return null;
        }
        return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    protected static function manufacturerBreadcrumb(int $manufacturersId): ?array
    {
        global $db;
        $row = $db->Execute(
            "SELECT manufacturers_name FROM " . TABLE_MANUFACTURERS
            . " WHERE manufacturers_id = " . $manufacturersId . " LIMIT 1"
        );
        if ($row->EOF) {
            return null;
        }
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => self::homeUrl()],
                ['@type' => 'ListItem', 'position' => 2,
                    'name' => self::cleanText((string)$row->fields['manufacturers_name']),
                    'item' => zen_href_link('index', 'manufacturers_id=' . $manufacturersId, 'SSL', false)],
            ],
        ];
    }

    // ---------- product ----------

    /**
     * Identifier for schema sku/mpn: Google requires no whitespace in sku
     * and recommends ASCII. Whitespace runs become a single hyphen and
     * control characters are dropped; everything else is preserved so the
     * identifier still reads as the model number.
     */
    public static function cleanIdentifier(string $value): string
    {
        $value = html_entity_decode(trim($value), ENT_QUOTES, 'UTF-8');
        $value = (string)preg_replace('/[\x00-\x1F\x7F]/u', '', $value);
        $value = (string)preg_replace('/\s+/u', '-', $value);
        return trim($value, '-');
    }

    public static function cleanText(string $text, int $max = 5000): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8');
        $text = trim((string)preg_replace('/\s+/u', ' ', $text));
        if (mb_strlen($text) > $max) {
            $text = rtrim(mb_substr($text, 0, $max - 1)) . '…';
        }
        return $text;
    }

    private static function productColumn(string $column, string $alias, string $default): string
    {
        global $db;
        static $cache = [];
        if (!isset($cache[$column])) {
            $r = $db->Execute("SHOW COLUMNS FROM " . TABLE_PRODUCTS . " LIKE '" . zen_db_input($column) . "'");
            $cache[$column] = !$r->EOF;
        }
        return $cache[$column] ? 'p.' . $column : $default . ' AS ' . $alias;
    }

    protected static function product(int $productsId): ?array
    {
        global $db;
        $languageId = (int)($_SESSION['languages_id'] ?? 1);
        $row = $db->Execute(
            "SELECT p.products_model, " . self::productColumn('products_mpn', 'products_mpn', "''")
            . ", " . self::productColumn('products_barcode', 'products_barcode', "''") . ", p.products_image,"
            . " p.products_price, p.products_quantity, p.master_categories_id,"
            . " p.product_is_call, p.product_is_free, "
            . self::productColumn('map_enabled', 'map_enabled', '0') . ", "
            . self::productColumn('map_price', 'map_price', '0') . ","
            . " pd.products_name, pd.products_description, m.manufacturers_name,"
            . " s.specials_new_products_price, s.expires_date AS special_expires"
            . " FROM " . TABLE_PRODUCTS . " p"
            . " JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd"
            . " ON pd.products_id = p.products_id AND pd.language_id = " . $languageId
            . " LEFT JOIN " . TABLE_MANUFACTURERS . " m ON m.manufacturers_id = p.manufacturers_id"
            . " LEFT JOIN " . TABLE_SPECIALS . " s ON s.products_id = p.products_id AND s.status = 1"
            . " AND (s.expires_date IS NULL OR s.expires_date = '0001-01-01 00:00:00' OR s.expires_date > NOW())"
            . " AND (s.specials_date_available IS NULL OR s.specials_date_available = '0001-01-01 00:00:00' OR s.specials_date_available <= NOW())"
            . " WHERE p.products_id = " . $productsId . " AND p.products_status = 1 LIMIT 1"
        );
        if ($row->EOF) {
            return null;
        }
        $f = $row->fields;
        $name = self::cleanText((string)$f['products_name'], 300);
        $url = zen_href_link('product_info', 'products_id=' . $productsId, 'SSL', false);

        $schema = [
            '@type' => 'Product',
            '@id' => $url . '#product',
            'name' => $name,
            'url' => $url,
        ];
        $description = self::cleanText((string)($f['products_description'] ?? ''));
        if ($description !== '') {
            $schema['description'] = $description;
        }
        if (!empty($f['products_image'])) {
            $schema['image'] = self::absoluteUrl('images/' . ltrim((string)$f['products_image'], '/'));
        }
        // Google Merchant listings reject a sku containing whitespace
        // ("Invalid value in field \"sku\""); model numbers legitimately
        // contain spaces (e.g. "ECO 399-4G"), so the schema identifier
        // joins words with hyphens. Stored model/MPN data is untouched.
        $sku = self::cleanIdentifier((string)($f['products_model'] ?? ''));
        if ($sku !== '') {
            $schema['sku'] = $sku;
        }
        $mpn = self::cleanIdentifier((string)($f['products_mpn'] ?? ''));
        if ($mpn !== '') {
            $schema['mpn'] = $mpn;
        }
        $barcode = preg_replace('/\D/', '', (string)($f['products_barcode'] ?? ''));
        if (in_array(strlen($barcode), [8, 12, 13, 14], true)) {
            $schema['gtin' . strlen($barcode)] = $barcode;
        }
        if (!empty($f['manufacturers_name'])) {
            $schema['brand'] = ['@type' => 'Brand', 'name' => self::cleanText((string)$f['manufacturers_name'], 200)];
        }
        $categoryId = (int)($f['master_categories_id'] ?? 0);
        if ($categoryId > 0) {
            $path = self::categoryPath($categoryId);
            if ($path !== []) {
                $schema['category'] = implode(' > ', array_column($path, 'name'));
            }
        }

        // Offer: never expose a Call-for-Price or MAP-hidden price.
        $isCall = (int)($f['product_is_call'] ?? 0) === 1;
        $mapEnabled = (int)($f['map_enabled'] ?? 0) === 1;
        $price = null;
        $priceEnd = null;
        if (!$isCall) {
            if ($mapEnabled) {
                $price = (float)($f['map_price'] ?? 0) > 0 ? (float)$f['map_price'] : null;
            } else {
                // Specials-table price and/or SaleMaker category-sale price,
                // matching what the storefront displays.
                [$price, $priceEnd] = self::effectivePrice($f);
            }
        }
        if ($price !== null && $price > 0) {
            $qty = (float)($f['products_quantity'] ?? 0);
            $availability = $qty > 0
                ? 'https://schema.org/InStock'
                : 'https://schema.org/' . self::qty0Availability();
            $offer = [
                '@type' => 'Offer',
                'url' => $url,
                'priceCurrency' => defined('DEFAULT_CURRENCY') ? DEFAULT_CURRENCY : 'USD',
                'price' => number_format($price, 2, '.', ''),
                'availability' => $availability,
                'itemCondition' => 'https://schema.org/NewCondition',
                'seller' => ['@id' => self::homeUrl() . '#organization'],
            ];
            $validDays = max(1, min(365, (int)self::setting('ZENX_SD_PRICE_VALID_DAYS', '30')));
            $offer['priceValidUntil'] = $priceEnd !== null
                ? $priceEnd
                : date('Y-m-d', strtotime('+' . $validDays . ' days'));
            $schema['offers'] = $offer;
        }

        if (self::enabled('ZENX_SD_REVIEW')) {
            $reviews = self::reviews($productsId, $languageId);
            if ($reviews !== null) {
                $schema['aggregateRating'] = $reviews['aggregate'];
                if ($reviews['items'] !== []) {
                    $schema['review'] = $reviews['items'];
                }
            }
        }

        return ['schema' => $schema, 'name' => $name, 'url' => $url, 'category_id' => $categoryId];
    }

    /**
     * Storefront display price for the Offer: specials-table price and/or
     * SaleMaker category-sale price, with the same deduction-type /
     * specials-condition logic as core zen_get_products_special_price().
     * Returns [price, governingEndDate|null]; the end date (Y-m-d) is when
     * the governing cut stops, for priceValidUntil. Only a real cut below
     * the base price replaces it, matching the template display.
     */
    protected static function effectivePrice(array $f): array
    {
        global $db;
        $price = (float)($f['products_price'] ?? 0);
        $special = isset($f['specials_new_products_price']) && $f['specials_new_products_price'] !== null
            && (float)$f['specials_new_products_price'] > 0
            ? (float)$f['specials_new_products_price'] : null;
        $specialEnd = (!empty($f['special_expires']) && strpos((string)$f['special_expires'], '0001') !== 0)
            ? date('Y-m-d', strtotime((string)$f['special_expires'])) : null;

        // Gift vouchers never take a sale deduction (core rule).
        if (strpos((string)($f['products_model'] ?? ''), 'GIFT') === 0) {
            return ($special !== null && $special < $price) ? [$special, $specialEnd] : [$price, null];
        }

        $sale = null;
        $categoryId = (int)($f['master_categories_id'] ?? 0);
        if ($categoryId > 0 && defined('TABLE_SALEMAKER_SALES') && isset($db)) {
            // Matching mirrors core zen_get_sale_for_category_and_price().
            $result = $db->Execute(
                "SELECT sale_specials_condition, sale_deduction_value, sale_deduction_type, sale_date_end"
                . " FROM " . TABLE_SALEMAKER_SALES
                . " WHERE sale_categories_all LIKE '%," . $categoryId . ",%'"
                . " AND sale_status = 1"
                . " AND (sale_date_start <= now() OR sale_date_start <= '0001-01-01')"
                . " AND (sale_date_end >= now() OR sale_date_end <= '0001-01-01')"
                . " AND (sale_pricerange_from <= '" . $price . "' OR sale_pricerange_from = 0)"
                . " AND (sale_pricerange_to >= '" . $price . "' OR sale_pricerange_to = 0)",
                1, true, 1800
            );
            if (!$result->EOF && $result->fields) {
                $sale = $result->fields;
            }
        }
        if ($sale === null) {
            return ($special !== null && $special < $price) ? [$special, $specialEnd] : [$price, null];
        }

        $tmp = $special !== null ? $special : $price;
        switch ((int)$sale['sale_deduction_type']) {
            case 0: // amount off
                $saleProduct = $price - (float)$sale['sale_deduction_value'];
                $saleSpecial = $tmp - (float)$sale['sale_deduction_value'];
                break;
            case 1: // percent off
                $saleProduct = $price - ($price * (float)$sale['sale_deduction_value'] / 100);
                $saleSpecial = $tmp - ($tmp * (float)$sale['sale_deduction_value'] / 100);
                break;
            case 2: // new price
                $saleProduct = (float)$sale['sale_deduction_value'];
                $saleSpecial = (float)$sale['sale_deduction_value'];
                break;
            default:
                return ($special !== null && $special < $price) ? [$special, $specialEnd] : [$price, null];
        }
        if ($saleProduct < 0) {
            $saleProduct = 0;
        }
        if ($saleSpecial < 0) {
            $saleSpecial = 0;
        }
        $saleEnd = (!empty($sale['sale_date_end']) && strpos((string)$sale['sale_date_end'], '0001') !== 0)
            ? date('Y-m-d', strtotime((string)$sale['sale_date_end'])) : null;

        if ($special === null) {
            $effective = $saleProduct;
            $end = $saleEnd;
        } else {
            switch ((int)$sale['sale_specials_condition']) {
                case 0: // sale replaces the special
                    $effective = $saleProduct;
                    $end = $saleEnd;
                    break;
                case 2: // deduction applied to the special; nearest end governs
                    $effective = $saleSpecial;
                    $ends = array_filter([$specialEnd, $saleEnd]);
                    $end = $ends ? min($ends) : null;
                    break;
                case 1: // no sale when a special exists
                default:
                    $effective = $special;
                    $end = $specialEnd;
                    break;
            }
        }
        return ($effective < $price) ? [$effective, $end] : [$price, null];
    }

    protected static function qty0Availability(): string
    {
        $value = trim(self::setting('ZENX_SD_QTY0_AVAILABILITY', 'InStock'));
        return in_array($value, ['InStock', 'OutOfStock', 'PreOrder', 'BackOrder'], true) ? $value : 'InStock';
    }

    protected static function reviews(int $productsId, int $languageId): ?array
    {
        global $db;
        if (!defined('TABLE_REVIEWS') || !defined('TABLE_REVIEWS_DESCRIPTION')) {
            return null;
        }
        $agg = $db->Execute(
            "SELECT COUNT(*) AS cnt, AVG(reviews_rating) AS avg_rating FROM " . TABLE_REVIEWS
            . " WHERE products_id = " . $productsId . " AND status = 1"
        );
        if ($agg->EOF || (int)$agg->fields['cnt'] < 1) {
            return null;
        }
        $limit = max(1, min(20, (int)self::setting('ZENX_SD_REVIEW_LIMIT', '5')));
        $rows = $db->Execute(
            "SELECT r.customers_name, r.reviews_rating, r.date_added, rd.reviews_text"
            . " FROM " . TABLE_REVIEWS . " r"
            . " JOIN " . TABLE_REVIEWS_DESCRIPTION . " rd"
            . " ON rd.reviews_id = r.reviews_id AND rd.languages_id = " . $languageId
            . " WHERE r.products_id = " . $productsId . " AND r.status = 1"
            . " ORDER BY r.date_added DESC LIMIT " . $limit
        );
        $items = [];
        while (!$rows->EOF) {
            $text = self::cleanText((string)($rows->fields['reviews_text'] ?? ''), 2000);
            $review = [
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => self::cleanText((string)$rows->fields['customers_name'], 100)],
                'datePublished' => date('Y-m-d', strtotime((string)$rows->fields['date_added'])),
                'reviewRating' => [
                    '@type' => 'Rating',
                    'ratingValue' => (string)(int)$rows->fields['reviews_rating'],
                    'bestRating' => '5',
                    'worstRating' => '1',
                ],
            ];
            if ($text !== '') {
                $review['reviewBody'] = $text;
            }
            $items[] = $review;
            $rows->MoveNext();
        }
        return [
            'aggregate' => [
                '@type' => 'AggregateRating',
                'ratingValue' => number_format((float)$agg->fields['avg_rating'], 1, '.', ''),
                'reviewCount' => (int)$agg->fields['cnt'],
                'bestRating' => '5',
                'worstRating' => '1',
            ],
            'items' => $items,
        ];
    }
}
