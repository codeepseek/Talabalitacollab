<?php
declare(strict_types=1);

/* =========================================================================
 | Dashboard helpers
 * ====================================================================== */

function dash_context(): array
{
    $user = require_va();
    $profile = va_profile_for_user((int) $user['id']);

    if (!$profile) {
        not_found();
    }

    return [$user, $profile];
}

function dash_counts(int $profileId, int $userId = 0): array
{
    $stmt = db()->prepare(
        "SELECT
            (SELECT COUNT(*) FROM profile_skills WHERE profile_id = ?) AS skills,
            (SELECT COUNT(*) FROM portfolio_items WHERE profile_id = ?) AS portfolio,
            (SELECT COUNT(*) FROM testimonials WHERE profile_id = ? AND status = 'approved') AS testimonials_approved,
            (SELECT COUNT(*) FROM testimonials WHERE profile_id = ? AND status = 'pending') AS testimonials_pending,
            (SELECT COUNT(*) FROM contact_requests WHERE profile_id = ?) AS messages_total,
            (SELECT COUNT(*) FROM contact_requests WHERE profile_id = ? AND is_read = 0) AS messages_unread"
    );
    $stmt->execute(array_fill(0, 6, $profileId));
    $row = $stmt->fetch() ?: [];

    $chatUnread = 0;
    if ($userId > 0) {
        $chat = db()->prepare('SELECT COUNT(*) FROM va_messages WHERE to_user_id = ? AND is_read = 0');
        $chat->execute([$userId]);
        $chatUnread = (int) $chat->fetchColumn();
    }

    return [
        'skills' => (int) ($row['skills'] ?? 0),
        'portfolio' => (int) ($row['portfolio'] ?? 0),
        'testimonials_approved' => (int) ($row['testimonials_approved'] ?? 0),
        'testimonials_pending' => (int) ($row['testimonials_pending'] ?? 0),
        'messages_total' => (int) ($row['messages_total'] ?? 0),
        'messages_unread' => (int) ($row['messages_unread'] ?? 0),
        'chat_unread' => $chatUnread,
    ];
}

function dash_completeness(array $profile): array
{
    $counts = dash_counts((int) $profile['id']);
    return profile_completeness(
        $profile,
        $counts['skills'],
        $counts['portfolio'],
        $counts['testimonials_approved']
    );
}

function dash_view(string $template, array $data): void
{
    [$user, $profile] = $data['_context'] ?? dash_context();
    unset($data['_context']);

    $data['user'] = $user;
    $data['profile'] = $profile;
    $data['completeness'] = dash_completeness($profile);
    $data['pageTitle'] = ($data['dashTitle'] ?? 'Dashboard') . ' — ' . APP_NAME;

    view($template, $data, 'dashboard');
}

/* =========================================================================
 | Overview
 * ====================================================================== */

function va_overview(): void
{
    [$user, $profile] = dash_context();
    $counts = dash_counts((int) $profile['id']);
    $completeness = dash_completeness($profile);

    $stmt = db()->prepare(
        'SELECT * FROM contact_requests WHERE profile_id = ? ORDER BY created_at DESC LIMIT 3'
    );
    $stmt->execute([$profile['id']]);
    $recentMessages = $stmt->fetchAll();

    dash_view('dashboard/overview', [
        '_context' => [$user, $profile],
        'dashTitle' => 'Overview',
        'dashSubtitle' => 'Your team application and opportunities.',
        'activeNav' => 'overview',
        'counts' => $counts,
        'recentMessages' => $recentMessages,
        'completeness' => $completeness,
    ]);
}

/* =========================================================================
 | Who viewed your profile
 * ====================================================================== */

function va_viewers(): void
{
    [$user, $profile] = dash_context();

    $stmt = db()->prepare(
        "SELECT pv.id, pv.viewer_id, pv.visitor_key, pv.created_at, u.name AS viewer_name
         FROM profile_views pv
         LEFT JOIN users u ON u.id = pv.viewer_id
         WHERE pv.profile_id = ?
         ORDER BY pv.created_at DESC
         LIMIT 50"
    );
    $stmt->execute([$profile['id']]);
    $viewers = $stmt->fetchAll();

    $totalViews = (int) $profile['views'];

    $uniqueStmt = db()->prepare('SELECT COUNT(DISTINCT visitor_key) AS c FROM profile_views WHERE profile_id = ?');
    $uniqueStmt->execute([$profile['id']]);
    $uniqueViews = (int) ($uniqueStmt->fetch()['c'] ?? 0);

    dash_view('dashboard/viewers', [
        '_context' => [$user, $profile],
        'dashTitle' => 'Application activity',
        'dashSubtitle' => 'Review activity associated with your application.',
        'activeNav' => 'viewers',
        'viewers' => $viewers,
        'totalViews' => $totalViews,
        'uniqueViews' => $uniqueViews,
    ]);
}

/* =========================================================================
 | VA community chat (VA-to-VA help)
 * ====================================================================== */

function va_community(): void
{
    [$user, $profile] = dash_context();
    $myId = (int) $user['id'];

    $peopleStmt = db()->prepare(
        "SELECT u.id, u.name, p.slug, p.headline
         FROM users u
         JOIN va_profiles p ON p.user_id = u.id AND p.status = 'approved'
         WHERE u.role = 'va' AND u.status = 'active' AND u.id <> ?
         ORDER BY u.name ASC"
    );
    $peopleStmt->execute([$myId]);
    $people = $peopleStmt->fetchAll();

    $messageStmt = db()->prepare(
        "SELECT m.id, m.from_user_id, m.to_user_id, m.body, m.is_read, m.created_at,
                u.name AS counterpart_name, p.slug AS counterpart_slug
         FROM va_messages m
         JOIN users u ON u.id = CASE WHEN m.from_user_id = :me1 THEN m.to_user_id ELSE m.from_user_id END
         LEFT JOIN va_profiles p ON p.user_id = u.id
         WHERE m.from_user_id = :me2 OR m.to_user_id = :me3
         ORDER BY m.created_at DESC"
    );
    $messageStmt->execute(['me1' => $myId, 'me2' => $myId, 'me3' => $myId]);
    $allMessages = $messageStmt->fetchAll();

    $conversations = [];
    foreach ($allMessages as $message) {
        $otherId = (int) $message['from_user_id'] === $myId
            ? (int) $message['to_user_id']
            : (int) $message['from_user_id'];

        if (!isset($conversations[$otherId])) {
            $conversations[$otherId] = [
                'id' => $otherId,
                'name' => $message['counterpart_name'],
                'slug' => $message['counterpart_slug'],
                'last_body' => $message['body'],
                'last_at' => $message['created_at'],
                'unread' => 0,
            ];
        }
        if ((int) $message['to_user_id'] === $myId && !(int) $message['is_read']) {
            $conversations[$otherId]['unread']++;
        }
    }

    $with = (int) ($_GET['with'] ?? 0);
    if ($with <= 0 && $conversations) {
        $with = (int) array_key_first($conversations);
    }

    $stmt = db()->prepare(
        "SELECT room_name, user_low, user_high FROM va_video_rooms
         WHERE user_low = ? OR user_high = ?"
    );
    $stmt->execute([$myId, $myId]);
    $videoRooms = [];
    foreach ($stmt->fetchAll() as $room) {
        $otherId = (int) $room['user_low'] === $myId ? (int) $room['user_high'] : (int) $room['user_low'];
        $videoRooms[$otherId] = $room['room_name'];
    }

    $thread = [];
    $active = null;
    if ($with > 0 && $with !== $myId) {
        foreach ($people as $person) {
            if ((int) $person['id'] === $with) {
                $active = $person;
                break;
            }
        }
        if (!$active && $conversations && isset($conversations[$with])) {
            $active = [
                'id' => $with,
                'name' => $conversations[$with]['name'],
                'slug' => $conversations[$with]['slug'],
            ];
        }

        if ($active) {
            $threadStmt = db()->prepare(
                'SELECT * FROM va_messages
                 WHERE (from_user_id = ? AND to_user_id = ?) OR (from_user_id = ? AND to_user_id = ?)
                 ORDER BY created_at ASC LIMIT 100'
            );
            $threadStmt->execute([$myId, $with, $with, $myId]);
            $thread = $threadStmt->fetchAll();

            db()->prepare('UPDATE va_messages SET is_read = 1 WHERE from_user_id = ? AND to_user_id = ? AND is_read = 0')
                ->execute([$with, $myId]);
        }
    }

    dash_view('dashboard/community', [
        '_context' => [$user, $profile],
        'dashTitle' => 'Team community',
        'dashSubtitle' => 'Connect with other Talabalita team applicants.',
        'activeNav' => 'community',
        'people' => $people,
        'conversations' => $conversations,
        'thread' => $thread,
        'active' => $active,
        'with' => $with,
        'videoRooms' => $videoRooms,
    ]);
}

function va_community_send(): void
{
    [$user] = dash_context();
    $toId = (int) post('to_user_id');
    $body = trim((string) post('body'));

    $errors = [];
    if ($toId <= 0 || $toId === (int) $user['id']) {
        $errors[] = 'Choose another VA to message.';
    }
    if ($body === '') {
        $errors[] = 'Write a message first.';
    }
    if (mb_strlen($body) > 5000) {
        $errors[] = 'Please keep your message under 5,000 characters.';
    }

    if (!$errors) {
        $check = db()->prepare("SELECT id FROM users WHERE id = ? AND role = 'va' AND status = 'active' LIMIT 1");
        $check->execute([$toId]);
        if (!$check->fetch()) {
            $errors[] = 'That VA is not available right now.';
        }
    }

    if ($errors) {
        foreach ($errors as $error) {
            flash('error', $error);
        }
        redirect('/dashboard/community' . ($toId > 0 ? '?with=' . $toId : ''));
    }

    db()->prepare('INSERT INTO va_messages (from_user_id, to_user_id, body) VALUES (?, ?, ?)')
        ->execute([(int) $user['id'], $toId, $body]);

    flash('success', 'Message sent.');
    redirect('/dashboard/community?with=' . $toId);
}

/* ---------- VA community video calls (WebRTC + PHP signaling) ----------- */

function va_video_room_for_user(string $roomName, int $myId): ?array
{
    $stmt = db()->prepare('SELECT * FROM va_video_rooms WHERE room_name = ? LIMIT 1');
    $stmt->execute([$roomName]);
    $room = $stmt->fetch();

    if (!$room || ($myId !== (int) $room['user_low'] && $myId !== (int) $room['user_high'])) {
        return null;
    }

    $room['other_id'] = $myId === (int) $room['user_low'] ? (int) $room['user_high'] : (int) $room['user_low'];
    return $room;
}

function va_video_call_start(): void
{
    [$user] = dash_context();
    $toId = (int) post('to_user_id');
    $myId = (int) $user['id'];

    if ($toId <= 0 || $toId === $myId) {
        flash('error', 'Choose another VA to call.');
        redirect('/dashboard/community');
    }

    $check = db()->prepare("SELECT id, name FROM users WHERE id = ? AND role = 'va' AND status = 'active' LIMIT 1");
    $check->execute([$toId]);
    $other = $check->fetch();
    if (!$other) {
        flash('error', 'That VA is not available right now.');
        redirect('/dashboard/community');
    }

    $low  = min($myId, $toId);
    $high = max($myId, $toId);

    $stmt = db()->prepare('SELECT room_name FROM va_video_rooms WHERE user_low = ? AND user_high = ? LIMIT 1');
    $stmt->execute([$low, $high]);
    $room = $stmt->fetch();

    if (!$room) {
        $roomName = 'Talabalita-' . bin2hex(random_bytes(8));
        db()->prepare(
            'INSERT INTO va_video_rooms (user_low, user_high, room_name, created_by) VALUES (?, ?, ?, ?)'
        )->execute([$low, $high, $roomName, $myId]);
    } else {
        $roomName = $room['room_name'];
    }

    redirect('/dashboard/community/call/' . $roomName);
}

function va_video_call_room(string $roomName): void
{
    [$user] = dash_context();
    $myId = (int) $user['id'];

    $room = va_video_room_for_user($roomName, $myId);
    if (!$room) {
        not_found();
    }

    $otherId = (int) $room['other_id'];
    $stmt = db()->prepare('SELECT u.name, p.slug FROM users u LEFT JOIN va_profiles p ON p.user_id = u.id WHERE u.id = ? LIMIT 1');
    $stmt->execute([$otherId]);
    $other = $stmt->fetch() ?: ['name' => 'Other VA', 'slug' => null];

    dash_view('dashboard/video-call', [
        '_context' => [$user, va_profile_for_user($myId)],
        'dashTitle' => 'Video call',
        'dashSubtitle' => 'Face-to-face collaboration with another VA.',
        'activeNav' => 'community',
        'room' => $room,
        'other' => $other,
        'otherId' => $otherId,
    ]);
}

function va_video_signal_send(): void
{
    [$user] = dash_context();
    $myId = (int) $user['id'];
    $roomName = (string) post('room');
    $toId = (int) post('to_user_id');
    $type = (string) post('type');
    $payload = (string) post('payload');

    $room = va_video_room_for_user($roomName, $myId);
    $errors = [];

    if (!$room || $toId !== (int) $room['other_id']) {
        $errors[] = 'Invalid call room.';
    }
    if (!in_array($type, ['offer', 'answer', 'ice', 'hangup'], true)) {
        $errors[] = 'Invalid signal type.';
    }
    if ($payload === '' || strlen($payload) > 20000) {
        $errors[] = 'Invalid signal payload.';
    }

    if ($errors) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'errors' => $errors]);
        exit;
    }

    db()->prepare(
        'INSERT INTO va_call_signals (room_name, from_user_id, to_user_id, signal_type, payload) VALUES (?, ?, ?, ?, ?)'
    )->execute([$roomName, $myId, $toId, $type, $payload]);

    header('Content-Type: application/json');
    echo json_encode(['ok' => true, 'id' => (int) db()->lastInsertId()]);
    exit;
}

function va_video_signal_fetch(): void
{
    [$user] = dash_context();
    $myId = (int) $user['id'];
    $roomName = (string) ($_GET['room'] ?? '');
    $after = (int) ($_GET['after'] ?? 0);

    $room = va_video_room_for_user($roomName, $myId);
    if (!$room) {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false]);
        exit;
    }

    $stmt = db()->prepare(
        'SELECT id, from_user_id, signal_type, payload FROM va_call_signals
         WHERE room_name = ? AND to_user_id = ? AND id > ?
         ORDER BY id ASC LIMIT 50'
    );
    $stmt->execute([$roomName, $myId, $after]);
    $rows = $stmt->fetchAll();

    if ($rows) {
        $ids = array_map(static fn ($r) => (int) $r['id'], $rows);
        $in = implode(',', array_fill(0, count($ids), '?'));
        db()->prepare("DELETE FROM va_call_signals WHERE id IN ($in)")->execute($ids);
    }

    header('Content-Type: application/json');
    echo json_encode(['ok' => true, 'signals' => $rows]);
    exit;
}

/* =========================================================================
 | Profile settings
 * ====================================================================== */

function va_profile_edit(): void
{
    [$user, $profile] = dash_context();
    $categories = site_categories();
    $errors = [];

    if (is_post()) {
        $name        = post('name');
        $headline    = post('headline');
        $bio         = sanitize_rich_html(html_entity_decode((string) post('bio'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $city        = post('city');
        $slugInput   = post('slug');
        $categoryId  = (int) post('category_id');
        $rateMin     = post('hourly_rate_min');
        $rateMax     = post('hourly_rate_max');
        $years       = (int) post('years_experience');
        $english     = post('english_level');
        $availability = post('availability');
        $timezone    = post('timezone');
        $videoUrl    = post('video_url');
        $action      = post('action', 'save');

        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors[] = 'Please enter your full name.';
        }
        if (mb_strlen($headline) < 10 || mb_strlen($headline) > 180) {
            $errors[] = 'Your headline should be between 10 and 180 characters.';
        }
        if (mb_strlen(trim(strip_tags($bio))) > 5000) {
            $errors[] = 'Please keep your bio under 5,000 characters.';
        }
        if (mb_strlen($city) < 2 || mb_strlen($city) > 120) {
            $errors[] = 'Please enter your city or location.';
        }
        if ($categoryId > 0) {
            $check = db()->prepare('SELECT id FROM categories WHERE id = ?');
            $check->execute([$categoryId]);
            if (!$check->fetch()) {
                $errors[] = 'Please choose a valid specialty.';
            }
        } else {
            $categoryId = 0;
        }
        if (mb_strlen($timezone) < 3 || mb_strlen($timezone) > 60) {
            $errors[] = 'Please enter your working time zone.';
        }
        if (!in_array($english, ['native', 'fluent', 'professional', 'conversational'], true)) {
            $errors[] = 'Please choose a valid English level.';
        }
        if (!in_array($availability, ['full_time', 'part_time', 'project', 'unavailable'], true)) {
            $errors[] = 'Please choose a valid availability option.';
        }
        if ($years < 0 || $years > 60) {
            $errors[] = 'Years of experience should be between 0 and 60.';
        }
        if ($videoUrl !== '' && !is_valid_http_url($videoUrl)) {
            $errors[] = 'The intro video link must start with http:// or https://.';
        }

        $rateMinValue = null;
        $rateMaxValue = null;
        if ($rateMin !== '') {
            if (!is_numeric($rateMin) || (float) $rateMin < 0 || (float) $rateMin > 500) {
                $errors[] = 'The minimum rate should be a number between 0 and 500.';
            } else {
                $rateMinValue = round((float) $rateMin, 2);
            }
        }
        if ($rateMax !== '') {
            if (!is_numeric($rateMax) || (float) $rateMax < 0 || (float) $rateMax > 500) {
                $errors[] = 'The maximum rate should be a number between 0 and 500.';
            } else {
                $rateMaxValue = round((float) $rateMax, 2);
            }
        }
        if ($rateMinValue !== null && $rateMaxValue !== null && $rateMinValue > $rateMaxValue) {
            $errors[] = 'The minimum rate cannot be higher than the maximum rate.';
        }

        $slug = slugify($slugInput !== '' ? $slugInput : $name);
        if (strlen($slug) < 3) {
            $errors[] = 'Your profile URL needs at least 3 characters.';
        }
        $stmt = db()->prepare('SELECT id FROM va_profiles WHERE slug = ? AND id <> ? LIMIT 1');
        $stmt->execute([$slug, $profile['id']]);
        if ($stmt->fetch()) {
            $errors[] = 'That profile URL is already taken. Please choose another.';
        }

        $photo = $profile['photo'];
        $cover = $profile['cover'] ?? null;
        $newUploads = [];
        if (!$errors) {
            try {
                if (isset($_FILES['photo'])) {
                    $photo = save_upload($_FILES['photo'], $profile['photo']);
                    if ($photo !== $profile['photo']) {
                        $newUploads[] = $photo;
                    }
                }
                if (isset($_FILES['cover'])) {
                    $cover = save_upload($_FILES['cover'], $profile['cover'] ?? null);
                    if ($cover !== ($profile['cover'] ?? null)) {
                        $newUploads[] = $cover;
                    }
                }
            } catch (RuntimeException $e) {
                foreach ($newUploads as $path) {
                    delete_upload($path);
                }
                $errors[] = $e->getMessage();
            }
        }

        if (!$errors) {
            db()->beginTransaction();
            try {
                db()->prepare('UPDATE users SET name = ? WHERE id = ?')
                    ->execute([mb_substr($name, 0, 120), $user['id']]);

                // Older live databases may be missing columns added later.
                // Only write columns that actually exist.
                $columns = table_columns(db(), 'va_profiles');
                $values = [
                    'slug'             => $slug,
                    'headline'         => mb_substr($headline, 0, 180),
                    'bio'              => $bio,
                    'city'             => mb_substr($city, 0, 120),
                    'photo'            => $photo ?: null,
                    'cover'            => $cover ?: null,
                    'category_id'      => $categoryId > 0 ? $categoryId : null,
                    'hourly_rate_min'  => $rateMinValue,
                    'hourly_rate_max'  => $rateMaxValue,
                    'years_experience' => max(0, min(60, $years)),
                    'english_level'    => $english,
                    'availability'     => $availability,
                    'timezone'         => mb_substr($timezone, 0, 60),
                    'video_url'        => $videoUrl !== '' ? $videoUrl : null,
                ];
                $set = [];
                $params = [];
                foreach ($values as $column => $value) {
                    if (in_array($column, $columns, true)) {
                        $set[] = '`' . $column . '` = ?';
                        $params[] = $value;
                    }
                }
                if (in_array('updated_at', $columns, true)) {
                    $set[] = '`updated_at` = NOW()';
                }
                $params[] = $profile['id'];
                db()->prepare('UPDATE va_profiles SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($params);

                db()->commit();
            } catch (Throwable $e) {
                db()->rollBack();
                log_error($e);
                $errors[] = 'Your profile could not be saved. Please try again.';
            }
        }

        if (!$errors) {
            $stmt = db()->prepare('SELECT * FROM va_profiles WHERE id = ?');
            $stmt->execute([$profile['id']]);
            $profile = $stmt->fetch();
            $completeness = dash_completeness($profile);

            if ($action === 'submit') {
                if ($profile['status'] === 'approved') {
                    flash('info', 'Your profile is already approved — the changes are live.');
                    redirect('/dashboard/profile');
                }
                if ($profile['status'] === 'pending') {
                    flash('info', 'Your profile is already in review. We will email you once it is approved.');
                    redirect('/dashboard/profile');
                }
                if ($completeness['percent'] < 50) {
                    flash('error', 'Your profile was saved, but it needs to be at least 50% complete before review. You are at ' . $completeness['percent'] . '%.');
                    redirect('/dashboard/profile');
                }

                db()->prepare("UPDATE va_profiles SET status = 'pending', rejection_note = NULL WHERE id = ?")
                    ->execute([$profile['id']]);
                flash('success', 'Your profile has been submitted for review. We usually respond within 1–2 business days.');
                redirect('/dashboard');
            }

            flash('success', 'Profile saved.');
            redirect('/dashboard/profile');
        }

        $profile = array_merge($profile, [
            'slug' => $slug ?: $profile['slug'],
            'headline' => $headline,
            'bio' => $bio,
            'city' => $city,
            'category_id' => $categoryId ?: null,
            'hourly_rate_min' => $rateMinValue,
            'hourly_rate_max' => $rateMaxValue,
            'years_experience' => $years,
            'english_level' => $english,
            'availability' => $availability,
            'timezone' => $timezone,
            'video_url' => $videoUrl,
        ]);
        $user['name'] = $name;
    }

    dash_view('dashboard/profile', [
        '_context' => [$user, $profile],
        'dashTitle' => 'Application profile',
        'dashSubtitle' => 'The experience and preferences our team reviews.',
        'activeNav' => 'profile',
        'categories' => $categories,
        'errors' => $errors,
    ]);
}

/* =========================================================================
 | Skills
 * ====================================================================== */

function va_skills(): void
{
    [$user, $profile] = dash_context();
    $skills = db()->query('SELECT * FROM skills ORDER BY name ASC')->fetchAll();

    if (is_post()) {
        $selected = $_POST['skill_ids'] ?? [];
        $levels   = $_POST['levels'] ?? [];

        if (!is_array($selected)) {
            $selected = [];
        }
        if (!is_array($levels)) {
            $levels = [];
        }

        $selected = array_values(array_unique(array_map('intval', $selected)));
        $selected = array_slice($selected, 0, 20);

        $validSkillIds = array_map(static fn ($s) => (int) $s['id'], $skills);
        $allowedLevels = ['beginner', 'intermediate', 'advanced', 'expert'];

        $rows = [];
        foreach ($selected as $skillId) {
            if (!in_array($skillId, $validSkillIds, true)) {
                continue;
            }
            $level = (string) ($levels[$skillId] ?? 'advanced');
            if (!in_array($level, $allowedLevels, true)) {
                $level = 'advanced';
            }
            $rows[] = [$profile['id'], $skillId, $level];
        }

        db()->beginTransaction();
        try {
            db()->prepare('DELETE FROM profile_skills WHERE profile_id = ?')->execute([$profile['id']]);
            $stmt = db()->prepare('INSERT INTO profile_skills (profile_id, skill_id, level) VALUES (?, ?, ?)');
            foreach ($rows as $row) {
                $stmt->execute($row);
            }
            db()->commit();
        } catch (Throwable $e) {
            db()->rollBack();
            log_error($e);
            flash('error', 'Your skills could not be saved. Please try again.');
            redirect('/dashboard/skills');
        }

        flash('success', 'Skills updated.');
        redirect('/dashboard/skills');
    }

    $stmt = db()->prepare('SELECT skill_id, level FROM profile_skills WHERE profile_id = ?');
    $stmt->execute([$profile['id']]);
    $chosen = [];
    foreach ($stmt->fetchAll() as $row) {
        $chosen[(int) $row['skill_id']] = $row['level'];
    }

    dash_view('dashboard/skills', [
        '_context' => [$user, $profile],
        'dashTitle' => 'Skills',
        'dashSubtitle' => 'Pick up to 20 skills and set your level for each.',
        'activeNav' => 'skills',
        'skills' => $skills,
        'chosen' => $chosen,
    ]);
}

/* =========================================================================
 | Portfolio
 * ====================================================================== */

function va_portfolio(): void
{
    [$user, $profile] = dash_context();

    $stmt = db()->prepare('SELECT * FROM portfolio_items WHERE profile_id = ? ORDER BY sort_order ASC, id ASC');
    $stmt->execute([$profile['id']]);
    $items = $stmt->fetchAll();

    dash_view('dashboard/portfolio', [
        '_context' => [$user, $profile],
        'dashTitle' => 'Work samples',
        'dashSubtitle' => 'Show your contribution, process, and results.',
        'activeNav' => 'portfolio',
        'items' => $items,
    ]);
}

function va_portfolio_form(?string $id = null): void
{
    [$user, $profile] = dash_context();
    $item = null;
    $errors = [];

    if ($id !== null) {
        $stmt = db()->prepare('SELECT * FROM portfolio_items WHERE id = ? AND profile_id = ? LIMIT 1');
        $stmt->execute([(int) $id, $profile['id']]);
        $item = $stmt->fetch();
        if (!$item) {
            not_found();
        }
    }

    $stmt = db()->prepare('SELECT COUNT(*) FROM portfolio_items WHERE profile_id = ?');
    $stmt->execute([$profile['id']]);
    $itemCount = (int) $stmt->fetchColumn();

    if (is_post()) {
        $title       = post('title');
        $description = post('description');
        $outcome     = post('outcome');
        $link        = post('link');
        $removeImage = post('remove_image') === '1';
        $image       = $item['image'] ?? null;

        if (mb_strlen($title) < 3 || mb_strlen($title) > 180) {
            $errors[] = 'Please give this case study a title (3–180 characters).';
        }
        if (mb_strlen($description) > 3000) {
            $errors[] = 'Please keep the description under 3,000 characters.';
        }
        if (mb_strlen($outcome) > 255) {
            $errors[] = 'Please keep the outcome under 255 characters.';
        }
        if ($link !== '' && !is_valid_http_url($link)) {
            $errors[] = 'The project link must start with http:// or https://.';
        }
        if ($item === null && $itemCount >= 6) {
            $errors[] = 'You can add up to 6 portfolio items. Remove one before adding another.';
        }

        if (!$errors) {
            try {
                if (isset($_FILES['image'])) {
                    $image = save_upload($_FILES['image'], $image);
                }
                if ($removeImage && $image) {
                    delete_upload($image);
                    $image = null;
                }
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }

        if (!$errors) {
            if ($item) {
                $stmt = db()->prepare(
                    'UPDATE portfolio_items SET title = ?, description = ?, outcome = ?, image = ?, link = ? WHERE id = ? AND profile_id = ?'
                );
                $stmt->execute([
                    mb_substr($title, 0, 180),
                    $description,
                    $outcome !== '' ? mb_substr($outcome, 0, 255) : null,
                    $image,
                    $link !== '' ? $link : null,
                    $item['id'],
                    $profile['id'],
                ]);
                flash('success', 'Case study updated.');
            } else {
                $stmt = db()->prepare(
                    'INSERT INTO portfolio_items (profile_id, title, description, outcome, image, link, sort_order)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $profile['id'],
                    mb_substr($title, 0, 180),
                    $description,
                    $outcome !== '' ? mb_substr($outcome, 0, 255) : null,
                    $image,
                    $link !== '' ? $link : null,
                    $itemCount,
                ]);
                flash('success', 'Case study added.');
            }
            redirect('/dashboard/portfolio');
        }

        $item = array_merge($item ?? [], [
            'title' => $title,
            'description' => $description,
            'outcome' => $outcome,
            'link' => $link,
            'image' => $removeImage ? null : $image,
        ]);
    }

    dash_view('dashboard/portfolio-form', [
        '_context' => [$user, $profile],
        'dashTitle' => $item && $id ? 'Edit case study' : 'Add a case study',
        'dashSubtitle' => 'Concrete results beat long skill lists.',
        'activeNav' => 'portfolio',
        'item' => $item,
        'errors' => $errors,
        'isEdit' => $id !== null,
    ]);
}

function va_portfolio_delete(string $id): void
{
    [, $profile] = dash_context();

    $stmt = db()->prepare('SELECT * FROM portfolio_items WHERE id = ? AND profile_id = ? LIMIT 1');
    $stmt->execute([(int) $id, $profile['id']]);
    $item = $stmt->fetch();

    if (!$item) {
        not_found();
    }

    delete_upload($item['image']);
    db()->prepare('DELETE FROM portfolio_items WHERE id = ?')->execute([$item['id']]);

    flash('success', 'Portfolio item removed.');
    redirect('/dashboard/portfolio');
}

/* =========================================================================
 | Certificates (multiple uploads per VA)
 * ====================================================================== */

function va_certificates(): void
{
    [$user, $profile] = dash_context();

    $stmt = db()->prepare('SELECT * FROM certificates WHERE profile_id = ? ORDER BY sort_order ASC, id ASC');
    $stmt->execute([$profile['id']]);
    $certificates = $stmt->fetchAll();

    dash_view('dashboard/certificates', [
        '_context' => [$user, $profile],
        'dashTitle' => 'Certificates',
        'dashSubtitle' => 'Show proof of training, courses, and credentials.',
        'activeNav' => 'certificates',
        'certificates' => $certificates,
    ]);
}

function va_certificate_form(?string $id = null): void
{
    [$user, $profile] = dash_context();
    $certificate = null;
    $errors = [];

    if ($id !== null) {
        $stmt = db()->prepare('SELECT * FROM certificates WHERE id = ? AND profile_id = ? LIMIT 1');
        $stmt->execute([(int) $id, $profile['id']]);
        $certificate = $stmt->fetch();
        if (!$certificate) {
            not_found();
        }
    }

    if (is_post()) {
        $title = post('title');
        $issuer = post('issuer');
        $link = post('link');

        if (mb_strlen($title) < 2 || mb_strlen($title) > 180) {
            $errors[] = 'Please enter a certificate title (2–180 characters).';
        }
        if ($link !== '' && !preg_match('#^https?://#i', $link)) {
            $errors[] = 'The link must start with http:// or https://.';
        }

        $file = $certificate['file'] ?? null;
        $removeFile = post('remove_file') === '1';
        if ($removeFile) {
            delete_upload($file);
            $file = null;
        }

        if (isset($_FILES['file']) && (($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE)) {
            try {
                $file = save_upload($_FILES['file'], $file);
            } catch (Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }

        if (!$errors) {
            if ($certificate) {
                db()->prepare(
                    'UPDATE certificates SET title = ?, issuer = ?, file = ?, link = ? WHERE id = ? AND profile_id = ?'
                )->execute([
                    mb_substr($title, 0, 180),
                    $issuer !== '' ? mb_substr($issuer, 0, 180) : null,
                    $file,
                    $link !== '' ? mb_substr($link, 0, 255) : null,
                    (int) $certificate['id'],
                    $profile['id'],
                ]);
                flash('success', 'Certificate updated.');
            } else {
                $sortStmt = db()->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 AS next FROM certificates WHERE profile_id = ?');
                $sortStmt->execute([$profile['id']]);
                $sort = (int) ($sortStmt->fetch()['next'] ?? 1);

                db()->prepare(
                    'INSERT INTO certificates (profile_id, title, issuer, file, link, sort_order) VALUES (?, ?, ?, ?, ?, ?)'
                )->execute([
                    $profile['id'],
                    mb_substr($title, 0, 180),
                    $issuer !== '' ? mb_substr($issuer, 0, 180) : null,
                    $file,
                    $link !== '' ? mb_substr($link, 0, 255) : null,
                    $sort,
                ]);
                flash('success', 'Certificate added.');
            }
            redirect('/dashboard/certificates');
        }
    }

    dash_view('dashboard/certificate-form', [
        '_context' => [$user, $profile],
        'dashTitle' => $certificate ? 'Edit certificate' : 'Add a certificate',
        'dashSubtitle' => 'Add proof of training or a credential you earned.',
        'activeNav' => 'certificates',
        'certificate' => $certificate,
        'errors' => $errors,
        'isEdit' => $certificate !== null,
    ]);
}

function va_certificate_delete(string $id): void
{
    [, $profile] = dash_context();

    $stmt = db()->prepare('SELECT * FROM certificates WHERE id = ? AND profile_id = ? LIMIT 1');
    $stmt->execute([(int) $id, $profile['id']]);
    $certificate = $stmt->fetch();

    if (!$certificate) {
        not_found();
    }

    delete_upload($certificate['file']);
    db()->prepare('DELETE FROM certificates WHERE id = ?')->execute([$certificate['id']]);

    flash('success', 'Certificate removed.');
    redirect('/dashboard/certificates');
}

/* =========================================================================
 | Testimonials
 * ====================================================================== */

function va_testimonials(): void
{
    [$user, $profile] = dash_context();

    $stmt = db()->prepare('SELECT * FROM testimonials WHERE profile_id = ? ORDER BY created_at DESC');
    $stmt->execute([$profile['id']]);
    $testimonials = $stmt->fetchAll();

    dash_view('dashboard/testimonials', [
        '_context' => [$user, $profile],
        'dashTitle' => 'Testimonials',
        'dashSubtitle' => 'Client proof makes the strongest first impression.',
        'activeNav' => 'testimonials',
        'testimonials' => $testimonials,
        'requestUrl' => app_url('/t/' . $profile['testimonial_token']),
    ]);
}

function va_testimonial_action(string $id): void
{
    [, $profile] = dash_context();
    $action = post('action');

    $stmt = db()->prepare('SELECT * FROM testimonials WHERE id = ? AND profile_id = ? LIMIT 1');
    $stmt->execute([(int) $id, $profile['id']]);
    $testimonial = $stmt->fetch();

    if (!$testimonial) {
        not_found();
    }

    if ($action === 'approve') {
        db()->prepare("UPDATE testimonials SET status = 'approved' WHERE id = ?")->execute([$testimonial['id']]);
        flash('success', 'Testimonial approved and published on your profile.');
    } elseif ($action === 'hide') {
        db()->prepare("UPDATE testimonials SET status = 'hidden' WHERE id = ?")->execute([$testimonial['id']]);
        flash('success', 'Testimonial hidden from your profile.');
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM testimonials WHERE id = ?')->execute([$testimonial['id']]);
        delete_upload($testimonial['photo'] ?? null);
        delete_upload($testimonial['cover'] ?? null);
        flash('success', 'Testimonial deleted.');
    } else {
        flash('error', 'Unknown action.');
    }

    redirect('/dashboard/testimonials');
}

function va_testimonial_media(string $id): void
{
    [, $profile] = dash_context();

    $stmt = db()->prepare('SELECT * FROM testimonials WHERE id = ? AND profile_id = ? LIMIT 1');
    $stmt->execute([(int) $id, $profile['id']]);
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
            redirect('/dashboard/testimonials');
        }

        try {
            if ($hasPhoto) {
                $photo = save_upload($_FILES['photo'], $photo);
            } else {
                $cover = save_upload($_FILES['cover'], $cover);
            }
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect('/dashboard/testimonials');
        }
    }

    db()->prepare('UPDATE testimonials SET photo = ?, cover = ? WHERE id = ?')
        ->execute([$photo, $cover, $testimonial['id']]);

    flash('success', 'Testimonial photos updated.');
    redirect('/dashboard/testimonials');
}

/* =========================================================================
 | Messages
 * ====================================================================== */

function va_messages(): void
{
    [$user, $profile] = dash_context();

    $stmt = db()->prepare('SELECT * FROM contact_requests WHERE profile_id = ? ORDER BY created_at DESC');
    $stmt->execute([$profile['id']]);
    $messages = $stmt->fetchAll();

    dash_view('dashboard/messages', [
        '_context' => [$user, $profile],
        'dashTitle' => 'Project messages',
        'dashSubtitle' => 'Messages related to potential work and team coordination.',
        'activeNav' => 'messages',
        'messages' => $messages,
    ]);
}

function va_messages_read(): void
{
    [, $profile] = dash_context();
    db()->prepare('UPDATE contact_requests SET is_read = 1 WHERE profile_id = ?')->execute([$profile['id']]);
    flash('success', 'All messages marked as read.');
    redirect('/dashboard/messages');
}

function va_message_reply(string $id): void
{
    [$user, $profile] = dash_context();
    $messageId = (int) $id;
    $body = trim((string) post('body'));

    $stmt = db()->prepare('SELECT * FROM contact_requests WHERE id = ? AND profile_id = ? LIMIT 1');
    $stmt->execute([$messageId, (int) $profile['id']]);
    $message = $stmt->fetch();

    if (!$message) {
        not_found();
    }

    $errors = [];
    if ($body === '') {
        $errors[] = 'Write a reply first.';
    }
    if (mb_strlen($body) > 5000) {
        $errors[] = 'Please keep your reply under 5,000 characters.';
    }

    if ($errors) {
        foreach ($errors as $error) {
            flash('error', $error);
        }
        redirect('/dashboard/messages');
    }

    db()->prepare(
        'UPDATE contact_requests SET reply_body = ?, replied_at = NOW(), is_read = 1 WHERE id = ?'
    )->execute([$body, $messageId]);

    $emailed = false;
    if (mailer_is_enabled() && valid_email((string) ($message['email'] ?? ''))) {
        $replyUrl = !empty($message['reply_token']) ? app_url('/reply/' . $message['reply_token']) : '';
        $clientName = (string) ($message['name'] ?? 'there');
        $senderName = (string) ($user['name'] ?? APP_NAME);
        $text = "Hi {$clientName},\n\n"
            . "{$senderName} replied to your message on Talabalita:\n\n"
            . "{$body}\n\n"
            . ($replyUrl !== '' ? "You can also view this reply at: {$replyUrl}\n" : '')
            . 'Feel free to reply directly to this email if you have follow-up questions.';

        $result = send_mail((string) $message['email'], 'Re: Your message to ' . $senderName, $text, [
            'to_name'       => $clientName,
            'reply_to'      => (string) ($user['email'] ?? APP_EMAIL),
            'reply_to_name' => $senderName,
            'intro'         => "Hi {$clientName}, {$senderName} replied to your message on Talabalita:",
            'message'       => $body,
            'footer'        => 'Reply directly to this email if you have any follow-up questions.',
        ]);
        $emailed = $result['ok'];
    }

    flash('success', $emailed
        ? 'Reply saved and emailed to the client.'
        : 'Reply saved. The client can read it using their private reply link.');
    redirect('/dashboard/messages');
}

/* =========================================================================
 | VA articles (shown randomly on the homepage)
 * ====================================================================== */

function va_articles(): void
{
    [$user, $profile] = dash_context();

    $stmt = db()->prepare('SELECT * FROM articles WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->execute([(int) $user['id']]);
    $articles = $stmt->fetchAll();

    dash_view('dashboard/articles', [
        '_context' => [$user, $profile],
        'dashTitle' => 'My articles',
        'dashSubtitle' => 'Write helpful stories that appear on the Talabalita homepage.',
        'activeNav' => 'articles',
        'articles' => $articles,
    ]);
}

function va_upload_image(): void
{
    [$user] = dash_context();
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

function va_article_form(?string $id = null): void
{
    [$user, $profile] = dash_context();
    $article = null;
    $errors = [];
    $editing = false;

    if ($id !== null) {
        $stmt = db()->prepare('SELECT * FROM articles WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([(int) $id, (int) $user['id']]);
        $article = $stmt->fetch();
        if (!$article) {
            not_found();
        }
        $editing = true;
    }

    if (is_post()) {
        $title = post('title');
        $excerpt = post('excerpt');
        $takeaways = normalize_takeaways((string) post('takeaways'));
        $body = sanitize_rich_html((string) post('body'));
        $status = post('status', 'published') === 'hidden' ? 'hidden' : 'published';

        // Keep submitted values so validation errors do not wipe the form.
        $article = array_merge($article ?? [], [
            'title'     => $title,
            'excerpt'   => $excerpt,
            'takeaways' => $takeaways,
            'body'      => $body,
            'status'    => $status,
        ]);

        if (mb_strlen($title) < 10 || mb_strlen($title) > 200) {
            $errors[] = 'The title should be between 10 and 200 characters.';
        }
        if (mb_strlen($body) < 100) {
            $errors[] = 'The article body should be at least 100 characters.';
        }
        if (mb_strlen($excerpt) > 300) {
            $errors[] = 'Keep the excerpt under 300 characters.';
        }

        $existingCover = $article['cover'] ?? null;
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
        $article['cover'] = $cover;

        if (!$errors) {
            if ($excerpt === '') {
                $excerpt = excerpt_text($body, 280);
            }

            // Older databases may not have all optional columns yet. Only write
            // the columns that actually exist so publishing never 500s.
            $columns = table_columns(db(), 'articles');
            $values = [
                'title'   => mb_substr($title, 0, 200),
                'excerpt' => mb_substr($excerpt, 0, 300),
                'body'    => $body,
                'cover'   => $cover,
                'status'  => $status,
            ];
            if (in_array('takeaways', $columns, true)) {
                $values['takeaways'] = $takeaways;
            }
            if (in_array('published_at', $columns, true) && $status === 'published'
                && empty($article['published_at'])) {
                $values['published_at'] = date('Y-m-d H:i:s');
            }

            if ($editing) {
                $set = [];
                $params = [];
                foreach ($values as $column => $value) {
                    $set[] = '`' . $column . '` = ?';
                    $params[] = $value;
                }
                if (in_array('updated_at', $columns, true)) {
                    $set[] = '`updated_at` = NOW()';
                }
                $params[] = (int) $article['id'];
                db()->prepare('UPDATE articles SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($params);
                flash('success', 'Article updated.');
            } else {
                $values['user_id'] = (int) $user['id'];
                $values['slug'] = unique_slug(db(), 'articles', $title);
                $names = array_keys($values);
                $quoted = array_map(static fn ($column) => '`' . $column . '`', $names);
                $sql = 'INSERT INTO articles (' . implode(', ', $quoted) . ') VALUES ('
                    . implode(', ', array_fill(0, count($names), '?')) . ')';
                db()->prepare($sql)->execute(array_values($values));
                flash('success', 'Article published — it may appear on the homepage.');
            }
            redirect('/dashboard/articles');
        }
    }

    dash_view('dashboard/article-form', [
        '_context' => [$user, $profile],
        'dashTitle' => $editing ? 'Edit article' : 'Write an article',
        'dashSubtitle' => 'Share what you know with clients and other VAs.',
        'activeNav' => 'articles',
        'article' => $article,
        'errors' => $errors,
        'isEdit' => $editing,
    ]);
}

function va_article_delete(string $id): void
{
    [, $profile] = dash_context();
    $stmt = db()->prepare('SELECT * FROM articles WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([(int) $id, (int) $profile['user_id']]);
    $article = $stmt->fetch();
    if (!$article) {
        not_found();
    }

    delete_upload($article['cover']);
    db()->prepare('DELETE FROM articles WHERE id = ?')->execute([$article['id']]);

    flash('success', 'Article deleted.');
    redirect('/dashboard/articles');
}

/* =========================================================================
 | Appreciation rewards (admin-awarded, shown to VA)
 * ====================================================================== */

function va_rewards(): void
{
    [$user, $profile] = dash_context();

    $stmt = db()->prepare(
        "SELECT r.*, a.name AS awarded_by_name
         FROM va_rewards r
         LEFT JOIN users a ON a.id = r.created_by
         WHERE r.user_id = ?
         ORDER BY r.created_at DESC"
    );
    $stmt->execute([(int) $user['id']]);
    $rewards = $stmt->fetchAll();

    $total = 0.0;
    $paid = 0.0;
    foreach ($rewards as $reward) {
        $amount = (float) $reward['amount'];
        $total += $amount;
        if ($reward['status'] === 'paid') {
            $paid += $amount;
        }
    }

    dash_view('dashboard/rewards', [
        '_context' => [$user, $profile],
        'dashTitle' => 'Appreciation rewards',
        'dashSubtitle' => 'Thank-you rewards from the Talabalita team.',
        'activeNav' => 'rewards',
        'rewards' => $rewards,
        'total' => $total,
        'paid' => $paid,
    ]);
}

function va_reward_reply(string $id): void
{
    [$user] = dash_context();
    $rewardId = (int) $id;
    $reply = trim((string) post('reply'));

    if ($reply === '' || mb_strlen($reply) > 2000) {
        flash('error', 'Write a reply under 2,000 characters.');
        redirect('/dashboard/rewards');
    }

    $stmt = db()->prepare('UPDATE va_rewards SET va_reply = ?, replied_at = NOW() WHERE id = ? AND user_id = ?');
    $stmt->execute([mb_substr($reply, 0, 2000), $rewardId, (int) $user['id']]);

    if ($stmt->rowCount() === 0) {
        flash('error', 'That reward could not be found.');
    } else {
        flash('success', 'Your reply was sent to the admin.');
    }

    redirect('/dashboard/rewards');
}

/* =========================================================================
 | Notifications
 * ====================================================================== */

function va_notifications_read(): void
{
    [$user] = dash_context();
    db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0')
        ->execute([(int) $user['id']]);
    flash('success', 'All notifications marked as read.');
    redirect_back('/dashboard');
}

function va_notification_open(string $id): void
{
    [$user] = dash_context();
    $stmt = db()->prepare('SELECT * FROM notifications WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([(int) $id, (int) $user['id']]);
    $notification = $stmt->fetch();

    if (!$notification) {
        not_found();
    }

    db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ?')->execute([(int) $notification['id']]);

    $to = (string) ($_GET['to'] ?? '/dashboard');
    if ($to === '' || !str_starts_with($to, '/') || str_starts_with($to, '//')) {
        $to = '/dashboard';
    }
    redirect($to);
}

/* =========================================================================
 | Submit for review / preview
 * ====================================================================== */

function va_submit(): void
{
    [, $profile] = dash_context();

    if ($profile['status'] === 'approved') {
        flash('info', 'Your profile is already approved and live.');
        redirect('/dashboard');
    }
    if ($profile['status'] === 'pending') {
        flash('info', 'Your profile is already in review.');
        redirect('/dashboard');
    }

    $completeness = dash_completeness($profile);
    if ($completeness['percent'] < 50) {
        flash('error', 'Your profile needs to be at least 50% complete before review. You are at ' . $completeness['percent'] . '%.');
        redirect('/dashboard');
    }

    db()->prepare("UPDATE va_profiles SET status = 'pending', rejection_note = NULL WHERE id = ?")
        ->execute([$profile['id']]);

    flash('success', 'Application submitted for review. We will contact you if we need more information.');
    redirect('/dashboard');
}

function va_preview(): void
{
    dash_context();
    redirect('/dashboard/profile');
}
