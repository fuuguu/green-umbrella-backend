<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Homework extends Model
{
    protected $fillable = ['user_id', 'title', 'subject', 'repo_link', 'status', 'score'];

    // Указываем, что домашка принадлежит пользователю
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}