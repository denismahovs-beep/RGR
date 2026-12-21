<?php
require_once '/var/www/src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/index.php');
}

csrf_check();
unset($_SESSION['user']);
session_regenerate_id(true);
flash('ok', 'Ви вийшли з системи.');
redirect('/login.php');