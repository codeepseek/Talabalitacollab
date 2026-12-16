<section class="error-page">
    <div class="app-container error-inner">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Session expired']]]); ?>
        <div class="error-sun" aria-hidden="true"></div>
        <span class="error-code">419</span>
        <h1>Your session expired.</h1>
        <p>For security, forms stop working after a while. Go back, refresh the page, and try again.</p>
        <div class="error-actions">
            <button class="primary button" type="button" data-go-back>Go back</button>
            <a class="basic primary button" href="<?= url('/') ?>">Back home</a>
        </div>
    </div>
</section>
