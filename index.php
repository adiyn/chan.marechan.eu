<?php
declare(strict_types=1);
session_start();
$page_name = 'HOME';
$_SESSION['logged_in'] = $_SESSION['logged_in'] ?? null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="src/style/style.css"/>
    <title>marechan - <?= $page_name ?> </title>
</head>

<?php if (!isset($_SESSION['logged_in']) || isset($_GET['logout'])) {
    require_once __DIR__ . '/join.php';
} else {
    require_once __DIR__ . '/forum_1.php';
} ?>

</html>
