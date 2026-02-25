<?php 
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedin(){
    return isset($_SESSION['user_id']);
}

function requireLogin(){
    if(!isLoggedin()){
        header("Location: /SUPER/public/login.php");
        exit;
    }
}

function requireVerifiedUser(){
    if(!isLoggedin() || ($_SESSION['verification_status'] ?? null) !== 'APPROVED'){
        die("Your account is pending manager verification. Please wait for approval.");
    }
}

function requireRole($role){
if($_SESSION['role'] !== $role) {
    die("Access denied");
}
}
?>