<?php
/**
 * Language switcher for the main navigation.
 *
 * Uses the free Google Translate engine for full-page translation (including
 * database content) through a custom menu. Choosing a language writes the
 * "googtrans" cookie and reloads; the layout reads it to set lang/dir.
 */
$languages = available_languages();
$activeLanguage = current_language();
$activeNative = $languages[$activeLanguage]['native'] ?? 'English';
?>
<div class="nav-lang notranslate" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <button class="nav-lang-toggle" type="button" @click="open = !open" :aria-expanded="open.toString()" aria-controls="nav-lang-panel" aria-label="Change language">
        <?= svg_icon('languages', 'icon nav-lang-icon', 16) ?>
        <span class="nav-lang-current"><?= e($activeNative) ?></span>
        <?= svg_icon('chevron-down', 'icon nav-lang-chevron', 13) ?>
    </button>
    <ul class="nav-lang-panel" id="nav-lang-panel" x-show="open" x-cloak>
        <?php foreach ($languages as $code => $language): ?>
            <li>
                <button
                    class="nav-lang-option<?= $code === $activeLanguage ? ' is-active' : '' ?>"
                    type="button"
                    lang="<?= e($code) ?>"
                    @click="talabalitaSetLanguage('<?= e($code) ?>')"
                >
                    <span><?= e($language['native']) ?></span>
                    <?php if ($code === $activeLanguage): ?><?= svg_icon('check', 'icon nav-lang-check', 13) ?><?php endif; ?>
                </button>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
