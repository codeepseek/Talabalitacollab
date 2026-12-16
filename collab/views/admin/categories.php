<?php $totalProfiles = array_sum(array_map(static fn ($c) => (int) $c['profile_count'], $categories)); ?>
<div class="admin-columns admin-columns-categories">
    <section class="admin-panel">
        <div class="admin-panel-head">
            <div>
                <h2>Talent specialties</h2>
                <p><?= count($categories) ?> specialties · <?= (int) $totalProfiles ?> team profiles</p>
            </div>
        </div>

        <?php if ($categories): ?>
            <div class="admin-category-list">
                <?php foreach ($categories as $category): ?>
                    <article class="admin-category-row">
                        <span class="category-icon admin-category-icon"><?= svg_icon($category['icon'], 'icon', 22) ?></span>
                        <div class="admin-category-info">
                            <div class="admin-category-title">
                                <strong><?= e($category['name']) ?></strong>
                                <span class="badge badge-status badge-muted"><?= (int) $category['profile_count'] ?> <?= (int) $category['profile_count'] === 1 ? 'team member' : 'team members' ?></span>
                            </div>
                            <p><?= e($category['tagline'] ?: 'No tagline yet.') ?></p>
                            <span class="admin-category-slug">Internal skill category · order <?= (int) $category['sort_order'] ?></span>
                        </div>
                        <div class="admin-row-actions">
                            <a class="basic primary button btn-xs" href="<?= url('/admin/categories/' . (int) $category['id'] . '/edit') ?>">Edit</a>
                            <form class="form inline-form" method="post" action="<?= url('/admin/categories/' . (int) $category['id'] . '/delete') ?>" data-confirm="Delete “<?= e($category['name']) ?>”? Profiles in it will become uncategorized.">
                                <?= csrf_field() ?>
                                <button class="link-button link-button-danger" type="submit"><?= svg_icon('trash', 'icon', 14) ?> Delete</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state empty-state-dash">
                <span class="empty-icon"><?= svg_icon('grid', 'icon', 26) ?></span>
                <h3>No talent specialties yet</h3>
                <p>Add specialties applicants can choose when they apply to join the agency.</p>
            </div>
        <?php endif; ?>
    </section>

    <aside class="admin-side-stack">
        <section class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <h2>New specialty</h2>
                    <p>It appears in the team application form.</p>
                </div>
            </div>

            <form class="form" method="post" action="<?= url('/admin/categories/save') ?>">
                <?= csrf_field() ?>

                <div class="field">
                    <label for="new-category-name">Name</label>
                    <input type="text" id="new-category-name" name="name" required minlength="2" maxlength="120" placeholder="e.g. Podcast Support">
                </div>

                <div class="field">
                    <label for="new-category-tagline">Tagline</label>
                    <input type="text" id="new-category-tagline" name="tagline" maxlength="255" placeholder="Show production, editing, and guest coordination">
                    <p class="field-hint">One short line shown on the category page.</p>
                </div>

                <div class="form-row">
                    <div class="field">
                        <label for="new-category-icon">Icon</label>
                        <select id="new-category-icon" name="icon">
                            <?php foreach ($icons as $value => $label): ?>
                                <option value="<?= e($value) ?>"><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="new-category-sort">Sort order</label>
                        <input type="number" id="new-category-sort" name="sort_order" min="0" max="999" value="<?= count($categories) + 1 ?>">
                    </div>
                </div>

                <div class="field">
                    <label for="new-category-intro">Intro <span>(optional)</span></label>
                    <textarea id="new-category-intro" name="intro" rows="4" maxlength="3000" placeholder="A short introduction to this kind of digital specialist."></textarea>
                </div>

                <button class="primary fluid button" type="submit"><?= svg_icon('plus', 'icon', 16) ?> Create specialty</button>
            </form>
        </section>

        <section class="admin-panel admin-panel-tips">
            <h2>Specialty notes</h2>
            <ul class="tip-list">
                <li><?= svg_icon('check', 'icon', 15) ?> Use clear language clients and team applicants understand.</li>
                <li><?= svg_icon('check', 'icon', 15) ?> Keep 8–12 broad specialties.</li>
                <li><?= svg_icon('check', 'icon', 15) ?> Lower numbers appear first.</li>
                <li><?= svg_icon('check', 'icon', 15) ?> Slugs are generated from names and do not change on edit.</li>
            </ul>
        </section>
    </aside>
</div>
