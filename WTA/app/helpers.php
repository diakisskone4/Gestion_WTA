<?php
// app/helpers.php


function e($str) {
return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}


function flash_get() {
if (!empty($_SESSION['flash'])) {
$f = $_SESSION['flash'];
unset($_SESSION['flash']);
return $f;
}
return null;
}


function flash_set($type, $message) {
$_SESSION['flash'] = ['type' => $type, 'message' => $message];
}