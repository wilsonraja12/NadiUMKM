<?php
$view = $_GET['view'] ?? '';
$section = $_GET['section'] ?? '';
$filter = $_GET['status'] ?? '';
$kind = $_GET['type'] ?? '';
$assessment = $_GET['assessment'] ?? '';

$route = 'team';
if ($view === 'login' || $view === 'register') {
    $route = $view . '/karyawan';
} elseif ($view === 'admin') {
    $route = 'team/admin';
} elseif (is_string($assessment) && ctype_digit($assessment)) {
    $route = 'team/overview/' . $assessment;
} elseif (in_array($section, ['overview', 'reports', 'members', 'schedule', 'profile', 'new'], true)) {
    $route .= '/' . $section;
    if ($section === 'reports' && in_array($filter, ['all', 'new', 'working', 'closed'], true)) {
        $route .= '/' . $filter;
    } elseif ($section === 'new' && $kind === 'routine') {
        $route .= '/routine';
    }
}

header('Location: index.php#' . $route);
