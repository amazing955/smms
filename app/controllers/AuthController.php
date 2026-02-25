<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../models/User.php";
class AuthController{
    private $userModel;

    public function __construct(){
        $db = new Database();
        $this->userModel = new User($db->connect());
    }

    public function login($username, $password){
        $user = $this->userModel->login($username);

        if($user && password_verify($password, $user['password_hash'])){
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role_name'];

            header("Location: /smms/public/dashboard.php");
            exit;
        }else{
            return "Invalid login details";
        }
    }
}
?>