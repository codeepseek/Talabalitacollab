<section class="page-hero page-hero-narrow">
    <div class="app-container page-hero-narrow">
        <?php partial('breadcrumb', ['items' => [['label' => 'Home', 'url' => '/'], ['label' => 'Privacy Policy']]]); ?>
        <span class="eyebrow">Legal</span>
        <h1>Privacy Policy</h1>
        <p class="meta-line">Last updated: December 6, 2026</p>
    </div>
</section>

<section class="section">
    <div class="app-container legal-layout">
        <article class="prose legal-content">
            <p>Talabalita (“we”, “us”, or “our”) operates a digital agency and related website. This policy explains what personal information we collect when you request services, apply to join our delivery team, or use the site, why we collect it, and the choices you have. We follow the Philippine Data Privacy Act of 2012 (Republic Act No. 10173) and its implementing rules.</p>

            <h2>1. Who we are</h2>
            <p>Talabalita is operated in the Philippines. For privacy questions or requests, contact us at <a href="mailto:<?= e(APP_EMAIL) ?>"><?= e(APP_EMAIL) ?></a>.</p>

            <h2>2. Information we collect</h2>
            <h3>Information you give us</h3>
            <ul>
                <li><strong>Account information:</strong> your name, email address, password (stored as a secure hash), and account role.</li>
                <li><strong>Team application information:</strong> professional profile details, skills, experience, availability, portfolio items, and work samples you choose to provide.</li>
                <li><strong>Work references:</strong> your name, role, company, rating, and the text of feedback you choose to submit.</li>
                <li><strong>Project inquiries:</strong> name, email address, selected service area, project details, and any links or references you include.</li>
                <li><strong>Live support requests:</strong> your name, email address, requested chat or video-call mode, request status, and chat messages. A random browser-session token is stored as a hash so the request can only be accessed from that session.</li>
                <li><strong>Reports:</strong> information you choose to include when reporting a concern.</li>
            </ul>

            <h3>Information collected automatically</h3>
            <ul>
                <li><strong>Technical information:</strong> IP address, browser type, device information, access times, and pages viewed. This is used for security, abuse prevention, and basic site operation.</li>
                <li><strong>Cookies and sessions:</strong> we use a session cookie to keep you logged in and protect forms against cross-site request forgery.</li>
            </ul>

            <h2>3. How we use information</h2>
            <ul>
                <li>Review team applications and assess potential fit for agency projects.</li>
                <li>Respond to project inquiries, prepare proposals, and coordinate agreed services.</li>
                <li>Review and manage visitor chat and video-call requests, and provide approved support sessions.</li>
                <li>Communicate about your account, application, inquiry, or project.</li>
                <li>Protect the site and prevent fraud, spam, and abuse.</li>
                <li>Understand how the site is used so we can improve it.</li>
                <li>Comply with legal obligations and enforce our Terms of Service.</li>
            </ul>

            <h2>4. Legal bases</h2>
            <p>We process personal data based on one or more of the following: your consent; steps taken at your request before entering an agreement; performance of an agreement with you; our legitimate interests in operating and improving our agency and site; and compliance with legal obligations.</p>

            <h2>5. Cookies, analytics, and advertising</h2>
            <p>We use strictly necessary cookies for login sessions, security, and form protection. We do not sell your personal information.</p>
            <p>We may use privacy-respecting analytics to understand aggregate site usage. If we display advertising in the future — for example through Google AdSense — third-party vendors, including Google, may use cookies to serve ads based on a user’s prior visits to this website or other websites. Google’s use of advertising cookies enables it and its partners to serve ads based on visits to this site and/or other sites on the internet. You may opt out of personalized advertising by visiting <a href="https://www.google.com/settings/ads" target="_blank" rel="noopener nofollow">Google Ads Settings</a> or <a href="https://www.aboutads.info/" target="_blank" rel="noopener nofollow">aboutads.info</a>.</p>
            <p>Where required, we will ask for consent before using non-essential cookies or personalized advertising. You can also control cookies through your browser settings; blocking some cookies may affect site functionality.</p>

            <h2>6. Sharing information</h2>
            <p>Team application profiles are used for internal review and are not listed in a public talent directory. If you are considered for a project, relevant information may be shared with the people involved in assessing or delivering that work. Project inquiry details may be shared within the agency so we can evaluate and respond to your request.</p>
            <p>Live support requests and chat messages are visible to authorized Talabalita administrators and the visitor who made the request. Video-call audio and video are exchanged directly between participants and are not recorded by the site. Call setup signals are used to establish the connection.</p>
            <p>We may share limited information with service providers who help us host and operate the site or deliver agency work, subject to appropriate safeguards. We may also disclose information if required by law, to protect rights and safety, or in connection with a business transfer. We do not sell personal information.</p>

            <h2>7. Retention</h2>
            <p>We keep account and profile information while your account is active. Messages, live support requests, and reports may be kept for moderation, safety, and legal purposes. We delete or anonymize information when it is no longer needed, unless we are required to keep it longer.</p>

            <h2>8. Security</h2>
            <p>We use reasonable technical and organizational measures, including hashed passwords, access controls, and secure session handling. No internet transmission is completely secure, so please use a strong, unique password and avoid sharing sensitive information through contact forms.</p>

            <h2>9. Your rights</h2>
            <p>Subject to the Data Privacy Act, you may have the right to:</p>
            <ul>
                <li>Be informed about how your data is processed.</li>
                <li>Access the personal information we hold about you.</li>
                <li>Correct inaccurate information.</li>
                <li>Request erasure or blocking of your information in certain circumstances.</li>
                <li>Object to processing or withdraw consent where consent is the basis.</li>
                <li>Lodge a complaint with the National Privacy Commission.</li>
            </ul>
            <p>To exercise these rights, email <a href="mailto:<?= e(APP_EMAIL) ?>"><?= e(APP_EMAIL) ?></a>. We may need to verify your identity before acting on a request.</p>

            <h2>10. Children</h2>
            <p>Talabalita is for users who are at least 18 years old. We do not knowingly collect information from children. If you believe a child has provided information, contact us and we will remove it.</p>

            <h2>11. International transfers</h2>
            <p>Our service providers may process data outside the Philippines. When that happens, we take reasonable steps to ensure appropriate safeguards are in place.</p>

            <h2>12. Changes to this policy</h2>
            <p>We may update this policy from time to time. We will post the new version here and update the date above. Significant changes may also be communicated by email or on the site.</p>

            <h2>13. Contact</h2>
            <p>Questions, requests, or complaints: <a href="mailto:<?= e(APP_EMAIL) ?>"><?= e(APP_EMAIL) ?></a>. For concerns about how we handle personal data, you may also contact the National Privacy Commission at <a href="https://privacy.gov.ph" target="_blank" rel="noopener nofollow">privacy.gov.ph</a>.</p>
        </article>

        <aside class="legal-aside">
            <div class="aside-card">
                <h3>Quick summary</h3>
                <ul class="check-list check-list-dark">
                    <li><?= svg_icon('check', 'icon', 16) ?> Team applications are not publicly listed</li>
                    <li><?= svg_icon('check', 'icon', 16) ?> Email addresses are not displayed</li>
                    <li><?= svg_icon('check', 'icon', 16) ?> Essential session cookies support login and form security</li>
                    <li><?= svg_icon('check', 'icon', 16) ?> You can request access or deletion</li>
                </ul>
            </div>
            <div class="aside-card aside-card-soft">
                <h3>Have a privacy question?</h3>
                <p>Contact us about your information or an application.</p>
                <a class="basic primary fluid button" href="<?= url('/contact') ?>">Contact Talabalita</a>
            </div>
        </aside>
    </div>
</section>
