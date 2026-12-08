<?php
require 'includes/init.php';
redirect(empty($_SESSION['user_id']) ? 'login.php' : $_SESSION['role'] . '/dashboard.php');
