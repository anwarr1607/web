<?php
session_start();
session_destroy();
header("Location: /awayyy/index.php");
exit;
