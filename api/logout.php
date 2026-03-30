<?php
require 'config.php';

session_destroy();
sendResponse(true, ['message' => 'Logged out successfully']);
?>
