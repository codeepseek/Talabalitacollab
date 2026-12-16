<section class="page-hero">
    <div class="app-container page-hero-narrow">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Rewards']]]); ?>
        <span class="eyebrow">Community appreciation</span>
        <h1>Rewards for VAs who show up for each other</h1>
        <p>Small, voluntary thank-you rewards for Filipino VAs who share knowledge, help peers, and make the Talabalita community stronger. No pay-to-work fees — ever.</p>
    </div>
</section>

<section class="section">
    <div class="app-container">
        <?php if ($rewards): ?>
            <div class="reward-table-wrap">
                <table class="ui-table">
                    <caption class="sr-only">Appreciation rewards awarded to Talabalita VAs</caption>
                    <thead>
                        <tr>
                            <th scope="col">VA</th>
                            <th scope="col">Reward</th>
                            <th scope="col">Status</th>
                            <th scope="col">Date</th>
                            <th scope="col">Profile</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rewards as $reward): ?>
                            <tr>
                                <td><strong><?= e($reward['va_name']) ?></strong></td>
                                <td><span class="reward-table-amount"><?= e(number_format((float) $reward['amount'], 2)) ?> <?= e($reward['currency']) ?></span></td>
                                <td>
                                    <span class="badge badge-status badge-<?= $reward['status'] === 'paid' ? 'success' : 'warning' ?>">
                                        <?= $reward['status'] === 'paid' ? 'Paid' : 'To be paid' ?>
                                    </span>
                                </td>
                                <td><?= time_tag($reward['status'] === 'paid' ? $reward['paid_at'] : $reward['created_at']) ?></td>
                                <td>
                                    <?php if (!empty($reward['va_slug'])): ?>
                                        <a class="text-link text-link-sm" href="<?= url('/va/' . $reward['va_slug']) ?>">View profile <?= svg_icon('arrow', 'icon', 13) ?></a>
                                    <?php else: ?>
                                        <span class="muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h2>Rewards are on the way</h2>
                <p>Our first appreciation rewards will appear here as they are awarded to community members.</p>
            </div>
        <?php endif; ?>
    </div>
</section>
