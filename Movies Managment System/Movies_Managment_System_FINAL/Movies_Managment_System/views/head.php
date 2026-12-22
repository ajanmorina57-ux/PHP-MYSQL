<?php
$appPath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$appPath = implode('/', array_map('rawurlencode', explode('/', $appPath)));
$stylesheetPath = $appPath . '/cinema.css';
$stylesheetVersion = filemtime(__DIR__ . '/../cinema.css');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#131313">
  <title><?php echo h($pageTitle); ?> | The Screenroom</title>
  <link rel="stylesheet" href="<?php echo h($stylesheetPath); ?>?v=<?php echo h($stylesheetVersion); ?>">
</head>
<body>
<a class="skip-link" href="#main-content">Skip to content</a>
