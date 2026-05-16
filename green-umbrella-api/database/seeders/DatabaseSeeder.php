<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Создаем тестовые курсы
        \App\Models\Course::create([
            'title' => 'React 19 Architecture',
            'progress_percentage' => 85
        ]);

        \App\Models\Course::create([
            'title' => 'Laravel API REST',
            'progress_percentage' => 30
        ]);

        // Создаем тестовую домашку 
        // Важно: 'user_id' => 1 сработает, если твой аккаунт зарегистрировался первым.
        \App\Models\Homework::create([
            'user_id' => 1, 
            'title' => 'JWT Auth',
            'subject' => 'Backend',
            'repo_link' => 'https://github.com/test/repo',
            'status' => 'todo',
            'score' => null
        ]);
    }
}
