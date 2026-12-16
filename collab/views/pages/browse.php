<?php
$activeFilterCount = 0;
foreach (['q', 'categorySlug', 'skillId', 'availability', 'english', 'verified', 'minRate', 'maxRate'] as $key) {
    if (!empty($filters[$key])) {
        $activeFilterCount++;
    }
}
$skillNames = [];
foreach ($skills as $skill) {
    $skillNames[(int) $skill['id']] = $skill['name'];
}
$categoryNames = [];
foreach ($categories as $cat) {
    $categoryNames[$cat['slug']] = $cat['name'];
}
$from = $total > 0 ? (($page - 1) * PROFILE_ITEMS_PER_PAGE) + 1 : 0;
$to = min($page * PROFILE_ITEMS_PER_PAGE, $total);
?>
<section class="page-hero page-hero-compact">
    <div class="app-container">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Find talent']]]); ?>
        <div class="page-hero-row">
            <div>
                <span class="eyebrow">Find talent</span>
                <h1>Browse Filipino virtual assistants</h1>
                <p>Every profile here is reviewed before it goes live. Filter by specialty, budget, and availability — then read the portfolio.</p>
            </div>
        </div>

        <form class="form search-bar" method="get" action="<?= url('/browse') ?>" role="search" hx-get="<?= url('/browse') ?>" hx-select="#browse-results" hx-target="#browse-results" hx-swap="outerHTML" hx-trigger="change, submit">
            <span class="search-bar-icon"><?= svg_icon('search', 'icon', 20) ?></span>
            <label class="sr-only" for="browse-q">Search VAs</label>
            <input type="search" id="browse-q" name="q" value="<?= e($filters['q']) ?>" placeholder="Search by name or skill">
            <?php if ($filters['categorySlug']): ?><input type="hidden" name="category" value="<?= e($filters['categorySlug']) ?>"><?php endif; ?>
            <?php if ($filters['skillId']): ?><input type="hidden" name="skill" value="<?= (int) $filters['skillId'] ?>"><?php endif; ?>
            <button class="primary button" type="submit">Search</button>
        </form>
    </div>
</section>

<section class="browse-section">
    <div class="app-container browse-layout" x-data="{ filtersOpen: false }" @keydown.escape.window="filtersOpen = false">
        <button class="icon button filter-toggle" type="button" aria-controls="filters" @click="filtersOpen = !filtersOpen" :aria-expanded="filtersOpen.toString()">
            <?= svg_icon('filter', 'icon', 18) ?> Filters
            <?php if ($activeFilterCount): ?><span class="count-pill has-items"><?= $activeFilterCount ?></span><?php endif; ?>
        </button>

        <aside class="filters-panel" id="filters" :class="{ 'is-open': filtersOpen }">
            <form class="form" method="get" action="<?= url('/browse') ?>" hx-get="<?= url('/browse') ?>" hx-select="#browse-results" hx-target="#browse-results" hx-swap="outerHTML" hx-trigger="change, submit">
                <div class="filters-head">
                    <h2><?= svg_icon('filter', 'icon', 18) ?> Filters</h2>
                    <?php if ($activeFilterCount): ?>
                        <a href="<?= url('/browse') ?>" class="reset-link">Reset all</a>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="filter-q">Keyword</label>
                    <input type="search" id="filter-q" name="q" value="<?= e($filters['q']) ?>" placeholder="Name, skill, or keyword">
                </div>

                <div class="field">
                    <label for="filter-category">Specialty</label>
                    <select id="filter-category" name="category">
                        <option value="">All specialties</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat['slug']) ?>" <?= $filters['categorySlug'] === $cat['slug'] ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?> (<?= (int) $cat['va_count'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="filter-skill">Skill</label>
                    <select id="filter-skill" name="skill">
                        <option value="">Any skill</option>
                        <?php foreach ($skills as $skill): ?>
                            <option value="<?= (int) $skill['id'] ?>" <?= (int) $filters['skillId'] === (int) $skill['id'] ? 'selected' : '' ?>>
                                <?= e($skill['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <fieldset class="field fieldset">
                    <legend>Availability</legend>
                    <div class="radio-stack">
                        <?php
                        $availabilityOptions = ['' => 'Any availability', 'full_time' => 'Full-time', 'part_time' => 'Part-time', 'project' => 'Project-based'];
                        foreach ($availabilityOptions as $value => $label):
                        ?>
                            <label class="radio-label">
                                <input type="radio" name="availability" value="<?= e($value) ?>" <?= $filters['availability'] === $value ? 'checked' : '' ?>>
                                <span><?= e($label) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <div class="field">
                    <label>Hourly budget (USD)</label>
                    <div class="range-inputs">
                        <input type="number" name="min_rate" min="0" max="500" step="1" value="<?= e($filters['minRate']) ?>" placeholder="Min" aria-label="Minimum rate">
                        <span>–</span>
                        <input type="number" name="max_rate" min="0" max="500" step="1" value="<?= e($filters['maxRate']) ?>" placeholder="Max" aria-label="Maximum rate">
                    </div>
                </div>

                <div class="field">
                    <label for="filter-english">English level</label>
                    <select id="filter-english" name="english">
                        <option value="">Any level</option>
                        <?php foreach (['native' => 'Native / bilingual', 'fluent' => 'Fluent', 'professional' => 'Professional', 'conversational' => 'Conversational'] as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $filters['english'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <label class="checkbox-label">
                    <input type="checkbox" name="verified" value="1" <?= $filters['verified'] ? 'checked' : '' ?>>
                    <span><?= svg_icon('badge', 'icon', 16) ?> Verified profiles only</span>
                </label>

                <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>">
                <button class="primary fluid button" type="submit">Apply filters</button>
            </form>

            <div class="filter-note">
                <?= svg_icon('shield', 'icon', 18) ?>
                <p><strong>No fees, no catch.</strong> Message any VA directly. We never ask VAs to pay to get hired.</p>
            </div>
        </aside>

        <div class="browse-main" id="browse-results">
            <div class="results-toolbar">
                <p class="results-summary">
                    <?php if ($total > 0): ?>
                        Showing <strong><?= $from ?>–<?= $to ?></strong> of <strong><?= (int) $total ?></strong> VAs
                    <?php else: ?>
                        No VAs match those filters yet
                    <?php endif; ?>
                </p>
                <form class="form" method="get" action="<?= url('/browse') ?>" hx-get="<?= url('/browse') ?>" hx-select="#browse-results" hx-target="#browse-results" hx-swap="outerHTML" hx-trigger="change, submit">
                    <label for="sort">Sort by</label>
                    <?php foreach (['q', 'category', 'skill', 'availability', 'english', 'verified', 'min_rate', 'max_rate'] as $field): ?>
                        <?php
                        $map = ['q' => 'q', 'category' => 'categorySlug', 'skill' => 'skillId', 'availability' => 'availability', 'english' => 'english', 'verified' => 'verified', 'min_rate' => 'minRate', 'max_rate' => 'maxRate'];
                        $value = $filters[$map[$field]] ?? '';
                        if ($value !== '' && $value !== false) {
                            echo '<input type="hidden" name="' . e($field) . '" value="' . e((string) $value) . '">';
                        }
                        ?>
                    <?php endforeach; ?>
                    <select id="sort" name="sort" data-auto-submit>
                        <?php foreach ($sortOptions as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $filters['sort'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button class="basic primary button small" type="submit">Sort</button></noscript>
                </form>
            </div>

            <?php if ($activeFilterCount): ?>
                <div class="active-filters">
                    <?php if ($filters['q']): ?><a class="filter-chip" href="<?= e(query_with(['q' => null, 'page' => null])) ?>">“<?= e($filters['q']) ?>” <span>×</span></a><?php endif; ?>
                    <?php if ($filters['categorySlug']): ?><a class="filter-chip" href="<?= e(query_with(['category' => null, 'page' => null])) ?>"><?= e($categoryNames[$filters['categorySlug']] ?? $filters['categorySlug']) ?> <span>×</span></a><?php endif; ?>
                    <?php if ($filters['skillId']): ?><a class="filter-chip" href="<?= e(query_with(['skill' => null, 'page' => null])) ?>"><?= e($skillNames[(int) $filters['skillId']] ?? 'Skill') ?> <span>×</span></a><?php endif; ?>
                    <?php if ($filters['availability']): ?><a class="filter-chip" href="<?= e(query_with(['availability' => null, 'page' => null])) ?>"><?= e(availability_meta($filters['availability'])[0]) ?> <span>×</span></a><?php endif; ?>
                    <?php if ($filters['english']): ?><a class="filter-chip" href="<?= e(query_with(['english' => null, 'page' => null])) ?>"><?= e(english_label($filters['english'])) ?> <span>×</span></a><?php endif; ?>
                    <?php if ($filters['verified']): ?><a class="filter-chip" href="<?= e(query_with(['verified' => null, 'page' => null])) ?>">Verified only <span>×</span></a><?php endif; ?>
                    <?php if ($filters['minRate'] !== '' || $filters['maxRate'] !== ''): ?>
                        <a class="filter-chip" href="<?= e(query_with(['min_rate' => null, 'max_rate' => null, 'page' => null])) ?>">
                            $<?= e($filters['minRate'] !== '' ? $filters['minRate'] : '0') ?>–$<?= e($filters['maxRate'] !== '' ? $filters['maxRate'] : 'any') ?>/hr <span>×</span>
                        </a>
                    <?php endif; ?>
                    <a class="reset-link" href="<?= url('/browse') ?>">Clear all</a>
                </div>
            <?php endif; ?>

            <?php if ($profiles): ?>
                <div class="va-grid va-grid-browse">
                    <?php foreach ($profiles as $profile): ?>
                        <?php partial('va-card', ['profile' => $profile]); ?>
                    <?php endforeach; ?>
                </div>

                <?php if ($pages > 1): ?>
                    <nav class="pagination" aria-label="Browse pages">
                        <?php if ($page > 1): ?>
                            <a class="item" href="<?= e(query_with(['page' => $page - 1])) ?>"><?= svg_icon('arrow-left', 'icon', 16) ?> Prev</a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $pages; $i++): ?>
                            <a class="<?= $i === $page ? 'active ' : '' ?> item" href="<?= e(query_with(['page' => $i])) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
                        <?php endfor; ?>
                        <?php if ($page < $pages): ?>
                            <a class="item" href="<?= e(query_with(['page' => $page + 1])) ?>">Next <?= svg_icon('arrow', 'icon', 16) ?></a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state empty-state-large">
                    <span class="empty-icon"><?= svg_icon('search', 'icon', 26) ?></span>
                    <h2>No matches yet</h2>
                    <p>Try a broader skill, a higher budget, or clear a filter or two. New VAs join every week.</p>
                    <div class="empty-actions">
                        <a class="primary button" href="<?= url('/browse') ?>">Clear filters</a>
                        <a class="basic primary button" href="<?= url('/register') ?>">Join as a VA</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section section-cta">
    <div class="app-container">
        <div class="cta-panel cta-panel-compact">
            <div class="cta-copy">
                <h2>Can't find the right fit?</h2>
                <p>Tell us what you need and we'll help you think through the role — no fees, no pressure.</p>
            </div>
            <div class="cta-actions">
                <a class="yellow button" href="<?= url('/contact') ?>">Talk to us <?= svg_icon('arrow', 'icon', 16) ?></a>
            </div>
        </div>
    </div>
</section>
