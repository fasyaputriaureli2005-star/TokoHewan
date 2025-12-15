<?php
session_start();
session_destroy();
header('Location: /TokoHewan/index.php');
exit();
?>
