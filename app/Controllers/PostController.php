<?php
namespace App\Controllers;

use App\Models\Post;

class PostController extends Controller {

    public function index() {
        $postModel = new Post();
        $posts = $postModel->all();

        $this->render('home', [
            'posts' => $posts
        ]);
    }

    public function create() {
        $this->render('post-create');
    }

    public function store() {
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');

        if ($title === '' || $content === '') {
            $this->render('post-create', [
                'error' => 'Please provide both a title and content.'
            ]);
            return;
        }

        $postModel = new Post();
        $postModel->create([
            'title' => $title,
            'content' => $content,
            'created_at' => date('Y-m-d H:i:s')
        ]);

        header('Location: /ITE03_MVC/home');
        exit;
    }
}