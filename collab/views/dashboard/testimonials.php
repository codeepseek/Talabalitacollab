<?php
$approved = array_filter($testimonials, static fn ($t) => $t['status'] === 'approved');
$pending = array_filter($testimonials, static fn ($t) => $t['status'] === 'pending');
$hidden = array_filter($testimonials, static fn ($t) => $t['status'] === 'hidden');
?>
<section class="dash-card request-card">
    <div class="request-card-head">
        <div>
            <span class="eyebrow">Your private testimonial link</span>
            <h2>Ask a happy client for a few kind words</h2>
            <p>Send this link to a past client. They can submit a testimonial without creating an account. You approve it before it appears on your profile.</p>
        </div>
        <span class="request-icon"><?= svg_icon('star', 'icon', 26) ?></span>
    </div>

    <div class="copy-row">
        <input type="text" readonly value="<?= e($requestUrl) ?>" aria-label="Your testimonial request link" data-select-on-focus>
        <button class="primary button small" type="button" data-copy="<?= e($requestUrl) ?>"><?= svg_icon('external', 'icon', 15) ?> Copy link</button>
    </div>

    <div class="request-steps">
        <div><span>1</span> Copy the link</div>
        <div><span>2</span> Send it to a client by email</div>
        <div><span>3</span> Review and approve their words</div>
    </div>
</section>

<div class="dash-card">
    <div class="dash-card-head">
        <div>
            <h2>Testimonials</h2>
            <p><?= count($approved) ?> published · <?= count($pending) ?> waiting for you · <?= count($hidden) ?> hidden</p>
        </div>
    </div>

    <?php if ($testimonials): ?>
        <div class="testimonial-admin-list">
            <?php foreach ($testimonials as $testimonial): ?>
                <article class="testimonial-admin-item <?= $testimonial['status'] === 'pending' ? 'is-pending' : '' ?>">
                    <div class="testimonial-admin-head">
                        <?php if (!empty($testimonial['photo'])): ?>
                            <img class="testimonial-thumb-avatar" src="<?= e(upload_url($testimonial['photo'])) ?>" alt="">
                        <?php else: ?>
                            <span class="msg-avatar"><?= e(initials($testimonial['client_name'])) ?></span>
                        <?php endif; ?>
                        <div class="testimonial-admin-meta">
                            <strong><?= e($testimonial['client_name']) ?></strong>
                            <span>
                                <?= e(trim(($testimonial['client_role'] ?? '') . ($testimonial['client_company'] ? ', ' . $testimonial['client_company'] : ''), ', ')) ?>
                                · <?= e(time_ago($testimonial['created_at'])) ?>
                            </span>
                        </div>
                        <div class="testimonial-admin-stars">
                            <?= stars_html((float) $testimonial['rating']) ?>
                            <?php
                            $statusInfo = $testimonial['status'] === 'approved'
                                ? ['Published', 'success']
                                : ($testimonial['status'] === 'pending' ? ['Awaiting approval', 'warning'] : ['Hidden', 'muted']);
                            ?>
                            <span class="badge badge-status badge-<?= e($statusInfo[1]) ?>"><?= e($statusInfo[0]) ?></span>
                        </div>
                    </div>

                    <?php if (!empty($testimonial['cover'])): ?>
                        <img class="testimonial-thumb-cover" src="<?= e(upload_url($testimonial['cover'])) ?>" alt="Cover photo for this testimonial">
                    <?php endif; ?>

                    <div class="testimonial-media-forms">
                        <form class="form testimonial-media-form" method="post" enctype="multipart/form-data" action="<?= url('/dashboard/testimonials/' . (int) $testimonial['id'] . '/media') ?>">
                            <?= csrf_field() ?>
                            <label class="basic primary button small file-button" for="testimonial-photo-<?= (int) $testimonial['id'] ?>">Client photo</label>
                            <input class="sr-only" type="file" id="testimonial-photo-<?= (int) $testimonial['id'] ?>" name="photo" accept="image/jpeg,image/png,image/webp" data-auto-submit>
                            <?php if (!empty($testimonial['photo'])): ?>
                                <button class="link-button link-button-danger" type="submit" name="remove" value="photo">Remove</button>
                            <?php endif; ?>
                        </form>
                        <form class="form testimonial-media-form" method="post" enctype="multipart/form-data" action="<?= url('/dashboard/testimonials/' . (int) $testimonial['id'] . '/media') ?>">
                            <?= csrf_field() ?>
                            <label class="basic primary button small file-button" for="testimonial-cover-<?= (int) $testimonial['id'] ?>">Cover photo</label>
                            <input class="sr-only" type="file" id="testimonial-cover-<?= (int) $testimonial['id'] ?>" name="cover" accept="image/jpeg,image/png,image/webp" data-auto-submit>
                            <?php if (!empty($testimonial['cover'])): ?>
                                <button class="link-button link-button-danger" type="submit" name="remove" value="cover">Remove</button>
                            <?php endif; ?>
                        </form>
                        <p class="field-hint">Use only photos the client approved for display.</p>
                    </div>

                    <blockquote>“<?= e($testimonial['quote']) ?>”</blockquote>

                    <div class="testimonial-admin-actions">
                        <?php if ($testimonial['status'] !== 'approved'): ?>
                            <form class="form" method="post" action="<?= url('/dashboard/testimonials/' . (int) $testimonial['id'] . '/action') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="approve">
                                <button class="primary button small" type="submit"><?= svg_icon('check', 'icon', 14) ?> Approve &amp; publish</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($testimonial['status'] !== 'hidden'): ?>
                            <form class="form" method="post" action="<?= url('/dashboard/testimonials/' . (int) $testimonial['id'] . '/action') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="hide">
                                <button class="basic primary button small" type="submit">Hide</button>
                            </form>
                        <?php endif; ?>
                        <form class="form inline-form" method="post" action="<?= url('/dashboard/testimonials/' . (int) $testimonial['id'] . '/action') ?>" data-confirm="Delete this testimonial permanently?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <button class="link-button link-button-danger" type="submit"><?= svg_icon('trash', 'icon', 14) ?> Delete</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state empty-state-dash">
            <span class="empty-icon"><?= svg_icon('star', 'icon', 26) ?></span>
            <h3>No testimonials yet</h3>
            <p>Copy your link above and send it to a client you have worked with. Specific quotes build more trust than generic praise.</p>
        </div>
    <?php endif; ?>
</div>
