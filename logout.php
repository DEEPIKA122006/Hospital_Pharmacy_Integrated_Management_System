<?php
// logout.php
session_start();
session_unset();
session_destroy();
header("Location: /A2D2/login.php");
exit;
