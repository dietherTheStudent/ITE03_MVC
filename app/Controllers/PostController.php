<?php
namespace App\Controllers;

use App\Models\Post;

class PostController extends Controller { // Assuming you moved render() to a base Controller

    public function index() {
        $postModel = new Post();
        $posts = $postModel->all();

        $this->render('home', [
            'posts' => $posts
        ]);
    }
}