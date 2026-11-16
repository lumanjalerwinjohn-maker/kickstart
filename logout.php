<?php
// Root router for logout page
$queryString = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
header("Location: frontend/logout.php" . $queryString);
exit();

