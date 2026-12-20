<?php
// Session, "remember me" cookie, role guards and helpers. Every page includes this first.
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Remember me: cookie holds the user id for 7 days. Restore the session from it when there is no session.
if (empty($_SESSION['user']) && !empty($_COOKIE['cinerent_uid'])) {
    $uid = (int) $_COOKIE['cinerent_uid'];
    $stmt = $conn->prepare('SELECT id, username, email, role FROM Users WHERE id = ?');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    if ($row = $stmt->get_result()->fetch_assoc()) {
        $_SESSION['user'] = ['id' => (int) $row['id'], 'username' => $row['username'], 'email' => $row['email'], 'role' => $row['role']];
    }
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Pages in admin/ need "../" in front of every link.
function base_url()
{
    return basename(dirname($_SERVER['SCRIPT_NAME'])) === 'admin' ? '../' : '';
}

function redirect($path)
{
    header('Location: ' . base_url() . $path);
    exit;
}

function current_user()
{
    return $_SESSION['user'] ?? null;
}

function set_flash($msg, $type = 'success')
{
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function get_flash()
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function login_user(array $row, bool $remember)
{
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int) $row['id'], 'username' => $row['username'], 'email' => $row['email'], 'role' => $row['role']];
    if ($remember) {
        setcookie('cinerent_uid', (string) $row['id'], ['expires' => time() + 7 * 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    } else {
        setcookie('cinerent_uid', '', ['expires' => time() - 3600, 'path' => '/']);
    }
}

function logout_user()
{
    $_SESSION = [];
    session_destroy();
    setcookie('cinerent_uid', '', ['expires' => time() - 3600, 'path' => '/']);
}

// Guards: each one redirects and stops the page when the role is wrong.
function require_guest()
{
    if (current_user()) {
        redirect('index.php');
    }
}

function require_member()
{
    $u = current_user();
    if (!$u) {
        set_flash('Please log in to continue.', 'error');
        redirect('login.php');
    }
    if ($u['role'] === 'admin') {
        redirect('index.php');
    }
}

function require_admin()
{
    $u = current_user();
    if (!$u) {
        set_flash('Please log in to continue.', 'error');
        redirect('login.php');
    }
    if ($u['role'] !== 'admin') {
        redirect('index.php');
    }
}

function require_login()
{
    if (!current_user()) {
        set_flash('Please log in to continue.', 'error');
        redirect('login.php');
    }
}

// Inline error helpers for forms.
function field_error($errors, $key)
{
    return isset($errors[$key]) ? '<div class="field-error">' . e($errors[$key]) . '</div>' : '';
}

function has_error($errors, $key)
{
    return isset($errors[$key]) ? ' has-error' : '';
}

// Shared rules for username / email / gender / date of birth (register and profile).
// $ownId excludes the user's own row from the uniqueness checks.
function validate_account_fields(array $in, $ownId = 0)
{
    global $conn;
    $errors = [];

    $username = trim($in['username'] ?? '');
    $len = mb_strlen($username);
    if ($username === '') {
        $errors['username'] = 'Username is required.';
    } elseif ($len < 4 || $len > 20) {
        $errors['username'] = 'Username must be 4–20 characters.';
    } else {
        $stmt = $conn->prepare('SELECT id FROM Users WHERE username = ? AND id <> ?');
        $stmt->bind_param('si', $username, $ownId);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            $errors['username'] = 'This username is already taken.';
        }
    }

    $email = strtolower(trim($in['email'] ?? ''));
    if ($email === '') {
        $errors['email'] = 'Email is required.';
    } elseif (!preg_match('/^[a-z0-9._%+-]+@gmail\.com$/', $email)) {
        $errors['email'] = 'Email must be a valid address ending with @gmail.com.';
    } else {
        $stmt = $conn->prepare('SELECT id FROM Users WHERE email = ? AND id <> ?');
        $stmt->bind_param('si', $email, $ownId);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            $errors['email'] = 'This email is already registered.';
        }
    }

    $gender = $in['gender'] ?? '';
    if ($gender !== 'Male' && $gender !== 'Female') {
        $errors['gender'] = 'Please select Male or Female.';
    }

    $dob = $in['dob'] ?? '';
    $date = DateTime::createFromFormat('Y-m-d', $dob);
    if ($dob === '') {
        $errors['dob'] = 'Date of birth is required.';
    } elseif (!$date || $date->format('Y-m-d') !== $dob) {
        $errors['dob'] = 'Please enter a valid date.';
    } elseif ($date >= new DateTime('today')) {
        $errors['dob'] = 'Date of birth must be in the past.';
    }

    return $errors;
}

// Poster image or the "No Image" tile from the screenshots.
function poster($film, $cls = 'poster')
{
    if (!empty($film['image'])) {
        return '<img class="' . $cls . '" src="' . base_url() . 'uploads/posters/' . e($film['image']) . '" alt="' . e($film['title']) . '">';
    }
    return '<div class="' . $cls . ' no-image"><span>No Image</span></div>';
}

// Available / low stock / out of stock label. Low = 3 or fewer copies.
function stock_badge($stock)
{
    $stock = (int) $stock;
    if ($stock <= 0) {
        return '<span class="stock out">&#10005; Out of stock</span>';
    }
    if ($stock <= 3) {
        return '<span class="stock low">&#9888; Low stock (' . $stock . ')</span>';
    }
    return '<span class="stock ok">&#10003; Available (' . $stock . ')</span>';
}
