<div class="admin-panel">
    <div class="admin-panel-head">
        <div>
            <h2>All case studies</h2>
            <p><?= count($caseStudies) ?> total · published and drafts</p>
        </div>
        <a class="primary button small" href="<?= url('/admin/case-studies/new') ?>"><?= svg_icon('plus', 'icon', 15) ?> New case study</a>
    </div>

    <?php if ($caseStudies): ?>
        <div class="admin-table-wrap">
            <table class="green ui-table">
                <caption class="sr-only">Case studies</caption>
                <thead>
                    <tr>
                        <th scope="col">Case study</th>
                        <th scope="col">Client label</th>
                        <th scope="col">Service</th>
                        <th scope="col">Status</th>
                        <th scope="col">Updated</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($caseStudies as $caseStudy): ?>
                        <tr>
                            <td>
                                <div class="admin-table-profile">
                                    <?php if ($caseStudy['status'] === 'published'): ?>
                                        <a href="<?= url('/case-studies/' . $caseStudy['slug']) ?>" target="_blank" rel="noopener"><strong><?= e($caseStudy['title']) ?></strong></a>
                                        <small>/case-studies/<?= e($caseStudy['slug']) ?></small>
                                    <?php else: ?>
                                        <strong><?= e($caseStudy['title']) ?></strong>
                                        <small>/case-studies/<?= e($caseStudy['slug']) ?></small>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="admin-muted"><?= e($caseStudy['client_label'] ?: 'Not named') ?></td>
                            <td class="admin-muted"><?= e($caseStudy['service'] ?: '—') ?></td>
                            <td><span class="badge badge-status badge-<?= $caseStudy['status'] === 'published' ? 'success' : 'muted' ?>"><?= e(ucfirst($caseStudy['status'])) ?></span></td>
                            <td class="admin-nowrap admin-muted"><time datetime="<?= e(date('c', strtotime((string) $caseStudy['updated_at']))) ?>"><?= e(time_ago($caseStudy['updated_at'])) ?></time></td>
                            <td class="admin-actions-cell">
                                <div class="admin-row-actions">
                                    <a class="basic primary button btn-xs" href="<?= url('/admin/case-studies/' . (int) $caseStudy['id'] . '/edit') ?>">Edit</a>
                                    <form class="form inline-form" method="post" action="<?= url('/admin/case-studies/' . (int) $caseStudy['id'] . '/delete') ?>" data-confirm="<?= e('Delete "' . $caseStudy['title'] . '" permanently?') ?>">
                                        <?= csrf_field() ?>
                                        <button class="link-button link-button-danger" type="submit" aria-label="Delete case study"><?= svg_icon('trash', 'icon', 14) ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state empty-state-dash">
            <span class="empty-icon"><?= svg_icon('briefcase', 'icon', 26) ?></span>
            <h3>No case studies yet</h3>
            <p>Add a verified Talabalita client project. Drafts remain private until you publish them.</p>
            <a class="primary button" href="<?= url('/admin/case-studies/new') ?>">Create a case study <?= svg_icon('arrow', 'icon', 16) ?></a>
        </div>
    <?php endif; ?>
</div>
