<?php
$statusInfo = status_meta($profile['status']);
?>
<div class="admin-profile-top">
    <div class="admin-profile-summary">
        <span class="profile-avatar admin-profile-avatar <?= e(avatar_tone((int) $profile['id'] + 3)) ?>">
            <?php if (!empty($profile['photo'])): ?>
                <img src="<?= e(upload_url($profile['photo'])) ?>" alt="<?= e($profile['name']) ?>">
            <?php else: ?>
                <span><?= e(initials($profile['name'])) ?></span>
            <?php endif; ?>
        </span>
        <div class="admin-profile-identity">
            <div class="admin-profile-name">
                <h2><?= e($profile['name']) ?></h2>
                <span class="badge badge-status badge-<?= e($statusInfo[1]) ?>"><?= e($statusInfo[0]) ?></span>
                <?php if (!empty($profile['is_verified'])): ?><span class="badge badge-verified"><?= svg_icon('badge', 'icon', 12) ?> Verified</span><?php endif; ?>
                <?php if (!empty($profile['is_featured'])): ?><span class="badge badge-featured"><?= svg_icon('spark', 'icon', 12) ?> Featured</span><?php endif; ?>
            </div>
            <p class="admin-profile-headline"><?= e($profile['headline']) ?></p>
            <div class="admin-profile-meta">
                <span><?= svg_icon('mail', 'icon', 14) ?> <a href="mailto:<?= e($profile['email']) ?>"><?= e($profile['email']) ?></a></span>
                <span><?= svg_icon('pin', 'icon', 14) ?> <?= e($profile['city']) ?></span>
                <span><?= svg_icon('grid', 'icon', 14) ?> <?= e($profile['category_name'] ?? 'No category') ?></span>
                <span><?= svg_icon('dollar', 'icon', 14) ?> <?= e(rate_display($profile['hourly_rate_min'], $profile['hourly_rate_max'])) ?></span>
                <span><?= svg_icon('eye', 'icon', 14) ?> <?= (int) $profile['views'] ?> views</span>
                <span><?= svg_icon('briefcase', 'icon', 14) ?> <?= (int) $profile['years_experience'] ?> yrs</span>
                <span><?= svg_icon('star', 'icon', 14) ?> <?= (int) $messageCount ?> historical messages</span>
            </div>
        </div>
    </div>
    <p class="muted-small">Private team application — not published as a public profile.</p>
</div>

<?php if (!empty($profile['rejection_note'])): ?>
    <div class="red message">
        <?= svg_icon('alert', 'icon', 18) ?>
        <span><strong>Last note to the applicant:</strong> <?= e($profile['rejection_note']) ?></span>
    </div>
<?php endif; ?>

<div class="admin-columns admin-columns-profile">
    <div class="admin-main-stack">
        <section class="admin-panel">
            <div class="admin-panel-head">
                <div><h2>About</h2></div>
            </div>
            <div class="admin-prose">
                <?= !empty($profile['bio']) ? render_bio((string) $profile['bio']) : '<p class="muted">No bio written yet.</p>' ?>
            </div>
            <div class="admin-detail-grid">
                <div><span>Availability</span><strong><?= e(availability_meta($profile['availability'])[0]) ?></strong></div>
                <div><span>English</span><strong><?= e(english_label($profile['english_level'])) ?></strong></div>
                <div><span>Time zone</span><strong><?= e($profile['timezone']) ?></strong></div>
                <div><span>Member since</span><strong><?= time_tag($profile['user_created_at']) ?></strong></div>
                <div><span>Submitted</span><strong><?= e(time_ago($profile['updated_at'])) ?></strong></div>
                <div><span>Intro video</span><strong><?= !empty($profile['video_url']) ? 'Yes' : 'No' ?></strong></div>
            </div>
            <?php if (!empty($profile['video_url'])): ?>
                <a class="text-link text-link-sm" href="<?= e($profile['video_url']) ?>" target="_blank" rel="noopener nofollow">Open intro video <?= svg_icon('external', 'icon', 13) ?></a>
            <?php endif; ?>
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head">
                <div><h2>Skills</h2><p><?= count($skills) ?> listed</p></div>
            </div>
            <?php if ($skills): ?>
                <div class="skill-cloud">
                    <?php foreach ($skills as $skill): ?>
                        <span class="skill-pill"><strong><?= e($skill['name']) ?></strong><small><?= e(skill_level_label($skill['level'])) ?></small></span>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="muted-small">No skills listed.</p>
            <?php endif; ?>
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head">
                <div><h2>Portfolio</h2><p><?= count($portfolio) ?> case studies</p></div>
            </div>
            <?php if ($portfolio): ?>
                <div class="admin-portfolio-list">
                    <?php foreach ($portfolio as $item): ?>
                        <article class="admin-portfolio-item">
                            <?php if (!empty($item['image'])): ?>
                                <span class="admin-portfolio-thumb"><img src="<?= e(upload_url($item['image'])) ?>" alt="" loading="lazy"></span>
                            <?php else: ?>
                                <span class="admin-portfolio-thumb admin-portfolio-thumb-empty"><?= svg_icon('briefcase', 'icon', 18) ?></span>
                            <?php endif; ?>
                            <div>
                                <strong><?= e($item['title']) ?></strong>
                                <?php if (!empty($item['outcome'])): ?><span class="outcome-pill"><?= svg_icon('chart', 'icon', 12) ?> <?= e($item['outcome']) ?></span><?php endif; ?>
                                <p><?= e(excerpt_text((string) $item['description'], 180)) ?></p>
                                <?php if (!empty($item['link'])): ?>
                                    <a class="text-link text-link-sm" href="<?= e($item['link']) ?>" target="_blank" rel="noopener nofollow">Project link <?= svg_icon('external', 'icon', 12) ?></a>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="inline-empty">
                    <?= svg_icon('briefcase', 'icon', 20) ?>
                    <p>No portfolio items yet. This is a strong reason to send the profile back.</p>
                </div>
            <?php endif; ?>
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head">
                <div><h2>Testimonials</h2><p><?= count($testimonials) ?> collected</p></div>
            </div>
            <?php if ($testimonials): ?>
                <div class="admin-testimonial-list">
                    <?php foreach ($testimonials as $testimonial): ?>
                        <article class="admin-testimonial">
                            <div class="admin-testimonial-head">
                                <strong><?= e($testimonial['client_name']) ?></strong>
                                <?= stars_html((float) $testimonial['rating']) ?>
                                <span class="badge badge-status badge-<?= $testimonial['status'] === 'approved' ? 'success' : ($testimonial['status'] === 'pending' ? 'warning' : 'muted') ?>"><?= e(ucfirst($testimonial['status'])) ?></span>
                            </div>
                            <?php if (!empty($testimonial['photo']) || !empty($testimonial['cover'])): ?>
                                <div class="admin-testimonial-media">
                                    <?php if (!empty($testimonial['photo'])): ?>
                                        <img class="testimonial-thumb-avatar" src="<?= e(upload_url($testimonial['photo'])) ?>" alt="">
                                    <?php endif; ?>
                                    <?php if (!empty($testimonial['cover'])): ?>
                                        <img class="testimonial-thumb-cover" src="<?= e(upload_url($testimonial['cover'])) ?>" alt="Cover photo for this testimonial">
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <div class="testimonial-media-forms">
                                <form class="form testimonial-media-form" method="post" enctype="multipart/form-data" action="<?= url('/admin/testimonials/' . (int) $testimonial['id'] . '/media') ?>">
                                    <?= csrf_field() ?>
                                    <label class="basic primary button small file-button" for="admin-testimonial-photo-<?= (int) $testimonial['id'] ?>">Client photo</label>
                                    <input class="sr-only" type="file" id="admin-testimonial-photo-<?= (int) $testimonial['id'] ?>" name="photo" accept="image/jpeg,image/png,image/webp" data-auto-submit>
                                    <?php if (!empty($testimonial['photo'])): ?>
                                        <button class="link-button link-button-danger" type="submit" name="remove" value="photo">Remove</button>
                                    <?php endif; ?>
                                </form>
                                <form class="form testimonial-media-form" method="post" enctype="multipart/form-data" action="<?= url('/admin/testimonials/' . (int) $testimonial['id'] . '/media') ?>">
                                    <?= csrf_field() ?>
                                    <label class="basic primary button small file-button" for="admin-testimonial-cover-<?= (int) $testimonial['id'] ?>">Cover photo</label>
                                    <input class="sr-only" type="file" id="admin-testimonial-cover-<?= (int) $testimonial['id'] ?>" name="cover" accept="image/jpeg,image/png,image/webp" data-auto-submit>
                                    <?php if (!empty($testimonial['cover'])): ?>
                                        <button class="link-button link-button-danger" type="submit" name="remove" value="cover">Remove</button>
                                    <?php endif; ?>
                                </form>
                                <p class="field-hint">Managed by Talabalita, not the client.</p>
                            </div>

                            <p>“<?= e($testimonial['quote']) ?>”</p>
                            <small><?= e(trim(($testimonial['client_role'] ?? '') . ($testimonial['client_company'] ? ', ' . $testimonial['client_company'] : ''), ', ')) ?> · <?= time_tag($testimonial['created_at']) ?></small>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="muted-small">No testimonials yet.</p>
            <?php endif; ?>
        </section>
    </div>

    <aside class="admin-side-stack">
        <section class="admin-panel admin-panel-review">
            <div class="admin-panel-head">
                <div><h2>Review decision</h2><p>Actions take effect immediately.</p></div>
            </div>

            <?php if ($profile['status'] !== 'approved'): ?>
                <form class="form" method="post" action="<?= url('/admin/profiles/' . (int) $profile['id'] . '/action') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="approve">
                    <button class="primary fluid button" type="submit"><?= svg_icon('check', 'icon', 16) ?> Approve &amp; publish</button>
                </form>
            <?php endif; ?>

            <details class="admin-reject" <?= $profile['status'] === 'pending' ? 'open' : '' ?>>
                <summary>Send back with a note</summary>
                <form class="form" method="post" action="<?= url('/admin/profiles/' . (int) $profile['id'] . '/action') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reject">
                    <div class="field">
                        <label for="reject-note">What should the team applicant update?</label>
                        <textarea id="reject-note" name="note" rows="4" maxlength="255" placeholder="e.g. Add at least two case studies and a clear headline." required></textarea>
                    </div>
                    <button class="basic primary fluid button" type="submit">Send note &amp; unpublish</button>
                </form>
            </details>

            <div class="admin-action-secondary">
                <form class="form" method="post" action="<?= url('/admin/profiles/' . (int) $profile['id'] . '/action') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="verify">
                    <button class="basic button small" type="submit"><?= svg_icon('badge', 'icon', 15) ?> <?= !empty($profile['is_verified']) ? 'Remove verification' : 'Mark verified' ?></button>
                </form>
                <form class="form" method="post" action="<?= url('/admin/profiles/' . (int) $profile['id'] . '/action') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="feature">
                    <button class="basic button small" type="submit"><?= svg_icon('spark', 'icon', 15) ?> <?= !empty($profile['is_featured']) ? 'Unfeature' : 'Feature' ?></button>
                </form>
                <?php if ($profile['status'] !== 'hidden'): ?>
                    <form class="form" method="post" action="<?= url('/admin/profiles/' . (int) $profile['id'] . '/action') ?>" data-confirm="Hide this profile from the public site?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="hide">
                        <button class="basic button small link-button-danger" type="submit"><?= svg_icon('eye', 'icon', 15) ?> Hide profile</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head">
                <div><h2>Profile strength</h2></div>
            </div>
            <?php
            $adminCompleteness = profile_completeness($profile, count($skills), count($portfolio), count(array_filter($testimonials, static fn ($t) => $t['status'] === 'approved')));
            ?>
            <div class="admin-strength">
                <span class="percent-pill"><?= (int) $adminCompleteness['percent'] ?>%</span>
                <div class="green ui-progress"><div class="bar"><div class="ui-progress" style="width: <?= (int) $adminCompleteness['percent'] ?>%"></div></div></div>
            </div>
            <ul class="checklist checklist-compact">
                <?php foreach ($adminCompleteness['checks'] as $check): ?>
                    <li class="<?= $check['done'] ? 'is-done' : '' ?>">
                        <span class="checklist-mark"><?= $check['done'] ? svg_icon('check', 'icon', 13) : '<span></span>' ?></span>
                        <span class="checklist-label"><?= e($check['label']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head">
                <div><h2>Details</h2></div>
            </div>
            <div class="admin-key-values">
                <div><span>Profile ID</span><strong>#<?= (int) $profile['id'] ?></strong></div>
                <div><span>Slug</span><strong><?= e($profile['slug']) ?></strong></div>
                <div><span>Approved</span><strong><?= $profile['approved_at'] ? time_tag($profile['approved_at']) : '—' ?></strong></div>
                <div><span>Last update</span><strong><?= e(time_ago($profile['updated_at'])) ?></strong></div>
                <div><span>Token</span><strong class="admin-token"><?= e(substr($profile['testimonial_token'], 0, 10)) ?>…</strong></div>
            </div>
        </section>
    </aside>
</div>
