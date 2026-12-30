<?php
// Login check and a few small helpers. Every page starts with this.

require 'db.php';

session_name('HOSPITAL_DEMO');
session_start();

$me = $_SESSION['user'] ?? null;          // ['id' => 5, 'role' => 'staff', 'name' => 'Rumana Akter']

// only these roles may open the page
function only_for(...$roles)
{
    global $me;
    if (!$me) {
        go('login.php');
    }
    if (!in_array($me['role'], $roles)) {
        go('dashboard.php');
    }
}

// open another page, with a message to show there
function go($page, $message = '')
{
    if ($message) {
        $_SESSION['message'] = $message;
    }
    header('Location: ' . $page);
    exit;
}

// the green message from go(), and the red error of this page
function show_notes($error)
{
    if (!empty($_SESSION['message'])) {
        echo '<div class="note good">' . e($_SESSION['message']) . '</div>';
        unset($_SESSION['message']);
    }
    if ($error) {
        echo '<div class="note bad">' . e($error) . '</div>';
    }
}

// print text safely inside HTML
function e($text)
{
    return htmlspecialchars((string) $text);
}

// 'ready_for_discharge' -> 'ready for discharge'
function words($text)
{
    return str_replace('_', ' ', (string) $text);
}

// the choices of a drop-down: [value => label]
function options($choices, $picked = '')
{
    foreach ($choices as $value => $label) {
        $selected = (string) $value === (string) $picked ? 'selected' : '';
        echo '<option value="' . e($value) . "\" $selected>" . e($label) . '</option>';
    }
}
