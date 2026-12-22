<?php
require __DIR__ . '/../includes/bootstrap.php';

require_admin();
$table = 'brands';
$itemLabel = 'manufacturer';
$listTitle = 'Manage manufacturers';
$page = 'admin/brands.php';
$nameLimit = 100;
$inUseMessage = 'This manufacturer still has car models. Remove or move those models first.';
require __DIR__ . '/../includes/manage-names.php';
