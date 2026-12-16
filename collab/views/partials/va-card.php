<?php
/** @var array $profile */
$isSaved = is_shortlisted((int) $profile['id']);
$availability = availability_meta($profile['availability'] ?? 'full_time');
?>
<article class="va-card" data-reveal>
    <div class="va-card-cover <?= e(avatar_tone((int) $profile['id'])) ?>">
        <?php if (!empty($profile['cover'])): ?>
            <img class="va-card-cover-img" src="<?= e(upload_url($profile['cover'])) ?>" alt="" loading="lazy">
        <?php endif; ?>
        <?php if (!empty($profile['is_featured'])): ?>
            <span class="badge badge-featured"><?= svg_icon('spark', 'icon', 13) ?> Featured</span>
        <?php endif; ?>

        <form class="form save-form" method="post" action="<?= url('/shortlist/toggle') ?>"
              hx-post="<?= url('/shortlist/toggle') ?>" hx-trigger="submit"
              hx-swap="none" hx-disabled-elt="find button">
            <?= csrf_field() ?>
            <input type="hidden" name="profile_id" value="<?= (int) $profile['id'] ?>">
            <button type="submit" class="icon button save-btn js-save <?= $isSaved ? 'is-saved' : '' ?>"
                    data-profile-id="<?= (int) $profile['id'] ?>"
                    aria-pressed="<?= $isSaved ? 'true' : 'false' ?>"
                    aria-label="<?= $isSaved ? 'Remove from shortlist' : 'Save to shortlist' ?>">
                <?= svg_icon('bookmark', 'icon', 18) ?>
            </button>
        </form>
    </div>

    <span class="va-card-avatar">
        <?php if (!empty($profile['photo'])): ?>
            <img src="<?= e(upload_url($profile['photo'])) ?>" alt="<?= e($profile['name']) ?>" loading="lazy">
        <?php else: ?>
            <span class="avatar-initials"><?= e(initials($profile['name'])) ?></span>
        <?php endif; ?>
    </span>

    <div class="va-card-body">
        <div class="va-card-title">
            <h3><a href="<?= url('/va/' . $profile['slug']) ?>"><?= e($profile['name']) ?></a></h3>
            <?php if (!empty($profile['is_verified'])): ?>
                <span class="verified-mark" title="Identity verified"><?= svg_icon('badge', 'icon', 16) ?><span class="sr-only">Verified</span></span>
            <?php endif; ?>
        </div>

        <p class="va-card-location"><?= svg_icon('pin', 'icon icon-sm', 14) ?> <?= e($profile['city']) ?></p>
        <p class="va-card-headline"><?= e($profile['headline']) ?></p>

        <?php if (!empty($profile['skills'])): ?>
            <div class="chip-row">
                <?php foreach ($profile['skills'] as $skill): ?>
                    <span class="chip"><?= e($skill['name']) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="va-card-meta">
            <span class="rate"><?= e(rate_display($profile['hourly_rate_min'], $profile['hourly_rate_max'])) ?></span>
            <span class="availability availability-<?= e($availability[1]) ?>">
                <span class="dot" aria-hidden="true"></span><?= e($availability[0]) ?>
            </span>
        </div>

        <div class="va-card-rating">
            <?php if (($profile['rating_count'] ?? 0) > 0): ?>
                <?= stars_html((float) $profile['rating_avg']) ?>
                <span><?= e(number_format((float) $profile['rating_avg'], 1)) ?> (<?= (int) $profile['rating_count'] ?>)</span>
            <?php else: ?>
                <span class="muted-small">New profile</span>
            <?php endif; ?>
            <?php if (!empty($profile['category_name'])): ?>
                <span class="dot-sep" aria-hidden="true"></span>
                <span class="muted-small"><?= e($profile['category_name']) ?></span>
            <?php endif; ?>
        </div>
    </div>

    <a class="va-card-cta" href="<?= url('/va/' . $profile['slug']) ?>">
        View profile <?= svg_icon('arrow', 'icon', 16) ?>
    </a>
</article>
