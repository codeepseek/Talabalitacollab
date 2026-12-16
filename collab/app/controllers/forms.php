<?php
declare(strict_types=1);

/* =========================================================================
 | General contact page
 * ====================================================================== */

/**
 * Normalise the pricing estimate that can accompany a project inquiry.
 * Accepts either the stored/table keys (pricing_*) or the estimator query keys
 * (service, package, estimate, unit, addons). Returns [] when nothing is set.
 */
function contact_pricing_summary(array $source): array
{
    $service  = mb_substr(trim((string) ($source['pricing_service'] ?? $source['service'] ?? '')), 0, 120);
    $package  = mb_substr(trim((string) ($source['pricing_package'] ?? $source['package'] ?? '')), 0, 60);
    $estimate = (int) ($source['pricing_estimate'] ?? $source['estimate'] ?? 0);
    $unit     = (($source['pricing_unit'] ?? $source['unit'] ?? '') === 'month') ? 'month' : '';
    $addons   = mb_substr(trim((string) ($source['pricing_addons'] ?? $source['addons'] ?? '')), 0, 255);

    if ($service === '' && $package === '' && $estimate <= 0 && $addons === '') {
        return [];
    }

    return [
        'service'  => $service,
        'package'  => $package,
        'estimate' => max(0, $estimate),
        'unit'     => $unit,
        'addons'   => $addons,
    ];
}

function contact_page(): void
{
    $old    = $_SESSION['_site_message_old'] ?? [];
    $errors = $_SESSION['_site_message_errors'] ?? [];
    unset($_SESSION['_site_message_old'], $_SESSION['_site_message_errors']);

    $pricing = isset($old['pricing']) ? (array) $old['pricing'] : contact_pricing_summary($_GET);

    view('pages/contact', [
        'pageTitle' => 'Request a Digital Agency Proposal | ' . APP_NAME,
        'metaDescription' => 'Tell Talabalita about your digital project, timeline, and needs. We’ll review your inquiry and follow up about scope and a proposal.',
        'canonical' => app_url('/contact'),
        'bodyClass' => 'page-contact',
        'old' => $old,
        'errors' => $errors,
        'pricing' => $pricing,
    ]);
}

function contact_submit(): void
{
    $name    = post('name');
    $email   = post('email');
    $subject = post('subject');
    $message = post('message');
    $honey   = post('website');
    $pricing = contact_pricing_summary($_POST);

    if ($subject === '' && $pricing) {
        $subject = trim('Proposal request: ' . $pricing['service'] . ' – ' . $pricing['package'], ' –');
    }

    $errors = [];

    if ($honey !== '') {
        $errors[] = 'Your message could not be sent.';
    }
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $errors[] = 'Please enter your name.';
    }
    if (!valid_email($email)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (mb_strlen($subject) > 180) {
        $errors[] = 'Please keep the subject under 180 characters.';
    }
    if (mb_strlen($message) < 20) {
        $errors[] = 'Please write at least 20 characters so we can help.';
    }
    if (mb_strlen($message) > 5000) {
        $errors[] = 'Please keep your message under 5,000 characters.';
    }

    $last = (int) ($_SESSION['_last_site_message'] ?? 0);
    if (time() - $last < 10) {
        $errors[] = 'Please wait a few seconds before sending another message.';
    }

    if ($errors) {
        $_SESSION['_site_message_old'] = compact('name', 'email', 'subject', 'message', 'pricing');
        $_SESSION['_site_message_errors'] = $errors;
        redirect('/contact');
    }

    $stmt = db()->prepare(
        'INSERT INTO site_messages (name, email, subject, message, pricing_service, pricing_package, pricing_estimate, pricing_unit, pricing_addons)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        mb_substr($name, 0, 120),
        mb_substr($email, 0, 190),
        $subject !== '' ? mb_substr($subject, 0, 180) : null,
        $message,
        $pricing['service'] !== '' ? $pricing['service'] : null,
        $pricing['package'] !== '' ? $pricing['package'] : null,
        $pricing['estimate'] > 0 ? $pricing['estimate'] : null,
        $pricing['unit'] !== '' ? $pricing['unit'] : null,
        $pricing['addons'] !== '' ? $pricing['addons'] : null,
    ]);

    $_SESSION['_last_site_message'] = time();

    if (mailer_is_enabled()) {
        $estimateSummary = '';
        if ($pricing) {
            $estimateSummary = trim($pricing['service'] . ' – ' . $pricing['package'], ' –')
                . ' – ₱' . number_format($pricing['estimate']) . ($pricing['unit'] === 'month' ? '/month' : '')
                . ($pricing['addons'] !== '' ? ' (extras: ' . $pricing['addons'] . ')' : '');
        }

        $mailSubject = $subject !== ''
            ? $subject . ' — ' . $name
            : 'New project inquiry from ' . $name;

        $body = "Hi team,\n\n"
            . "You received a new project inquiry from the Talabalita website.\n\n"
            . "Name: {$name}\n"
            . "Email: {$email}\n"
            . ($subject !== '' ? "Subject: {$subject}\n" : '')
            . ($estimateSummary !== '' ? "Selected estimate: {$estimateSummary}\n" : '')
            . "\nMessage:\n{$message}\n\n"
            . "Reply directly to this email to respond to {$name}.\n"
            . 'Admin inbox: ' . app_url('/admin/messages');

        $fields = [
            ['label' => 'Name', 'value' => $name],
            ['label' => 'Email', 'value' => $email],
        ];
        if ($subject !== '') {
            $fields[] = ['label' => 'Subject', 'value' => $subject];
        }
        if ($estimateSummary !== '') {
            $fields[] = ['label' => 'Estimate', 'value' => $estimateSummary];
        }

        send_mail(mailer_admin_recipient(), $mailSubject, $body, [
            'reply_to'      => $email,
            'reply_to_name' => $name,
            'intro'         => 'Hi team, you received a new project inquiry from the Talabalita website.',
            'fields'        => $fields,
            'message'       => $message,
            'footer'        => "You can reply directly to this email to respond to {$name}.",
        ]);
    }

    flash('success', 'Thanks — your message has been sent. We usually reply within two business days.');
    redirect('/contact');
}

/* =========================================================================
 | Contact a VA from their profile
 * ====================================================================== */

function profile_contact(string $slug): void
{
    $stmt = db()->prepare(
        "SELECT p.*, u.name, u.email
         FROM va_profiles p
         JOIN users u ON u.id = p.user_id
         WHERE p.slug = ? AND p.status = 'approved'
         LIMIT 1"
    );
    $stmt->execute([$slug]);
    $profile = $stmt->fetch();

    if (!$profile) {
        not_found();
    }

    $viewer = current_user();
    if ($viewer && (int) $viewer['id'] === (int) $profile['user_id']) {
        flash('info', 'That is your own profile — no need to message yourself.');
        redirect('/va/' . $slug);
    }

    $name    = post('name');
    $email   = post('email');
    $company = post('company');
    $budget  = post('budget');
    $message = post('message');
    $honey   = post('website');

    $errors = [];

    if ($honey !== '') {
        $errors[] = 'Your message could not be sent.';
    }
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $errors[] = 'Please enter your name.';
    }
    if (!valid_email($email)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (mb_strlen($company) > 150) {
        $errors[] = 'Please keep the company name under 150 characters.';
    }
    if (mb_strlen($budget) > 80) {
        $errors[] = 'Please keep the budget note short.';
    }
    if (mb_strlen($message) < 20) {
        $errors[] = 'Please write at least 20 characters about the work you need.';
    }
    if (mb_strlen($message) > 5000) {
        $errors[] = 'Please keep your message under 5,000 characters.';
    }

    $last = (int) ($_SESSION['_last_contact_' . $profile['id']] ?? 0);
    if (time() - $last < 15) {
        $errors[] = 'Please wait a few seconds before sending another message.';
    }

    if ($errors) {
        $_SESSION['_contact_old'] = compact('name', 'email', 'company', 'budget', 'message');
        $_SESSION['_contact_errors'] = $errors;
        redirect('/va/' . $slug . '#contact');
    }

    $replyToken = bin2hex(random_bytes(16));

    $stmt = db()->prepare(
        'INSERT INTO contact_requests (profile_id, name, email, company, budget, message, ip, reply_token)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $profile['id'],
        mb_substr($name, 0, 120),
        mb_substr($email, 0, 190),
        $company !== '' ? mb_substr($company, 0, 150) : null,
        $budget !== '' ? mb_substr($budget, 0, 80) : null,
        $message,
        client_ip(),
        $replyToken,
    ]);

    $_SESSION['_last_contact_' . $profile['id']] = time();
    $_SESSION['_last_reply_token'] = $replyToken;

    if (mailer_is_enabled()) {
        $body = "Hi {$profile['name']},\n\n"
            . "You received a new client message on Talabalita.\n\n"
            . "From: {$name} <{$email}>\n"
            . ($company !== '' ? "Company: {$company}\n" : '')
            . ($budget !== '' ? "Budget: {$budget}\n" : '')
            . "\n{$message}\n\n"
            . "Reply directly to this email to respond to {$name}.";

        $fields = [
            ['label' => 'From', 'value' => "{$name} <{$email}>"],
        ];
        if ($company !== '') {
            $fields[] = ['label' => 'Company', 'value' => $company];
        }
        if ($budget !== '') {
            $fields[] = ['label' => 'Budget', 'value' => $budget];
        }

        send_mail($profile['email'], 'New client message from ' . $name, $body, [
            'to_name'       => (string) $profile['name'],
            'reply_to'      => $email,
            'reply_to_name' => $name,
            'intro'         => "Hi {$profile['name']}, you received a new client message on Talabalita.",
            'fields'        => $fields,
            'message'       => $message,
            'footer'        => "Reply directly to this email to answer {$name}.",
        ]);
    }

    flash('success', 'Your message has been sent to ' . $profile['name'] . '. They will reply to the email you provided.');
    redirect('/va/' . $slug . '#contact');
}

/* =========================================================================
 | Report a profile
 * ====================================================================== */

function report_page(): void
{
    $slug = trim((string) get('va'));
    $profile = null;

    if ($slug !== '') {
        $stmt = db()->prepare("SELECT p.*, u.name FROM va_profiles p JOIN users u ON u.id = p.user_id WHERE p.slug = ? AND p.status = 'approved' LIMIT 1");
        $stmt->execute([$slug]);
        $profile = $stmt->fetch() ?: null;
    }

    $profiles = db()->query(
        "SELECT p.id, p.slug, p.headline, u.name FROM va_profiles p JOIN users u ON u.id = p.user_id
         WHERE p.status = 'approved' ORDER BY u.name ASC"
    )->fetchAll();

    $old    = $_SESSION['_report_old'] ?? [];
    $errors = $_SESSION['_report_errors'] ?? [];
    unset($_SESSION['_report_old'], $_SESSION['_report_errors']);

    view('pages/report', [
        'pageTitle'       => 'Report a Profile — ' . APP_NAME,
        'metaDescription' => 'Report inaccurate, misleading, or unsafe content on a Talabalita profile.',
        'canonical'       => app_url('/report'),
        'robots'          => 'noindex, nofollow',
        'bodyClass'       => 'page-report',
        'profile'         => $profile,
        'profiles'        => $profiles,
        'old'             => $old,
        'errors'          => $errors,
    ]);
}

function report_submit(): void
{
    $profileId = (int) post('profile_id');
    $reason    = post('reason');
    $details   = post('details');
    $email     = post('reporter_email');
    $honey     = post('website');

    $errors = [];
    $profileSlug = '';

    $stmt = db()->prepare("SELECT id, slug FROM va_profiles WHERE id = ? AND status = 'approved' LIMIT 1");
    $stmt->execute([$profileId]);
    $reportedProfile = $stmt->fetch();
    if (!$reportedProfile) {
        $errors[] = 'Please choose a valid profile.';
    } else {
        $profileSlug = (string) $reportedProfile['slug'];
    }

    if ($honey !== '') {
        $errors[] = 'Your report could not be submitted.';
    }

    if (mb_strlen($reason) < 3 || mb_strlen($reason) > 120) {
        $errors[] = 'Please choose a reason for the report.';
    }
    if (mb_strlen($details) < 15) {
        $errors[] = 'Please describe the issue in at least 15 characters.';
    }
    if (mb_strlen($details) > 3000) {
        $errors[] = 'Please keep the details under 3,000 characters.';
    }
    if ($email !== '' && !valid_email($email)) {
        $errors[] = 'The optional email address looks invalid.';
    }

    if ($errors) {
        $_SESSION['_report_old'] = compact('profileId', 'reason', 'details', 'email');
        $_SESSION['_report_errors'] = $errors;
        redirect('/report' . ($profileSlug !== '' ? '?va=' . $profileSlug : ''));
    }

    $stmt = db()->prepare(
        'INSERT INTO reports (profile_id, reason, details, reporter_email) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([
        $profileId,
        mb_substr($reason, 0, 120),
        $details,
        $email !== '' ? mb_substr($email, 0, 190) : null,
    ]);

    flash('success', 'Thank you. Our team will review this report.');
    redirect('/browse');
}

/* =========================================================================
 | Shortlist (session based, no account needed)
 * ====================================================================== */

function shortlist_toggle(): void
{
    $profileId = (int) post('profile_id');
    $isAjax    = post('ajax') === '1';

    $stmt = db()->prepare("SELECT id FROM va_profiles WHERE id = ? AND status = 'approved' LIMIT 1");
    $stmt->execute([$profileId]);
    $exists = (bool) $stmt->fetch();

    $list = $_SESSION['shortlist'] ?? [];
    if (!is_array($list)) {
        $list = [];
    }
    $list = array_values(array_unique(array_map('intval', $list)));

    $saved = false;
    if ($exists) {
        if (in_array($profileId, $list, true)) {
            $list = array_values(array_diff($list, [$profileId]));
        } else {
            $list[] = $profileId;
            $saved = true;
        }
        $_SESSION['shortlist'] = $list;
    }

    $message = !$exists
        ? 'That profile is not available.'
        : ($saved ? 'Saved to your shortlist' : 'Removed from your shortlist');

    if (is_hx()) {
        header('Content-Type: text/html; charset=utf-8');
        header('HX-Trigger: ' . json_encode([
            'shortlist:updated' => [
                'profileId' => $profileId,
                'saved'     => $saved,
                'count'     => count($list),
                'message'   => $message,
            ],
        ]));
        echo '<div id="shortlist-result" class="sr-only" role="status" aria-live="polite">' . e($message) . '</div>';
        exit;
    }

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'saved' => $saved,
            'count' => count($list),
            'message' => $message,
        ]);
        exit;
    }

    if (!$exists) {
        flash('error', 'That profile is not available.');
        redirect_back('/browse');
    }

    flash('success', $saved ? 'Saved to your shortlist.' : 'Removed from your shortlist.');
    redirect_back('/browse');
}

function shortlist_page(): void
{
    $ids = $_SESSION['shortlist'] ?? [];
    $ids = is_array($ids) ? array_values(array_filter(array_map('intval', $ids))) : [];

    $profiles = [];
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = db()->prepare(
            site_base_profile_query() . " WHERE p.status = 'approved' AND p.id IN ($in)"
        );
        $stmt->execute($ids);
        $rows = $stmt->fetchAll();

        $byId = [];
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
        }
        foreach ($ids as $id) {
            if (isset($byId[$id])) {
                $profiles[] = $byId[$id];
            }
        }
        $profiles = hydrate_va_cards($profiles, 3);
    }

    view('pages/shortlist', [
        'pageTitle'       => 'Your Shortlist — ' . APP_NAME,
        'metaDescription' => 'Your saved Filipino virtual assistants.',
        'canonical'       => app_url('/shortlist'),
        'bodyClass'       => 'page-shortlist',
        'profiles'        => $profiles,
    ]);
}

/* =========================================================================
 | Client testimonial submission (via private link)
 * ====================================================================== */

function testimonial_form(string $token): void
{
    $stmt = db()->prepare(
        "SELECT p.*, u.name
         FROM va_profiles p
         JOIN users u ON u.id = p.user_id
         WHERE p.testimonial_token = ? AND p.status = 'approved'
         LIMIT 1"
    );
    $stmt->execute([$token]);
    $profile = $stmt->fetch();

    if (!$profile) {
        not_found();
    }

    if (get('sent') === '1') {
        view('pages/testimonial-thanks', [
            'pageTitle'       => 'Thank you — ' . APP_NAME,
            'metaDescription' => 'Your testimonial has been submitted.',
            'canonical'       => '',
            'robots'          => 'noindex, nofollow',
            'bodyClass'       => 'page-testimonial',
            'profile'         => $profile,
        ]);
        return;
    }

    $old    = $_SESSION['_testimonial_old'] ?? [];
    $errors = $_SESSION['_testimonial_errors'] ?? [];
    unset($_SESSION['_testimonial_old'], $_SESSION['_testimonial_errors']);

    view('pages/testimonial-form', [
        'pageTitle'       => 'Write a testimonial for ' . $profile['name'] . ' — ' . APP_NAME,
        'metaDescription' => 'Share your experience working with ' . $profile['name'] . '.',
        'canonical'       => '',
        'robots'          => 'noindex, nofollow',
        'bodyClass'       => 'page-testimonial',
        'profile'         => $profile,
        'token'           => $token,
        'old'             => $old,
        'errors'          => $errors,
    ]);
}

function testimonial_submit(string $token): void
{
    $stmt = db()->prepare(
        "SELECT p.*, u.name FROM va_profiles p JOIN users u ON u.id = p.user_id
         WHERE p.testimonial_token = ? AND p.status = 'approved' LIMIT 1"
    );
    $stmt->execute([$token]);
    $profile = $stmt->fetch();

    if (!$profile) {
        not_found();
    }

    $clientName    = post('client_name');
    $clientRole    = post('client_role');
    $clientCompany = post('client_company');
    $quote         = post('quote');
    $rating        = (int) post('rating', 5);
    $honey         = post('website');

    $errors = [];

    if ($honey !== '') {
        $errors[] = 'Your testimonial could not be submitted.';
    }
    if (mb_strlen($clientName) < 2 || mb_strlen($clientName) > 120) {
        $errors[] = 'Please enter your name.';
    }
    if (mb_strlen($clientRole) > 120) {
        $errors[] = 'Please keep your role under 120 characters.';
    }
    if (mb_strlen($clientCompany) > 120) {
        $errors[] = 'Please keep the company name under 120 characters.';
    }
    if (mb_strlen($quote) < 20) {
        $errors[] = 'Please write at least 20 characters about your experience.';
    }
    if (mb_strlen($quote) > 1500) {
        $errors[] = 'Please keep the testimonial under 1,500 characters.';
    }
    if ($rating < 1 || $rating > 5) {
        $errors[] = 'Please choose a rating from 1 to 5.';
    }

    $last = (int) ($_SESSION['_last_testimonial'] ?? 0);
    if (time() - $last < 20) {
        $errors[] = 'Please wait a few seconds before submitting again.';
    }

    if ($errors) {
        $_SESSION['_testimonial_old'] = compact('clientName', 'clientRole', 'clientCompany', 'quote', 'rating');
        $_SESSION['_testimonial_errors'] = $errors;
        redirect('/t/' . $token);
    }

    $stmt = db()->prepare(
        'INSERT INTO testimonials (profile_id, client_name, client_role, client_company, quote, rating, token, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $profile['id'],
        mb_substr($clientName, 0, 120),
        $clientRole !== '' ? mb_substr($clientRole, 0, 120) : null,
        $clientCompany !== '' ? mb_substr($clientCompany, 0, 120) : null,
        $quote,
        $rating,
        bin2hex(random_bytes(16)),
        'pending',
    ]);

    $_SESSION['_last_testimonial'] = time();

    flash('success', 'Your testimonial has been submitted for review.');
    redirect('/t/' . $token . '?sent=1');
}
