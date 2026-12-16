<?php
$isEdit = $isEdit ?? false;
$caseStudy = $caseStudy ?? [];
?>
<div class="app-container">
    <div class="grid gap-5 dash-form-grid">
        <div class="dash-form-main">
            <div class="ui-card">
                <div class="content">
                    <div class="header"><?= $isEdit ? 'Edit case study' : 'Create a case study' ?></div>
                    <p>Share work completed by Talabalita, not unverified or unrelated team work.</p>
                    <div class="right aligned basic ui-segment">
                        <a class="basic primary button small" href="<?= url('/admin/case-studies') ?>"><?= svg_icon('arrow-left', 'icon icon-sm', 16) ?> All case studies</a>
                    </div>
                    <hr>

                    <form class="form" method="post" action="<?= $isEdit ? url('/admin/case-studies/' . (int) $caseStudy['id'] . '/save') : url('/admin/case-studies/save') ?>" enctype="multipart/form-data">
                        <?= csrf_field() ?>

                        <div class="field">
                            <label for="case-title">Title</label>
                            <input type="text" id="case-title" name="title" required minlength="3" maxlength="200" value="<?= e($caseStudy['title'] ?? '') ?>" placeholder="e.g. Improving online bookings for a local clinic">
                        </div>

                        <div class="three column stackable grid">
                            <div class="column">
                                <div class="field">
                                    <label for="case-client-label">Client name or anonymous label</label>
                                    <input type="text" id="case-client-label" name="client_label" maxlength="120" value="<?= e($caseStudy['client_label'] ?? '') ?>" placeholder="e.g. Regional healthcare provider">
                                    <p class="small mt-1">Use an anonymous description unless you have permission to name the client.</p>
                                </div>
                            </div>
                            <div class="column">
                                <div class="field">
                                    <label for="case-service">Service</label>
                                    <input type="text" id="case-service" name="service" maxlength="120" value="<?= e($caseStudy['service'] ?? '') ?>" placeholder="e.g. Website design and development">
                                </div>
                            </div>
                            <div class="column">
                                <div class="field">
                                    <label for="case-status">Status</label>
                                    <select id="case-status" name="status">
                                        <option value="draft" <?= ($caseStudy['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft</option>
                                        <option value="published" <?= ($caseStudy['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="field">
                            <label for="case-summary">Summary</label>
                            <textarea id="case-summary" name="summary" rows="3" maxlength="300" data-counter data-counter-max="300" placeholder="Summarize the project and its value to the client."><?= e($caseStudy['summary'] ?? '') ?></textarea>
                            <div class="field-foot">
                                <p class="small">Shown on the homepage and case study listings.</p>
                                <span class="char-count" data-counter-output>0 / 300</span>
                            </div>
                        </div>

                        <div class="field">
                            <label for="case-challenge">Client challenge</label>
                            <textarea id="case-challenge" name="challenge" rows="5" placeholder="What problem or goal did the client bring to Talabalita?"><?= e($caseStudy['challenge'] ?? '') ?></textarea>
                        </div>

                        <div class="field">
                            <label for="case-approach">Talabalita’s approach</label>
                            <textarea id="case-approach" name="approach" rows="6" placeholder="What work did the agency plan and deliver?"><?= e($caseStudy['approach'] ?? '') ?></textarea>
                        </div>

                        <div class="field">
                            <label for="case-results">Outcomes <span class="text-muted">(optional)</span></label>
                            <textarea id="case-results" name="results" rows="5" placeholder="Include verified outcomes only; do not invent metrics."><?= e($caseStudy['results'] ?? '') ?></textarea>
                        </div>

                        <div class="field">
                            <label for="case-cover">Feature image <span class="text-muted">(optional)</span></label>
                            <?php if (!empty($caseStudy['cover'])): ?>
                                <div class="mb-2">
                                    <img class="fluid rounded image" src="<?= e(upload_url($caseStudy['cover'])) ?>" alt="Current case study image">
                                </div>
                                <label>
                                    <input type="checkbox" name="remove_cover" value="1">
                                    <span>Remove current image</span>
                                </label>
                            <?php endif; ?>
                            <input type="file" id="case-cover" name="cover" accept="image/jpeg,image/png,image/webp">
                            <p class="small mt-1">JPG, PNG, or WebP, max 3 MB.</p>
                        </div>

                        <div class="buttons">
                            <button class="primary button" type="submit"><?= $isEdit ? 'Save case study' : 'Create case study' ?></button>
                            <a class="basic primary button" href="<?= url('/admin/case-studies') ?>">Cancel</a>
                            <?php if ($isEdit && ($caseStudy['status'] ?? '') === 'published'): ?>
                                <a class="basic primary button" href="<?= url('/case-studies/' . $caseStudy['slug']) ?>" target="_blank" rel="noopener"><?= svg_icon('external', 'icon icon-sm', 16) ?> View live</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <aside class="dash-form-aside">
            <div class="ui-card">
                <div class="content">
                    <div class="header">Publishing checklist</div>
                    <ul class="list">
                        <li><?= svg_icon('check', 'icon icon-sm', 14) ?> Confirm Talabalita delivered the work.</li>
                        <li><?= svg_icon('check', 'icon icon-sm', 14) ?> Anonymize clients when needed.</li>
                        <li><?= svg_icon('check', 'icon icon-sm', 14) ?> Describe the challenge and approach.</li>
                        <li><?= svg_icon('check', 'icon icon-sm', 14) ?> Use only substantiated outcomes.</li>
                        <li><?= svg_icon('eye', 'icon icon-sm', 14) ?> Drafts stay hidden until published.</li>
                    </ul>
                </div>
            </div>

            <?php if ($isEdit): ?>
                <div class="ui-card">
                    <div class="content">
                        <div class="header">Details</div>
                        <ul class="list">
                            <li><b>Case study ID</b> #<?= (int) $caseStudy['id'] ?></li>
                            <li><b>Slug</b> <?= e($caseStudy['slug']) ?></li>
                            <li><b>Created</b> <?= $caseStudy['created_at'] ? time_tag($caseStudy['created_at']) : '—' ?></li>
                            <li><b>Published</b> <?= $caseStudy['published_at'] ? time_tag($caseStudy['published_at']) : '—' ?></li>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>
        </aside>
    </div>
</div>
