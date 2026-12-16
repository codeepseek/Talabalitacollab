<?php $chosenCount = count($chosen); ?>
<form class="form" method="post" action="<?= url('/dashboard/skills') ?>">
    <?= csrf_field() ?>

    <div class="dash-card">
        <div class="dash-card-head">
            <div>
                <h2>Choose your skills</h2>
                <p>Pick up to 20. Set a level for each one so clients know where you are strongest.</p>
            </div>
            <span class="percent-pill" data-skill-count><?= $chosenCount ?> / 20</span>
        </div>

        <div class="skills-toolbar">
            <span class="search-bar-icon"><?= svg_icon('search', 'icon', 18) ?></span>
            <input type="search" placeholder="Find a skill…" data-skill-filter aria-label="Filter skills">
        </div>

        <div class="skills-grid">
            <?php foreach ($skills as $skill): ?>
                <?php
                $id = (int) $skill['id'];
                $checked = array_key_exists($id, $chosen);
                $level = $chosen[$id] ?? 'advanced';
                ?>
                <div class="skill-row <?= $checked ? 'is-checked' : '' ?>" data-skill-row data-name="<?= e(strtolower($skill['name'])) ?>">
                    <label class="skill-check">
                        <input type="checkbox" name="skill_ids[]" value="<?= $id ?>" <?= $checked ? 'checked' : '' ?> data-skill-checkbox>
                        <span><?= e($skill['name']) ?></span>
                    </label>
                    <select name="levels[<?= $id ?>]" aria-label="Level for <?= e($skill['name']) ?>" data-skill-level>
                        <?php foreach (['beginner' => 'Beginner', 'intermediate' => 'Intermediate', 'advanced' => 'Advanced', 'expert' => 'Expert'] as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $level === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endforeach; ?>
        </div>

        <p class="skills-empty" data-skills-empty hidden>No skills match that search.</p>
    </div>

    <div class="dash-form-actions">
        <button class="primary button" type="submit">Save skills</button>
        <a class="text-link" href="<?= url('/dashboard') ?>">Back to overview</a>
    </div>
</form>
