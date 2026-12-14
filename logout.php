<?php
require_once __DIR__ . '/config/app.php';

Auth::logout();
set_flash('success', 'Anda telah keluar (logout) dari sistem.');
redirect('login.php');
