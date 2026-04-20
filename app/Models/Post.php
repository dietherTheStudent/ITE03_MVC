<?php
namespace App\Models;

class Post extends Model {
    
    // Fetch all posts from the database
    public function all() {
        $stmt = $this->db->query("SELECT * FROM posts ORDER BY created_at DESC");
        return $stmt->fetchAll();
    }

    // Insert a new post record
    public function create(array $data) {
        $stmt = $this->db->prepare("INSERT INTO posts (title, content, created_at) VALUES (?, ?, ?)");
        return $stmt->execute([
            $data['title'], 
            $data['content'],
            $data['created_at']
        ]);
    }

    // Fetch a single post by its ID
    public function find($id) {
        $stmt = $this->db->prepare("SELECT * FROM posts WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
}