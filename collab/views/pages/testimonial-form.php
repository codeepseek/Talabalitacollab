<section class="testimonial-page">
    <div class="app-container testimonial-container">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Client testimonial']]]); ?>
        <div class="testimonial-card-wrap">
            <div class="testimonial-head">
                <span class="eyebrow">Client testimonial</span>
                <h1>Share your experience with <?= e($profile['name']) ?></h1>
                <p>Your words help other clients decide with confidence. Testimonials are reviewed before they appear on the public profile.</p>
            </div>

            <div class="testimonial-profile">
                <span class="testimonial-profile-avatar <?= e(avatar_tone((int) $profile['id'])) ?>"><?= e(initials($profile['name'])) ?></span>
                <div>
                    <strong><?= e($profile['name']) ?></strong>
                    <p><?= e($profile['headline']) ?></p>
                </div>
                <span class="verified-mark"><?= svg_icon('badge', 'icon', 17) ?></span>
            </div>

            <?php if ($errors): ?>
                <div class="red message form-errors" role="alert">
                    <?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form class="form" method="post" action="<?= url('/t/' . $token) ?>">
                <?= csrf_field() ?>
                <div class="hp-field" aria-hidden="true">
                    <label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                </div>

                <div class="form-row">
                    <div class="field">
                        <label for="client-name">Your name</label>
                        <input type="text" id="client-name" name="client_name" required maxlength="120" value="<?= e($old['clientName'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="client-role">Your role <span>(optional)</span></label>
                        <input type="text" id="client-role" name="client_role" maxlength="120" value="<?= e($old['clientRole'] ?? '') ?>" placeholder="Founder, Operations Lead…">
                    </div>
                </div>

                <div class="field">
                    <label for="client-company">Company <span>(optional)</span></label>
                    <input type="text" id="client-company" name="client_company" maxlength="120" value="<?= e($old['clientCompany'] ?? '') ?>">
                </div>

                <fieldset class="field fieldset rating-field">
                    <legend>How was your experience?</legend>
                    <div class="rating-options">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <label class="rating-option">
                                <input type="radio" name="rating" value="<?= $i ?>" <?= (int) ($old['rating'] ?? 5) === $i ? 'checked' : '' ?>>
                                <span class="rating-stars"><?= str_repeat('★', $i) ?><span class="rating-empty"><?= str_repeat('☆', 5 - $i) ?></span></span>
                                <span class="rating-label"><?= $i === 5 ? 'Excellent' : ($i === 4 ? 'Great' : ($i === 3 ? 'Good' : ($i === 2 ? 'Fair' : 'Poor'))) ?></span>
                            </label>
                        <?php endfor; ?>
                    </div>
                </fieldset>

                <div class="field">
                    <label for="quote">Your testimonial</label>
                    <textarea id="quote" name="quote" rows="6" required minlength="20" maxlength="1500" placeholder="What did they work on? What changed because of their work?"><?= e($old['quote'] ?? '') ?></textarea>
                    <p class="field-hint">Specific is better than generic. Mention the work and the result if you can.</p>
                </div>

                <button class="primary fluid button" type="submit">Submit testimonial <?= svg_icon('send', 'icon', 16) ?></button>
                <p class="form-note">By submitting, you give <?= e(APP_NAME) ?> permission to display this testimonial on <?= e($profile['name']) ?>’s profile once approved. <a href="<?= url('/privacy') ?>">Privacy policy</a>.</p>
            </form>
        </div>
    </div>
</section>
