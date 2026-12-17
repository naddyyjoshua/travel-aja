<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/helpers.php';

session_destroy();
redirect('loginpage/login.php');
