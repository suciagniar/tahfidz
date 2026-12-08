<?php
session_start();
$_SESSION = [];
session_destroy();
require 'koneksi.php';
header('Location: ' . BASE_URL . 'login.php');
