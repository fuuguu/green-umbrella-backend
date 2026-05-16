<?php

namespace App\Http\Controllers;

use App\Models\Homework;
use Illuminate\Http\Request;

class HomeworkController extends Controller
{
    // Этот метод отдает все домашки (уже есть у тебя)
    public function index(Request $request)
    {
        $user = $request->user();

        // Если зашел УЧИТЕЛЬ:
        if ($user->role === 'teacher') {
            // Убрали букву 's' из названия таблицы homework
            $homeworks = Homework::select('homework.*', 'users.name as studentName')
                ->join('users', 'homework.user_id', '=', 'users.id')
                ->where('homework.status', 'submitted')
                ->get();
                
            return response()->json($homeworks);
        }

        // Если зашел СТУДЕНТ (старая логика):
        $homeworks = Homework::where('user_id', $user->id)->get();
        return response()->json($homeworks);
    }

    public function store(Request $request)
    {
        if ($request->user()->role !== 'teacher') {
            return response()->json(['message' => 'Нет доступа'], 403);
        }

        // Создаем новую запись в базе
        $homework = new Homework();
        $homework->title = $request->input('title');
        $homework->subject = $request->input('subject', 'Backend');
        $homework->user_id = $request->input('user_id');
        $homework->status = 'todo'; // Статус по умолчанию - "к выполнению"
        $homework->save();

        return response()->json(['message' => 'Задание назначено']);
    }

    // НОВЫЙ МЕТОД: Принимает ссылку и меняет статус
    public function submitLink(Request $request, $id)
    {
        // Находим конкретную домашку текущего студента
        $homework = Homework::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$homework) {
            return response()->json(['message' => 'Задание не найдено'], 404);
        }

        // Обновляем данные
        $homework->repo_link = $request->input('repo_link');
        $homework->status = 'submitted'; // Ставим статус "на проверке"
        $homework->save();

        return response()->json(['message' => 'Успешно отправлено', 'homework' => $homework]);
    }

    public function review(Request $request, $id)
    {
        if ($request->user()->role !== 'teacher') {
            return response()->json(['message' => 'Нет доступа'], 403);
        }

        $homework = Homework::find($id);

        if (!$homework) {
            return response()->json(['message' => 'Задание не найдено'], 404);
        }

        $decision = $request->input('decision'); 

        if ($decision === 'approved') {
            $homework->status = 'graded'; // Оставь здесь то слово, которое было в твоей миграции (done, graded и т.д.)
            
            // НОВОЕ: Берем оценку из запроса. Если вдруг не передали, ставим 100.
            $homework->score = $request->input('score', 100); 
        } else {
            $homework->status = 'todo';     
            $homework->repo_link = null;    
            $homework->score = null;
        }

        $homework->save();

        return response()->json(['message' => 'Работа проверена']);
    }
}