<?php
declare(strict_types=1);

/* =========================================================================
 | Image upload for the rich text editor
 * ====================================================================== */

function admin_upload_image(): void
{
    admin_context();
    header('Content-Type: application/json');

    if (!isset($_FILES['upload'])) {
        http_response_code(400);
        echo json_encode(['uploaded' => false, 'error' => ['message' => 'No image was sent.']]);
        exit;
    }

    try {
        $path = save_upload($_FILES['upload']);
        echo json_encode(['uploaded' => true, 'url' => upload_url($path)]);
    } catch (Throwable $e) {
        http_response_code(400);
        echo json_encode(['uploaded' => false, 'error' => ['message' => $e->getMessage()]]);
    }
    exit;
}

/* =========================================================================
 | Admin helpers
 * ====================================================================== */

function admin_context(): array
{
    return [require_admin()];
}

function admin_badges(): array
{
    $row = db()->query(
        "SELECT
            (SELECT COUNT(*) FROM va_profiles WHERE status = 'pending') AS pending,
            (SELECT COUNT(*) FROM reports WHERE status = 'open') AS reports,
            (SELECT COUNT(*) FROM site_messages WHERE is_read = 0) AS messages,
            (SELECT COUNT(*) FROM contact_requests WHERE is_read = 0) AS contact_messages,
            (SELECT COUNT(*) FROM site_support_requests WHERE status = 'pending') AS support_pending"
    )->fetch() ?: [];

    return [
        'pending' => (int) ($row['pending'] ?? 0),
        'reports' => (int) ($row['reports'] ?? 0),
        'messages' => (int) ($row['messages'] ?? 0),
        'contact_messages' => (int) ($row['contact_messages'] ?? 0),
        'support_pending' => (int) ($row['support_pending'] ?? 0),
    ];
}

function admin_view(string $template, array $data): void
{
    $data['user'] = $data['user'] ?? current_user();
    $data['adminBadges'] = admin_badges();
    $data['pageTitle'] = ($data['adminTitle'] ?? 'Admin') . ' — ' . APP_NAME;
    view($template, $data, 'admin');
}

function admin_settings(): void
{
    [$user] = admin_context();
    $errors = [];
    $smtpErrors = [];
    $testEmailValue = (string) ($user['email'] ?? APP_EMAIL);

    if (is_post() && post('change_password') === '1') {
        $current = (string) post('current_password', '');
        $new = (string) post('new_password', '');
        $confirm = (string) post('confirm_password', '');

        if (!password_verify($current, $user['password_hash'])) {
            $errors[] = 'Your current password is incorrect.';
        }
        if (mb_strlen($new) < 8) {
            $errors[] = 'The new password must be at least 8 characters.';
        }
        if ($new !== $confirm) {
            $errors[] = 'The new passwords do not match.';
        }

        if (!$errors) {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), (int) $user['id']]);

            flash('success', 'Admin password updated.');
            redirect('/admin/settings');
        }
    } elseif (is_post() && post('save_smtp') === '1') {
        $smtpEnabled    = post('smtp_enabled') === '1';
        $smtpHost       = trim((string) post('smtp_host', ''));
        $smtpPort       = (int) post('smtp_port', 587);
        $smtpEncryption = strtolower(trim((string) post('smtp_encryption', 'tls')));
        $smtpUsername   = trim((string) post('smtp_username', ''));
        $smtpPassword   = (string) ($_POST['smtp_password'] ?? '');
        $clearPassword  = post('clear_smtp_password') === '1';
        $smtpFromEmail  = trim((string) post('smtp_from_email', ''));
        $smtpFromName   = trim((string) post('smtp_from_name', APP_NAME));
        $smtpToEmail    = trim((string) post('smtp_to_email', APP_EMAIL));

        if (!in_array($smtpEncryption, ['tls', 'ssl', 'none'], true)) {
            $smtpErrors[] = 'Select a valid SMTP encryption mode.';
        }
        if ($smtpPort < 1 || $smtpPort > 65535) {
            $smtpErrors[] = 'SMTP port must be between 1 and 65535 (use 587 for STARTTLS or 465 for SSL).';
        }
        if ($smtpEnabled && $smtpHost === '') {
            $smtpErrors[] = 'Enter an SMTP host before enabling email delivery.';
        }
        if ($smtpHost !== '' && !preg_match('/^[a-z0-9.-]+$/i', $smtpHost)) {
            $smtpErrors[] = 'SMTP host contains invalid characters.';
        }
        if ($smtpFromEmail !== '' && !valid_email($smtpFromEmail)) {
            $smtpErrors[] = 'Enter a valid From email address.';
        }
        if ($smtpToEmail !== '' && !valid_email($smtpToEmail)) {
            $smtpErrors[] = 'Enter a valid notification recipient email address.';
        }

        if (!$smtpErrors) {
            save_site_setting('smtp_configured', '1');
            save_site_setting('smtp_enabled', $smtpEnabled ? '1' : '0');
            save_site_setting('smtp_host', mb_substr($smtpHost, 0, 190));
            save_site_setting('smtp_port', (string) $smtpPort);
            save_site_setting('smtp_encryption', $smtpEncryption);
            save_site_setting('smtp_username', mb_substr($smtpUsername, 0, 190));
            save_site_setting('smtp_from_email', mb_substr($smtpFromEmail, 0, 190));
            save_site_setting('smtp_from_name', mb_substr($smtpFromName !== '' ? $smtpFromName : APP_NAME, 0, 120));
            save_site_setting('smtp_to_email', mb_substr($smtpToEmail !== '' ? $smtpToEmail : APP_EMAIL, 0, 190));

            if ($clearPassword) {
                save_site_setting('smtp_password', '');
            } elseif ($smtpPassword !== '') {
                save_site_setting('smtp_password', $smtpPassword);
            }

            flash('success', 'SMTP email settings saved.');
            redirect('/admin/settings#smtp-settings');
        }
    } elseif (is_post() && post('send_test_email') === '1') {
        $testEmailValue = trim((string) post('test_email', (string) ($user['email'] ?? APP_EMAIL)));
        if (!valid_email($testEmailValue)) {
            $smtpErrors[] = 'Enter a valid destination email address for the test message.';
        } else {
            $cfg = mailer_config();
            $hostLabel = $cfg['host'] !== '' ? $cfg['host'] . ':' . $cfg['port'] : 'SMTP';
            $now = date('M j, Y g:i A') . ' (Asia/Manila)';
            $textBody = "Hi,\n\n"
                . "This is a quick test message from your Talabalita website to confirm that PHPMailer SMTP is working properly.\n\n"
                . "SMTP server: {$hostLabel}\n"
                . "Sent at: {$now}\n\n"
                . "If this arrived in your Gmail Primary inbox, your SMTP authentication is active.";

            $result = send_mail($testEmailValue, 'SMTP test from ' . APP_NAME, $textBody, [
                'force'  => true,
                'intro'  => 'Hi, this is a quick test message from your Talabalita website to confirm PHPMailer SMTP delivery.',
                'fields' => [
                    ['label' => 'SMTP server', 'value' => $hostLabel],
                    ['label' => 'Sent at', 'value' => $now],
                ],
                'footer' => 'Sent via PHPMailer SMTP from Admin > Settings.',
            ]);

            if ($result['ok']) {
                flash('success', 'Test email sent to ' . $testEmailValue . '. Check your Gmail Primary inbox.');
                redirect('/admin/settings#smtp-settings');
            }

            $smtpErrors[] = 'Test email failed: ' . $result['error'];
        }
    } elseif (is_post()) {
        $photo = $user['photo'] ?? null;
        $gaId = (string) post('ga_id', site_setting('ga_id'));
        $adsenseId = (string) post('adsense_id', site_setting('adsense_id'));
        $trustpilotProfile = trim((string) post('trustpilot_profile_url', site_setting('trustpilot_profile_url')));
        $trustpilotBusiness = trim((string) post('trustpilot_business_unit_id', site_setting('trustpilot_business_unit_id')));
        $trustpilotTemplate = trim((string) post('trustpilot_template_id', site_setting('trustpilot_template_id')));

        if (post('remove_photo') === '1') {
            delete_upload($photo);
            $photo = null;
        } elseif (isset($_FILES['photo'])) {
            try {
                $photo = save_upload($_FILES['photo'], $photo);
            } catch (Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }

        if ($gaId !== '' && !preg_match('/^G-[A-Z0-9]+$/i', $gaId)) {
            $errors[] = 'Google Analytics ID must look like G-XXXXXXXXXX.';
        }
        if ($adsenseId !== '' && !preg_match('/^ca-pub-\d+$/', $adsenseId)) {
            $errors[] = 'AdSense publisher ID must look like ca-pub-1234567890.';
        }
        if ($trustpilotProfile !== '' && (!filter_var($trustpilotProfile, FILTER_VALIDATE_URL) || !preg_match('~^https://([a-z0-9-]+\.)*trustpilot\.com/~i', $trustpilotProfile))) {
            $errors[] = 'The Trustpilot profile URL must be an https://trustpilot.com link.';
        }
        if ($trustpilotBusiness !== '' && !preg_match('/^[A-Za-z0-9]{8,64}$/', $trustpilotBusiness)) {
            $errors[] = 'The Trustpilot business unit ID looks invalid.';
        }
        if ($trustpilotTemplate !== '' && !preg_match('/^[A-Za-z0-9]{8,64}$/', $trustpilotTemplate)) {
            $errors[] = 'The Trustpilot widget template ID looks invalid.';
        }
        if (($trustpilotBusiness === '') !== ($trustpilotTemplate === '')) {
            $errors[] = 'Enter both the Trustpilot business unit ID and template ID, or leave both blank.';
        }

        if (!$errors) {
            db()->prepare('UPDATE users SET photo = ? WHERE id = ?')
                ->execute([$photo, (int) $user['id']]);

            save_site_setting('ga_id', $gaId);
            save_site_setting('adsense_id', $adsenseId);
            save_site_setting('trustpilot_profile_url', $trustpilotProfile);
            save_site_setting('trustpilot_business_unit_id', $trustpilotBusiness);
            save_site_setting('trustpilot_template_id', $trustpilotTemplate);

            flash('success', 'Admin settings saved.');
            redirect('/admin/settings');
        }
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $user['id']]);
    $fresh = $stmt->fetch() ?: $user;

    $smtp = mailer_config();

    admin_view('admin/settings', [
        'user' => $fresh,
        'errors' => $errors,
        'smtpErrors' => $smtpErrors,
        'smtp' => $smtp,
        'smtpHasPassword' => $smtp['password'] !== '',
        'testEmailValue' => $testEmailValue,
        'gaId' => site_setting('ga_id'),
        'adsenseId' => site_setting('adsense_id'),
        'trustpilotProfileUrl' => site_setting('trustpilot_profile_url'),
        'trustpilotBusinessUnitId' => site_setting('trustpilot_business_unit_id'),
        'trustpilotTemplateId' => site_setting('trustpilot_template_id'),
        'adminTitle' => 'Account & site settings',
        'adminSubtitle' => 'Manage your administrator account, SMTP email delivery, and site integrations.',
        'activeNav' => 'settings',
    ]);
}

function category_icon_options(): array
{
    return [
        'calendar' => 'Calendar',
        'cart' => 'Shopping cart',
        'megaphone' => 'Megaphone',
        'calculator' => 'Calculator',
        'headset' => 'Headset',
        'home' => 'House',
        'heart' => 'Heart',
        'code' => 'Code',
        'pen' => 'Pen',
        'play' => 'Play',
        'spark' => 'Spark',
        'star' => 'Star',
        'briefcase' => 'Briefcase',
        'chart' => 'Chart',
    ];
}

/* =========================================================================
 | Overview
 * ====================================================================== */

function admin_dashboard(): void
{
    [$user] = admin_context();

    $stats = db()->query(
        "SELECT
            (SELECT COUNT(*) FROM va_profiles) AS total_profiles,
            (SELECT COUNT(*) FROM va_profiles WHERE status = 'approved') AS approved_profiles,
            (SELECT COUNT(*) FROM va_profiles WHERE status = 'pending') AS pending_profiles,
            (SELECT COUNT(*) FROM contact_requests) AS contact_total,
            (SELECT COUNT(*) FROM site_messages) AS site_messages_total,
            (SELECT COUNT(*) FROM site_messages WHERE is_read = 0) AS messages_unread,
            (SELECT COUNT(*) FROM reports WHERE status = 'open') AS open_reports,
            (SELECT COUNT(*) FROM posts WHERE status = 'published') AS published_guides,
            (SELECT COALESCE(SUM(views), 0) FROM va_profiles) AS total_views"
    )->fetch();

    $pending = db()->query(
        "SELECT p.*, u.name, u.email, c.name AS category_name
         FROM va_profiles p
         JOIN users u ON u.id = p.user_id
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.status = 'pending'
         ORDER BY p.updated_at DESC
         LIMIT 5"
    )->fetchAll();

    $messages = db()->query(
        'SELECT * FROM site_messages ORDER BY created_at DESC LIMIT 3'
    )->fetchAll();

    $reports = db()->query(
        "SELECT r.*, p.slug AS profile_slug, u.name AS profile_name
         FROM reports r
         JOIN va_profiles p ON p.id = r.profile_id
         JOIN users u ON u.id = p.user_id
         WHERE r.status = 'open'
         ORDER BY r.created_at DESC
         LIMIT 3"
    )->fetchAll();

    admin_view('admin/overview', [
        'user' => $user,
        'adminTitle' => 'Overview',
        'adminSubtitle' => 'A snapshot of client inquiries, team applications, and agency content.',
        'activeNav' => 'overview',
        'stats' => $stats,
        'pending' => $pending,
        'messages' => $messages,
        'reports' => $reports,
    ]);
}

/* =========================================================================
 | Profiles
 * ====================================================================== */

function admin_profiles(): void
{
    [$user] = admin_context();

    $status = (string) get('status', 'all');
    $q      = trim((string) get('q'));
    $page   = max(1, (int) get('page', 1));

    $allowed = ['all', 'draft', 'pending', 'approved', 'rejected', 'hidden'];
    if (!in_array($status, $allowed, true)) {
        $status = 'all';
    }

    $where = [];
    $params = [];

    if ($status !== 'all') {
        $where[] = 'p.status = ?';
        $params[] = $status;
    }
    if ($q !== '') {
        $like = '%' . addcslashes(mb_substr($q, 0, 80), '%_\\') . '%';
        $where[] = '(u.name LIKE ? OR u.email LIKE ? OR p.headline LIKE ? OR p.slug LIKE ?)';
        array_push($params, $like, $like, $like, $like);
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $countStmt = db()->prepare(
        "SELECT COUNT(*) FROM va_profiles p JOIN users u ON u.id = p.user_id $whereSql"
    );
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $perPage = 15;
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;

    $stmt = db()->prepare(
        "SELECT p.*, u.name, u.email, c.name AS category_name
         FROM va_profiles p
         JOIN users u ON u.id = p.user_id
         LEFT JOIN categories c ON c.id = p.category_id
         $whereSql
         ORDER BY FIELD(p.status, 'pending', 'draft', 'rejected', 'approved', 'hidden'), p.updated_at DESC
         LIMIT $perPage OFFSET $offset"
    );
    $stmt->execute($params);
    $profiles = $stmt->fetchAll();

    $counts = ['all' => (int) db()->query('SELECT COUNT(*) FROM va_profiles')->fetchColumn()];
    foreach (db()->query('SELECT status, COUNT(*) AS c FROM va_profiles GROUP BY status')->fetchAll() as $row) {
        $counts[$row['status']] = (int) $row['c'];
    }

    admin_view('admin/profiles', [
        'user' => $user,
        'adminTitle' => 'Team applications',
        'adminSubtitle' => 'Review applications and work samples from people interested in joining the agency.',
        'activeNav' => 'profiles',
        'profiles' => $profiles,
        'total' => $total,
        'page' => $page,
        'pages' => $pages,
        'status' => $status,
        'q' => $q,
        'counts' => $counts,
    ]);
}

function admin_team(): void
{
    [$user] = admin_context();

    $status = (string) get('status', 'all');
    $q = trim((string) get('q'));
    $page = max(1, (int) get('page', 1));
    $allowed = ['all', 'active', 'suspended', 'archived'];
    if (!in_array($status, $allowed, true)) {
        $status = 'all';
    }

    $conditions = [];
    $params = [];
    if ($status !== 'all') {
        $conditions[] = 'u.status = ?';
        $params[] = $status;
    }
    if ($q !== '') {
        $like = '%' . addcslashes(mb_substr($q, 0, 80), '%_\\') . '%';
        $conditions[] = '(u.name LIKE ? OR u.email LIKE ?)';
        array_push($params, $like, $like);
    }
    $whereSql = $conditions ? ' AND ' . implode(' AND ', $conditions) : '';

    $countStmt = db()->prepare("SELECT COUNT(*) FROM users u WHERE u.role = 'va' $whereSql");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $perPage = 15;
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;

    $stmt = db()->prepare(
        "SELECT u.id, u.name, u.email, u.photo, u.status, u.created_at,
                p.id AS profile_id, p.status AS profile_status
         FROM users u
         LEFT JOIN va_profiles p ON p.user_id = u.id
         WHERE u.role = 'va' $whereSql
         ORDER BY FIELD(u.status, 'active', 'suspended', 'archived'), u.created_at DESC
         LIMIT $perPage OFFSET $offset"
    );
    $stmt->execute($params);
    $accounts = $stmt->fetchAll();

    $counts = ['all' => (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'va'")->fetchColumn()];
    foreach (db()->query("SELECT status, COUNT(*) AS c FROM users WHERE role = 'va' GROUP BY status")->fetchAll() as $row) {
        $counts[$row['status']] = (int) $row['c'];
    }

    admin_view('admin/team', [
        'user' => $user,
        'adminTitle' => 'Team accounts',
        'adminSubtitle' => 'Manage team sign-in access and account visibility. Archived accounts retain their data and can be restored.',
        'activeNav' => 'team',
        'accounts' => $accounts,
        'total' => $total,
        'page' => $page,
        'pages' => $pages,
        'status' => $status,
        'q' => $q,
        'counts' => $counts,
    ]);
}

function admin_team_action(string $id): void
{
    admin_context();

    $transitions = [
        'disable' => [['active'], 'suspended', 'Team account access disabled.'],
        'enable' => [['suspended'], 'active', 'Team account access restored.'],
        'archive' => [['active', 'suspended'], 'archived', 'Team account archived. Its data has been retained.'],
        'restore' => [['archived'], 'active', 'Archived team account restored.'],
    ];
    $action = (string) post('action', '');
    if (!isset($transitions[$action])) {
        flash('error', 'Choose a valid team account action.');
        redirect('/admin/team');
    }

    $accountId = (int) $id;
    $stmt = db()->prepare("SELECT status FROM users WHERE id = ? AND role = 'va' LIMIT 1");
    $stmt->execute([$accountId]);
    $account = $stmt->fetch();
    if (!$account) {
        flash('error', 'Team account not found.');
        redirect('/admin/team');
    }

    [$allowedStatuses, $nextStatus, $successMessage] = $transitions[$action];
    if (!in_array($account['status'], $allowedStatuses, true)) {
        flash('error', 'That action is not available for this account status.');
        redirect('/admin/team');
    }

    $update = db()->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'va' AND status = ?");
    $update->execute([$nextStatus, $accountId, $account['status']]);
    if ($update->rowCount() !== 1) {
        flash('error', 'The account status changed before this action completed. Refresh and try again.');
        redirect('/admin/team');
    }

    flash('success', $successMessage);
    redirect('/admin/team');
}

function admin_profile_show(string $id): void
{
    [$user] = admin_context();

    $stmt = db()->prepare(
        "SELECT p.*, u.name, u.email, u.created_at AS user_created_at, c.name AS category_name
         FROM va_profiles p
         JOIN users u ON u.id = p.user_id
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.id = ? LIMIT 1"
    );
    $stmt->execute([(int) $id]);
    $profile = $stmt->fetch();

    if (!$profile) {
        not_found();
    }

    $stmt = db()->prepare(
        'SELECT s.name, ps.level FROM profile_skills ps JOIN skills s ON s.id = ps.skill_id
         WHERE ps.profile_id = ? ORDER BY FIELD(ps.level, "expert", "advanced", "intermediate", "beginner"), s.name'
    );
    $stmt->execute([$profile['id']]);
    $skills = $stmt->fetchAll();

    $stmt = db()->prepare('SELECT * FROM portfolio_items WHERE profile_id = ? ORDER BY sort_order ASC, id ASC');
    $stmt->execute([$profile['id']]);
    $portfolio = $stmt->fetchAll();

    $stmt = db()->prepare('SELECT * FROM testimonials WHERE profile_id = ? ORDER BY created_at DESC');
    $stmt->execute([$profile['id']]);
    $testimonials = $stmt->fetchAll();

    $stmt = db()->prepare('SELECT COUNT(*) FROM contact_requests WHERE profile_id = ?');
    $stmt->execute([$profile['id']]);
    $messageCount = (int) $stmt->fetchColumn();

    admin_view('admin/profile-detail', [
        'user' => $user,
        'adminTitle' => $profile['name'],
        'adminSubtitle' => 'Review the private application and take action.',
        'activeNav' => 'profiles',
        'profile' => $profile,
        'skills' => $skills,
        'portfolio' => $portfolio,
        'testimonials' => $testimonials,
        'messageCount' => $messageCount,
    ]);
}

function admin_profile_action(string $id): void
{
    admin_context();

    $stmt = db()->prepare('SELECT * FROM va_profiles WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $id]);
    $profile = $stmt->fetch();

    if (!$profile) {
        not_found();
    }

    $action = post('action');

    switch ($action) {
        case 'approve':
            db()->prepare(
                "UPDATE va_profiles SET status = 'approved', is_verified = 1, rejection_note = NULL,
                 approved_at = COALESCE(approved_at, NOW()), updated_at = NOW() WHERE id = ?"
            )->execute([$profile['id']]);
            flash('success', 'Profile approved and published.');
            break;

        case 'reject':
            $note = mb_substr(post('note'), 0, 255);
            db()->prepare(
                "UPDATE va_profiles SET status = 'rejected', is_featured = 0, rejection_note = ?, updated_at = NOW() WHERE id = ?"
            )->execute([$note !== '' ? $note : null, $profile['id']]);
            flash('success', 'Profile marked as needing changes.');
            break;

        case 'hide':
            db()->prepare(
                "UPDATE va_profiles SET status = 'hidden', is_featured = 0, updated_at = NOW() WHERE id = ?"
            )->execute([$profile['id']]);
            flash('success', 'Profile hidden from the public site.');
            break;

        case 'verify':
            db()->prepare('UPDATE va_profiles SET is_verified = 1 - is_verified WHERE id = ?')->execute([$profile['id']]);
            flash('success', 'Verification badge toggled.');
            break;

        case 'feature':
            if ($profile['status'] !== 'approved') {
                flash('error', 'Approve the profile before featuring it.');
            } else {
                db()->prepare('UPDATE va_profiles SET is_featured = 1 - is_featured WHERE id = ?')->execute([$profile['id']]);
                flash('success', 'Featured status toggled.');
            }
            break;

        default:
            flash('error', 'Unknown action.');
    }

    redirect('/admin/profiles/' . $profile['id']);
}

function admin_testimonial_media(string $id): void
{
    admin_context();

    $stmt = db()->prepare('SELECT * FROM testimonials WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $id]);
    $testimonial = $stmt->fetch();

    if (!$testimonial) {
        not_found();
    }

    $photo = $testimonial['photo'] ?? null;
    $cover = $testimonial['cover'] ?? null;
    $remove = post('remove');

    if ($remove === 'photo') {
        delete_upload($photo);
        $photo = null;
    } elseif ($remove === 'cover') {
        delete_upload($cover);
        $cover = null;
    } else {
        $hasPhoto = isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $hasCover = isset($_FILES['cover']) && ($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if ($hasPhoto === $hasCover) {
            flash('error', 'Choose one image to upload at a time.');
            redirect('/admin/profiles/' . $testimonial['profile_id']);
        }

        try {
            if ($hasPhoto) {
                $photo = save_upload($_FILES['photo'], $photo);
            } else {
                $cover = save_upload($_FILES['cover'], $cover);
            }
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect('/admin/profiles/' . $testimonial['profile_id']);
        }
    }

    db()->prepare('UPDATE testimonials SET photo = ?, cover = ? WHERE id = ?')
        ->execute([$photo, $cover, $testimonial['id']]);

    flash('success', 'Testimonial photos updated.');
    redirect('/admin/profiles/' . $testimonial['profile_id']);
}

/* =========================================================================
 | Categories
 * ====================================================================== */

function admin_categories(): void
{
    [$user] = admin_context();

    $categories = db()->query(
        "SELECT c.*, (SELECT COUNT(*) FROM va_profiles p WHERE p.category_id = c.id) AS profile_count
         FROM categories c ORDER BY c.sort_order ASC, c.name ASC"
    )->fetchAll();

    admin_view('admin/categories', [
        'user' => $user,
        'adminTitle' => 'Talent categories',
        'adminSubtitle' => 'Manage the specialties applicants can select when joining the agency.',
        'activeNav' => 'categories',
        'categories' => $categories,
        'icons' => category_icon_options(),
    ]);
}

function admin_category_form(string $id): void
{
    [$user] = admin_context();

    $stmt = db()->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $id]);
    $category = $stmt->fetch();

    if (!$category) {
        not_found();
    }

    admin_view('admin/category-form', [
        'user' => $user,
        'adminTitle' => 'Edit category',
        'adminSubtitle' => $category['name'],
        'activeNav' => 'categories',
        'category' => $category,
        'icons' => category_icon_options(),
    ]);
}

function admin_category_save(?string $id = null): void
{
    admin_context();

    $category = [
        'id' => $id !== null ? (int) $id : null,
        'name' => post('name'),
        'icon' => post('icon', 'spark'),
        'tagline' => post('tagline'),
        'intro' => post('intro'),
        'sort_order' => (int) post('sort_order', 0),
        'slug' => '',
    ];

    $errors = [];
    if (mb_strlen($category['name']) < 2 || mb_strlen($category['name']) > 120) {
        $errors[] = 'Please enter a category name (2–120 characters).';
    }
    if (!array_key_exists($category['icon'], category_icon_options())) {
        $category['icon'] = 'spark';
    }
    if (mb_strlen($category['tagline']) > 255) {
        $errors[] = 'Please keep the tagline under 255 characters.';
    }
    if (mb_strlen($category['intro']) > 3000) {
        $errors[] = 'Please keep the intro under 3,000 characters.';
    }
    if ($category['sort_order'] < 0 || $category['sort_order'] > 999) {
        $category['sort_order'] = 0;
    }

    if ($errors) {
        foreach ($errors as $error) {
            flash('error', $error);
        }
        redirect($category['id'] ? '/admin/categories/' . $category['id'] . '/edit' : '/admin/categories');
    }

    if ($category['id']) {
        $stmt = db()->prepare('SELECT slug FROM categories WHERE id = ?');
        $stmt->execute([$category['id']]);
        $category['slug'] = (string) ($stmt->fetchColumn() ?: slugify($category['name']));

        db()->prepare(
            'UPDATE categories SET name = ?, icon = ?, tagline = ?, intro = ?, sort_order = ? WHERE id = ?'
        )->execute([
            mb_substr($category['name'], 0, 120),
            $category['icon'],
            $category['tagline'] !== '' ? mb_substr($category['tagline'], 0, 255) : null,
            $category['intro'] !== '' ? $category['intro'] : null,
            $category['sort_order'],
            $category['id'],
        ]);
        flash('success', 'Category updated.');
        redirect('/admin/categories');
    }

    $category['slug'] = unique_slug(db(), 'categories', $category['name']);

    db()->prepare(
        'INSERT INTO categories (name, slug, icon, tagline, intro, sort_order) VALUES (?, ?, ?, ?, ?, ?)'
    )->execute([
        mb_substr($category['name'], 0, 120),
        $category['slug'],
        $category['icon'],
        $category['tagline'] !== '' ? mb_substr($category['tagline'], 0, 255) : null,
        $category['intro'] !== '' ? $category['intro'] : null,
        $category['sort_order'],
    ]);

    flash('success', 'Category created.');
    redirect('/admin/categories');
}

function admin_category_delete(string $id): void
{
    admin_context();

    $stmt = db()->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $id]);
    $category = $stmt->fetch();

    if (!$category) {
        not_found();
    }

    db()->prepare('DELETE FROM categories WHERE id = ?')->execute([$category['id']]);
    flash('success', 'Category deleted. Any profiles in it are now uncategorized.');
    redirect('/admin/categories');
}

/* =========================================================================
 | Guides
 * ====================================================================== */

function admin_guides(): void
{
    [$user] = admin_context();

    $posts = db()->query('SELECT * FROM posts ORDER BY updated_at DESC')->fetchAll();

    admin_view('admin/guides', [
        'user' => $user,
        'adminTitle' => 'Agency guides',
        'adminSubtitle' => 'Publish useful resources to help clients plan digital projects and applicants prepare for agency work.',
        'activeNav' => 'guides',
        'posts' => $posts,
    ]);
}

function admin_guide_form(?string $id = null): void
{
    [$user] = admin_context();

    $post = [
        'id' => null,
        'title' => '',
        'slug' => '',
        'excerpt' => '',
        'takeaways' => '',
        'body' => '',
        'author' => 'Talabalita Editorial',
        'read_time' => 5,
        'status' => 'draft',
        'published_at' => null,
    ];

    if ($id !== null) {
        $stmt = db()->prepare('SELECT * FROM posts WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $id]);
        $found = $stmt->fetch();
        if (!$found) {
            not_found();
        }
        $post = $found;
    }

    admin_view('admin/guide-form', [
        'user' => $user,
        'adminTitle' => $id === null ? 'New guide' : 'Edit guide',
        'adminSubtitle' => $id === null ? 'Write something genuinely useful.' : $post['title'],
        'activeNav' => 'guides',
        'post' => $post,
        'isEdit' => $id !== null,
    ]);
}

function admin_guide_save(?string $id = null): void
{
    admin_context();

    $title = post('title');
    $excerpt = post('excerpt');
    $takeaways = normalize_takeaways((string) post('takeaways'));
    $body = sanitize_rich_html((string) post('body'));
    $author = post('author');
    $status = post('status', 'draft');
    $readTime = (int) post('read_time', 0);

    $errors = [];

    $existingCover = null;
    if ($id !== null) {
        $stmt = db()->prepare('SELECT cover FROM posts WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $id]);
        $existingCover = $stmt->fetchColumn() ?: null;
    }

    $cover = $existingCover;
    if (post('remove_cover') === '1') {
        delete_upload($cover);
        $cover = null;
    } elseif (isset($_FILES['cover']) && (($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE)) {
        try {
            $cover = save_upload($_FILES['cover'], $cover);
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (mb_strlen($title) < 10 || mb_strlen($title) > 200) {
        $errors[] = 'The title should be between 10 and 200 characters.';
    }
    if (mb_strlen($body) < 100) {
        $errors[] = 'The guide body should be at least 100 characters.';
    }
    if (mb_strlen($excerpt) > 300) {
        $errors[] = 'Please keep the excerpt under 300 characters.';
    }
    if (mb_strlen($author) < 2 || mb_strlen($author) > 120) {
        $errors[] = 'Please enter an author name.';
    }
    if (!in_array($status, ['draft', 'published'], true)) {
        $errors[] = 'Invalid status.';
    }
    if ($readTime < 0 || $readTime > 120) {
        $readTime = 0;
    }

    if ($errors) {
        foreach ($errors as $error) {
            flash('error', $error);
        }
        redirect($id === null ? '/admin/guides/new' : '/admin/guides/' . $id . '/edit');
    }

    if ($excerpt === '') {
        $excerpt = excerpt_text($body, 280);
    }
    if ($readTime <= 0) {
        $readTime = max(1, (int) ceil(str_word_count(strip_tags($body)) / 200));
    }

    if ($id !== null) {
        $stmt = db()->prepare('SELECT * FROM posts WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $id]);
        $post = $stmt->fetch();
        if (!$post) {
            not_found();
        }

        $publishedAt = $post['published_at'];
        if ($status === 'published' && !$publishedAt) {
            $publishedAt = date('Y-m-d H:i:s');
        }

        db()->prepare(
            'UPDATE posts SET title = ?, excerpt = ?, takeaways = ?, body = ?, cover = ?, author = ?, read_time = ?, status = ?, published_at = ? WHERE id = ?'
        )->execute([
            mb_substr($title, 0, 200),
            mb_substr($excerpt, 0, 300),
            $takeaways,
            $body,
            $cover,
            mb_substr($author, 0, 120),
            $readTime,
            $status,
            $publishedAt,
            $post['id'],
        ]);

        generate_static_sitemap();
        flash('success', 'Guide updated. Sitemap regenerated.');
        redirect('/admin/guides');
    }

    $slug = unique_slug(db(), 'posts', $title);
    $publishedAt = $status === 'published' ? date('Y-m-d H:i:s') : null;

    db()->prepare(
        'INSERT INTO posts (title, slug, excerpt, takeaways, body, cover, author, read_time, status, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        mb_substr($title, 0, 200),
        $slug,
        mb_substr($excerpt, 0, 300),
        $takeaways,
        $body,
        $cover,
        mb_substr($author, 0, 120),
        $readTime,
        $status,
        $publishedAt,
    ]);

    generate_static_sitemap();
    flash('success', 'Guide created. Sitemap regenerated.');
    redirect('/admin/guides');
}

function admin_guide_delete(string $id): void
{
    admin_context();

    $stmt = db()->prepare('SELECT id FROM posts WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $id]);
    if (!$stmt->fetch()) {
        not_found();
    }

    db()->prepare('DELETE FROM posts WHERE id = ?')->execute([(int) $id]);
    generate_static_sitemap();
    flash('success', 'Guide deleted. Sitemap regenerated.');
    redirect('/admin/guides');
}

/* =========================================================================
 | Case studies
 * ====================================================================== */

function admin_case_studies(): void
{
    [$user] = admin_context();
    $caseStudies = db()->query('SELECT * FROM case_studies ORDER BY updated_at DESC')->fetchAll();

    admin_view('admin/case-studies', [
        'user' => $user,
        'adminTitle' => 'Case studies',
        'adminSubtitle' => 'Manage verified Talabalita client work shown to prospective clients.',
        'activeNav' => 'case-studies',
        'caseStudies' => $caseStudies,
    ]);
}

function admin_case_study_form(?string $id = null): void
{
    [$user] = admin_context();
    $caseStudy = [
        'id' => null,
        'title' => '',
        'slug' => '',
        'client_label' => '',
        'service' => '',
        'summary' => '',
        'challenge' => '',
        'approach' => '',
        'results' => '',
        'cover' => null,
        'status' => 'draft',
        'published_at' => null,
        'created_at' => null,
    ];

    if ($id !== null) {
        $stmt = db()->prepare('SELECT * FROM case_studies WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $id]);
        $found = $stmt->fetch();
        if (!$found) {
            not_found();
        }
        $caseStudy = $found;
    }

    admin_view('admin/case-study-form', [
        'user' => $user,
        'adminTitle' => $id === null ? 'New case study' : 'Edit case study',
        'adminSubtitle' => $id === null ? 'Document a real Talabalita client project.' : $caseStudy['title'],
        'activeNav' => 'case-studies',
        'caseStudy' => $caseStudy,
        'isEdit' => $id !== null,
    ]);
}

function admin_case_study_sitemap_status(string $message): void
{
    if (!generate_static_sitemap()) {
        log_error(new RuntimeException('Failed to regenerate the sitemap after saving case-study content.'));
        flash('error', $message . ' The sitemap could not be updated; check the server error log.');
        return;
    }

    flash('success', $message . ' Sitemap regenerated.');
}

function admin_case_study_save(?string $id = null): void
{
    admin_context();

    $caseStudy = null;
    if ($id !== null) {
        $stmt = db()->prepare('SELECT * FROM case_studies WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $id]);
        $caseStudy = $stmt->fetch();
        if (!$caseStudy) {
            not_found();
        }
    }

    $title = trim(post('title'));
    $clientLabel = trim(post('client_label'));
    $service = trim(post('service'));
    $summary = trim(post('summary'));
    $challenge = trim(post('challenge'));
    $approach = trim(post('approach'));
    $results = trim(post('results'));
    $status = post('status', 'draft');
    $errors = [];

    if (mb_strlen($title) < 3 || mb_strlen($title) > 200) {
        $errors[] = 'Enter a case study title between 3 and 200 characters.';
    }
    if (mb_strlen($clientLabel) > 120) {
        $errors[] = 'Keep the client label under 120 characters.';
    }
    if (mb_strlen($service) > 120) {
        $errors[] = 'Keep the service name under 120 characters.';
    }
    if (mb_strlen($summary) > 300) {
        $errors[] = 'Keep the summary under 300 characters.';
    }
    if (mb_strlen($challenge) > 60000 || mb_strlen($approach) > 60000 || mb_strlen($results) > 60000) {
        $errors[] = 'Each case study section must be under 60,000 characters.';
    }
    if (!in_array($status, ['draft', 'published'], true)) {
        $errors[] = 'Choose a valid case study status.';
    }
    if ($status === 'published') {
        if (mb_strlen($title) < 10) {
            $errors[] = 'Published case studies need a descriptive title of at least 10 characters.';
        }
        if (mb_strlen($service) < 2 || mb_strlen($summary) < 30 || mb_strlen($challenge) < 30 || mb_strlen($approach) < 30) {
            $errors[] = 'Before publishing, provide a service, a useful summary, the client challenge, and Talabalita’s approach.';
        }
    }

    if ($errors) {
        foreach ($errors as $error) {
            flash('error', $error);
        }
        redirect($id === null ? '/admin/case-studies/new' : '/admin/case-studies/' . $id . '/edit');
    }

    $existingCover = $caseStudy['cover'] ?? null;
    $cover = $existingCover;
    $coverToDelete = null;

    if (isset($_FILES['cover']) && (($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE)) {
        try {
            $cover = save_upload($_FILES['cover']);
            $coverToDelete = $existingCover;
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
            redirect($id === null ? '/admin/case-studies/new' : '/admin/case-studies/' . $id . '/edit');
        }
    } elseif (post('remove_cover') === '1' && $existingCover) {
        $cover = null;
        $coverToDelete = $existingCover;
    }

    $publishedAt = $status === 'published'
        ? ($caseStudy['published_at'] ?? date('Y-m-d H:i:s'))
        : null;

    if ($id !== null) {
        db()->prepare(
            'UPDATE case_studies
             SET title = ?, client_label = ?, service = ?, summary = ?, challenge = ?, approach = ?, results = ?, cover = ?, status = ?, published_at = ?
             WHERE id = ?'
        )->execute([
            mb_substr($title, 0, 200),
            $clientLabel === '' ? null : mb_substr($clientLabel, 0, 120),
            mb_substr($service, 0, 120),
            mb_substr($summary, 0, 300),
            $challenge,
            $approach,
            $results === '' ? null : $results,
            $cover,
            $status,
            $publishedAt,
            $caseStudy['id'],
        ]);
        $message = $status === 'published' ? 'Case study updated and published.' : 'Case study saved as a draft.';
    } else {
        $slug = unique_slug(db(), 'case_studies', $title);
        db()->prepare(
            'INSERT INTO case_studies
             (title, slug, client_label, service, summary, challenge, approach, results, cover, status, published_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            mb_substr($title, 0, 200),
            $slug,
            $clientLabel === '' ? null : mb_substr($clientLabel, 0, 120),
            mb_substr($service, 0, 120),
            mb_substr($summary, 0, 300),
            $challenge,
            $approach,
            $results === '' ? null : $results,
            $cover,
            $status,
            $publishedAt,
        ]);
        $message = $status === 'published' ? 'Case study published.' : 'Case study saved as a draft.';
    }

    delete_upload($coverToDelete);
    admin_case_study_sitemap_status($message);
    redirect('/admin/case-studies');
}

function admin_case_study_delete(string $id): void
{
    admin_context();

    $stmt = db()->prepare('SELECT id, title, cover FROM case_studies WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $id]);
    $caseStudy = $stmt->fetch();
    if (!$caseStudy) {
        not_found();
    }

    db()->prepare('DELETE FROM case_studies WHERE id = ?')->execute([(int) $caseStudy['id']]);
    delete_upload($caseStudy['cover']);
    admin_case_study_sitemap_status('Case study deleted.');
    redirect('/admin/case-studies');
}

/* =========================================================================
 | Team story moderation
 * ====================================================================== */

function admin_articles(): void
{
    [$user] = admin_context();

    $stmt = db()->query(
        "SELECT a.*, u.name AS author_name
         FROM articles a JOIN users u ON u.id = a.user_id
         ORDER BY a.created_at DESC LIMIT 200"
    );
    $articles = $stmt->fetchAll();

    admin_view('admin/articles', [
        'user' => $user,
        'articles' => $articles,
        'adminTitle' => 'Team stories',
        'adminSubtitle' => 'Review articles submitted by team members for the public Insights page.',
        'activeNav' => 'articles',
    ]);
}

function admin_article_action(string $id): void
{
    admin_context();
    $articleId = (int) $id;
    $action = post('action');

    $stmt = db()->prepare('SELECT * FROM articles WHERE id = ? LIMIT 1');
    $stmt->execute([$articleId]);
    $article = $stmt->fetch();
    if (!$article) {
        not_found();
    }

    if ($action === 'hide' || $action === 'publish') {
        $new = $action === 'publish' ? 'published' : 'hidden';
        $sql = 'UPDATE articles SET status = ?';
        $params = [$new];
        if ($action === 'publish' && in_array('published_at', table_columns(db(), 'articles'), true)) {
            $sql .= ', published_at = COALESCE(published_at, NOW())';
        }
        $sql .= ' WHERE id = ?';
        $params[] = $articleId;
        db()->prepare($sql)->execute($params);
        flash('success', $new === 'published' ? 'Article published.' : 'Article hidden.');
    } elseif ($action === 'delete') {
        delete_upload($article['cover']);
        db()->prepare('DELETE FROM articles WHERE id = ?')->execute([$articleId]);
        flash('success', 'Article deleted.');
    } else {
        flash('error', 'Unknown action.');
    }

    redirect('/admin/articles');
}

/* =========================================================================
 | Sponsors (shown on homepage marquee)
 * ====================================================================== */

function admin_sponsors(): void
{
    [$user] = admin_context();

    $sponsors = db()->query('SELECT * FROM sponsors ORDER BY sort_order ASC, id ASC')->fetchAll();

    admin_view('admin/sponsors', [
        'user' => $user,
        'sponsors' => $sponsors,
        'adminTitle' => 'Partners',
        'adminSubtitle' => 'Manage partner listings displayed on the site.',
        'activeNav' => 'sponsors',
    ]);
}

function admin_sponsor_save(): void
{
    admin_context();
    $id = (int) post('id');
    $name = trim((string) post('name'));
    $url = trim((string) post('url'));
    $description = trim((string) post('description'));
    $sortOrder = (int) post('sort_order', 0);

    $errors = [];
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $errors[] = 'Enter a sponsor name (2–120 characters).';
    }
    if (!preg_match('#^https?://[^\s]+$#i', $url)) {
        $errors[] = 'Enter a valid URL starting with http:// or https://.';
    }
    if (mb_strlen($description) > 300) {
        $errors[] = 'Keep the description under 300 characters.';
    }

    if ($errors) {
        foreach ($errors as $error) {
            flash('error', $error);
        }
        redirect('/admin/sponsors');
    }

    $hasDescription = in_array('description', table_columns(db(), 'sponsors'), true);
    $nameValue = mb_substr($name, 0, 120);
    $urlValue = mb_substr($url, 0, 255);
    $descValue = mb_substr($description, 0, 300);

    if ($id > 0) {
        $set = ['name = ?', 'url = ?', 'sort_order = ?'];
        $params = [$nameValue, $urlValue, $sortOrder];
        if ($hasDescription) {
            $set[] = 'description = ?';
            $params[] = $descValue;
        }
        $params[] = $id;
        db()->prepare('UPDATE sponsors SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($params);
        flash('success', 'Sponsor updated.');
    } else {
        if ($hasDescription) {
            db()->prepare('INSERT INTO sponsors (name, url, description, sort_order) VALUES (?, ?, ?, ?)')
                ->execute([$nameValue, $urlValue, $descValue, $sortOrder]);
        } else {
            db()->prepare('INSERT INTO sponsors (name, url, sort_order) VALUES (?, ?, ?)')
                ->execute([$nameValue, $urlValue, $sortOrder]);
        }
        flash('success', 'Sponsor added.');
    }

    redirect('/admin/sponsors');
}

function admin_sponsor_action(string $id): void
{
    admin_context();
    $sponsorId = (int) $id;
    $action = post('action');

    $stmt = db()->prepare('SELECT * FROM sponsors WHERE id = ? LIMIT 1');
    $stmt->execute([$sponsorId]);
    $sponsor = $stmt->fetch();
    if (!$sponsor) {
        not_found();
    }

    if ($action === 'toggle') {
        $new = (int) $sponsor['is_active'] === 1 ? 0 : 1;
        db()->prepare('UPDATE sponsors SET is_active = ? WHERE id = ?')->execute([$new, $sponsorId]);
        flash('success', $new ? 'Sponsor shown on homepage.' : 'Sponsor hidden from homepage.');
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM sponsors WHERE id = ?')->execute([$sponsorId]);
        flash('success', 'Sponsor removed.');
    } else {
        flash('error', 'Unknown action.');
    }

    redirect('/admin/sponsors');
}

/* =========================================================================
 | Appreciation rewards for team contributors
 * ====================================================================== */

function admin_rewards(): void
{
    [$user] = admin_context();

    $stmt = db()->query(
        "SELECT r.*, u.name AS va_name, p.slug AS va_slug, a.name AS awarded_by_name
         FROM va_rewards r
         JOIN users u ON u.id = r.user_id
         LEFT JOIN va_profiles p ON p.user_id = u.id
         LEFT JOIN users a ON a.id = r.created_by
         ORDER BY r.created_at DESC
         LIMIT 200"
    );
    $rewards = $stmt->fetchAll();

    $vas = db()->query(
        "SELECT u.id, u.name, u.email FROM users u
         WHERE u.role = 'va' AND u.status = 'active'
         ORDER BY u.name ASC"
    )->fetchAll();

    $totals = db()->query(
        "SELECT
            COALESCE(SUM(amount), 0) AS total,
            COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END), 0) AS paid,
            COALESCE(SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END), 0) AS pending
         FROM va_rewards"
    )->fetch() ?: [];

    admin_view('admin/rewards', [
        'user' => $user,
        'rewards' => $rewards,
        'vas' => $vas,
        'totalAmount' => (float) ($totals['total'] ?? 0),
        'paidAmount' => (float) ($totals['paid'] ?? 0),
        'pendingAmount' => (float) ($totals['pending'] ?? 0),
        'adminTitle' => 'Team rewards',
        'adminSubtitle' => 'Record and track recognition payments for team contributors.',
        'activeNav' => 'rewards',
    ]);
}

function admin_reward_award(): void
{
    [$admin] = admin_context();
    $userId = (int) post('user_id');
    $amountRaw = trim((string) post('amount'));
    $currency = strtoupper(trim((string) post('currency', 'PHP')));
    $note = trim((string) post('note'));
    $adminMessage = trim((string) post('admin_message'));
    $paymentDetails = trim((string) post('payment_details'));

    $errors = [];
    if (!preg_match('/^\d+(\.\d{1,2})?$/', $amountRaw) || (float) $amountRaw <= 0) {
        $errors[] = 'Enter a valid amount greater than zero (2 decimals maximum).';
    }
    if (!preg_match('/^[A-Z]{3}$/', $currency)) {
        $errors[] = 'Currency must be a 3-letter code (e.g. PHP, USD).';
    }
    if (mb_strlen($note) > 1000) {
        $errors[] = 'Keep the note under 1,000 characters.';
    }
    if (mb_strlen($adminMessage) > 2000) {
        $errors[] = 'Keep the message to the VA under 2,000 characters.';
    }
    if (mb_strlen($paymentDetails) > 2000) {
        $errors[] = 'Keep payment details under 2,000 characters.';
    }

    if (!$errors) {
        $check = db()->prepare("SELECT id FROM users WHERE id = ? AND role = 'va' AND status = 'active' LIMIT 1");
        $check->execute([$userId]);
        if (!$check->fetch()) {
            $errors[] = 'Choose an active VA.';
        }
    }

    if ($errors) {
        foreach ($errors as $error) {
            flash('error', $error);
        }
        redirect('/admin/rewards');
    }

    db()->prepare(
        'INSERT INTO va_rewards (user_id, amount, currency, note, admin_message, payment_details, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $userId,
        (float) $amountRaw,
        $currency,
        $note !== '' ? mb_substr($note, 0, 1000) : null,
        $adminMessage !== '' ? mb_substr($adminMessage, 0, 2000) : null,
        $paymentDetails !== '' ? mb_substr($paymentDetails, 0, 2000) : null,
        (int) $admin['id'],
    ]);

    notify_user(
        $userId,
        'reward',
        'You received an appreciation reward!',
        'The Talabalita team recorded a ' . number_format((float) $amountRaw, 2) . ' ' . $currency . ' thank-you reward for you.'
            . ($adminMessage !== '' ? ' Message: ' . mb_substr($adminMessage, 0, 300) : ''),
        '/dashboard/rewards'
    );

    flash('success', 'Reward recorded and the VA was notified. Mark it as paid once you have sent it.');
    redirect('/admin/rewards');
}

function admin_reward_action(string $id): void
{
    admin_context();
    $rewardId = (int) $id;
    $action = post('action');

    $stmt = db()->prepare('SELECT * FROM va_rewards WHERE id = ? LIMIT 1');
    $stmt->execute([$rewardId]);
    $reward = $stmt->fetch();
    if (!$reward) {
        not_found();
    }

    if ($action === 'paid') {
        db()->prepare("UPDATE va_rewards SET status = 'paid', paid_at = NOW() WHERE id = ?")->execute([$rewardId]);
        flash('success', 'Reward marked as paid.');
    } elseif ($action === 'pending') {
        db()->prepare("UPDATE va_rewards SET status = 'pending', paid_at = NULL WHERE id = ?")->execute([$rewardId]);
        flash('success', 'Reward marked as pending.');
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM va_rewards WHERE id = ?')->execute([$rewardId]);
        flash('success', 'Reward removed.');
    } else {
        flash('error', 'Unknown action.');
    }

    redirect('/admin/rewards');
}

/* =========================================================================
 | Reports
 * ====================================================================== */

function admin_reports(): void
{
    [$user] = admin_context();

    $reports = db()->query(
        "SELECT r.*, p.slug AS profile_slug, u.name AS profile_name
         FROM reports r
         JOIN va_profiles p ON p.id = r.profile_id
         JOIN users u ON u.id = p.user_id
         ORDER BY FIELD(r.status, 'open', 'resolved'), r.created_at DESC"
    )->fetchAll();

    admin_view('admin/reports', [
        'user' => $user,
        'adminTitle' => 'Talent reports',
        'adminSubtitle' => 'Review concerns reported about talent profiles.',
        'activeNav' => 'reports',
        'reports' => $reports,
    ]);
}

function admin_report_action(string $id): void
{
    admin_context();

    $stmt = db()->prepare('SELECT * FROM reports WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $id]);
    $report = $stmt->fetch();

    if (!$report) {
        not_found();
    }

    $newStatus = $report['status'] === 'open' ? 'resolved' : 'open';
    db()->prepare('UPDATE reports SET status = ? WHERE id = ?')->execute([$newStatus, $report['id']]);

    flash('success', 'Report marked as ' . $newStatus . '.');
    redirect('/admin/reports');
}

/* =========================================================================
 | Messages
 * ====================================================================== */

function admin_messages(): void
{
    [$user] = admin_context();

    $siteMessages = db()->query('SELECT * FROM site_messages ORDER BY created_at DESC LIMIT 100')->fetchAll();

    $contactMessages = db()->query(
        "SELECT cr.*, p.slug AS profile_slug, u.name AS va_name
         FROM contact_requests cr
         JOIN va_profiles p ON p.id = cr.profile_id
         JOIN users u ON u.id = p.user_id
         ORDER BY cr.created_at DESC LIMIT 100"
    )->fetchAll();

    admin_view('admin/messages', [
        'user' => $user,
        'adminTitle' => 'Project inquiries',
        'adminSubtitle' => 'Respond to client requests and review archived directory messages.',
        'activeNav' => 'messages',
        'siteMessages' => $siteMessages,
        'contactMessages' => $contactMessages,
    ]);
}

function admin_site_message_read(string $id): void
{
    admin_context();
    db()->prepare('UPDATE site_messages SET is_read = 1 WHERE id = ?')->execute([(int) $id]);
    flash('success', 'Message marked as read.');
    redirect('/admin/messages');
}

function admin_contact_read(string $id): void
{
    admin_context();
    db()->prepare('UPDATE contact_requests SET is_read = 1 WHERE id = ?')->execute([(int) $id]);
    flash('success', 'Message marked as read.');
    redirect('/admin/messages');
}
