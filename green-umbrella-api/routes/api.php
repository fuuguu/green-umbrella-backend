<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;   
use App\Http\Controllers\HomeworkController; 

// ПУБЛИЧНЫЕ маршруты
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// ЗАКРЫТЫЕ маршруты (только с токеном)
Route::middleware('auth:sanctum')->group(function () {
    
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // МАРШРУТЫ ДЛЯ КУРСОВ И ДОМАШЕК
    Route::get('/courses', [CourseController::class, 'index']);
    Route::get('/homeworks', [HomeworkController::class, 'index']);
    Route::get('/prediction', function (\Illuminate\Http\Request $request) {
        $user = $request->user();

        // Прогноз нужен только студентам
        if ($user->role !== 'student') {
            return response()->json(null);
        }

        // Берем все домашки этого студента
        $homeworks = \App\Models\Homework::where('user_id', $user->id)->get();

        if ($homeworks->isEmpty()) {
            return response()->json(null); // Нет данных
        }

        $totalTasks = $homeworks->count();
        $gradedTasks = $homeworks->whereNotNull('score'); // Только проверенные
        $gradedCount = $gradedTasks->count();

        // Если работы сданы, но еще не проверены
        if ($gradedCount === 0) {
             $submittedCount = $homeworks->where('status', 'submitted')->count();
             if ($submittedCount > 0) {
                 return response()->json([
                    'successProbability' => 75,
                    'recommendation' => 'РАБОТЫ НА ПРОВЕРКЕ. ОЖИДАНИЕ РЕЗУЛЬТАТОВ CODE REVIEW.'
                 ]);
             }
             return response()->json(null);
        }

        // Наша математическая формула "ИИ"
        $avgScore = $gradedTasks->avg('score'); // Средний балл
        $completionRate = $gradedCount / $totalTasks; // Процент выполнения

        // Вероятность: 70% зависит от оценок, 30% от количества сданных работ
        $probability = ($avgScore * 0.7) + ($completionRate * 100 * 0.3);
        $probability = round($probability);

        // Подбираем рекомендацию
        if ($probability >= 85) {
            $rec = "ОТЛИЧНЫЙ ТЕМП. ВЫСОКАЯ ВЕРОЯТНОСТЬ УСПЕШНОГО ЗАВЕРШЕНИЯ. ТАК ДЕРЖАТЬ.";
        } elseif ($probability >= 60) {
            $rec = "СТАБИЛЬНЫЕ ПОКАЗАТЕЛИ. НЕ СНИЖАЙТЕ АКТИВНОСТЬ.";
        } else {
            $rec = "КРИТИЧЕСКИЙ УРОВЕНЬ ОТСТАВАНИЯ. ОБРАТИТЕ ВНИМАНИЕ НА ОЦЕНКИ.";
        }

        return response()->json([
            'successProbability' => min($probability, 99), // Не больше 99%
            'recommendation' => $rec
        ]);
    });
    Route::get('/students', function (\Illuminate\Http\Request $request) {
        if ($request->user()->role === 'teacher') {
            return response()->json(\App\Models\User::where('role', 'student')->get(['id', 'name']));
        }
        return response()->json([]);
    });
    Route::get('/courses/student/{studentId}', [\App\Http\Controllers\CourseController::class, 'getByStudent']);
    Route::get('/admin/users', [\App\Http\Controllers\AdminController::class, 'index']);
    Route::get('/admin/courses', [\App\Http\Controllers\AdminController::class, 'getAllCourses']);

    Route::patch('/homeworks/{id}/submit', [HomeworkController::class, 'submitLink']);
    Route::patch('/homeworks/{id}/review', [HomeworkController::class, 'review']);
    Route::patch('/courses/{id}', [\App\Http\Controllers\CourseController::class, 'updateProgress']);
    Route::patch('/admin/users/{id}', [\App\Http\Controllers\AdminController::class, 'update']);

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/homeworks', [\App\Http\Controllers\HomeworkController::class, 'store']);
    Route::post('/courses', [\App\Http\Controllers\CourseController::class, 'store']);
    Route::post('/admin/users', [\App\Http\Controllers\AdminController::class, 'store']);
    
    Route::delete('/courses/{id}', [\App\Http\Controllers\CourseController::class, 'destroy']);
    Route::delete('/admin/users/{id}', [\App\Http\Controllers\AdminController::class, 'destroy']);
});