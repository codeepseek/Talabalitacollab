<?php
declare(strict_types=1);

function login_page(): void
{
    $user = current_user();
    if ($user) {
        redirect($user['role'] === 'admin' ? '/admin' : '/dashboard');
    }

    $oldEmail = $_SESSION['_login_email'] ?? '';
    unset($_SESSION['_login_email']);

    view('auth/login', [
        'pageTitle' => 'Team Portal Login | ' . APP_NAME,
        'metaDescription' => 'Log in to access your Talabalita team account.',
        'canonical' => app_url('/login'),
        'robots' => 'noindex, nofollow',
        'bodyClass' => 'page-auth',
        'oldEmail' => $oldEmail,
    ]);
}

function login_submit(): void
{
    $email    = strtolower(post('email'));
    $password = (string) post('password');
    $ip       = client_ip();

    if (login_blocked($ip)) {
        flash('error', 'Too many failed attempts. Please wait 15 minutes and try again.');
        redirect('/login');
    }

    if (!valid_email($email) || $password === '') {
        record_login_attempt($ip, $email, false);
        $_SESSION['_login_email'] = $email;
        flash('error', 'Email or password is incorrect.');
        redirect('/login');
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        record_login_attempt($ip, $email, false);
        $_SESSION['_login_email'] = $email;
        flash('error', 'Email or password is incorrect.');
        redirect('/login');
    }

    if ($user['status'] !== 'active') {
        record_login_attempt($ip, $email, false);
        flash('error', 'This account is not active. Please contact support.');
        redirect('/login');
    }

    record_login_attempt($ip, $email, true);

    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }

    login_user($user);
    flash('success', 'Welcome back, ' . explode(' ', $user['name'])[0] . '!');

    redirect($user['role'] === 'admin' ? '/admin' : '/dashboard');
}

function register_page(): void
{
    $user = current_user();
    if ($user) {
        redirect($user['role'] === 'admin' ? '/admin' : '/dashboard');
    }

    $old    = $_SESSION['_register_old'] ?? [];
    $errors = $_SESSION['_register_errors'] ?? [];
    unset($_SESSION['_register_old'], $_SESSION['_register_errors']);

    view('auth/register', [
        'pageTitle' => 'Apply to Join the Talabalita Team',
        'metaDescription' => 'Create a Talabalita team application profile and share your skills for consideration on future digital agency projects.',
        'canonical' => app_url('/register'),
        'robots' => 'noindex, nofollow',
        'bodyClass' => 'page-auth',
        'old' => $old,
        'errors' => $errors,
    ]);
}

function register_submit(): void
{
    $name     = post('name');
    $email    = strtolower(post('email'));
    $password = (string) post('password');
    $confirm  = (string) post('password_confirm');
    $terms    = post('terms');
    $honey    = post('website');

    $errors = [];

    if ($honey !== '') {
        $errors[] = 'Your registration could not be processed.';
    }
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $errors[] = 'Please enter your full name.';
    }
    if (!valid_email($email)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Your password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The passwords do not match.';
    }
    if ($terms !== '1') {
        $errors[] = 'Please agree to the Terms of Service and Privacy Policy.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with that email already exists. Try logging in instead.';
        }
    }

    if ($errors) {
        $_SESSION['_register_old'] = ['name' => $name, 'email' => $email];
        $_SESSION['_register_errors'] = $errors;
        redirect('/register');
    }

    db()->beginTransaction();
    try {
        $stmt = db()->prepare(
            'INSERT INTO users (name, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            mb_substr($name, 0, 120),
            mb_substr($email, 0, 190),
            password_hash($password, PASSWORD_DEFAULT),
            'va',
            'active',
        ]);
        $userId = (int) db()->lastInsertId();

        $slug = unique_slug(db(), 'va_profiles', $name);

        $stmt = db()->prepare(
            'INSERT INTO va_profiles
                (user_id, slug, headline, bio, city, testimonial_token, status, availability, english_level)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            $slug,
            'Filipino virtual assistant — add your headline',
            '',
            'Philippines',
            bin2hex(random_bytes(16)),
            'draft',
            'full_time',
            'fluent',
        ]);

        db()->commit();

        flash('success', 'Your account is ready. Log in to complete your profile and submit it for review.');
        redirect('/login');
    } catch (Throwable $e) {
        db()->rollBack();
        log_error($e);
        flash('error', 'We could not create your account. Please try again.');
        redirect('/register');
    }
}

function logout(): void
{
    logout_user();
    session_start();
    flash('success', 'You have been logged out.');
    redirect('/');
}
