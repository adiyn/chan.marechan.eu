<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/pdo.php';
require_once __DIR__ . '/filter.php';

$pdo = get_db();

$page_name = '';
$forum = '';
$showHeader = true;
$view = null;
