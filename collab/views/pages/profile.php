<?php
$firstName = explode(' ', $profile['name'])[0];
$availability = availability_meta($profile['availability']);
$isSaved = is_shortlisted((int) $profile['id']);
$shareUrl = app_url('/va/' . $profile['slug']);
$ratingCount = count($testimonials);
?>
<section class="profile-hero">
    <div class="app-container">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Find talent', 'url' => '/browse'], ['label' => $profile['category_name'], 'url' => '/category/' . $profile['category_slug']], ['label' => $profile['name']]]]); ?>

        <?php if ($isPreview): ?>
            <div class="preview-banner">
                <?= svg_icon('eye', 'icon', 20) ?>
                <div>
                    <strong>Preview mode</strong>
                    <p>Only you and our team can see this profile right now. It is currently <strong><?= e(status_meta($profile['status'])[0]) ?></strong> — the contact form is hidden until it is approved.</p>
                </div>
                <a class="basic primary button small" href="<?= url('/dashboard/profile') ?>">Edit profile</a>
            </div>
        <?php elseif ($isOwner): ?>
            <div class="preview-banner preview-banner-owner">
                <?= svg_icon('check', 'icon', 20) ?>
                <div>
                    <strong>This is your public profile</strong>
                    <p>Share this page with clients, or update your details in the dashboard.</p>
                </div>
                <a class="basic primary button small" href="<?= url('/dashboard/profile') ?>">Edit profile</a>
            </div>
        <?php endif; ?>

        <div class="profile-header">
            <div class="profile-cover <?= e(avatar_tone((int) $profile['id'])) ?>">
                <?php if (!empty($profile['cover'])): ?>
                    <img class="profile-cover-img" src="<?= e(upload_url($profile['cover'])) ?>" alt="">
                <?php endif; ?>
                <div class="profile-cover-rays" aria-hidden="true"></div>
                <div class="profile-cover-badges">
                    <?php if (!empty($profile['is_featured'])): ?><span class="badge badge-featured"><?= svg_icon('spark', 'icon', 13) ?> Featured</span><?php endif; ?>
                    <?php if (!empty($profile['is_verified'])): ?><span class="badge badge-verified"><?= svg_icon('badge', 'icon', 13) ?> Verified</span><?php endif; ?>
                    <span class="badge badge-availability availability-<?= e($availability[1]) ?>"><span class="dot"></span><?= e($availability[0]) ?></span>
                </div>
            </div>

            <div class="profile-header-body">
                <div class="profile-identity">
                    <span class="profile-avatar <?= e(avatar_tone((int) $profile['id'] + 3)) ?>">
                        <?php if (!empty($profile['photo'])): ?>
                            <img src="<?= e(upload_url($profile['photo'])) ?>" alt="<?= e($profile['name']) ?>">
                        <?php else: ?>
                            <span><?= e(initials($profile['name'])) ?></span>
                        <?php endif; ?>
                    </span>

                    <div class="profile-identity-text">
                        <h1><?= e($profile['name']) ?>
                            <?php if (!empty($profile['is_verified'])): ?>
                                <span class="verified-mark verified-mark-lg" title="Identity verified"><?= svg_icon('badge', 'icon', 19) ?></span>
                            <?php endif; ?>
                        </h1>
                        <p class="profile-headline"><?= e($profile['headline']) ?></p>
                        <div class="profile-meta">
                            <span><?= svg_icon('pin', 'icon', 15) ?> <?= e($profile['city']) ?></span>
                            <?php if ((int) $profile['years_experience'] > 0): ?>
                                <span><?= svg_icon('briefcase', 'icon', 15) ?> <?= (int) $profile['years_experience'] ?> years experience</span>
                            <?php endif; ?>
                            <span><?= svg_icon('clock', 'icon', 15) ?> <?= e($profile['timezone']) ?></span>
                            <span><?= svg_icon('users', 'icon', 15) ?> <?= e(english_label($profile['english_level'])) ?> English</span>
                        </div>
                    </div>
                </div>

                <div class="profile-actions">
                    <div class="rate-box">
                        <span>Hourly rate</span>
                        <strong><?= e(rate_display($profile['hourly_rate_min'], $profile['hourly_rate_max'])) ?></strong>
                        <?php if ($profile['category_name']): ?><small><?= e($profile['category_name']) ?></small><?php endif; ?>
                    </div>

                    <div class="profile-action-buttons">
                        <form class="form save-form" method="post" action="<?= url('/shortlist/toggle') ?>"
                              hx-post="<?= url('/shortlist/toggle') ?>" hx-trigger="submit"
                              hx-swap="none" hx-disabled-elt="find button">
                            <?= csrf_field() ?>
                            <input type="hidden" name="profile_id" value="<?= (int) $profile['id'] ?>">
                            <button type="submit" class="basic primary button js-save <?= $isSaved ? 'is-saved' : '' ?>"
                                    data-profile-id="<?= (int) $profile['id'] ?>"
                                    aria-pressed="<?= $isSaved ? 'true' : 'false' ?>">
                                <?= svg_icon('bookmark', 'icon', 17) ?>
                                <span class="js-save-label"><?= $isSaved ? 'Saved' : 'Save' ?></span>
                            </button>
                        </form>
                        <button type="button" class="basic button" data-copy="<?= e($shareUrl) ?>">
                            <?= svg_icon('external', 'icon', 17) ?> Share
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="profile-section">
    <div class="app-container profile-layout">
        <div class="profile-main">
            <section class="panel" id="about">
                <div class="panel-head">
                    <h2>About <?= e($firstName) ?></h2>
                </div>
                <div class="prose profile-bio">
                    <?php if (!empty($profile['bio'])): ?>
                        <?= render_bio($profile['bio']) ?>
                    <?php else: ?>
                        <p class="muted">This VA is still writing their introduction.</p>
                    <?php endif; ?>
                </div>

                <?php if (!empty($profile['video_url'])): ?>
                    <a class="video-link" href="<?= e($profile['video_url']) ?>" target="_blank" rel="noopener nofollow">
                        <span class="video-link-icon"><?= svg_icon('play', 'icon', 18) ?></span>
                        <span><strong>Watch the intro video</strong><small>Opens in a new tab</small></span>
                        <?= svg_icon('external', 'icon', 15) ?>
                    </a>
                <?php endif; ?>
            </section>

            <section class="panel" id="skills">
                <div class="panel-head">
                    <h2>Skills &amp; tools</h2>
                    <span class="panel-count"><?= count($skills) ?> listed</span>
                </div>
                <?php if ($skills): ?>
                    <div class="skill-cloud">
                        <?php foreach ($skills as $skill): ?>
                            <span class="skill-pill">
                                <strong><?= e($skill['name']) ?></strong>
                                <small><?= e(skill_level_label($skill['level'])) ?></small>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="muted">No skills listed yet.</p>
                <?php endif; ?>
            </section>

            <?php if ($certificates): ?>
                <section class="panel" id="certificates">
                    <div class="panel-head">
                        <h2>Certificates</h2>
                        <span class="panel-count"><?= count($certificates) ?> <?= count($certificates) === 1 ? 'credential' : 'credentials' ?></span>
                    </div>
                    <div class="certificate-grid">
                        <?php foreach ($certificates as $cert): ?>
                            <article class="certificate-card">
                                <?php if (!empty($cert['file'])): ?>
                                    <a class="certificate-thumb" href="<?= e(upload_url($cert['file'])) ?>" target="_blank" rel="noopener">
                                        <img src="<?= e(upload_url($cert['file'])) ?>" alt="<?= e($cert['title']) ?>" loading="lazy">
                                    </a>
                                <?php else: ?>
                                    <div class="certificate-thumb certificate-thumb-empty">
                                        <?= svg_icon('award', 'icon', 28) ?>
                                    </div>
                                <?php endif; ?>
                                <div class="certificate-body">
                                    <strong><?= e($cert['title']) ?></strong>
                                    <?php if (!empty($cert['issuer'])): ?><small>Issued by <?= e($cert['issuer']) ?></small><?php endif; ?>
                                    <?php if (!empty($cert['link'])): ?>
                                        <a class="text-link text-link-sm" href="<?= e($cert['link']) ?>" target="_blank" rel="noopener nofollow">Verify certificate <?= svg_icon('external', 'icon', 13) ?></a>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <section class="panel" id="portfolio">
                <div class="panel-head">
                    <h2>Portfolio &amp; case studies</h2>
                    <span class="panel-count"><?= count($portfolio) ?> <?= count($portfolio) === 1 ? 'case study' : 'case studies' ?></span>
                </div>

                <?php if ($portfolio): ?>
                    <div class="portfolio-grid">
                        <?php foreach ($portfolio as $index => $item): ?>
                            <article class="portfolio-card">
                                <figure class="portfolio-thumb <?= e(avatar_tone($index + 1)) ?>">
                                    <?php if (!empty($item['image'])): ?>
                                        <img src="<?= e(upload_url($item['image'])) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
                                    <?php else: ?>
                                        <span class="portfolio-thumb-icon"><?= svg_icon($profile['category_icon'] ?: 'briefcase', 'icon', 30) ?></span>
                                        <span class="portfolio-thumb-label">Case study <?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                                    <?php endif; ?>
                                </figure>
                                <div class="portfolio-body">
                                    <h3><?= e($item['title']) ?></h3>
                                    <?php if (!empty($item['description'])): ?>
                                        <p><?= nl2br(e($item['description'])) ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($item['outcome'])): ?>
                                        <div class="outcome"><span><?= svg_icon('chart', 'icon', 15) ?> Result</span><strong><?= e($item['outcome']) ?></strong></div>
                                    <?php endif; ?>
                                    <?php if (!empty($item['link'])): ?>
                                        <a class="text-link" href="<?= e($item['link']) ?>" target="_blank" rel="noopener nofollow">View project <?= svg_icon('external', 'icon', 14) ?></a>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="inline-empty">
                        <?= svg_icon('briefcase', 'icon', 22) ?>
                        <p><?= $isOwner ? 'Add your first case study to show clients what you can do.' : 'This VA is still adding portfolio examples.' ?></p>
                        <?php if ($isOwner): ?><a class="text-link" href="<?= url('/dashboard/portfolio/new') ?>">Add a case study <?= svg_icon('arrow', 'icon', 14) ?></a><?php endif; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="panel" id="testimonials">
                <div class="panel-head">
                    <h2>Client testimonials</h2>
                    <?php if ($ratingCount): ?>
                        <span class="rating-summary"><?= stars_html($ratingAvg) ?> <strong><?= e(number_format($ratingAvg, 1)) ?></strong> <span>(<?= $ratingCount ?>)</span></span>
                    <?php endif; ?>
                </div>

                <?php if ($testimonials): ?>
                    <div class="testimonial-grid">
                        <?php foreach ($testimonials as $testimonial): ?>
                            <blockquote class="testimonial-card" data-reveal>
                                <?php if (!empty($testimonial['cover'])): ?>
                                    <img class="testimonial-cover" src="<?= e(upload_url($testimonial['cover'])) ?>" alt="">
                                <?php endif; ?>
                                <div class="testimonial-stars"><?= stars_html((float) $testimonial['rating']) ?></div>
                                <p>“<?= e($testimonial['quote']) ?>”</p>
                                <footer>
                                    <?php if (!empty($testimonial['photo'])): ?>
                                        <img class="testimonial-avatar" src="<?= e(upload_url($testimonial['photo'])) ?>" alt="<?= e($testimonial['client_name']) ?>">
                                    <?php else: ?>
                                        <span class="testimonial-avatar <?= e(avatar_tone((int) $testimonial['id'])) ?>"><?= e(initials($testimonial['client_name'])) ?></span>
                                    <?php endif; ?>
                                    <span>
                                        <strong><?= e($testimonial['client_name']) ?></strong>
                                        <small>
                                            <?= e(trim(($testimonial['client_role'] ?? '') . ($testimonial['client_company'] ? ', ' . $testimonial['client_company'] : ''), ', ')) ?>
                                        </small>
                                    </span>
                                </footer>
                            </blockquote>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="inline-empty">
                        <?= svg_icon('star', 'icon', 22) ?>
                        <p><?= $isOwner ? 'No approved testimonials yet. Send your testimonial link to a happy client.' : 'No client testimonials yet.' ?></p>
                        <?php if ($isOwner): ?><a class="text-link" href="<?= url('/dashboard/testimonials') ?>">Get your testimonial link <?= svg_icon('arrow', 'icon', 14) ?></a><?php endif; ?>
                    </div>
                <?php endif; ?>
            </section>

            <?php if (!$isOwner): ?>
                <p class="report-link">
                    <?= svg_icon('flag', 'icon', 14) ?>
                    <a href="<?= url('/report?va=' . $profile['slug']) ?>">Report this profile</a>
                </p>
            <?php endif; ?>
        </div>

        <aside class="profile-aside">
            <div class="contact-card" id="contact">
                <div class="contact-card-head">
                    <span class="availability availability-<?= e($availability[1]) ?>"><span class="dot"></span><?= e($availability[0]) ?></span>
                    <span class="contact-rate"><?= e(rate_display($profile['hourly_rate_min'], $profile['hourly_rate_max'])) ?></span>
                </div>
                <h2>Message <?= e($firstName) ?></h2>
                <p class="contact-lede">Tell them about the work you need. Messages go straight to their inbox.</p>

                <?php if (!empty($replyToken)): ?>
                    <div class="reply-link-note">
                        <?= svg_icon('mail', 'icon', 16) ?>
                        <p>Message sent. Save your <a href="<?= url('/reply/' . e($replyToken)) ?>">private reply link</a> to check for a response — no account needed.</p>
                    </div>
                <?php endif; ?>

                <?php if ($isOwner): ?>
                    <div class="contact-owner">
                        <p>This is your profile. Clients will see a contact form right here.</p>
                        <a class="primary fluid button" href="<?= url('/dashboard/messages') ?>">View client messages</a>
                        <a class="basic primary fluid button" href="<?= url('/dashboard/testimonials') ?>">Get testimonial link</a>
                    </div>
                <?php elseif ($isPreview): ?>
                    <div class="contact-owner">
                        <p>The contact form will appear here once this profile is approved.</p>
                    </div>
                <?php else: ?>
                    <?php if ($contactErrors): ?>
                        <div class="red message form-errors" role="alert">
                            <?php foreach ($contactErrors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form class="form" method="post" action="<?= url('/va/' . $profile['slug'] . '/contact') ?>">
                        <?= csrf_field() ?>
                        <div class="hp-field" aria-hidden="true">
                            <label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                        </div>

                        <div class="field">
                            <label for="contact-name">Your name</label>
                            <input type="text" id="contact-name" name="name" required value="<?= e($oldContact['name'] ?? '') ?>">
                        </div>
                        <div class="field">
                            <label for="contact-email">Email</label>
                            <input type="email" id="contact-email" name="email" required value="<?= e($oldContact['email'] ?? '') ?>" placeholder="you@company.com">
                        </div>
                        <div class="field">
                            <label for="contact-company">Company <span>(optional)</span></label>
                            <input type="text" id="contact-company" name="company" value="<?= e($oldContact['company'] ?? '') ?>">
                        </div>
                        <div class="field">
                            <label for="contact-budget">Budget or hours <span>(optional)</span></label>
                            <input type="text" id="contact-budget" name="budget" maxlength="80" placeholder="e.g. $800/mo or 20 hrs/week" value="<?= e($oldContact['budget'] ?? '') ?>">
                        </div>
                        <div class="field">
                            <label for="contact-message">What do you need help with?</label>
                            <textarea id="contact-message" name="message" rows="5" required maxlength="5000" placeholder="Share the tasks, tools, and timeline."><?= e($oldContact['message'] ?? '') ?></textarea>
                        </div>

                        <button class="primary fluid button" type="submit">Send message <?= svg_icon('send', 'icon', 16) ?></button>
                        <p class="form-note">Your email is shared only with <?= e($firstName) ?> so they can reply. <a href="<?= url('/privacy') ?>">Privacy policy</a>.</p>
                    </form>
                <?php endif; ?>
            </div>

            <div class="trust-card">
                <h3><?= svg_icon('shield', 'icon', 18) ?> Why you can reach out safely</h3>
                <ul class="check-list check-list-dark">
                    <li><?= svg_icon('check', 'icon', 16) ?> No placement or introduction fees</li>
                    <li><?= svg_icon('check', 'icon', 16) ?> Profiles are reviewed before publishing</li>
                    <li><?= svg_icon('check', 'icon', 16) ?> We never ask VAs to pay to get hired</li>
                    <li><?= svg_icon('check', 'icon', 16) ?> Report anything that looks off</li>
                </ul>
            </div>

            <div class="aside-guides">
                <h3>Before you hire</h3>
                <?php foreach ($relatedGuides as $index => $guide): ?>
                    <a href="<?= url('/guides/' . $guide['slug']) ?>">
                        <span class="guide-number <?= e(avatar_tone($index + 4)) ?>"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <span><?= e($guide['title']) ?></span>
                        <?= svg_icon('arrow', 'icon', 14) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </aside>
    </div>
</section>

<?php if ($similar): ?>
    <section class="section section-similar">
        <div class="app-container">
            <div class="section-head">
                <div>
                    <span class="eyebrow">More talent</span>
                    <h2>Similar Filipino VAs</h2>
                </div>
                <?php if ($profile['category_slug']): ?>
                    <a class="text-link" href="<?= url('/category/' . $profile['category_slug']) ?>">All <?= e($profile['category_name']) ?> VAs <?= svg_icon('arrow', 'icon', 16) ?></a>
                <?php endif; ?>
            </div>
            <div class="va-grid">
                <?php foreach ($similar as $card): ?>
                    <?php partial('va-card', ['profile' => $card]); ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>
