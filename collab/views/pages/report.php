<?php
$selectedId = (int) ($old['profileId'] ?? ($profile['id'] ?? 0));
$reasons = [
    'Inaccurate information',
    'Misleading portfolio or claims',
    'Spam or scam concern',
    'Inappropriate content',
    'Impersonation',
    'Something else',
];
?>
<section class="page-hero page-hero-narrow">
    <div class="app-container page-hero-narrow">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Report a profile']]]); ?>
        <span class="eyebrow">Community safety</span>
        <h1>Report a profile</h1>
        <p>Help us keep Talabalita accurate and safe. Reports are reviewed by a human, and you can include your email if you would like an update.</p>
    </div>
</section>

<section class="section">
    <div class="app-container report-layout">
        <div class="report-form-card">
            <h2>What seems to be the issue?</h2>

            <?php if ($errors): ?>
                <div class="red message form-errors" role="alert">
                    <?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form class="form" method="post" action="<?= url('/report') ?>">
                <?= csrf_field() ?>
                <div class="hp-field" aria-hidden="true">
                    <label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                </div>

                <?php if ($profile): ?>
                    <div class="report-profile">
                        <span class="report-avatar <?= e(avatar_tone((int) $profile['id'])) ?>"><?= e(initials($profile['name'])) ?></span>
                        <div>
                            <strong><?= e($profile['name']) ?></strong>
                            <p><?= e($profile['headline']) ?></p>
                        </div>
                        <a class="text-link" href="<?= url('/va/' . $profile['slug']) ?>">View profile</a>
                    </div>
                    <input type="hidden" name="profile_id" value="<?= (int) $profile['id'] ?>">
                <?php else: ?>
                    <div class="field">
                        <label for="report-profile">Which profile are you reporting?</label>
                        <select id="report-profile" name="profile_id" required>
                            <option value="">Select a profile</option>
                            <?php foreach ($profiles as $option): ?>
                                <option value="<?= (int) $option['id'] ?>" <?= $selectedId === (int) $option['id'] ? 'selected' : '' ?>>
                                    <?= e($option['name']) ?> — <?= e($option['headline']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="field">
                    <label for="report-reason">Reason</label>
                    <select id="report-reason" name="reason" required>
                        <option value="">Choose a reason</option>
                        <?php foreach ($reasons as $reason): ?>
                            <option value="<?= e($reason) ?>" <?= ($old['reason'] ?? '') === $reason ? 'selected' : '' ?>><?= e($reason) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="report-details">What happened?</label>
                    <textarea id="report-details" name="details" rows="6" required minlength="15" maxlength="3000" placeholder="Include specific details, links, or screenshots descriptions if helpful."><?= e($old['details'] ?? '') ?></textarea>
                    <p class="field-hint">Please keep it factual. Do not include private information about other people.</p>
                </div>

                <div class="field">
                    <label for="report-email">Your email <span>(optional)</span></label>
                    <input type="email" id="report-email" name="reporter_email" value="<?= e($old['email'] ?? '') ?>" placeholder="So we can follow up">
                </div>

                <button class="primary fluid button" type="submit">Submit report <?= svg_icon('flag', 'icon', 16) ?></button>
                <p class="form-note">False or abusive reports may be ignored. For emergencies, contact local authorities first.</p>
            </form>
        </div>

        <aside class="report-aside">
            <div class="aside-card">
                <h3>Before you report</h3>
                <p>If you are dealing with a payment dispute or a contract issue, try to resolve it directly with the other party first. We do not handle payments or legal disputes.</p>
            </div>
            <div class="aside-card aside-card-soft">
                <h3>Looking for safety advice?</h3>
                <p>Our guide covers common VA scams and the red flags to watch for.</p>
                <a class="basic primary fluid button" href="<?= url('/guides/filipino-va-job-scams') ?>">Read the scam guide <?= svg_icon('arrow', 'icon', 15) ?></a>
            </div>
            <div class="aside-card">
                <h3>What happens next?</h3>
                <ol class="mini-steps">
                    <li><span>1</span> A team member reviews the report.</li>
                    <li><span>2</span> We may contact the VA or the reporter for details.</li>
                    <li><span>3</span> We update, hide, or remove the profile if needed.</li>
                </ol>
            </div>
        </aside>
    </div>
</section>
