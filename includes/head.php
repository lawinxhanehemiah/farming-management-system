<?php
/**
 * includes/head.php
 * Common <head> section — include at top of every page BEFORE <body>
 * Set $pageTitle before including, e.g.: $pageTitle = 'Cattle Register';
 */
$pageTitle = $pageTitle ?? 'M&M Agriventures';
?>
<!DOCTYPE html>
<html lang="sw">
<head>
<meta charset="UTF-8">
<meta http-equiv="x-ua-compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?> — <?= defined('FARM_NAME') ? htmlspecialchars(FARM_NAME) : 'M&M Agriventures' ?></title>

<!-- Favicon -->
<link rel="shortcut icon" type="image/x-icon" href="assets/images/favicon.ico">

<!-- Bootstrap 5 CSS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css">

<!-- Farm System CSS -->
<link rel="stylesheet" href="assets/css/style.css">
</head>
