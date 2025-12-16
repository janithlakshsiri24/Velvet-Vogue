<?php
$password = 'JanithJr2005$#';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);
echo $hashed_password;
?>