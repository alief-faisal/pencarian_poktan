<?php
// Compatibility redirect: some links expect 'dashboard.php' while the real file is 'dahboard.php'
// This file preserves the query string and redirects to the existing file.
$qs = $_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '';
header('Location: dahboard.php' . $qs, true, 302);
exit;
