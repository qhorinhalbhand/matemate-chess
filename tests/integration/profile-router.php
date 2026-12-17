<?php
// The built-in PHP server needs a consistent front controller for Joomla SEF paths.
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $_SERVER['DOCUMENT_ROOT'].'/index.php';
require $_SERVER['SCRIPT_FILENAME'];
