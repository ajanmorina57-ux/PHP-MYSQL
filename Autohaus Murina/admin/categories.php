<?php
require __DIR__ . '/../includes/bootstrap.php';

require_admin();
$table = 'vehicle_categories';
$itemLabel = 'category';
$listTitle = 'Manage vehicle categories';
$page = 'admin/categories.php';
$nameLimit = 50;
$inUseMessage = 'This category is still used by a vehicle. Change the vehicle category first.';
require __DIR__ . '/../includes/manage-names.php';
