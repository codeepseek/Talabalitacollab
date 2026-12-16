<section class="error-page">
    <div class="app-container error-inner">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Access denied']]]); ?>
        <div class="error-sun" aria-hidden="true"></div>
        <span class="error-code">403</span>
        <h1>This area is off-limits.</h1>
        <p>You do not have permission to view this page. If you think that is a mistake, log in with the right account or contact us.</p>
        <div class="error-actions">
            <a class="primary button" href="<?= url('/') ?>">Back home</a>
            <a class="basic primary button" href="<?= url('/login') ?>">Log in</a>
        </div>
    </div>
</section>
