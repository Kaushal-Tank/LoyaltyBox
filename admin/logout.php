<?php
require_once '../includes/auth.php';
start_admin_session();
session_unset();
session_destroy();
redirect('login.php');
