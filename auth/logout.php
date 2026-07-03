<?php
session_start();
session_destroy();
header('Location: /ticketbj/index.php');
exit;
