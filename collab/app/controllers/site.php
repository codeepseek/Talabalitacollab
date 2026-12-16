<?php
declare(strict_types=1);

/* =========================================================================
 | Helpers
 * ====================================================================== */

function site_categories(): array
{
    return db()->query(
        "SELECT c.*,
                (SELECT COUNT(*) FROM va_profiles p WHERE p.category_id = c.id AND p.status = 'approved') AS va_count
         FROM categories c
         ORDER BY c.sort_order ASC, c.name ASC"
    )->fetchAll();
}

function site_skills(): array
{
    return db()->query(
        "SELECT s.id, s.name, COUNT(DISTINCT p.id) AS va_count
         FROM skills s
         JOIN profile_skills ps ON ps.skill_id = s.id
         JOIN va_profiles p ON p.id = ps.profile_id AND p.status = 'approved'
         GROUP BY s.id, s.name
         ORDER BY s.name ASC"
    )->fetchAll();
}

function hydrate_va_ratings(array $profiles): array
{
    if (!$profiles) {
        return [];
    }

    $ids = array_map(static fn ($profile) => (int) $profile['id'], $profiles);
    $in = implode(',', array_fill(0, count($ids), '?'));

    $stmt = db()->prepare(
        "SELECT profile_id, AVG(rating) AS rating_avg, COUNT(*) AS rating_count
         FROM testimonials
         WHERE status = 'approved' AND profile_id IN ($in)
         GROUP BY profile_id"
    );
    $stmt->execute($ids);

    $ratings = [];
    foreach ($stmt->fetchAll() as $row) {
        $ratings[(int) $row['profile_id']] = $row;
    }

    foreach ($profiles as &$profile) {
        $rating = $ratings[(int) $profile['id']] ?? null;
        $profile['rating_avg'] = $rating ? (float) $rating['rating_avg'] : 0.0;
        $profile['rating_count'] = $rating ? (int) $rating['rating_count'] : 0;
    }
    unset($profile);

    return $profiles;
}

function hydrate_va_cards(array $profiles, int $skillLimit = 3): array
{
    if (!$profiles) {
        return [];
    }

    $ids = array_map(static fn ($p) => (int) $p['id'], $profiles);
    $in = implode(',', array_fill(0, count($ids), '?'));

    $stmt = db()->prepare(
        "SELECT ps.profile_id, s.name, ps.level
         FROM profile_skills ps
         JOIN skills s ON s.id = ps.skill_id
         WHERE ps.profile_id IN ($in)
         ORDER BY FIELD(ps.level, 'expert', 'advanced', 'intermediate', 'beginner'), s.name ASC"
    );
    $stmt->execute($ids);
    $skills = [];
    foreach ($stmt->fetchAll() as $row) {
        $skills[(int) $row['profile_id']][] = $row;
    }

    $profiles = hydrate_va_ratings($profiles);

    foreach ($profiles as &$profile) {
        $id = (int) $profile['id'];
        $profile['skills'] = array_slice($skills[$id] ?? [], 0, $skillLimit);
        $profile['all_skills'] = $skills[$id] ?? [];
    }
    unset($profile);

    return $profiles;
}

function site_base_profile_query(): string
{
    return "SELECT p.*, u.name, c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon
            FROM va_profiles p
            JOIN users u ON u.id = p.user_id
            LEFT JOIN categories c ON c.id = p.category_id";
}

/* =========================================================================
 | Rewards
 * ====================================================================== */

function reward_totals(): array
{
    $rows = db()->query(
        "SELECT currency,
                COALESCE(SUM(amount), 0) AS total,
                COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END), 0) AS paid,
                COALESCE(SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END), 0) AS pending
         FROM va_rewards
         GROUP BY currency
         ORDER BY currency ASC"
    )->fetchAll();

    $totals = [];
    foreach ($rows as $row) {
        $totals[] = [
            'currency' => (string) $row['currency'],
            'total'    => (float) $row['total'],
            'paid'     => (float) $row['paid'],
            'pending'  => (float) $row['pending'],
        ];
    }
    return $totals;
}

function rewards_index(): void
{
    $rewards = db()->query(
        "SELECT r.amount, r.currency, r.status, r.paid_at, r.created_at,
                u.name AS va_name, p.slug AS va_slug
         FROM va_rewards r
         JOIN users u ON u.id = r.user_id
         JOIN va_profiles p ON p.user_id = u.id AND p.status = 'approved'
         ORDER BY COALESCE(r.paid_at, r.created_at) DESC
         LIMIT 100"
    )->fetchAll();

    $totals = reward_totals();
    $items = [];
    foreach ($rewards as $index => $reward) {
        $items[] = [
            '@type'    => 'ListItem',
            'position' => $index + 1,
            'item'     => [
                '@type' => 'Award',
                'name'  => $reward['va_name'] . ' — ' . number_format((float) $reward['amount'], 2) . ' ' . $reward['currency'],
            ],
        ];
    }
    $schema = [
        '@context'    => 'https://schema.org',
        '@type'       => 'CollectionPage',
        'name'        => 'VA appreciation rewards',
        'description' => 'Voluntary appreciation rewards awarded to Filipino virtual assistants in the Talabalita community.',
        'url'         => app_url('/rewards'),
        'mainEntity'  => [
            '@type'          => 'ItemList',
            'numberOfItems'  => count($items),
            'itemListElement' => $items,
        ],
    ];

    view('pages/rewards', [
        'pageTitle'       => 'VA Rewards — ' . APP_NAME,
        'metaDescription' => 'See the appreciation rewards paid and pledged to Filipino virtual assistants in the Talabalita community.',
        'canonical'       => app_url('/rewards'),
        'bodyClass'       => 'page-rewards',
        'rewards'         => $rewards,
        'rewardTotals'    => $totals,
        'schema'          => $schema,
    ]);
}

/* =========================================================================
 | Home
 * ====================================================================== */

function home(): void
{
    $supportOld = $_SESSION['_client_support_old'] ?? [];
    unset($_SESSION['_client_support_old']);

    $heroImages = [
        [
            'src' => 'img/hero.png',
            'alt' => 'A collaborative team working together on digital projects',
            'width' => 1024,
            'height' => 1536,
        ],
        [
            'src' => 'img/Focused Remote Work.png',
            'alt' => 'A remote professional focused on work at her laptop',
            'width' => 1024,
            'height' => 1536,
        ],
        [
            'src' => 'img/new%20slide%20hero.png',
            'alt' => 'Two Filipino professionals working together with laptops',
            'width' => 1235,
            'height' => 1274,
        ],
    ];
    $heroImage = $heroImages[random_int(0, count($heroImages) - 1)];

    $sponsors = db()->query(
        'SELECT id, name, url
         FROM sponsors
         WHERE is_active = 1
         ORDER BY sort_order ASC, id ASC'
    )->fetchAll();

    $caseStudies = db()->query(
        "SELECT id, title, slug, client_label, service, summary, cover
         FROM case_studies
         WHERE status = 'published'
         ORDER BY published_at DESC, id DESC
         LIMIT 3"
    )->fetchAll();

    $teamMembers = db()->query(
        site_base_profile_query() . "
         WHERE p.status = 'approved' AND u.status = 'active' AND u.role = 'va'
         ORDER BY p.is_featured DESC, p.approved_at DESC, u.name ASC"
    )->fetchAll();
    $teamMembers = hydrate_va_ratings($teamMembers);

    // A rotating showcase: pull the newest work samples from approved team
    // members, then shuffle and keep a handful so the homepage stays fresh.
    $recentWorkPool = db()->query(
        "SELECT pi.id, pi.title, pi.description, pi.outcome, pi.image, pi.created_at,
                p.slug AS member_slug, p.photo AS member_photo, p.cover AS member_cover,
                u.name AS member_name, c.name AS category_name
         FROM portfolio_items pi
         JOIN va_profiles p ON p.id = pi.profile_id
         JOIN users u ON u.id = p.user_id
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.status = 'approved' AND u.status = 'active' AND u.role = 'va'
         ORDER BY pi.created_at DESC, pi.id DESC
         LIMIT 30"
    )->fetchAll();
    shuffle($recentWorkPool);
    // Stable-sort the shuffled pool so cards with a real image (work sample,
    // then member cover or photo) come first; placeholders fill the rest.
    $mediaRank = static function (array $item): int {
        if (upload_exists($item['image'] ?? null)) {
            return 0;
        }
        if (upload_exists($item['member_cover'] ?? null)) {
            return 1;
        }
        if (upload_exists($item['member_photo'] ?? null)) {
            return 2;
        }
        return 3;
    };
    usort($recentWorkPool, static fn (array $a, array $b): int => $mediaRank($a) <=> $mediaRank($b));
    $recentWork = array_slice($recentWorkPool, 0, 6);

    // Recent client feedback collected through testimonial links and approved
    // for publication.
    $recentClients = db()->query(
        "SELECT t.client_name, t.client_role, t.client_company, t.quote, t.rating, t.photo, t.created_at,
                u.name AS member_name
         FROM testimonials t
         JOIN va_profiles p ON p.id = t.profile_id
         JOIN users u ON u.id = p.user_id
         WHERE t.status = 'approved' AND p.status = 'approved' AND u.status = 'active'
         ORDER BY t.created_at DESC, t.id DESC
         LIMIT 6"
    )->fetchAll();

    $serviceOffers = [];
    foreach (site_service_offerings() as $offering) {
        $serviceOffers[] = [
            '@type' => 'Offer',
            'itemOffered' => [
                '@type' => 'Service',
                'name' => $offering['title'],
                'description' => $offering['description'],
                'url' => app_url('/#service-' . $offering['slug']),
                'provider' => ['@id' => app_url('/#organization')],
            ],
        ];
    }

    $faqEntities = [];
    $faqItems = function_exists('site_faqs') ? site_faqs() : [];
    foreach ($faqItems as $faq) {
        $faqEntities[] = [
            '@type' => 'Question',
            'name' => $faq['question'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $faq['answer'],
            ],
        ];
    }

    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                '@id' => app_url('/#organization'),
                'name' => APP_NAME,
                'url' => app_url('/'),
                'logo' => app_url('/assets/img/brand.png'),
                'description' => 'A digital agency providing coordinated web, creative, marketing, content, and business support services.',
                'email' => APP_EMAIL,
                'areaServed' => [
                    ['@type' => 'Country', 'name' => 'Philippines'],
                    ['@type' => 'Place', 'name' => 'Worldwide (remote)'],
                ],
                'priceRange' => '₱8,000–₱130,000+',
                'knowsAbout' => array_column(site_service_offerings(), 'title'),
                'hasOfferCatalog' => [
                    '@type' => 'OfferCatalog',
                    'name' => 'Digital services',
                    'itemListElement' => $serviceOffers,
                ],
                'contactPoint' => [
                    '@type' => 'ContactPoint',
                    'contactType' => 'customer service',
                    'email' => APP_EMAIL,
                ],
            ],
            [
                '@type' => 'WebSite',
                '@id' => app_url('/#website'),
                'name' => APP_NAME,
                'url' => app_url('/'),
                'publisher' => ['@id' => app_url('/#organization')],
                'inLanguage' => 'en',
            ],
            [
                '@type' => 'FAQPage',
                '@id' => app_url('/#faq'),
                'mainEntity' => $faqEntities,
            ],
        ],
    ];

    view('pages/home', [
        'pageTitle' => 'Digital Agency Services in the Philippines | ' . APP_NAME,
        'metaDescription' => APP_NAME . ' is a Filipino digital agency for web design, marketing, content, and business support. Tell us what you need and get a tailored proposal.',
        'canonical' => app_url('/'),
        'bodyClass' => 'page-home',
        'schema' => $schema,
        'caseStudies' => $caseStudies,
        'teamMembers' => $teamMembers,
        'recentWork' => $recentWork,
        'recentClients' => $recentClients,
        'supportOld' => $supportOld,
        'services' => site_service_offerings(),
        'pricingServices' => site_pricing_services(),
        'pricingAddons' => site_pricing_addons(),
        'heroImage' => $heroImage,
        'sponsors' => $sponsors,
    ]);
}

function team_member_show(string $slug): void
{
    $stmt = db()->prepare(
        site_base_profile_query() . "
         WHERE p.slug = ? AND p.status = 'approved' AND u.status = 'active' AND u.role = 'va'
         LIMIT 1"
    );
    $stmt->execute([$slug]);
    $profile = $stmt->fetch();

    if (!$profile) {
        not_found();
    }
    $profile = hydrate_va_ratings([$profile])[0];

    $stmt = db()->prepare(
        "SELECT s.name
         FROM profile_skills ps
         JOIN skills s ON s.id = ps.skill_id
         WHERE ps.profile_id = ?
         ORDER BY FIELD(ps.level, 'expert', 'advanced', 'intermediate', 'beginner'), s.name"
    );
    $stmt->execute([(int) $profile['id']]);
    $skills = $stmt->fetchAll();

    $stmt = db()->prepare(
        'SELECT title, description, outcome, image
         FROM portfolio_items
         WHERE profile_id = ?
         ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute([(int) $profile['id']]);
    $portfolio = $stmt->fetchAll();

    $description = trim((string) $profile['bio']);
    if ($description === '') {
        $description = (string) $profile['headline'];
    }

    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Person',
        'name' => $profile['name'],
        'jobTitle' => $profile['headline'],
        'description' => excerpt_text($description, 220),
        'url' => app_url('/team/' . $profile['slug']),
        'worksFor' => [
            '@type' => 'Organization',
            'name' => APP_NAME,
            'url' => app_url('/'),
        ],
        'knowsAbout' => array_column($skills, 'name'),
    ];

    view('pages/team-member', [
        'pageTitle' => $profile['name'] . ' | Talabalita Team',
        'metaDescription' => excerpt_text($description, 160),
        'canonical' => app_url('/team/' . $profile['slug']),
        'bodyClass' => 'page-static page-team-member',
        'schema' => $schema,
        'profile' => $profile,
        'skills' => $skills,
        'portfolio' => $portfolio,
    ]);
}

function case_studies_index(): void
{
    $caseStudies = db()->query(
        "SELECT id, title, slug, client_label, service, summary, cover, published_at
         FROM case_studies
         WHERE status = 'published'
         ORDER BY published_at DESC, id DESC"
    )->fetchAll();

    $items = [];
    foreach ($caseStudies as $index => $caseStudy) {
        $items[] = [
            '@type' => 'ListItem',
            'position' => $index + 1,
            'url' => app_url('/case-studies/' . $caseStudy['slug']),
            'name' => $caseStudy['title'],
        ];
    }

    view('pages/case-studies', [
        'pageTitle' => 'Case Studies | ' . APP_NAME . ' Digital Agency',
        'metaDescription' => 'Explore published digital project case studies from Talabalita, including the challenge, approach, and outcomes.',
        'canonical' => app_url('/case-studies'),
        'bodyClass' => 'page-static page-case-studies',
        'schema' => [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => 'Talabalita case studies',
            'url' => app_url('/case-studies'),
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => count($items),
                'itemListElement' => $items,
            ],
        ],
        'caseStudies' => $caseStudies,
    ]);
}

function case_study_show(string $slug): void
{
    $stmt = db()->prepare(
        "SELECT * FROM case_studies
         WHERE slug = ? AND status = 'published'
         LIMIT 1"
    );
    $stmt->execute([$slug]);
    $caseStudy = $stmt->fetch();

    if (!$caseStudy) {
        not_found();
    }

    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $caseStudy['title'],
        'articleSection' => 'Case Study',
        'description' => $caseStudy['summary'],
        'datePublished' => $caseStudy['published_at'],
        'dateModified' => $caseStudy['updated_at'],
        'mainEntityOfPage' => app_url('/case-studies/' . $caseStudy['slug']),
        'author' => ['@type' => 'Organization', 'name' => APP_NAME],
        'publisher' => ['@type' => 'Organization', 'name' => APP_NAME, 'url' => app_url('/')],
    ];

    if (!empty($caseStudy['cover'])) {
        $schema['image'] = app_url(upload_url($caseStudy['cover']));
    }

    view('pages/case-study', [
        'pageTitle' => $caseStudy['title'] . ' | Case Study | ' . APP_NAME,
        'metaDescription' => excerpt_text((string) $caseStudy['summary'], 160),
        'canonical' => app_url('/case-studies/' . $caseStudy['slug']),
        'bodyClass' => 'page-static page-case-study',
        'schema' => $schema,
        'caseStudy' => $caseStudy,
    ]);
}

/* =========================================================================
 | Sponsor hover preview
 *
 | Sponsors are stored as names + website URLs only. On hover we return a
 | screenshot of that site so the design can be previewed without uploading
 | anything. thum.io provides the full page; sites that show a bot-check
 | placeholder fall back to WordPress mShot. Results are cached per session.
 * ====================================================================== */

function sponsor_image(string $id): void
{
    $stmt = db()->prepare('SELECT id, url FROM sponsors WHERE id = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([(int) $id]);
    $sponsor = $stmt->fetch();

    if (!$sponsor) {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['image' => null]);
        return;
    }

    $cacheKey = 'sponsor_preview_v2_' . (int) $sponsor['id'];
    $cached = $_SESSION[$cacheKey] ?? null;
    if (is_array($cached) && isset($cached['at'], $cached['image']) && time() - (int) $cached['at'] < 86400) {
        $image = $cached['image'];
    } else {
        $image = sponsor_fetch_image((string) $sponsor['url']);
        $_SESSION[$cacheKey] = ['at' => time(), 'image' => $image];
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['image' => $image]);
}

function sponsor_fetch_image(string $url): ?string
{
    if (!is_valid_http_url($url)) {
        return null;
    }

    $parts = parse_url($url);
    if (!$parts || empty($parts['host'])) {
        return null;
    }

    $host = (string) $parts['host'];
    if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
        if (!filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }
    }
    if (preg_match('/(^|\.)(localhost|local|internal)$/i', $host)) {
        return null;
    }

    $thum = 'https://image.thum.io/get/fullpage/width/1200/' . $url;
    if (sponsor_screenshot_ok($thum, 1100)) {
        return $thum;
    }

    $mshot = 'https://s.wordpress.com/mshots/v1/' . rawurlencode($url) . '?w=1200';
    for ($attempt = 0; $attempt < 3; $attempt++) {
        if (sponsor_screenshot_ok($mshot, 600)) {
            return $mshot;
        }
        if ($attempt < 2) {
            sleep(2);
        }
    }

    return $mshot;
}

function sponsor_screenshot_ok(string $url, int $minHeight): bool
{
    $bytes = sponsor_download($url, 8 * 1024 * 1024);
    if (strlen($bytes) < 15000) {
        return false;
    }

    $size = @getimagesizefromstring($bytes);
    return $size !== false && $size[0] >= 800 && $size[1] >= $minHeight;
}

function sponsor_download(string $url, int $maxBytes): string
{
    if (!function_exists('curl_init')) {
        return '';
    }

    $buffer = '';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; TalabalitaSponsorPreview/1.0)',
        CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$buffer, $maxBytes): int {
            $buffer .= $chunk;
            if (strlen($buffer) >= $maxBytes) {
                return 0;
            }
            return strlen($chunk);
        },
    ]);
    curl_exec($ch);
    curl_close($ch);

    return $buffer;
}

/* =========================================================================
 | Browse
 * ====================================================================== */

function browse(): void
{
    $q            = trim((string) get('q'));
    $categorySlug = trim((string) get('category'));
    $skillId      = (int) get('skill');
    $availability = trim((string) get('availability'));
    $english      = trim((string) get('english'));
    $verified     = get('verified') === '1';
    $minRate      = trim((string) get('min_rate'));
    $maxRate      = trim((string) get('max_rate'));
    $sort         = (string) get('sort', 'featured');
    $page         = max(1, (int) get('page', 1));

    $allowedSorts = array_keys(current_sort_options());
    if (!in_array($sort, $allowedSorts, true)) {
        $sort = 'featured';
    }

    $where  = ["p.status = 'approved'"];
    $params = [];

    if ($q !== '') {
        $like = '%' . addcslashes(mb_substr($q, 0, 80), '%_\\') . '%';
        $where[] = '(u.name LIKE ? OR p.headline LIKE ? OR p.bio LIKE ? OR EXISTS (
                        SELECT 1 FROM profile_skills ps2
                        JOIN skills s2 ON s2.id = ps2.skill_id
                        WHERE ps2.profile_id = p.id AND s2.name LIKE ?
                    ))';
        array_push($params, $like, $like, $like, $like);
    }

    if ($categorySlug !== '') {
        $where[] = 'c.slug = ?';
        $params[] = $categorySlug;
    }

    if ($skillId > 0) {
        $where[] = 'EXISTS (SELECT 1 FROM profile_skills ps3 WHERE ps3.profile_id = p.id AND ps3.skill_id = ?)';
        $params[] = $skillId;
    }

    if (in_array($availability, ['full_time', 'part_time', 'project'], true)) {
        $where[] = 'p.availability = ?';
        $params[] = $availability;
    }

    if (in_array($english, ['native', 'fluent', 'professional', 'conversational'], true)) {
        $where[] = 'p.english_level = ?';
        $params[] = $english;
    }

    if ($verified) {
        $where[] = 'p.is_verified = 1';
    }

    if (is_numeric($minRate)) {
        $where[] = '(p.hourly_rate_max IS NULL OR p.hourly_rate_max >= ?)';
        $params[] = (float) $minRate;
    }

    if (is_numeric($maxRate)) {
        $where[] = '(p.hourly_rate_min IS NULL OR p.hourly_rate_min <= ?)';
        $params[] = (float) $maxRate;
    }

    $whereSql = implode(' AND ', $where);

    $countStmt = db()->prepare(
        "SELECT COUNT(DISTINCT p.id)
         FROM va_profiles p
         JOIN users u ON u.id = p.user_id
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE $whereSql"
    );
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $perPage = PROFILE_ITEMS_PER_PAGE;
    $pages   = max(1, (int) ceil($total / $perPage));
    $page    = min($page, $pages);
    $offset  = ($page - 1) * $perPage;

    $order = match ($sort) {
        'newest'     => 'p.approved_at DESC, p.created_at DESC',
        'experience' => 'p.years_experience DESC, p.is_featured DESC',
        'rate_low'   => 'p.hourly_rate_min IS NULL, p.hourly_rate_min ASC',
        'rate_high'  => 'p.hourly_rate_max IS NULL, p.hourly_rate_max DESC',
        default      => 'p.is_featured DESC, p.is_verified DESC, p.approved_at DESC',
    };

    $sql = site_base_profile_query() . " WHERE $whereSql ORDER BY $order LIMIT $perPage OFFSET $offset";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $profiles = hydrate_va_cards($stmt->fetchAll(), 3);

    $categories = site_categories();
    $skills     = site_skills();

    $activeCategory = null;
    foreach ($categories as $cat) {
        if ($cat['slug'] === $categorySlug) {
            $activeCategory = $cat;
            break;
        }
    }

    view('pages/browse', [
        'pageTitle'       => 'Browse Filipino Virtual Assistants — ' . APP_NAME,
        'metaDescription' => 'Browse verified Filipino virtual assistants by skill, category, rate, and availability. Portfolios included. Contact VAs directly, free.',
        'canonical'       => app_url('/browse'),
        'bodyClass'       => 'page-browse',
        'profiles'        => $profiles,
        'total'           => $total,
        'page'            => $page,
        'pages'           => $pages,
        'categories'      => $categories,
        'skills'          => $skills,
        'activeCategory'  => $activeCategory,
        'filters'         => compact('q', 'categorySlug', 'skillId', 'availability', 'english', 'verified', 'minRate', 'maxRate', 'sort'),
        'sortOptions'     => current_sort_options(),
    ]);
}

/* =========================================================================
 | Category landing page
 * ====================================================================== */

function category_show(string $slug): void
{
    $stmt = db()->prepare('SELECT * FROM categories WHERE slug = ? LIMIT 1');
    $stmt->execute([$slug]);
    $category = $stmt->fetch();

    if (!$category) {
        not_found();
    }

    $page    = max(1, (int) get('page', 1));
    $perPage = 9;

    $countStmt = db()->prepare("SELECT COUNT(*) FROM va_profiles WHERE category_id = ? AND status = 'approved'");
    $countStmt->execute([$category['id']]);
    $total = (int) $countStmt->fetchColumn();

    $pages  = max(1, (int) ceil($total / $perPage));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $perPage;

    $stmt = db()->prepare(
        site_base_profile_query() . "
         WHERE p.category_id = ? AND p.status = 'approved'
         ORDER BY p.is_featured DESC, p.is_verified DESC, p.approved_at DESC
         LIMIT $perPage OFFSET $offset"
    );
    $stmt->execute([$category['id']]);
    $profiles = hydrate_va_cards($stmt->fetchAll(), 3);

    $otherCategories = array_values(array_filter(
        site_categories(),
        static fn ($cat) => $cat['slug'] !== $slug
    ));

    $guides = db()->query(
        "SELECT * FROM posts WHERE status = 'published' ORDER BY published_at DESC LIMIT 4"
    )->fetchAll();

    view('pages/category', [
        'pageTitle'       => 'Hire a ' . $category['name'] . ' Filipino VA — ' . APP_NAME,
        'metaDescription' => excerpt_text((string) $category['intro'], 155),
        'canonical'       => app_url('/category/' . $category['slug']),
        'bodyClass'       => 'page-category',
        'category'        => $category,
        'profiles'        => $profiles,
        'total'           => $total,
        'page'            => $page,
        'pages'           => $pages,
        'otherCategories' => $otherCategories,
        'guides'          => $guides,
    ]);
}

/* =========================================================================
 | Public profile
 * ====================================================================== */

function profile_show(string $slug): void
{
    $viewer = current_user();

    $stmt = db()->prepare(
        site_base_profile_query() . ' WHERE p.slug = ? LIMIT 1'
    );
    $stmt->execute([$slug]);
    $profile = $stmt->fetch();

    if (!$profile || !can_view_profile($profile, $viewer)) {
        not_found();
    }

    $isOwner = $viewer && (int) $viewer['id'] === (int) $profile['user_id'];
    $isPreview = $isOwner && $profile['status'] !== 'approved';

    if (!$isOwner && $profile['status'] === 'approved') {
        db()->prepare('UPDATE va_profiles SET views = views + 1 WHERE id = ?')->execute([$profile['id']]);
        $profile['views'] = (int) $profile['views'] + 1;

        $visitorKey = $viewer
            ? 'u' . (int) $viewer['id']
            : 'g' . substr(sha1((string) session_id()), 0, 40);

        $recent = db()->prepare(
            'SELECT id FROM profile_views
             WHERE profile_id = ? AND visitor_key = ?
               AND created_at > DATE_SUB(NOW(), INTERVAL 30 MINUTE)
             LIMIT 1'
        );
        $recent->execute([$profile['id'], $visitorKey]);

        if (!$recent->fetch()) {
            db()->prepare(
                'INSERT INTO profile_views (profile_id, viewer_id, visitor_key) VALUES (?, ?, ?)'
            )->execute([
                $profile['id'],
                $viewer ? (int) $viewer['id'] : null,
                $visitorKey,
            ]);
        }
    }

    $stmt = db()->prepare(
        "SELECT s.id, s.name, ps.level
         FROM profile_skills ps
         JOIN skills s ON s.id = ps.skill_id
         WHERE ps.profile_id = ?
         ORDER BY FIELD(ps.level, 'expert', 'advanced', 'intermediate', 'beginner'), s.name"
    );
    $stmt->execute([$profile['id']]);
    $skills = $stmt->fetchAll();

    $stmt = db()->prepare('SELECT * FROM portfolio_items WHERE profile_id = ? ORDER BY sort_order ASC, id ASC');
    $stmt->execute([$profile['id']]);
    $portfolio = $stmt->fetchAll();

    $stmt = db()->prepare('SELECT * FROM certificates WHERE profile_id = ? ORDER BY sort_order ASC, id ASC');
    $stmt->execute([$profile['id']]);
    $certificates = $stmt->fetchAll();

    $stmt = db()->prepare(
        "SELECT * FROM testimonials WHERE profile_id = ? AND status = 'approved' ORDER BY created_at DESC"
    );
    $stmt->execute([$profile['id']]);
    $testimonials = $stmt->fetchAll();

    $ratingAvg = 0.0;
    if ($testimonials) {
        $ratingAvg = array_sum(array_map(static fn ($t) => (int) $t['rating'], $testimonials)) / count($testimonials);
    }

    $similar = [];
    if ($profile['category_id']) {
        $stmt = db()->prepare(
            site_base_profile_query() . "
             WHERE p.status = 'approved' AND p.category_id = ? AND p.id <> ?
             ORDER BY p.is_featured DESC, p.is_verified DESC
             LIMIT 3"
        );
        $stmt->execute([$profile['category_id'], $profile['id']]);
        $similar = hydrate_va_cards($stmt->fetchAll(), 3);
    }

    $relatedGuides = db()->query(
        "SELECT * FROM posts WHERE status = 'published' ORDER BY published_at DESC LIMIT 2"
    )->fetchAll();

    $oldContact  = $_SESSION['_contact_old'] ?? [];
    $contactErrs = $_SESSION['_contact_errors'] ?? [];
    unset($_SESSION['_contact_old'], $_SESSION['_contact_errors']);

    $schema = [
        '@context'    => 'https://schema.org',
        '@type'       => 'Person',
        'name'        => $profile['name'],
        'jobTitle'    => $profile['headline'],
        'description' => excerpt_text((string) $profile['bio'], 220),
        'url'         => app_url('/va/' . $profile['slug']),
        'address'     => [
            '@type'           => 'PostalAddress',
            'addressLocality' => $profile['city'],
            'addressCountry'  => 'PH',
        ],
        'knowsAbout'  => array_column($skills, 'name'),
    ];
    if ($testimonials) {
        $schema['aggregateRating'] = [
            '@type'       => 'AggregateRating',
            'ratingValue' => round($ratingAvg, 1),
            'reviewCount' => count($testimonials),
            'bestRating'  => 5,
        ];
    }

    view('pages/profile', [
        'pageTitle'       => $profile['name'] . ' — ' . $profile['headline'] . ' | ' . APP_NAME,
        'metaDescription' => excerpt_text((string) $profile['bio'], 155),
        'canonical'       => app_url('/va/' . $profile['slug']),
        'bodyClass'       => 'page-profile',
        'profile'         => $profile,
        'skills'          => $skills,
        'portfolio'       => $portfolio,
        'certificates'    => $certificates,
        'testimonials'    => $testimonials,
        'ratingAvg'       => $ratingAvg,
        'similar'         => $similar,
        'relatedGuides'   => $relatedGuides,
        'isOwner'         => $isOwner,
        'isPreview'       => $isPreview,
        'oldContact'      => $oldContact,
        'contactErrors'   => $contactErrs,
        'schema'          => $schema,
        'replyToken'      => $_SESSION['_last_reply_token'] ?? null,
    ]);

    unset($_SESSION['_last_reply_token']);
}

/* =========================================================================
 | Team insights
 * ====================================================================== */

function articles_index(): void
{
    $articles = db()->query(
        "SELECT a.*, u.name AS author_name, p.slug AS author_slug
         FROM articles a
         JOIN users u ON u.id = a.user_id
         LEFT JOIN va_profiles p ON p.user_id = u.id AND p.status = 'approved'
         WHERE a.status = 'published'
         ORDER BY a.published_at DESC, a.id DESC"
    )->fetchAll();

    if (!$articles) {
        redirect('/guides', 302);
    }

    $items = [];
    foreach ($articles as $index => $article) {
        $items[] = [
            '@type'    => 'ListItem',
            'position' => $index + 1,
            'item'     => [
                '@type'         => 'Article',
                'headline'      => $article['title'],
                'url'           => app_url('/articles/' . $article['slug']),
                'author'        => ['@type' => 'Person', 'name' => $article['author_name']],
                'datePublished' => !empty($article['published_at']) ? date('c', strtotime((string) $article['published_at'])) : null,
            ],
        ];
    }

    $schema = [
        '@context'    => 'https://schema.org',
        '@type'       => 'CollectionPage',
        'name'        => 'Team insights',
        'description' => 'Practical articles by Filipino digital professionals on collaboration and agency project delivery.',
        'url'         => app_url('/articles'),
        'mainEntity'  => [
            '@type'          => 'ItemList',
            'numberOfItems'  => count($items),
            'itemListElement' => $items,
        ],
    ];

    view('pages/articles', [
        'pageTitle'       => 'Team Insights and Field Notes — ' . APP_NAME,
        'metaDescription' => 'Practical field notes from Filipino digital professionals on remote work, useful tools, client collaboration, and digital delivery.',
        'canonical'       => app_url('/articles'),
        'bodyClass'       => 'page-articles',
        'articles'        => $articles,
        'schema'          => $schema,
    ]);
}

function article_show(string $slug): void
{
    $stmt = db()->prepare(
        "SELECT a.*, u.name AS author_name, u.photo AS user_photo,
                p.slug AS author_slug, p.photo AS profile_photo
         FROM articles a
         JOIN users u ON u.id = a.user_id
         LEFT JOIN va_profiles p ON p.user_id = u.id
         WHERE a.slug = ? AND a.status = 'published' LIMIT 1"
    );
    $stmt->execute([$slug]);
    $article = $stmt->fetch();
    if (!$article) {
        not_found();
    }

    // Keep contributor bylines independent from private team applications.
    $article['author_photo'] = $article['profile_photo'] ?: ($article['user_photo'] ?: null);

    db()->prepare('UPDATE articles SET views = views + 1 WHERE id = ?')->execute([$article['id']]);
    $article['views'] = (int) $article['views'] + 1;

    $ogImage = !empty($article['cover'])
        ? app_url(upload_url($article['cover']))
        : app_url('/assets/img/og-default.jpg');
    $published = !empty($article['published_at']) ? date('c', strtotime((string) $article['published_at'])) : null;
    $authorSchema = ['@type' => 'Person', 'name' => $article['author_name']];
    if (!empty($article['author_photo'])) {
        $authorSchema['image'] = app_url(upload_url($article['author_photo']));
    }

    $schema = [
        '@context'          => 'https://schema.org',
        '@type'             => 'BlogPosting',
        'headline'          => $article['title'],
        'description'       => excerpt_text((string) ($article['excerpt'] ?? $article['body']), 155),
        'image'             => $ogImage,
        'datePublished'     => $published,
        'dateModified'      => $published,
        'author'            => $authorSchema,
        'publisher'         => ['@type' => 'Organization', 'name' => APP_NAME, 'url' => app_url('/')],
        'mainEntityOfPage'  => app_url('/articles/' . $article['slug']),
        'articleSection'    => 'Digital agency work',
        'inLanguage'        => 'en',
        'isAccessibleForFree' => true,
    ];

    view('pages/article', [
        'pageTitle'       => $article['title'] . ' — ' . APP_NAME,
        'metaDescription' => excerpt_text((string) ($article['excerpt'] ?? $article['body']), 155),
        'canonical'       => app_url('/articles/' . $article['slug']),
        'ogType'          => 'article',
        'ogImage'         => $ogImage,
        'ogImageAlt'      => $article['title'],
        'articlePublished' => $published,
        'articleAuthor'   => $article['author_name'],
        'bodyClass'       => 'page-guide',
        'article'         => $article,
        'schema'          => $schema,
    ]);
}

/* =========================================================================
 | Guides
 * ====================================================================== */

function guides_index(): void
{
    $posts = db()->query(
        "SELECT * FROM posts WHERE status = 'published' ORDER BY published_at DESC"
    )->fetchAll();

    $items = [];
    foreach ($posts as $index => $post) {
        $items[] = [
            '@type'    => 'ListItem',
            'position' => $index + 1,
            'item'     => [
                '@type'         => 'Article',
                'headline'      => $post['title'],
                'url'           => app_url('/guides/' . $post['slug']),
                'author'        => ['@type' => 'Organization', 'name' => $post['author']],
                'datePublished' => !empty($post['published_at']) ? date('c', strtotime((string) $post['published_at'])) : null,
            ],
        ];
    }

    $schema = [
        '@context'    => 'https://schema.org',
        '@type'       => 'CollectionPage',
        'name'        => 'Digital agency guides',
        'description' => 'Practical guidance for coordinating digital projects and working with Filipino professionals.',
        'url'         => app_url('/guides'),
        'mainEntity'  => [
            '@type'          => 'ItemList',
            'numberOfItems'  => count($items),
            'itemListElement' => $items,
        ],
    ];

    view('pages/guides', [
        'pageTitle'       => 'Digital Agency Guides and Insights | ' . APP_NAME,
        'metaDescription' => 'Practical guidance for planning digital projects, collaborating with a Filipino team, and building effective online operations.',
        'canonical'       => app_url('/guides'),
        'bodyClass'       => 'page-guides',
        'posts'           => $posts,
        'schema'          => $schema,
    ]);
}

function guide_show(string $slug): void
{
    $legacySlugs = [
        'hiring-an-ecommerce-va-30-60-90-day-plan' => 'ecommerce-operations-agency-team',
        'medical-va-vs-general-va' => 'medical-practice-administrative-support',
        'filipino-va-job-scams' => 'remote-digital-work-opportunities',
        'va-portfolio-that-wins-clients' => 'digital-work-portfolio',
        'how-to-hire-a-filipino-virtual-assistant' => 'agency-managed-digital-support-scope',
        'how-much-does-a-filipino-virtual-assistant-cost' => 'digital-agency-project-pricing',
    ];
    if (isset($legacySlugs[$slug])) {
        redirect('/guides/' . $legacySlugs[$slug], 301);
    }

    $stmt = db()->prepare("SELECT * FROM posts WHERE slug = ? AND status = 'published' LIMIT 1");
    $stmt->execute([$slug]);
    $post = $stmt->fetch();

    if (!$post) {
        not_found();
    }

    $related = db()->prepare(
        "SELECT * FROM posts WHERE status = 'published' AND id <> ? ORDER BY published_at DESC LIMIT 3"
    );
    $related->execute([$post['id']]);

    $authorStmt = db()->prepare(
        "SELECT id, name, photo FROM users WHERE name = ? AND role = 'admin' LIMIT 1"
    );
    $authorStmt->execute([$post['author']]);
    $authorUser = $authorStmt->fetch() ?: null;

    if (!$authorUser && stripos((string) $post['author'], 'Talabalita') !== false) {
        $authorUser = db()->query(
            "SELECT id, name, photo FROM users WHERE role = 'admin' AND status = 'active' LIMIT 1"
        )->fetch() ?: null;
    }

    $schema = [
        '@context'      => 'https://schema.org',
        '@type'         => 'Article',
        'headline'      => $post['title'],
        'description'   => $post['excerpt'],
        'datePublished' => date('c', strtotime((string) $post['published_at'])),
        'dateModified'  => date('c', strtotime((string) $post['updated_at'])),
        'author'        => $authorUser
            ? ['@type' => 'Person', 'name' => $post['author']]
            : ['@type' => 'Organization', 'name' => $post['author']],
        'publisher'     => ['@type' => 'Organization', 'name' => APP_NAME],
        'mainEntityOfPage' => app_url('/guides/' . $post['slug']),
    ];

    $ogImage = !empty($post['cover'])
        ? app_url(upload_url($post['cover']))
        : app_url('/assets/img/og-default.jpg');

    $articlePublished = !empty($post['published_at'])
        ? date('c', strtotime((string) $post['published_at'])) : null;
    $articleModified = !empty($post['updated_at'])
        ? date('c', strtotime((string) $post['updated_at'])) : $articlePublished;

    view('pages/guide', [
        'pageTitle'       => $post['title'] . ' — ' . APP_NAME,
        'metaDescription' => $post['excerpt'],
        'canonical'       => app_url('/guides/' . $post['slug']),
        'ogType'          => 'article',
        'ogImage'         => $ogImage,
        'ogImageAlt'      => $post['title'],
        'articlePublished' => $articlePublished,
        'articleModified'  => $articleModified,
        'articleAuthor'    => $post['author'],
        'bodyClass'       => 'page-guide',
        'post'            => $post,
        'related'         => $related->fetchAll(),
        'authorUser'      => $authorUser,
        'schema'          => $schema,
    ]);
}

/* =========================================================================
 | Client reply link (private token)
 * ====================================================================== */

function reply_view(string $token): void
{
    $stmt = db()->prepare(
        "SELECT cr.*, p.slug AS va_slug, u.name AS va_name
         FROM contact_requests cr
         JOIN va_profiles p ON p.id = cr.profile_id
         JOIN users u ON u.id = p.user_id
         WHERE cr.reply_token = ? LIMIT 1"
    );
    $stmt->execute([$token]);
    $message = $stmt->fetch();

    if (!$message) {
        not_found();
    }

    view('pages/reply', [
        'pageTitle'       => 'Your message reply — ' . APP_NAME,
        'metaDescription' => 'Private reply from a Talabalita VA.',
        'canonical'       => '',
        'robots'          => 'noindex, nofollow',
        'bodyClass'       => 'page-static',
        'message'         => $message,
    ]);
}

/* =========================================================================
 | Static pages
 * ====================================================================== */

function page_about(): void
{
    view('pages/about', [
        'pageTitle' => 'About Our Digital Agency | ' . APP_NAME,
        'metaDescription' => 'Meet Talabalita, a Philippines-based digital agency connecting businesses with a coordinated team for digital and business support.',
        'canonical' => app_url('/about'),
        'bodyClass' => 'page-static',
    ]);
}

function page_how_it_works(): void
{
    view('pages/how-it-works', [
        'pageTitle' => 'How Our Agency Projects Work | ' . APP_NAME,
        'metaDescription' => 'See how a Talabalita agency project moves from your brief and proposal through kickoff, coordinated delivery, review, and handover.',
        'canonical' => app_url('/how-it-works'),
        'bodyClass' => 'page-static',
    ]);
}

function join_team_page(): void
{
    view('pages/join-team', [
        'pageTitle' => 'Join the Talabalita Digital Agency Team',
        'metaDescription' => 'Apply to join Talabalita’s Filipino digital delivery team. Share your skills and portfolio for consideration on future client projects.',
        'canonical' => app_url('/join-team'),
        'bodyClass' => 'page-static',
    ]);
}

function legacy_marketplace_redirect(string $unused = ''): void
{
    redirect('/#services', 301);
}

function legacy_contact_redirect(string $unused = ''): void
{
    redirect('/contact', 303);
}

function page_privacy(): void
{
    view('pages/privacy', [
        'pageTitle'       => 'Privacy Policy | ' . APP_NAME,
        'metaDescription' => 'Learn how Talabalita handles project inquiries, team applications, account details, and website data, and how to request access or correction.',
        'canonical'       => app_url('/privacy'),
        'bodyClass'       => 'page-static page-legal',
    ]);
}

function page_terms(): void
{
    view('pages/terms', [
        'pageTitle'       => 'Digital Agency Terms of Service | ' . APP_NAME,
        'metaDescription' => 'Review the terms for Talabalita agency projects, proposals, payments, team applications, content, and use of this website.',
        'canonical'       => app_url('/terms'),
        'bodyClass'       => 'page-static page-legal',
    ]);
}

/* =========================================================================
 | SEO files
 * ====================================================================== */

function sitemap_xml(): string
{
    $urls = [
        ['loc' => app_url('/'), 'priority' => '1.0', 'lastmod' => date('Y-m-d')],
        ['loc' => app_url('/join-team'), 'priority' => '0.8', 'lastmod' => date('Y-m-d')],
        ['loc' => app_url('/how-it-works'), 'priority' => '0.7', 'lastmod' => date('Y-m-d')],
        ['loc' => app_url('/guides'), 'priority' => '0.7', 'lastmod' => date('Y-m-d')],
        ['loc' => app_url('/about'), 'priority' => '0.5', 'lastmod' => date('Y-m-d')],
        ['loc' => app_url('/contact'), 'priority' => '0.5', 'lastmod' => date('Y-m-d')],
        ['loc' => app_url('/privacy'), 'priority' => '0.3', 'lastmod' => date('Y-m-d')],
        ['loc' => app_url('/terms'), 'priority' => '0.3', 'lastmod' => date('Y-m-d')],
    ];

    $posts = db()->query(
        "SELECT slug, updated_at FROM posts WHERE status = 'published' ORDER BY published_at DESC"
    )->fetchAll();
    foreach ($posts as $post) {
        $urls[] = [
            'loc'      => app_url('/guides/' . $post['slug']),
            'priority' => '0.6',
            'lastmod'  => date('Y-m-d', strtotime((string) $post['updated_at'])),
        ];
    }

    $caseStudies = db()->query(
        "SELECT slug, updated_at
         FROM case_studies
         WHERE status = 'published'
         ORDER BY published_at DESC"
    )->fetchAll();
    if ($caseStudies) {
        $urls[] = [
            'loc' => app_url('/case-studies'),
            'priority' => '0.6',
            'lastmod' => date('Y-m-d'),
        ];
    }
    foreach ($caseStudies as $caseStudy) {
        $urls[] = [
            'loc' => app_url('/case-studies/' . $caseStudy['slug']),
            'priority' => '0.5',
            'lastmod' => date('Y-m-d', strtotime((string) $caseStudy['updated_at'])),
        ];
    }

    $teamMembers = db()->query(
        "SELECT p.slug, p.updated_at
         FROM va_profiles p
         JOIN users u ON u.id = p.user_id
         WHERE p.status = 'approved' AND u.status = 'active' AND u.role = 'va'
         ORDER BY p.updated_at DESC"
    )->fetchAll();
    foreach ($teamMembers as $member) {
        $urls[] = [
            'loc' => app_url('/team/' . $member['slug']),
            'priority' => '0.5',
            'lastmod' => date('Y-m-d', strtotime((string) $member['updated_at'])),
        ];
    }

    $teamArticles = db()->query(
        "SELECT slug, updated_at FROM articles WHERE status = 'published' ORDER BY published_at DESC"
    )->fetchAll();
    if ($teamArticles) {
        $urls[] = [
            'loc'      => app_url('/articles'),
            'priority' => '0.6',
            'lastmod'  => date('Y-m-d'),
        ];
    }
    foreach ($teamArticles as $article) {
        $urls[] = [
            'loc'      => app_url('/articles/' . $article['slug']),
            'priority' => '0.5',
            'lastmod'  => date('Y-m-d', strtotime((string) $article['updated_at'])),
        ];
    }

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $url) {
        $xml .= "  <url>\n";
        $xml .= '    <loc>' . e($url['loc']) . "</loc>\n";
        $xml .= '    <lastmod>' . e($url['lastmod']) . "</lastmod>\n";
        $xml .= '    <priority>' . e($url['priority']) . "</priority>\n";
        $xml .= "  </url>\n";
    }
    $xml .= '</urlset>';

    return $xml;
}

function sitemap(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    echo sitemap_xml();
}

function robots(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\n";
    echo "Allow: /\n";
    echo "Disallow: /dashboard\n";
    echo "Disallow: /admin\n";
    echo "\n";
    echo "# AI crawlers are welcome on public pages.\n";
    foreach (['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'PerplexityBot', 'Google-Extended', 'Applebot-Extended', 'CCBot'] as $bot) {
        echo "User-agent: {$bot}\n";
        echo "Allow: /\n";
        echo "Disallow: /dashboard\n";
        echo "Disallow: /admin\n";
        echo "\n";
    }
    echo "# AI discovery file: " . app_url('/llms.txt') . "\n";
    echo 'Sitemap: ' . app_url('/sitemap.xml') . "\n";
}

/**
 * llms.txt — a concise, structured summary for AI crawlers and assistants.
 * Follows the convention at https://llmstxt.org/ (Markdown, root-level file).
 */
function llms_txt(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    echo '# ' . APP_NAME . "\n\n";
    echo '> A Philippines-based digital agency coordinating Filipino talent to deliver web, creative, marketing, content, and business support services. Standard project and retainer pricing is published on the home page.' . "\n\n";

    echo "## Services\n\n";
    foreach (site_service_offerings() as $service) {
        echo '- [' . $service['title'] . '](' . app_url('/#service-' . $service['slug']) . '): ' . $service['description'] . "\n";
    }
    echo "\n";

    echo "## Pricing\n\n";
    echo 'Prices are in Philippine pesos (PHP). The [pricing estimator](' . app_url('/#pricing') . ') lets clients pick a service, package and extras, then request a proposal with the estimate attached.' . "\n\n";
    foreach (site_pricing_services() as $pricing) {
        $figures = [];
        foreach ($pricing['packages'] as $package) {
            $figures[] = $package['label'] . ' ₱' . number_format($package['price']) . ($pricing['unit'] === 'month' ? '/month' : '');
        }
        echo '- ' . $pricing['label'] . ': ' . implode(', ', $figures) . "\n";
    }
    echo "\n";

    echo "## Explore\n\n";
    echo '- [Home](' . app_url('/') . '): agency overview, services, pricing estimator, case studies and team' . "\n";
    echo '- [How it works](' . app_url('/how-it-works') . '): the client project process' . "\n";
    echo '- [Case studies](' . app_url('/case-studies') . '): published client work' . "\n";
    echo '- [About](' . app_url('/about') . '): our agency and approach' . "\n";
    echo '- [Insights](' . app_url('/guides') . '): practical guides on web, SEO, and content' . "\n";
    echo '- [Team](' . app_url('/#team') . '): delivery team profiles' . "\n";
    echo '- [Join the team](' . app_url('/join-team') . '): apply to work with the delivery team' . "\n";
    echo '- [Contact](' . app_url('/contact') . '): request a project proposal' . "\n\n";

    $guides = db()->query(
        "SELECT title, slug FROM posts WHERE status = 'published' ORDER BY published_at DESC LIMIT 8"
    )->fetchAll();
    if ($guides) {
        echo "## Latest insights\n\n";
        foreach ($guides as $guide) {
            echo '- [' . $guide['title'] . '](' . app_url('/guides/' . $guide['slug']) . ')' . "\n";
        }
        echo "\n";
    }

    echo "## Policies\n\n";
    echo '- [Privacy policy](' . app_url('/privacy') . ')' . "\n";
    echo '- [Terms of service](' . app_url('/terms') . ')' . "\n";
    echo "\n";

    echo "## Machine-readable files\n\n";
    echo '- [Sitemap](' . app_url('/sitemap.xml') . '): all public URLs' . "\n";
    echo '- [Robots](' . app_url('/robots.txt') . '): crawler rules' . "\n";
}
