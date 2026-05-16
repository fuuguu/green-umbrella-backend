<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('homework', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // ID студента (связь с таблицей users)
            $table->string('title'); // Название задания (например, JWT Auth)
            $table->string('subject'); // Предмет (Backend / Frontend)
            $table->string('repo_link')->nullable(); // Ссылка на GitHub (сначала пустая)
            $table->enum('status', ['todo', 'submitted', 'graded'])->default('todo'); // Статус
            $table->integer('score')->nullable(); // Оценка
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('homework');
    }
};
