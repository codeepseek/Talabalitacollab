<section class="page-hero">
    <div class="app-container page-hero-narrow">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'How it works']]]); ?>
        <span class="eyebrow">The project process</span>
        <h1>A clear path from brief to handover.</h1>
        <p>Talabalita works as your agency contact. We define the work with you, coordinate the delivery team, and agree on the client-facing price before anything begins.</p>
    </div>
</section>

<section class="section">
    <div class="app-container">
        <div class="track-grid">
            <article class="track-card track-client">
                <div class="track-head">
                    <span class="track-icon"><?= svg_icon('briefcase', 'icon', 24) ?></span>
                    <div><span class="eyebrow">For clients</span><h2>Work with one agency team</h2></div>
                </div>
                <ol class="track-steps">
                    <li><span class="step-num">1</span><div><strong>Share your brief</strong><p>Tell us the outcome you want, the work you have in mind, your timing, and any useful reference material.</p></div></li>
                    <li><span class="step-num">2</span><div><strong>Confirm the proposal</strong><p>We ask follow-up questions and send a proposal describing deliverables, schedule, review points, and total price.</p></div></li>
                    <li><span class="step-num">3</span><div><strong>Kick off the work</strong><p>Once the proposal and payment terms are agreed, we coordinate the contributors and keep you updated through the agreed channel.</p></div></li>
                    <li><span class="step-num">4</span><div><strong>Review and hand over</strong><p>You review work at the agreed milestones. We complete the included revisions and hand over the final deliverables.</p></div></li>
                </ol>
                <a class="primary fluid button" href="<?= url('/contact') ?>">Request a proposal <?= svg_icon('arrow', 'icon', 16) ?></a>
                <p class="track-note">No work starts until the scope and price are approved.</p>
            </article>

            <article class="track-card track-va">
                <div class="track-head">
                    <span class="track-icon"><?= svg_icon('users', 'icon', 24) ?></span>
                    <div><span class="eyebrow">For applicants</span><h2>Join the delivery team</h2></div>
                </div>
                <ol class="track-steps">
                    <li><span class="step-num">1</span><div><strong>Share your experience</strong><p>Tell us about your skills, tools, availability, and the kinds of work you do well.</p></div></li>
                    <li><span class="step-num">2</span><div><strong>Show relevant examples</strong><p>Add work samples or case studies you have permission to share. Be clear about your role in each example.</p></div></li>
                    <li><span class="step-num">3</span><div><strong>We review your application</strong><p>We may follow up to learn more about your experience and the work you are interested in.</p></div></li>
                    <li><span class="step-num">4</span><div><strong>Discuss a suitable project</strong><p>If there is a fit, we’ll discuss the specific scope, schedule, and engagement terms before you accept.</p></div></li>
                </ol>
                <a class="primary fluid button" href="<?= url('/join-team') ?>">Apply to join the team <?= svg_icon('arrow', 'icon', 16) ?></a>
                <p class="track-note">Submitting an application does not guarantee a project or engagement.</p>
            </article>
        </div>
    </div>
</section>

<section class="section section-safety">
    <div class="app-container safety-grid">
        <div>
            <span class="eyebrow">Clear expectations</span>
            <h2>Agree on the details before work begins</h2>
            <p>Every engagement should have a shared understanding of what is being delivered, when it is due, and how questions or changes will be handled.</p>
            <div class="safety-list">
                <div class="safety-item"><span class="feature-icon"><?= svg_icon('check', 'icon', 22) ?></span><div><strong>Defined scope</strong><p>Document deliverables, assumptions, and what is not included.</p></div></div>
                <div class="safety-item"><span class="feature-icon"><?= svg_icon('calendar', 'icon', 22) ?></span><div><strong>Realistic schedule</strong><p>Set milestones and response expectations that work for everyone.</p></div></div>
                <div class="safety-item"><span class="feature-icon"><?= svg_icon('dollar', 'icon', 22) ?></span><div><strong>Agreed price and payment terms</strong><p>The client-facing proposal states the total price and payment schedule before kickoff.</p></div></div>
                <div class="safety-item"><span class="feature-icon"><?= svg_icon('mail', 'icon', 22) ?></span><div><strong>One communication route</strong><p>Know who to contact for progress, approvals, or a change request.</p></div></div>
            </div>
        </div>
        <div class="safety-aside">
            <div class="safety-tip">
                <span class="eyebrow">For clients</span>
                <h3>Changes can affect timing and cost</h3>
                <p>If priorities or deliverables change, pause and agree on the updated scope before extra work is started.</p>
            </div>
            <div class="safety-tip">
                <span class="eyebrow">For team applicants</span>
                <h3>Review each project offer</h3>
                <p>Ask questions about responsibilities, deadlines, tools, payment, and ownership before accepting an engagement.</p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="app-container narrow-container">
        <div class="section-head section-head-center">
            <div><span class="eyebrow">Questions</span><h2>Frequently asked</h2></div>
        </div>
        <div class="faq-list">
            <details class="faq-item">
                <summary>How is my project price determined?</summary>
                <p>We review the requested deliverables, complexity, timing, and required team effort, then share a total agency price in the proposal. You can decide whether to proceed before work starts.</p>
            </details>
            <details class="faq-item">
                <summary>Do you offer fixed projects and ongoing support?</summary>
                <p>We can discuss either format. The proposal will state the agreed scope, schedule, and payment terms for the specific engagement.</p>
            </details>
            <details class="faq-item">
                <summary>Is every service available for every project?</summary>
                <p>Availability depends on the brief and current team capacity. We’ll confirm whether we can take on the work before sending a proposal.</p>
            </details>
            <details class="faq-item">
                <summary>Does applying guarantee paid work?</summary>
                <p>No. Applications are reviewed for potential fit, and any project invitation will include details for you to review before deciding.</p>
            </details>
        </div>
        <div class="center-cta">
            <p>Ready to discuss what you need?</p>
            <a class="primary button" href="<?= url('/contact') ?>">Contact the agency <?= svg_icon('arrow', 'icon', 16) ?></a>
        </div>
    </div>
</section>
