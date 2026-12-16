<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Something went wrong — Talabalita</title>
    <?php partial('fonts'); ?>
    <?php partial('styles'); ?>
</head>
<body class="page-error-500">
    <main class="error-page">
        <div class="app-container error-inner">
            <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Server error']]]); ?>
            <div class="error-sun" aria-hidden="true"></div>
            <span class="error-code">500</span>
            <h1>A small hiccup on our side.</h1>
            <p>The page could not load right now. Please try again in a moment. If it keeps happening, contact us and we will take a look.</p>
            <div class="error-actions">
                <a class="primary button" href="<?= url('/') ?>">Back home</a>
                <a class="basic primary button" href="<?= url('/contact') ?>">Contact us</a>
            </div>
        </div>
    </main>
</body>
</html>
