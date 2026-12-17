<?php
require_once __DIR__ . '/functions.php';

$_SESSION = [];
session_destroy();
session_start();
flash('success', 'You have logged out.');
go('/index.php');