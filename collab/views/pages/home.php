<?php
$heroBackdropTiles = [];
$allHeroServices = $services ?? [];
$heroBackdropSlugs = [
    'website-design-development',
    'social-media-management',
    'copywriting-content-production',
    'seo-content-optimization',
];
foreach ($heroBackdropSlugs as $heroSlug) {
    foreach ($allHeroServices as $heroService) {
        if (($heroService['slug'] ?? '') === $heroSlug) {
            $heroBackdropTiles[] = $heroService;
            break;
        }
    }
}
?>
<section class="hero">
    <div class="hero-service-backdrop" aria-hidden="true">
        <?php foreach ($heroBackdropTiles as $i => $tile): ?>
            <span class="hero-backdrop-tile hero-backdrop-tile-<?= (int) $i ?>" style="--tile-rot: <?= mt_rand(-6, 6) ?>deg">
                <img src="<?= e(asset($tile['image'])) ?>" alt="" loading="lazy" decoding="async">
            </span>
        <?php endforeach; ?>
    </div>
    <div class="app-container hero-grid">
        <div class="hero-copy">
            <span class="eyebrow"><span class="eyebrow-dot"></span> A digital agency built in the Philippines</span>
            <h1>Good work, delivered by a team that <span class="highlight"><span class="hero-typed-text" data-hero-typed>gets it done.</span></span></h1>
            <p class="hero-lede">Talabalita brings web, creative, marketing, content, and business support together under one agency. Tell us what you need; we’ll scope the work and coordinate the right people.</p>
            <div class="hero-cta-row">
                <a class="primary button" href="<?= url('/contact') ?>">Discuss your project <?= svg_icon('arrow', 'icon', 16) ?></a>
                <a class="basic primary button" href="#services">Explore services</a>
            </div>
            <ul class="hero-assurance" aria-label="What you can expect">
                <li><?= svg_icon('check', 'icon', 16) ?> Written scope and quote before work begins</li>
                <li><?= svg_icon('check', 'icon', 16) ?> One point of contact</li>
                <li><?= svg_icon('check', 'icon', 16) ?> Coordinated Filipino team</li>
            </ul>
            <div class="hero-note">
                <span class="hero-note-dot" aria-hidden="true"></span>
                <span>One point of contact. A coordinated Filipino delivery team.</span>
            </div>
        </div>
        <div class="hero-media">
            <div class="hero-photo">
                <img src="<?= e(asset($heroImage['src'])) ?>" alt="<?= e($heroImage['alt']) ?>" width="<?= (int) $heroImage['width'] ?>" height="<?= (int) $heroImage['height'] ?>" fetchpriority="high">
            </div>
            <button class="media-audio-toggle" type="button" data-hero-audio-toggle aria-label="Play founder message" aria-pressed="false">
                <span data-icon-play><?= svg_icon('play', 'icon', 15) ?></span>
                <span data-icon-pause hidden><?= svg_icon('pause', 'icon', 15) ?></span>
            </button>
            <audio data-hero-audio src="<?= e(asset('audio/audio.mp4')) ?>" preload="metadata"></audio>
        </div>
    </div>
    <?php if (!empty($teamMembers)): ?>
        <a class="button hero-team-scroll-button" href="#team" aria-label="Scroll to Meet the team section">
            <span class="team-floating-icon" aria-hidden="true"></span>
        </a>
    <?php endif; ?>
    <div class="hero-ocean-divider">
        <svg viewBox="0 0 1440 120" preserveAspectRatio="none" aria-hidden="true" focusable="false">
            <path fill="#c5e5d8" d="M0 36c190 64 320-24 510 6s280 76 470 44 290-62 460-20v54H0z"></path>
            <path fill="#d9eee6" d="M0 52c180 58 310-26 500-6s304 72 500 34 290-58 440-16v56H0z"></path>
            <path fill="#eef7f3" d="M0 72c176 48 304-28 500-10s304 68 500 26 290-50 440-8v40H0z"></path>
        </svg>
    </div>
</section>

<section class="section section-categories" id="services">
    <div class="app-container">
        <div class="section-head section-head-center">
            <div>
                <span class="eyebrow">What we do</span>
                <h2>Digital services for growing businesses</h2>
                <p class="section-lede">Choose one priority or combine services around a larger project. We’ll confirm the scope, timeline, and price before work begins.</p>
            </div>
        </div>
        <div class="service-view-toolbar">
            <div class="service-view-toggle" role="group" aria-label="Choose service layout" data-service-view-controls hidden>
                <button type="button" data-service-view="grid" aria-pressed="true">
                    <?= svg_icon('grid', 'icon', 17) ?><span>Grid</span>
                </button>
                <button type="button" data-service-view="list" aria-pressed="false">
                    <?= svg_icon('list', 'icon', 17) ?><span>List</span>
                </button>
            </div>
        </div>
        <div class="feature-grid service-grid" data-service-grid data-view="grid">
            <?php foreach ($services as $service): ?>
                <article class="feature-card service-card" id="<?= e('service-' . $service['slug']) ?>" data-reveal>
                    <img class="service-card-image" src="<?= e(asset($service['image'])) ?>" alt="<?= e($service['alt']) ?>" width="960" height="560" loading="lazy" decoding="async">
                    <div class="service-card-content">
                        <h3><?= e($service['title']) ?></h3>
                        <p><?= e($service['description']) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if (!empty($sponsors)): ?>
<div class="sponsor-band sponsor-band-home">
    <div class="app-container sponsor-band-inner">
        <div class="sponsor-marquee" role="region" aria-label="Our sponsors">
            <div class="sponsor-text-track">
                <?php foreach ([false, true] as $isDuplicate): ?>
                    <div class="sponsor-text-group"<?= $isDuplicate ? ' aria-hidden="true"' : '' ?>>
                        <?php foreach ($sponsors as $sponsor): ?>
                            <a
                                class="sponsor-text-link"
                                href="<?= e($sponsor['url']) ?>"
                                target="_blank"
                                rel="noopener nofollow"
                                <?= $isDuplicate ? 'tabindex="-1"' : '' ?>
                            ><?= e($sponsor['name']) ?></a>
                            <span class="sponsor-text-separator" aria-hidden="true">•</span>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (is_file(ROOT_PATH . '/views/partials/pricing-calculator.php')): ?>
    <?php partial('pricing-calculator', [
        'pricingServices' => $pricingServices ?? (function_exists('site_pricing_services') ? site_pricing_services() : []),
        'pricingAddons' => $pricingAddons ?? (function_exists('site_pricing_addons') ? site_pricing_addons() : []),
    ]); ?>
<?php endif; ?>

<?php if (!empty($caseStudies)): ?>
<section class="section case-studies-section" id="case-studies">
    <div class="app-container">
        <div class="section-head section-head-center">
            <div>
                <span class="eyebrow">Our work</span>
                <h2>Case studies</h2>
                <p class="section-lede">Explore client challenges, the work our agency coordinated, and outcomes we’re able to share.</p>
            </div>
        </div>
        <div class="case-study-grid">
            <?php foreach ($caseStudies as $caseStudy): ?>
                <?php partial('case-study-card', ['caseStudy' => $caseStudy]); ?>
            <?php endforeach; ?>
        </div>
        <div class="center-cta">
            <a class="basic primary button" href="<?= url('/case-studies') ?>">See all case studies <?= svg_icon('arrow', 'icon', 16) ?></a>
        </div>
    </div>
</section>
<?php endif; ?>

<?php
$projectShowcase = $recentWork;
$isMockProjects = false;
if (empty($projectShowcase)) {
    $isMockProjects = true;
    $projectShowcase = [
        [
            'title' => 'E-commerce Store Refresh',
            'category_name' => 'Web Design',
            'member_name' => 'Talabalita Team',
            'member_slug' => '',
            'summary' => 'A clean storefront redesign focused on faster browsing, clearer product pages, and a smoother checkout flow.',
            'image_url' => 'https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?auto=format&fit=crop&w=1200&h=800&q=80',
        ],
        [
            'title' => 'Brand & Social Media Kit',
            'category_name' => 'Branding',
            'member_name' => 'Talabalita Team',
            'member_slug' => '',
            'summary' => 'A cohesive visual identity and social template set designed to make the brand feel consistent and polished.',
            'image_url' => 'https://images.unsplash.com/photo-1634942537034-2531766767d1?auto=format&fit=crop&w=1200&h=800&q=80',
        ],
        [
            'title' => 'Service Website Launch',
            'category_name' => 'Web Development',
            'member_name' => 'Talabalita Team',
            'member_slug' => '',
            'summary' => 'A modern service website built to clearly present offers, build trust, and turn visitors into inquiries.',
            'image_url' => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=1200&h=800&q=80',
        ],
        [
            'title' => 'Marketing Campaign Dashboard',
            'category_name' => 'Digital Marketing',
            'member_name' => 'Talabalita Team',
            'member_slug' => '',
            'summary' => 'Campaign reporting visuals and landing page support to help track performance and improve lead quality.',
            'image_url' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=1200&h=800&q=80',
        ],
        [
            'title' => 'Content & SEO Growth Plan',
            'category_name' => 'SEO & Content',
            'member_name' => 'Talabalita Team',
            'member_slug' => '',
            'summary' => 'Search-focused content planning with on-page improvements to support steady organic visibility.',
            'image_url' => 'https://images.unsplash.com/photo-1499750310107-5fef28a66643?auto=format&fit=crop&w=1200&h=800&q=80',
        ],
        [
            'title' => 'Customer Support Workflow Setup',
            'category_name' => 'Business Support',
            'member_name' => 'Talabalita Team',
            'member_slug' => '',
            'summary' => 'Organized support processes and response templates to help a growing team handle inquiries with confidence.',
            'image_url' => 'https://images.unsplash.com/photo-1553877522-43269d4ea984?auto=format&fit=crop&w=1200&h=800&q=80',
        ],
    ];
}
?>
<?php if (!empty($projectShowcase)): ?>
<section class="section recent-projects-section" id="recent-projects">
    <div class="app-container">
        <div class="section-head section-head-center">
            <div>
                <span class="eyebrow">Recent work</span>
                <h2>Recent client projects</h2>
                <p class="section-lede">A snapshot of projects our team has delivered across web, design, marketing, and support.</p>
            </div>
        </div>
        <div class="recent-projects-grid">
            <?php foreach ($projectShowcase as $item): ?>
                <?php
                    $thumb = $item['image_url'] ?? null;
                    if (!$isMockProjects) {
                        $thumb = null;
                        if (upload_exists($item['image'] ?? null)) {
                            $thumb = upload_url($item['image']);
                        } elseif (upload_exists($item['member_cover'] ?? null)) {
                            $thumb = upload_url($item['member_cover']);
                        } elseif (upload_exists($item['member_photo'] ?? null)) {
                            $thumb = upload_url($item['member_photo']);
                        }
                    }
                    $summary = trim((string) ($item['summary'] ?? ($item['outcome'] ?: $item['description'] ?: '')));
                    $href = !empty($item['member_slug']) ? url('/team/' . $item['member_slug']) : url('/contact');
                ?>
                <a class="recent-project-card" href="<?= e($href) ?>">
                    <span class="recent-project-media">
                        <?php if ($thumb): ?>
                            <img src="<?= e($thumb) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
                        <?php else: ?>
                            <span class="recent-project-media-fallback"><?= e(initials($item['member_name'] ?? 'Project')) ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="recent-project-body">
                        <?php if (!empty($item['category_name'])): ?>
                            <span class="recent-project-tag"><?= e($item['category_name']) ?></span>
                        <?php endif; ?>
                        <span class="recent-project-title"><?= e($item['title']) ?></span>
                        <?php if ($summary !== ''): ?>
                            <span class="recent-project-summary"><?= e(excerpt_text($summary, 100)) ?></span>
                        <?php endif; ?>
                        <span class="recent-project-meta">
                            <span class="recent-project-by"><?= $isMockProjects ? 'Sample project' : 'By ' . e($item['member_name']) ?></span>
                            <span class="recent-project-link"><?= $isMockProjects ? 'Inquire' : 'View' ?> <?= svg_icon('arrow', 'icon', 14) ?></span>
                        </span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
        <?php if ($isMockProjects): ?>
            <p class="recent-projects-note">Sample showcase projects shown for presentation. Real client projects will appear here as they’re published.</p>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php
$testimonialShowcase = $recentClients ?? [];
$isMockTestimonials = false;
if (empty($testimonialShowcase)) {
    $isMockTestimonials = true;
    $testimonialShowcase = [
        [
            'client_name' => 'Sarah Mitchell',
            'client_role' => 'Marketing Manager',
            'client_company' => 'BrightWave Co.',
            'quote' => 'Talabalita made the whole process easy. Communication was clear, deadlines were met, and the final result looked polished and professional.',
            'rating' => 5,
            'photo_url' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=200&h=200&q=80',
        ],
        [
            'client_name' => 'Daniel Reyes',
            'client_role' => 'Founder',
            'client_company' => 'Northpeak Studio',
            'quote' => 'The team understood what we needed right away. They were organized, responsive, and delivered work that exceeded our expectations.',
            'rating' => 5,
            'photo_url' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=200&h=200&q=80',
        ],
        [
            'client_name' => 'Emily Carter',
            'client_role' => 'Operations Lead',
            'client_company' => 'Luma Services',
            'quote' => 'Reliable, detail-oriented, and easy to work with. It felt like having a trusted team that genuinely cared about the outcome.',
            'rating' => 5,
            'photo_url' => 'https://images.unsplash.com/photo-1487412720507-e7ab37603c6f?auto=format&fit=crop&w=200&h=200&q=80',
        ],
    ];
}
$testimonialRatings = array_values(array_filter(array_map(static fn ($t) => (int) ($t['rating'] ?? 0), $testimonialShowcase)));
$testimonialCount = count($testimonialRatings);
$testimonialAverage = $testimonialCount > 0 ? array_sum($testimonialRatings) / $testimonialCount : 0.0;
?>
<?php if (!empty($testimonialShowcase)): ?>
<section class="section testimonials-section" id="testimonials">
    <div class="app-container">
        <div class="section-head section-head-center">
            <div>
                <span class="eyebrow">Client satisfaction</span>
                <h2>What clients say about working with us</h2>
                <p class="section-lede">Trusted support, clear communication, and work delivered with care.</p>
                <?php if (!$isMockTestimonials && $testimonialCount > 0): ?>
                    <p class="testimonial-summary">
                        <span class="testimonial-summary-stars" aria-hidden="true">★★★★★</span>
                        <span><strong class="testimonial-summary-score"><?= number_format($testimonialAverage, 1) ?></strong> average from <?= (int) $testimonialCount ?> client review<?= $testimonialCount === 1 ? '' : 's' ?></span>
                    </p>
                <?php endif; ?>
            </div>
        </div>
        <div class="testimonials-grid">
            <?php foreach ($testimonialShowcase as $t): ?>
                <?php
                    $name = trim((string) ($t['client_name'] ?? 'Client'));
                    $roleParts = array_filter([(string) ($t['client_role'] ?? ''), (string) ($t['client_company'] ?? '')]);
                    $roleLine = implode(' · ', $roleParts);
                    $quote = trim((string) ($t['quote'] ?? ''));
                    $rating = max(1, min(5, (int) ($t['rating'] ?? 5)));
                    $photo = $t['photo_url'] ?? null;
                    if (!$isMockTestimonials && upload_exists($t['photo'] ?? null)) {
                        $photo = upload_url($t['photo']);
                    } elseif (!$isMockTestimonials) {
                        $photo = null;
                    }
                ?>
                <article class="testimonial-card-modern">
                    <div class="testimonial-card-top">
                        <div class="testimonial-stars" aria-label="<?= $rating ?> out of 5 stars">
                            <?php for ($i = 0; $i < 5; $i++): ?>
                                <span class="<?= $i < $rating ? 'is-filled' : '' ?>">★</span>
                            <?php endfor; ?>
                        </div>
                        <p class="testimonial-quote">“<?= e($quote) ?>”</p>
                    </div>
                    <div class="testimonial-person">
                        <span class="testimonial-avatar">
                            <?php if (!empty($photo)): ?>
                                <img src="<?= e($photo) ?>" alt="<?= e($name) ?>" loading="lazy">
                            <?php else: ?>
                                <span class="testimonial-avatar-fallback"><?= e(initials($name)) ?></span>
                            <?php endif; ?>
                        </span>
                        <span class="testimonial-person-meta">
                            <strong><?= e($name) ?></strong>
                            <?php if ($roleLine !== ''): ?>
                                <span><?= e($roleLine) ?></span>
                            <?php endif; ?>
                        </span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if ($isMockTestimonials): ?>
            <p class="recent-projects-note">Sample testimonials shown for presentation. Verified client feedback will appear here once published.</p>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<section class="section section-why">
    <div class="app-container">
        <div class="section-head section-head-center">
            <div>
                <span class="eyebrow">A better way to get support</span>
                <h2>One accountable agency. A team behind the work.</h2>
                <p class="section-lede">You brief us once. We coordinate delivery, keep work aligned to the agreed scope, and bring you in for review at the right points.</p>
            </div>
        </div>
        <div class="feature-grid">
            <article class="feature-card" data-reveal>
                <span class="feature-icon"><?= svg_icon('mail', 'icon', 24) ?></span>
                <h3>Clear communication</h3>
                <p>Have one main contact for project questions, updates, and approvals rather than coordinating every contributor yourself.</p>
            </article>
            <article class="feature-card" data-reveal>
                <span class="feature-icon"><?= svg_icon('check', 'icon', 24) ?></span>
                <h3>Scoped before we start</h3>
                <p>We agree on deliverables, timing, revisions, and the total project price in a proposal before work begins.</p>
            </article>
            <article class="feature-card" data-reveal>
                <span class="feature-icon"><?= svg_icon('shield', 'icon', 24) ?></span>
                <h3>Reviewed delivery</h3>
                <p>Work is coordinated against the brief and reviewed before handover. You get a chance to provide feedback at agreed milestones.</p>
            </article>
        </div>
    </div>
</section>

<section class="section client-collaboration-section" id="live-support">
    <div class="app-container">
        <div class="client-collaboration-panel">
            <div class="client-collaboration-copy">
                <div class="client-collaboration-kicker">
                    <span class="eyebrow">Talk to our team</span>
                </div>
                <h2>Get help in a chat or video call.</h2>
                <p>Choose how you’d like to connect. An administrator reviews each request and approves access before a private session opens.</p>
                <p class="client-support-assurance"><?= svg_icon('shield', 'icon', 17) ?> No account needed. We’ll use your name and email to manage your request.</p>
            </div>
            <form class="client-support-form" method="post" action="<?= url('/support/request') ?>">
                <?= csrf_field() ?>
                <div class="hp-field" aria-hidden="true">
                    <label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                </div>
                <div class="client-support-fields">
                    <div class="field">
                        <label for="support-name">Your name</label>
                        <input id="support-name" name="name" type="text" required maxlength="120" autocomplete="name" value="<?= e($supportOld['name'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="support-email">Email address</label>
                        <input id="support-email" name="email" type="email" required maxlength="190" autocomplete="email" placeholder="you@example.com" value="<?= e($supportOld['email'] ?? '') ?>">
                    </div>
                </div>
                <div class="client-support-options">
                    <button class="client-support-option" type="submit" name="mode" value="chat">
                        <span class="client-collaboration-icon"><?= svg_icon('chat', 'icon', 22) ?></span>
                        <span class="client-support-option-copy"><strong>Request live chat</strong><small>Message our team in real time</small></span>
                        <?= svg_icon('arrow', 'client-support-option-arrow', 18) ?>
                    </button>
                    <button class="client-support-option" type="submit" name="mode" value="video">
                        <span class="client-collaboration-icon"><?= svg_icon('video', 'icon', 22) ?></span>
                        <span class="client-support-option-copy"><strong>Request a video call</strong><small>Talk face-to-face with our team</small></span>
                        <?= svg_icon('arrow', 'client-support-option-arrow', 18) ?>
                    </button>
                </div>
                <p class="client-support-privacy">By requesting a session, you agree to our <a href="<?= url('/privacy') ?>">Privacy Policy</a>.</p>
            </form>
        </div>
    </div>
</section>

<?php if (!empty($teamMembers)): ?>
<section class="section team-section" id="team">
    <div class="app-container">
        <div class="section-head section-head-center">
            <div>
                <span class="eyebrow">Meet the team</span>
                <h2>The people behind the work</h2>
                <p class="section-lede">Get to know the specialists who help bring our clients’ projects to life.</p>
            </div>
        </div>
        <div class="team-grid">
            <?php foreach ($teamMembers as $member): ?>
                <a class="team-card team-card-minimal" href="<?= url('/team/' . $member['slug']) ?>">
                    <span class="team-card-photo">
                        <?php if (!empty($member['photo'])): ?>
                            <img src="<?= e(upload_url($member['photo'])) ?>" alt="<?= e($member['name']) ?>" loading="lazy">
                        <?php else: ?>
                            <span class="team-card-initials" aria-hidden="true"><?= e(initials($member['name'])) ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="team-card-body">
                        <span class="team-card-name"><?= e($member['name']) ?></span>
                        <span class="team-card-role"><?= e($member['headline']) ?></span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section founder-section">
    <div class="app-container">
        <div class="founder-card">
            <figure class="founder-figure" data-reveal>
                <div class="founder-image-stage">
                    <img class="founder-image" src="<?= e(asset('img/founder.webp')) ?>" alt="Talabalita founder wearing a navy suit" width="1024" height="1536" loading="lazy">
                </div>
                <figcaption class="founder-caption">Founder &amp; Solo Entrepreneur</figcaption>
            </figure>
            <div class="founder-copy">
                <span class="eyebrow">A founder-led agency</span>
                <h2>Personal accountability, with the right people behind the work.</h2>
                <p>I’m the founder of Talabalita. I lead each client relationship and shape the work around what the project needs. When it calls for a wider skill set, I coordinate Filipino specialists—so you have one clear point of contact and a team assembled for the job.</p>
                <a class="text-link" href="<?= url('/about') ?>">Learn more about Talabalita <?= svg_icon('arrow', 'icon', 16) ?></a>
            </div>
        </div>
    </div>
</section>

<section class="section section-how">
    <div class="app-container">
        <div class="how-panel">
            <div class="how-copy">
                <span class="eyebrow eyebrow-light">How projects work</span>
                <h2>From first conversation to finished work</h2>
                <ol class="step-list">
                    <li><span class="step-num">1</span><div><strong>Tell us the goal</strong><p>Share what you need, what success looks like, and any timing or budget constraints.</p></div></li>
                    <li><span class="step-num">2</span><div><strong>Review your proposal</strong><p>We confirm the scope, deliverables, schedule, and total price for your approval.</p></div></li>
                    <li><span class="step-num">3</span><div><strong>Kick off and deliver</strong><p>Our team works to the agreed plan, shares progress, and brings you in for reviews.</p></div></li>
                    <li><span class="step-num">4</span><div><strong>Approve and hand over</strong><p>We complete agreed revisions and provide the final files, access, or documentation.</p></div></li>
                </ol>
                <a class="yellow button" href="<?= url('/how-it-works') ?>">See the full process <?= svg_icon('arrow', 'icon', 17) ?></a>
            </div>
            <div class="how-va">
                <span class="eyebrow eyebrow-light">For Filipino talent</span>
                <h3>Bring your skills to a collaborative team.</h3>
                <p>We welcome thoughtful, reliable people across digital, creative, marketing, and operations roles.</p>
                <ul class="check-list check-list-light">
                    <li><?= svg_icon('check', 'icon', 17) ?> Share your experience and work samples</li>
                    <li><?= svg_icon('check', 'icon', 17) ?> Be considered for relevant client projects</li>
                    <li><?= svg_icon('check', 'icon', 17) ?> Discuss scope and engagement terms before accepting work</li>
                </ul>
                <a class="basic primary button button-light" href="<?= url('/join-team') ?>">Explore team opportunities</a>
            </div>
        </div>
    </div>
</section>

<section class="section section-faq">
    <div class="app-container narrow-container">
        <div class="section-head section-head-center">
            <div>
                <span class="eyebrow">Good to know</span>
                <h2>Frequently asked questions</h2>
            </div>
        </div>
        <div class="faq-list">
            <?php foreach ((function_exists('site_faqs') ? site_faqs() : []) as $faq): ?>
                <details class="faq-item">
                    <summary><?= e($faq['question']) ?></summary>
                    <p><?= e($faq['answer']) ?></p>
                </details>
            <?php endforeach; ?>
        </div>
        <div class="center-cta">
            <p>Have a project in mind?</p>
            <a class="primary button" href="<?= url('/contact') ?>">Request a proposal <?= svg_icon('arrow', 'icon', 16) ?></a>
        </div>
    </div>
</section>
