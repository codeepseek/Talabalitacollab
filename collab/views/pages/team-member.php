<section class="page-hero team-member-hero">
    <div class="app-container">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Meet the team', 'url' => '/#team'], ['label' => $profile['name']]]]); ?>
        <div class="team-member-heading">
            <div class="team-member-photo">
                <?php if (!empty($profile['photo'])): ?>
                    <img src="<?= e(upload_url($profile['photo'])) ?>" alt="<?= e($profile['name']) ?>" fetchpriority="high">
                <?php else: ?>
                    <span aria-hidden="true"><?= e(initials($profile['name'])) ?></span>
                <?php endif; ?>
            </div>
            <div>
                <span class="eyebrow">Talabalita delivery team</span>
                <h1><?= e($profile['name']) ?></h1>
                <p class="team-member-role"><?= e($profile['headline']) ?></p>
                <div class="team-member-rating">
                    <?php if (($profile['rating_count'] ?? 0) > 0): ?>
                        <?= stars_html((float) $profile['rating_avg']) ?>
                        <strong><?= e(number_format((float) $profile['rating_avg'], 1)) ?> / 5</strong>
                        <span><?= (int) $profile['rating_count'] ?> <?= (int) $profile['rating_count'] === 1 ? 'client review' : 'client reviews' ?></span>
                    <?php else: ?>
                        <span>No published client ratings yet</span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($profile['category_name'])): ?>
                    <p class="team-member-specialty"><?= e($profile['category_name']) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="app-container team-member-layout">
        <div class="team-member-content">
            <?php if (!empty($profile['bio'])): ?>
                <section class="team-member-block">
                    <h2>About</h2>
                    <div class="prose team-member-bio"><?= render_bio(trim((string) $profile['bio'])) ?></div>
                </section>
            <?php endif; ?>

            <?php if ($skills): ?>
                <section class="team-member-block">
                    <h2>Areas of expertise</h2>
                    <ul class="team-skill-list">
                        <?php foreach ($skills as $skill): ?>
                            <li><?= e($skill['name']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <?php if ($portfolio): ?>
                <section class="team-member-block">
                    <h2>Selected work</h2>
                    <div class="team-work-grid">
                        <?php foreach ($portfolio as $item): ?>
                            <article class="team-work-card">
                                <?php if (!empty($item['image'])): ?>
                                    <img src="<?= e(upload_url($item['image'])) ?>" alt="" loading="lazy">
                                <?php endif; ?>
                                <div>
                                    <h3><?= e($item['title']) ?></h3>
                                    <?php if (!empty($item['description'])): ?>
                                        <p><?= e($item['description']) ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($item['outcome'])): ?>
                                        <p class="team-work-outcome"><?= e($item['outcome']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </div>

        <aside class="team-member-contact">
            <span class="eyebrow">Work with Talabalita</span>
            <h2>Need help with a project?</h2>
            <p>Tell us what you’re working on and we’ll coordinate the right people for the job.</p>
            <a class="primary button" href="<?= url('/contact') ?>">Discuss your project <?= svg_icon('arrow', 'icon', 16) ?></a>
        </aside>
    </div>
</section>
