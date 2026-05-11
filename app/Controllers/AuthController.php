<?php

namespace App\Controllers;

use App\Models\User;

class AuthController extends Controller {
    protected $userModel;

    public function __construct() {
        $this->userModel = new User();
    }

    // Show the login form
    public function showLoginForm() {
        return $this->render('login');
    }

    // Process the login request
    public function login() {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        $user = $this->userModel->findByUsername($username);

        if ($user && password_verify($password, $user['password'])) {
            // Successful login!
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            header('Location: /ite3/home');
            exit;
        }

        // Failed login
        echo "Invalid username or password! <a href='/ite3/login'>Try again</a>";
    }

    // Logout the user
    public function logout() {
        session_destroy();
        header('Location: /ite3/home');
        exit;
    }
}
