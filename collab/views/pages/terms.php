<section class="page-hero page-hero-narrow">
    <div class="app-container page-hero-narrow">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Terms of Service']]]); ?>
        <span class="eyebrow">Legal</span>
        <h1>Terms of Service</h1>
        <p class="meta-line">Last updated: December 5, 2026</p>
    </div>
</section>

<section class="section">
    <div class="app-container legal-layout">
        <article class="prose legal-content">
            <p>Welcome to Talabalita. These Terms of Service (“Terms”) govern your access to and use of the Talabalita website, agency services, and team application process. By using our site or services, you agree to these Terms. If you do not agree, please do not use them.</p>

            <h2>1. Eligibility</h2>
            <p>You must be at least 18 years old and legally able to enter into a contract to use Talabalita. If you use the platform on behalf of a company, you represent that you have authority to bind that company.</p>

            <h2>2. Agency services</h2>
            <p>Talabalita provides digital, creative, marketing, content, and business support services through a coordinated team. The exact work, deliverables, schedule, total price, payment terms, and any included revisions will be set out in a proposal or other written agreement accepted by the client before work begins.</p>
            <p>Submitting an inquiry or team application does not guarantee that we will accept a project, offer work, or achieve a particular outcome. Each team engagement is subject to separate agreed terms. Nothing on the site should be read as a promise of employment or a guaranteed amount of work.</p>

            <h2>3. Accounts</h2>
            <p>You agree to provide accurate information, keep your login credentials secure, and promptly update your details. You are responsible for activity under your account. Do not create multiple accounts to bypass reviews, suspensions, or limits. Notify us immediately if you believe your account has been compromised.</p>

            <h2>4. Team applications and content</h2>
            <p>If you create a team application profile or submit work samples, you agree that:</p>
            <ul>
                <li>Your information is accurate, your work examples are your own or used with permission, and your claims are truthful.</li>
                <li>You have permission to use any photo, logo, testimonial, or portfolio material you upload.</li>
                <li>You will not misrepresent your experience, identity, skills, or results.</li>
                <li>You will not publish spam, discriminatory content, illegal content, or material that infringes someone else’s rights.</li>
            </ul>
            <p>Application information is reviewed internally and is not published as a public talent listing. You keep ownership of your content, but grant Talabalita permission to store and review it for application assessment and, where agreed, to use relevant work samples to deliver or promote project work. You can request removal of your application information by contacting us, subject to legal and operational retention needs.</p>

            <h2>5. Client responsibilities</h2>
            <p>Clients agree to provide accurate project information, respond to questions and review requests in a timely way, provide lawful materials and access, and pay the agreed agency price according to the accepted proposal. Requests outside the agreed scope may require a revised timeline or price, which must be agreed before the additional work begins.</p>

            <h2>6. Team applicants</h2>
            <p>Submitting an application is not a job offer and does not guarantee project work. If we discuss an opportunity with you, review the responsibilities, schedule, compensation, and other terms before accepting. Never share passwords or one-time verification codes as part of an application.</p>

            <h2>7. Prohibited conduct</h2>
            <p>You may not:</p>
            <ul>
                <li>Violate any law or the rights of another person.</li>
                <li>Post false, misleading, defamatory, or fraudulent content.</li>
                <li>Impersonate another person or misrepresent an affiliation.</li>
                <li>Use the platform to distribute malware, spam, or phishing messages.</li>
                <li>Scrape, copy, or republish the site or other users’ content without permission.</li>
                <li>Interfere with the platform’s security, availability, or normal operation.</li>
                <li>Circumvent profile review, reporting, or account restrictions.</li>
            </ul>

            <h2>8. Pricing and payment</h2>
            <p>The total client price and payment schedule for a project will be stated in the proposal or other written agreement before work begins. The agency is responsible for setting its client pricing. Any separate compensation or engagement terms for team contributors are handled under their own agreement and are not part of the client’s direct hiring arrangement.</p>

            <h2>9. Third-party links and services</h2>
            <p>The platform may link to third-party websites, tools, or resources. We are not responsible for their content, policies, or practices. Your use of a third-party service is at your own risk and subject to that service’s terms.</p>

            <h2>10. Our intellectual property</h2>
            <p>The Talabalita name, logo, design, and platform code are owned by us or our licensors. You may not copy, modify, or redistribute them without permission. This section does not limit your ownership of your own content.</p>

            <h2>11. Disclaimers</h2>
            <p>The website is provided “as is” and “as available.” We will use reasonable care to deliver services described in an accepted proposal, but do not warrant a particular business result unless expressly agreed in writing. We do not guarantee uninterrupted or error-free website access.</p>

            <h2>12. Limitation of liability</h2>
            <p>To the fullest extent permitted by law, Talabalita and its team will not be liable for indirect, incidental, special, or consequential damages, or for lost profits, data, or opportunities, arising from use of the website or agency services. Our total liability for a claim will not exceed the amount you paid us in the twelve months before the claim, or PHP 1,000 if you have not paid us anything.</p>

            <h2>13. Indemnity</h2>
            <p>You agree to indemnify and hold harmless Talabalita from claims, damages, and expenses arising from your content, your conduct, or your breach of these Terms.</p>

            <h2>14. Suspension and termination</h2>
            <p>We may suspend or terminate access to the platform at any time if we believe you have violated these Terms, created risk for others, or acted in a way that harms the platform. You may stop using the platform at any time and request deletion of your account.</p>

            <h2>15. Governing law</h2>
            <p>These Terms are governed by the laws of the Philippines. Any dispute will be subject to the exclusive jurisdiction of the courts of the Philippines, unless applicable law requires otherwise.</p>

            <h2>16. Changes</h2>
            <p>We may update these Terms from time to time. The new version will be posted on this page with a new date. Continued use of the platform after changes means you accept the updated Terms.</p>

            <h2>17. Contact</h2>
            <p>Questions about these Terms: <a href="mailto:<?= e(APP_EMAIL) ?>"><?= e(APP_EMAIL) ?></a>.</p>
        </article>

        <aside class="legal-aside">
            <div class="aside-card">
                <h3>The short version</h3>
                <ul class="check-list check-list-dark">
                    <li><?= svg_icon('check', 'icon', 16) ?> Project scope and total price are agreed before work starts</li>
                    <li><?= svg_icon('check', 'icon', 16) ?> Team applications do not guarantee a project</li>
                    <li><?= svg_icon('check', 'icon', 16) ?> Changes outside scope need agreement</li>
                    <li><?= svg_icon('check', 'icon', 16) ?> Respect agreed project and team terms</li>
                </ul>
            </div>
            <div class="aside-card aside-card-soft">
                <h3>Need clarification?</h3>
                <p>Contact us with questions about an inquiry or proposed project.</p>
                <a class="basic primary fluid button" href="<?= url('/contact') ?>">Contact the agency</a>
            </div>
        </aside>
    </div>
</section>
