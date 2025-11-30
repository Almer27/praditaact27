<?php
require "auth.php";
require "config.php";

$user_id   = $_SESSION['user_id'];
$fullname  = trim($_POST['fullname']);
$username  = trim($_POST['username']);
$email     = trim($_POST['email']);

$stmt = $pdo->prepare("
    UPDATE users 
    SET fullname = :fullname,
        username = :username,
        email = :email
    WHERE id = :id
");

$stmt->execute([
    'fullname' => $fullname,
    'username' => $username,
    'email'    => $email,
    'id'       => $user_id
]);

$_SESSION['fullname'] = $fullname;

header("Location: profile.php");
exit;
