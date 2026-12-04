<?php
declare(strict_types=1);
session_start();

$_SESSION['logged_in'] = $_SESSION['logged_in'] ?? false;

if (!isset($_SESSION['logged_in']) || isset($_GET['logout'])) {
    require_once __DIR__ . '/join.php';
} else {
    require_once __DIR__ . '/forum_1.php';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="src/style/style.css"/>
    <title>marechan 
    <?php
        if ($page_name != '') { 
    ?>
    - <?php $page_name ?>
    <?php
        } else {
    ?>
    - home
    <?php } ?>
    </title>
</head>
