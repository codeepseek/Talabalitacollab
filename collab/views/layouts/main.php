<?php
/** @var string $content */
$flashes  = $flashes ?? [];
$pageTitle = $pageTitle ?? APP_NAME;
$metaDescription = $metaDescription ?? 'Digital, creative, marketing, content, and business support services delivered by a coordinated Filipino agency team.';
$canonical = $canonical ?? app_url(current_path());
$robots = $robots ?? (http_response_code() >= 400 ? 'noindex, nofollow' : 'index, follow');
$bodyClass = $bodyClass ?? '';
$user = current_user();
$activePath = current_path();
$currentLanguage = current_language();
$isRtl = is_rtl($currentLanguage);
?>
<!doctype html>
<html lang="<?= e($currentLanguage) ?>"<?= $isRtl ? ' dir="rtl"' : '' ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <meta name="robots" content="<?= e($robots) ?>">
    <?php if (!empty($canonical)): ?><link rel="canonical" href="<?= e($canonical) ?>"><?php endif; ?>
    <link rel="alternate" type="text/plain" href="<?= url('/llms.txt') ?>" title="llms.txt">

    <?php $gaId = site_setting('ga_id'); ?>
    <?php if ($gaId !== ''): ?>
        <script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($gaId) ?>"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', <?= json_encode($gaId, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
        </script>
    <?php endif; ?>

    <?php $adsenseId = site_setting('adsense_id'); ?>
    <?php if ($adsenseId !== ''): ?>
        <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=<?= e($adsenseId) ?>" crossorigin="anonymous"></script>
    <?php endif; ?>
    <?php
    $ogType        = $ogType ?? 'website';
    $ogImage       = $ogImage ?? app_url('/assets/img/og-default.jpg');
    $ogImageAlt    = $ogImageAlt ?? 'Talabalita Filipino digital agency team';
    $twitterSite   = $twitterSite ?? '@talabalita';
    ?>
    <meta property="og:type" content="<?= e($ogType) ?>">
    <meta property="og:site_name" content="<?= e(APP_NAME) ?>">
    <meta property="og:locale" content="en_PH">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($metaDescription) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <meta property="og:image:alt" content="<?= e($ogImageAlt) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">

    <?php if (!empty($articlePublished)): ?>
        <meta property="article:published_time" content="<?= e($articlePublished) ?>">
        <meta property="article:modified_time" content="<?= e($articleModified ?? $articlePublished) ?>">
        <?php if (!empty($articleAuthor)): ?><meta property="article:author" content="<?= e($articleAuthor) ?>"><?php endif; ?>
    <?php endif; ?>

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:site" content="<?= e($twitterSite) ?>">
    <meta name="twitter:title" content="<?= e($pageTitle) ?>">
    <meta name="twitter:description" content="<?= e($metaDescription) ?>">
    <meta name="twitter:image" content="<?= e($ogImage) ?>">
    <meta name="twitter:image:alt" content="<?= e($ogImageAlt) ?>">
    <?php partial('fonts'); ?>
    <?php partial('styles'); ?>
    <?php if (!empty($schema)): ?><?= json_ld($schema) ?><?php endif; ?>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main">Skip to content</a>

<aside class="announce" aria-label="Site announcement">
    <div class="app-container announce-inner">
        <span class="announce-dot" aria-hidden="true"></span>
        <span class="announce-full">Digital services, delivered by a coordinated Filipino team.</span>
        <span class="announce-short">Digital services, delivered with care.</span>
        <a href="<?= url('/how-it-works') ?>">How projects work <?= svg_icon('arrow', 'icon icon-sm', 14) ?></a>
    </div>
</aside>

<header class="site-header" x-data="{ navOpen: false, servicesOpen: false }" @keydown.escape.window="navOpen = false; servicesOpen = false" @click.outside="navOpen = false; servicesOpen = false">
    <div class="app-container header-inner">
        <a class="brand" href="<?= url('/') ?>" aria-label="<?= e(APP_NAME) ?> home">
            <?php partial('logo'); ?>
        </a>

        <button class="icon button nav-toggle" type="button" aria-controls="site-nav" @click="navOpen = !navOpen" :aria-expanded="navOpen.toString()">
            <?= svg_icon('menu', 'icon', 22) ?>
            <span class="sr-only">Open menu</span>
        </button>

        <nav class="site-nav" id="site-nav" aria-label="Main navigation" :class="{ 'is-open': navOpen }">
            <a class="<?= $activePath === '/' ? 'is-active' : '' ?>" <?= $activePath === '/' ? 'aria-current="page"' : '' ?> href="<?= url('/') ?>">Home</a>
            <div class="nav-services-item" :class="{ 'is-open': servicesOpen }" @mouseenter="if (window.matchMedia('(min-width: 1121px)').matches) servicesOpen = true" @mouseleave="if (window.matchMedia('(min-width: 1121px)').matches) servicesOpen = false" @focusin="if (window.matchMedia('(min-width: 1121px)').matches) servicesOpen = true" @focusout="if (!$el.contains($event.relatedTarget)) servicesOpen = false">
                <a href="<?= url('/#services') ?>" @click="navOpen = false; servicesOpen = false">Services</a>
                <button class="nav-services-toggle" type="button" aria-label="Toggle service categories" aria-controls="services-mega" :aria-expanded="servicesOpen.toString()" @click="servicesOpen = !servicesOpen">
                    <?= svg_icon('chevron-down', 'icon', 15) ?>
                </button>
                <div class="services-mega-panel" id="services-mega" aria-label="Service categories">
                    <div class="services-mega-intro">
                        <span class="eyebrow">Our services</span>
                        <h2>One team, many ways to move work forward.</h2>
                        <p>Bring together the right digital, creative, and operational support for your goals.</p>
                        <a class="services-mega-all" href="<?= url('/#services') ?>" @click="navOpen = false; servicesOpen = false">
                            Explore all services <?= svg_icon('arrow', 'icon', 15) ?>
                        </a>
                    </div>
                    <div class="services-mega-links">
                        <?php foreach (site_service_offerings() as $service): ?>
                            <a class="services-mega-link" href="<?= url('/#service-' . $service['slug']) ?>" @click="navOpen = false; servicesOpen = false">
                                <img class="services-mega-image" src="<?= e(asset($service['image'])) ?>" alt="" width="52" height="44" loading="lazy" decoding="async">
                                <span class="services-mega-copy">
                                    <strong><?= e($service['title']) ?></strong>
                                    <small><?= e($service['description']) ?></small>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <a class="<?= str_starts_with($activePath, '/case-studies') ? 'is-active' : '' ?>" <?= str_starts_with($activePath, '/case-studies') ? 'aria-current="page"' : '' ?> href="<?= url('/case-studies') ?>">Case studies</a>
            <a class="<?= $activePath === '/how-it-works' ? 'is-active' : '' ?>" <?= $activePath === '/how-it-works' ? 'aria-current="page"' : '' ?> href="<?= url('/how-it-works') ?>">How it works</a>
            <a class="<?= $activePath === '/about' ? 'is-active' : '' ?>" <?= $activePath === '/about' ? 'aria-current="page"' : '' ?> href="<?= url('/about') ?>">About</a>
            <a class="<?= str_starts_with($activePath, '/guides') ? 'is-active' : '' ?>" <?= str_starts_with($activePath, '/guides') ? 'aria-current="page"' : '' ?> href="<?= url('/guides') ?>">Insights</a>

            <div class="nav-actions">
                <?php partial('language-switcher'); ?>
                <?php if ($user): ?>
                    <?php if ($user['role'] === 'admin'): ?>
                        <a class="basic button small" href="<?= url('/admin') ?>">Admin</a>
                        <form class="form inline-form" method="post" action="<?= url('/logout') ?>">
                            <?= csrf_field() ?>
                            <button class="basic primary button small" type="submit">Log out</button>
                        </form>
                    <?php else: ?>
                        <a class="primary button small" href="<?= url('/dashboard') ?>">Team portal</a>
                    <?php endif; ?>
                <?php else: ?>
                    <a class="nav-login" href="<?= url('/login') ?>">Log in</a>
                    <a class="primary button small" href="<?= url('/contact') ?>">Start a project</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>

<main id="main">
    <?php if ($flashes): ?>
        <div class="app-container flash-wrap">
            <?php foreach ($flashes as $flash): ?>
                <div class="message alert alert-<?= e($flash['type']) ?>" role="status" x-data="{ open: true }" x-show="open" x-transition @click="open = false">
                    <?= svg_icon($flash['type'] === 'error' ? 'alert' : ($flash['type'] === 'success' ? 'check' : 'info'), 'icon', 18) ?>
                    <span><?= e($flash['message']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?= $content ?>
</main>

<div class="footer-ocean-divider">
    <svg viewBox="0 0 1440 120" preserveAspectRatio="none" aria-hidden="true" focusable="false">
        <path fill="#c5e5d8" d="M0 36c190 64 320-24 510 6s280 76 470 44 290-62 460-20v54H0z"></path>
        <path fill="#6aa88b" d="M0 52c180 58 310-26 500-6s304 72 500 34 290-58 440-16v56H0z"></path>
        <path fill="#05392a" d="M0 72c176 48 304-28 500-10s304 68 500 26 290-50 440-8v40H0z"></path>
    </svg>
</div>

<footer class="site-footer">
    <div class="app-container footer-grid">
        <div class="footer-brand">
            <a class="brand brand-light" href="<?= url('/') ?>"><?php partial('logo'); ?></a>
            <p class="footer-tagline">A Filipino digital agency coordinating web, creative, marketing, content, and business support.</p>
            <p class="footer-made">Made with care in the Philippines.</p>
            <?php partial('trustpilot', ['tpVariant' => 'footer']); ?>
        </div>
        <div class="footer-col">
            <h3>For clients</h3>
            <ul>
                <li><a href="<?= url('/#services') ?>">Services</a></li>
                <li><a href="<?= url('/case-studies') ?>">Case studies</a></li>
                <li><a href="<?= url('/how-it-works') ?>">How projects work</a></li>
                <li><a href="<?= url('/contact') ?>">Request a proposal</a></li>
                <li><a href="<?= url('/guides') ?>">Insights</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h3>For team applicants</h3>
            <ul>
                <li><a href="<?= url('/join-team') ?>">Join the team</a></li>
                <li><a href="<?= url('/register') ?>">Start an application</a></li>
                <li><a href="<?= url('/privacy') ?>">How we handle your data</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h3>Company</h3>
            <ul>
                <li><a href="<?= url('/about') ?>">About</a></li>
                <li><a href="<?= url('/contact') ?>">Contact</a></li>
                <li><a href="<?= url('/privacy') ?>">Privacy policy</a></li>
                <li><a href="<?= url('/terms') ?>">Terms of service</a></li>
            </ul>
        </div>
    </div>
    <div class="app-container footer-bottom">
        <p>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</p>
        <p class="footer-note">Scope, timing, and compensation are discussed before work is accepted.</p>
    </div>
</footer>

<button class="icon button back-to-top" type="button" data-back-to-top aria-label="Back to top"><?= svg_icon('arrow-up', 'icon', 18) ?></button>

<script>
    function talabalitaSetLanguage(code) {
        var value = '/en/' + code;
        var attributes = ';path=/;max-age=31536000;samesite=lax';
        document.cookie = 'googtrans=' + value + attributes;
        if (location.hostname && location.hostname.indexOf('.') !== -1) {
            document.cookie = 'googtrans=' + value + attributes + ';domain=' + location.hostname;
        }
        window.location.reload();
    }
</script>
<?php if ($currentLanguage !== 'en'): ?>
    <div id="google_translate_element" class="google-translate-element" aria-hidden="true"></div>
    <script>
        function googleTranslateElementInit() {
            new google.translate.TranslateElement({ pageLanguage: 'en', autoDisplay: false }, 'google_translate_element');
        }
    </script>
    <script src="https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit" async></script>
    <script>
        // Google Translate pushes the page down for its toolbar. The toolbar is
        // hidden with CSS (removing it breaks translation), so just reset the offset.
        (function () {
            function resetTranslateOffset() {
                document.body.style.top = '0';
                document.body.style.marginTop = '0';
                document.documentElement.style.marginTop = '0';
            }
            document.addEventListener('DOMContentLoaded', resetTranslateOffset);
            window.addEventListener('load', resetTranslateOffset);
            resetTranslateOffset();
        })();
    </script>
<?php endif; ?>

<?php partial('scripts'); ?>
</body>
</html>
