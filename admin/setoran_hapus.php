<?php
require '../includes/init.php';
require_role('admin');
csrf_check();
$pdo->prepare("DELETE FROM setoran WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
flash('success', 'Setoran dihapus.');
redirect('admin/setoran.php');
