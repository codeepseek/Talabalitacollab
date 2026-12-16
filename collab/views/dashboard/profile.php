<?php
$status = $profile['status'];
$rateMin = $profile['hourly_rate_min'] !== null ? rtrim(rtrim(number_format((float) $profile['hourly_rate_min'], 2, '.', ''), '0'), '.') : '';
$rateMax = $profile['hourly_rate_max'] !== null ? rtrim(rtrim(number_format((float) $profile['hourly_rate_max'], 2, '.', ''), '0'), '.') : '';
?>
<?php if ($errors): ?>
    <div class="red message form-errors" role="alert">
        <?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($status === 'pending'): ?>
    <div class="dash-note">
        <?= svg_icon('clock', 'icon', 18) ?>
        <p>Your application is in review. You can keep editing — our team will use the latest version when reviewing it.</p>
    </div>
<?php elseif ($status === 'approved'): ?>
    <div class="dash-note dash-note-success">
        <?= svg_icon('check', 'icon', 18) ?>
        <p>Your application is approved for consideration. This is not a project offer; opportunities depend on client needs and your availability.</p>
    </div>
<?php endif; ?>

<form class="form" method="post" action="<?= url('/dashboard/profile') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="dash-form-grid">
        <div class="dash-form-main">
            <section class="dash-card">
                <div class="dash-card-head">
                    <div>
                        <h2>The basics</h2>
                        <p>Help our team understand your experience and the work you want to do.</p>
                    </div>
                </div>

                <div class="form-row">
                    <div class="field">
                        <label for="name">Full name</label>
                        <input type="text" id="name" name="name" required maxlength="120" value="<?= e($user['name']) ?>">
                    </div>
                    <div class="field">
                        <label for="city">City / location</label>
                        <input type="text" id="city" name="city" required maxlength="120" value="<?= e($profile['city']) ?>">
                    </div>
                </div>

                <div class="field">
                    <label for="headline">Headline</label>
                    <input type="text" id="headline" name="headline" required minlength="10" maxlength="180" value="<?= e($profile['headline']) ?>" placeholder="e.g. Executive Assistant keeping busy founders organized">
                    <p class="field-hint">One clear line about your role, strengths, and the work you do.</p>
                </div>

                <div class="field">
                    <label for="bio">About you</label>
                    <textarea id="bio" name="bio" rows="9" data-counter data-counter-max="5000" placeholder="Tell our team about your experience, the work you do, the tools you know, and how you collaborate."><?= e($profile['bio']) ?></textarea>
                    <div class="field-foot">
                        <p class="field-hint">Use the toolbar to format. Aim for 150–300 words — specific beats polished.</p>
                        <span class="char-count" data-counter-output>0 words</span>
                    </div>
                </div>

                <div class="form-row">
                    <div class="field">
                        <label for="slug">Application reference</label>
                        <div class="input-prefix">
                            <span>Talabalita / application /</span>
                            <input type="text" id="slug" name="slug" required maxlength="140" value="<?= e($profile['slug']) ?>" pattern="[a-z0-9-]+">
                        </div>
                        <p class="field-hint">Internal reference only. This profile is not displayed in a public talent directory.</p>
                    </div>
                    <div class="field">
                        <label for="timezone">Working time zone</label>
                        <input type="text" id="timezone" name="timezone" required maxlength="60" value="<?= e($profile['timezone']) ?>" placeholder="Asia/Manila (PHT)">
                    </div>
                </div>
            </section>

            <section class="dash-card">
                <div class="dash-card-head">
                    <div>
                        <h2>Skills and engagement preferences</h2>
                        <p>Help us assess your fit for future project work.</p>
                    </div>
                </div>

                <div class="field">
                    <label for="category_id">Primary specialty</label>
                    <select id="category_id" name="category_id">
                        <option value="">Choose a specialty</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>" <?= (int) $profile['category_id'] === (int) $category['id'] ? 'selected' : '' ?>>
                                <?= e($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row form-row-3">
                    <div class="field">
                        <label for="hourly_rate_min">Minimum rate (USD/hr)</label>
                        <input type="number" id="hourly_rate_min" name="hourly_rate_min" min="0" max="500" step="1" value="<?= e($rateMin) ?>" placeholder="8">
                    </div>
                    <div class="field">
                        <label for="hourly_rate_max">Maximum rate (USD/hr)</label>
                        <input type="number" id="hourly_rate_max" name="hourly_rate_max" min="0" max="500" step="1" value="<?= e($rateMax) ?>" placeholder="12">
                    </div>
                    <div class="field">
                        <label for="years_experience">Years of experience</label>
                        <input type="number" id="years_experience" name="years_experience" min="0" max="60" value="<?= (int) $profile['years_experience'] ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="field">
                        <label for="english_level">English level</label>
                        <select id="english_level" name="english_level">
                            <?php foreach (['native' => 'Native / bilingual', 'fluent' => 'Fluent', 'professional' => 'Professional', 'conversational' => 'Conversational'] as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= $profile['english_level'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="availability">Availability</label>
                        <select id="availability" name="availability">
                            <?php foreach (['full_time' => 'Full-time (30+ hrs/week)', 'part_time' => 'Part-time', 'project' => 'Project-based', 'unavailable' => 'Not available right now'] as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= $profile['availability'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </section>

            <section class="dash-card">
                <div class="dash-card-head">
                    <div>
                        <h2>Media &amp; extras</h2>
                        <p>Optional, but they build trust.</p>
                    </div>
                </div>

                <div class="field">
                    <label for="video_url">Intro video link <span>(optional)</span></label>
                    <input type="url" id="video_url" name="video_url" maxlength="255" value="<?= e($profile['video_url']) ?>" placeholder="https://...">
                    <p class="field-hint">A 60–90 second introduction. Loom, YouTube, or Vimeo links work well.</p>
                </div>
            </section>
        </div>

        <aside class="dash-form-aside">
            <section class="dash-card">
                <div class="dash-card-head">
                    <div>
                        <h2>Profile photo</h2>
                    </div>
                </div>

                <div class="photo-upload">
                    <span class="photo-preview <?= e(avatar_tone((int) $profile['id'])) ?>">
                        <?php if (!empty($profile['photo'])): ?>
                            <img src="<?= e(upload_url($profile['photo'])) ?>" alt="Your profile photo" data-photo-preview>
                        <?php else: ?>
                            <span data-photo-fallback><?= e(initials($user['name'])) ?></span>
                            <img src="" alt="" data-photo-preview hidden>
                        <?php endif; ?>
                    </span>
                    <div class="field">
                        <label class="basic primary button small file-button" for="photo">Choose a photo</label>
                        <input class="sr-only" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" data-photo-input>
                        <p class="field-hint">JPG, PNG, or WebP. Max 3 MB. A clear, friendly headshot works best.</p>
                    </div>
                </div>
            </section>

            <section class="dash-card">
                <div class="dash-card-head">
                    <div>
                        <h2>Cover photo</h2>
                    </div>
                </div>

                <div class="image-upload cover-upload">
                    <span class="profile-cover-upload-preview <?= e(avatar_tone((int) $profile['id'] + 1)) ?>">
                        <?php if (!empty($profile['cover'])): ?>
                            <img src="<?= e(upload_url($profile['cover'])) ?>" alt="Your cover photo" data-image-preview="cover">
                        <?php else: ?>
                            <span data-image-fallback="cover">Your cover preview</span>
                            <img src="" alt="" data-image-preview="cover" hidden>
                        <?php endif; ?>
                    </span>
                    <div class="field">
                        <label class="basic primary button small file-button" for="cover">Choose a cover</label>
                        <input class="sr-only" type="file" id="cover" name="cover" accept="image/jpeg,image/png,image/webp" data-image-upload="cover">
                        <p class="field-hint">A wide image works best. JPG, PNG, or WebP. Max 3 MB.</p>
                    </div>
                </div>
            </section>

            <section class="dash-card dash-card-tips">
                <h2>Quick tips</h2>
                <ul class="tip-list">
                    <li><?= svg_icon('check', 'icon', 15) ?> Lead with the outcome, not the tool.</li>
                    <li><?= svg_icon('check', 'icon', 15) ?> Use natural English, not buzzwords.</li>
                    <li><?= svg_icon('check', 'icon', 15) ?> Be clear about your preferred compensation.</li>
                    <li><?= svg_icon('check', 'icon', 15) ?> Mention the hours you can overlap.</li>
                </ul>
                <a class="text-link" href="<?= url('/join-team') ?>">Review team application details <?= svg_icon('arrow', 'icon', 14) ?></a>
            </section>
        </aside>
    </div>

    <div class="dash-form-actions">
        <button class="primary button" type="submit" name="action" value="save">Save changes</button>
        <?php if ($status !== 'approved' && $status !== 'pending'): ?>
            <button class="basic primary button" type="submit" name="action" value="submit">Save &amp; submit for review</button>
        <?php endif; ?>
        <a class="text-link" href="<?= url('/dashboard') ?>">Back to overview</a>
    </div>
</form>

<script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
<script>
(function () {
    var textarea = document.getElementById('bio');
    if (!textarea || typeof ClassicEditor === 'undefined') {
        return;
    }

    ClassicEditor
        .create(textarea, {
            toolbar: [
                'heading', '|', 'bold', 'italic', '|', 'link', '|',
                'bulletedList', 'numberedList', '|', 'blockQuote', '|', 'undo', 'redo'
            ],
            heading: {
                options: [
                    { model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
                    { model: 'heading2', view: 'h2', title: 'Heading 2', class: 'ck-heading_heading2' },
                    { model: 'heading3', view: 'h3', title: 'Heading 3', class: 'ck-heading_heading3' }
                ]
            },
            link: {
                addTargetToExternalLinks: true,
                defaultProtocol: 'https://'
            }
        })
        .then(function (editor) {
            editor.model.document.on('change:data', function () {
                textarea.value = editor.getData();
            });
            textarea.value = editor.getData();

            var form = textarea.closest('form');
            if (form) {
                form.addEventListener('submit', function () {
                    textarea.value = editor.getData();
                }, true);
            }

            var field = textarea.closest('.field');
            var output = field ? field.querySelector('[data-counter-output]') : null;

            function updateCount() {
                if (!output) { return; }
                var text = editor.getData().replace(/<[^>]*>/g, ' ');
                var words = text.trim().split(/\s+/).filter(Boolean).length;
                output.textContent = words + ' words';
            }

            editor.model.document.on('change:data', updateCount);
            updateCount();
        })
        .catch(function (error) {
            console.error('CKEditor could not start:', error);
        });
})();
</script>
