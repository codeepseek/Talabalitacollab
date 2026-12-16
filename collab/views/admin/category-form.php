<?php $category = $category ?? []; ?>
<div class="admin-columns admin-columns-narrow">
    <section class="admin-panel">
        <div class="admin-panel-head">
            <div>
                <h2><?= e($category['name'] ?? 'Category') ?></h2>
                <p>Internal skill category</p>
            </div>
            <a class="text-link text-link-sm" href="<?= url('/admin/categories') ?>"><?= svg_icon('arrow-left', 'icon', 14) ?> All categories</a>
        </div>

        <form class="form" method="post" action="<?= url('/admin/categories/' . (int) $category['id'] . '/save') ?>">
            <?= csrf_field() ?>

            <div class="field">
                <label for="category-name">Name</label>
                <input type="text" id="category-name" name="name" required minlength="2" maxlength="120" value="<?= e($category['name']) ?>">
            </div>

            <div class="field">
                <label for="category-tagline">Tagline</label>
                <input type="text" id="category-tagline" name="tagline" maxlength="255" value="<?= e($category['tagline']) ?>" placeholder="One line that explains who clients will find here">
            </div>

            <div class="form-row">
                <div class="field">
                    <label for="category-icon">Icon</label>
                    <select id="category-icon" name="icon">
                        <?php foreach ($icons as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $category['icon'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="category-sort">Sort order</label>
                    <input type="number" id="category-sort" name="sort_order" min="0" max="999" value="<?= (int) $category['sort_order'] ?>">
                </div>
            </div>

            <div class="field">
                <label for="category-intro">Intro</label>
                <textarea id="category-intro" name="intro" rows="6" maxlength="3000" placeholder="Describe the kind of work this team specialty covers."><?= e($category['intro']) ?></textarea>
                <p class="field-hint">Shown at the top of the category page. Plain text with line breaks.</p>
            </div>

            <div class="dash-form-actions dash-form-actions-inline">
                <button class="primary button" type="submit">Save category</button>
                <a class="text-link" href="<?= url('/admin/categories') ?>">Cancel</a>
            </div>
        </form>
    </section>

    <aside class="admin-side-stack">
        <section class="admin-panel">
            <div class="admin-panel-head"><div><h2>Preview</h2></div></div>
            <div class="category-tile admin-category-preview">
                <span class="category-icon"><?= svg_icon($category['icon'], 'icon', 24) ?></span>
                <span class="category-info">
                    <strong><?= e($category['name']) ?></strong>
                    <span><?= e($category['tagline'] ?: 'No tagline') ?></span>
                </span>
                <?= svg_icon('chevron-right', 'icon category-arrow', 16) ?>
            </div>
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head"><div><h2>Delete</h2></div></div>
            <p class="muted-small">Deleting this category does not delete its profiles. They become uncategorized until you assign a new specialty.</p>
            <form class="form" method="post" action="<?= url('/admin/categories/' . (int) $category['id'] . '/delete') ?>" data-confirm="Delete this category permanently?">
                <?= csrf_field() ?>
                <button class="basic primary fluid button link-button-danger" type="submit"><?= svg_icon('trash', 'icon', 15) ?> Delete category</button>
            </form>
        </section>
    </aside>
</div>
