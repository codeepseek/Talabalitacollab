<section class="error-page">
    <div class="app-container error-inner">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Page not found']]]); ?>
        <div class="error-sun" aria-hidden="true"></div>
        <span class="error-code">404</span>
        <h1>This page has wandered off.</h1>
        <p>The link may be broken or the page may have moved. Let’s get you back to Talabalita.</p>
        <div class="error-actions">
            <a class="primary button" href="<?= url('/') ?>">Back home</a>
            <a class="basic primary button" href="<?= url('/contact') ?>">Contact us</a>
        </div>
    </div>
</section>
