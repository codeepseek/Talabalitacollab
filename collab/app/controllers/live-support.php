<?php
declare(strict_types=1);

function client_support_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function client_support_post_string(string $key): string
{
    $value = post($key);
    return is_string($value) ? $value : '';
}

function client_support_request_for_visitor(): ?array
{
    $token = $_SESSION['_client_support_token'] ?? '';
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM site_support_requests WHERE visitor_token_hash = ? LIMIT 1');
    $stmt->execute([hash('sha256', $token)]);
    $request = $stmt->fetch();
    return $request ?: null;
}

function client_support_request_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM site_support_requests WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $request = $stmt->fetch();
    return $request ?: null;
}

function client_support_message_rows(array $request, int $after = 0): array
{
    $stmt = db()->prepare(
        "SELECT m.id, m.sender_type, m.body, m.created_at,
                CASE WHEN m.sender_type = 'visitor' THEN ? ELSE COALESCE(u.name, 'Talabalita admin') END AS sender_name
         FROM site_support_messages m
         LEFT JOIN users u ON u.id = m.sender_admin_id
         WHERE m.request_id = ? AND m.id > ?
         ORDER BY m.id ASC
         LIMIT 100"
    );
    $stmt->execute([$request['name'], (int) $request['id'], $after]);
    return $stmt->fetchAll();
}

function client_support_home_redirect(string $message): void
{
    flash('error', $message);
    redirect('/#live-support');
}

function client_support_request_submit(): void
{
    $name = client_support_post_string('name');
    $email = client_support_post_string('email');
    $mode = client_support_post_string('mode');
    $honeypot = client_support_post_string('website');

    if ($honeypot !== '') {
        client_support_home_redirect('Your request could not be submitted.');
    }

    $existing = client_support_request_for_visitor();
    if ($existing && in_array($existing['status'], ['pending', 'approved'], true)) {
        flash('info', 'You already have a support request in progress.');
        redirect('/support');
    }

    $errors = [];
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $errors[] = 'Your name must be between 2 and 120 characters.';
    }
    if (mb_strlen($email) > 190 || !valid_email($email)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!in_array($mode, ['chat', 'video'], true)) {
        $errors[] = 'Choose chat or a video call.';
    }
    $host = strtolower((string) (parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST) ?: ''));
    $isLocalHost = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
    $isSecureOrigin = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) parse_url(APP_ORIGIN, PHP_URL_SCHEME)) === 'https';
    if ($mode === 'video' && !$isSecureOrigin && !$isLocalHost) {
        $errors[] = 'Video calls require a secure HTTPS connection. Please request chat or contact us by email.';
    }

    $lastRequest = (int) ($_SESSION['_client_support_last_request'] ?? 0);
    if (time() - $lastRequest < 15) {
        $errors[] = 'Please wait a few seconds before sending another request.';
    }

    if ($errors) {
        $_SESSION['_client_support_old'] = ['name' => $name, 'email' => $email];
        foreach ($errors as $error) {
            flash('error', $error);
        }
        redirect('/#live-support');
    }

    $token = bin2hex(random_bytes(32));
    db()->prepare(
        "INSERT INTO site_support_requests (name, email, mode, visitor_token_hash)
         VALUES (?, ?, ?, ?)"
    )->execute([
        mb_substr($name, 0, 120),
        mb_substr($email, 0, 190),
        $mode,
        hash('sha256', $token),
    ]);

    session_regenerate_id(true);
    $_SESSION['_client_support_token'] = $token;
    $_SESSION['_client_support_last_request'] = time();
    unset($_SESSION['_client_support_old']);

    if (mailer_is_enabled()) {
        $modeLabel = $mode === 'video' ? 'Video call' : 'Live chat';
        $adminUrl  = app_url('/admin/live-support');
        $body = "Hi team,\n\n"
            . "{$name} requested a {$modeLabel} support session on Talabalita.\n\n"
            . "Name: {$name}\n"
            . "Email: {$email}\n"
            . "Session type: {$modeLabel}\n\n"
            . "Open live support queue: {$adminUrl}";

        send_mail(mailer_admin_recipient(), "{$modeLabel} request from {$name}", $body, [
            'reply_to'      => $email,
            'reply_to_name' => $name,
            'intro'         => "Hi team, {$name} requested a {$modeLabel} support session.",
            'fields'        => [
                ['label' => 'Name', 'value' => $name],
                ['label' => 'Email', 'value' => $email],
                ['label' => 'Session', 'value' => $modeLabel],
            ],
            'footer'        => "Review and approve this request in Admin > Live support ({$adminUrl}).",
        ]);
    }

    redirect('/support');
}

function client_support_page(): void
{
    $request = client_support_request_for_visitor();
    if (!$request) {
        redirect('/#live-support');
    }

    $messages = [];
    if ($request['status'] === 'approved' && $request['mode'] === 'chat') {
        $messages = client_support_message_rows($request);
    }

    view('pages/live-support', [
        'pageTitle' => 'Client support — ' . APP_NAME,
        'metaDescription' => 'Manage your approved Talabalita client support session.',
        'bodyClass' => 'page-live-support',
        'request' => $request,
        'messages' => $messages,
    ]);
}

function client_support_status_api(): void
{
    $request = client_support_request_for_visitor();
    if (!$request) {
        client_support_json(['ok' => false, 'error' => 'Support request not found.'], 404);
    }

    client_support_json([
        'ok' => true,
        'status' => $request['status'],
        'mode' => $request['mode'],
    ]);
}

function client_support_messages_api(array $request, string $senderType, ?int $adminId = null): void
{
    if ($request['status'] !== 'approved' || $request['mode'] !== 'chat') {
        client_support_json(['ok' => false, 'error' => 'This chat is not available.'], 403);
    }

    if (is_post()) {
        $body = client_support_post_string('body');
        if ($body === '' || mb_strlen($body) > 2000) {
            client_support_json(['ok' => false, 'error' => 'Write a message up to 2,000 characters.'], 422);
        }

        db()->prepare(
            'INSERT INTO site_support_messages (request_id, sender_type, sender_admin_id, body) VALUES (?, ?, ?, ?)'
        )->execute([(int) $request['id'], $senderType, $adminId, $body]);

        client_support_json(['ok' => true, 'id' => (int) db()->lastInsertId()]);
    }

    $after = max(0, (int) ($_GET['after'] ?? 0));
    client_support_json([
        'ok' => true,
        'messages' => client_support_message_rows($request, $after),
    ]);
}

function client_support_visitor_messages_api(): void
{
    $request = client_support_request_for_visitor();
    if (!$request) {
        client_support_json(['ok' => false, 'error' => 'Support request not found.'], 404);
    }
    client_support_messages_api($request, 'visitor');
}

function client_support_signal_api(array $request, string $side): void
{
    if ($request['status'] !== 'approved' || $request['mode'] !== 'video') {
        client_support_json(['ok' => false, 'error' => 'This video call is not available.'], 403);
    }

    $otherSide = $side === 'visitor' ? 'admin' : 'visitor';
    if (!is_post()) {
        $after = max(0, (int) ($_GET['after'] ?? 0));
        $stmt = db()->prepare(
            'SELECT id, signal_type AS type, payload
             FROM site_support_signals
             WHERE request_id = ? AND recipient_side = ? AND id > ?
             ORDER BY id ASC LIMIT 50'
        );
        $stmt->execute([(int) $request['id'], $side, $after]);
        $signals = $stmt->fetchAll();

        if ($signals) {
            $ids = array_map(static fn ($signal) => (int) $signal['id'], $signals);
            $in = implode(',', array_fill(0, count($ids), '?'));
            db()->prepare("DELETE FROM site_support_signals WHERE id IN ($in)")->execute($ids);
            foreach ($signals as &$signal) {
                $signal['payload'] = json_decode((string) $signal['payload'], true);
            }
            unset($signal);
        }

        client_support_json(['ok' => true, 'signals' => $signals]);
    }

    $type = client_support_post_string('type');
    $payload = client_support_post_string('payload');
    $decodedPayload = json_decode($payload, true);
    if (
        !in_array($type, ['offer', 'answer', 'ice', 'hangup'], true)
        || strlen($payload) > 20000
        || !is_array($decodedPayload)
        || json_last_error() !== JSON_ERROR_NONE
    ) {
        client_support_json(['ok' => false, 'error' => 'Invalid call signal.'], 422);
    }

    db()->prepare(
        'INSERT INTO site_support_signals (request_id, sender_side, recipient_side, signal_type, payload)
         VALUES (?, ?, ?, ?, ?)'
    )->execute([(int) $request['id'], $side, $otherSide, $type, $payload]);

    client_support_json(['ok' => true]);
}

function client_support_visitor_signals_api(): void
{
    $request = client_support_request_for_visitor();
    if (!$request) {
        client_support_json(['ok' => false, 'error' => 'Support request not found.'], 404);
    }
    client_support_signal_api($request, 'visitor');
}

function admin_live_support(): void
{
    [$user] = admin_context();
    $requests = db()->query(
        "SELECT r.*, u.name AS approved_by_name
         FROM site_support_requests r
         LEFT JOIN users u ON u.id = r.approved_by_admin_id
         ORDER BY FIELD(r.status, 'pending', 'approved', 'declined', 'closed'), r.created_at DESC
         LIMIT 200"
    )->fetchAll();

    admin_view('admin/live-support', [
        'user' => $user,
        'adminTitle' => 'Live support',
        'adminSubtitle' => 'Approve visitor requests and manage active chat or video sessions.',
        'activeNav' => 'live-support',
        'requests' => $requests,
    ]);
}

function admin_live_support_action(string $id): void
{
    [$user] = admin_context();
    $requestId = (int) $id;
    $action = client_support_post_string('action');
    $request = client_support_request_by_id($requestId);
    if (!$request) {
        not_found();
    }

    if ($action === 'approve' && $request['status'] === 'pending') {
        $stmt = db()->prepare(
            "UPDATE site_support_requests
             SET status = 'approved', approved_by_admin_id = ?, approved_at = NOW()
             WHERE id = ? AND status = 'pending'"
        );
        $stmt->execute([(int) $user['id'], $requestId]);
    } elseif ($action === 'decline' && $request['status'] === 'pending') {
        $stmt = db()->prepare(
            "UPDATE site_support_requests SET status = 'declined' WHERE id = ? AND status = 'pending'"
        );
        $stmt->execute([$requestId]);
    } elseif ($action === 'close' && $request['status'] === 'approved') {
        $stmt = db()->prepare(
            "UPDATE site_support_requests SET status = 'closed' WHERE id = ? AND status = 'approved'"
        );
        $stmt->execute([$requestId]);
    } else {
        flash('error', 'That request cannot be updated in its current state.');
        redirect('/admin/live-support/' . $requestId);
    }

    if ($stmt->rowCount() !== 1) {
        flash('error', 'The request changed before your action could be applied. Refresh and try again.');
    } else {
        flash('success', $action === 'approve' ? 'Visitor request approved.' : ($action === 'decline' ? 'Visitor request declined.' : 'Support session closed.'));
    }

    redirect('/admin/live-support/' . $requestId);
}

function admin_live_support_detail(string $id): void
{
    [$user] = admin_context();
    $request = client_support_request_by_id((int) $id);
    if (!$request) {
        not_found();
    }

    $messages = [];
    if ($request['status'] === 'approved' && $request['mode'] === 'chat') {
        $messages = client_support_message_rows($request);
    }

    admin_view('admin/live-support-room', [
        'user' => $user,
        'adminTitle' => 'Visitor support request',
        'adminSubtitle' => $request['name'] . ' · ' . $request['email'],
        'activeNav' => 'live-support',
        'request' => $request,
        'messages' => $messages,
    ]);
}

function admin_live_support_messages_api(string $id): void
{
    [$user] = admin_context();
    $request = client_support_request_by_id((int) $id);
    if (!$request) {
        client_support_json(['ok' => false, 'error' => 'Support request not found.'], 404);
    }
    client_support_messages_api($request, 'admin', (int) $user['id']);
}

function admin_live_support_signals_api(string $id): void
{
    admin_context();
    $request = client_support_request_by_id((int) $id);
    if (!$request) {
        client_support_json(['ok' => false, 'error' => 'Support request not found.'], 404);
    }
    client_support_signal_api($request, 'admin');
}
