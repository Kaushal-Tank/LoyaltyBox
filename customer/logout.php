<?php
require_once '../includes/auth.php';
start_customer_session();
session_unset();
session_destroy();
redirect('login.php');
