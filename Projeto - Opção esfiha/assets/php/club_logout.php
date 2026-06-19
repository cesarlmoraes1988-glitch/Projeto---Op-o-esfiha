<?php
// Opção Club – Logout
session_start();
session_destroy();
header('Location: club_login.php');
exit;
