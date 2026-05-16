<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        // Ищем курсы, где user_id строго совпадает с ID текущего пользователя
        $courses = \App\Models\Course::where('user_id', $request->user()->id)->get();
        
        return response()->json($courses);
    }

    public function updateProgress(Request $request, $id)
    {
        if ($request->user()->role !== 'teacher' && $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Нет доступа'], 403);
    }

        // Находим курс по ID
        $course = \App\Models\Course::find($id);
        if (!$course) {
            return response()->json(['message' => 'Курс не найден'], 404);
        }

        // Обновляем процент прогресса
        $course->progress_percentage = $request->input('progress_percentage');
        $course->save();

        return response()->json(['message' => 'Прогресс обновлен', 'course' => $course]);
    }

    public function getByStudent(Request $request, $studentId)
    {
        if ($request->user()->role !== 'teacher') return response()->json(['message' => 'Нет доступа'], 403);
        
        $courses = \App\Models\Course::where('user_id', $studentId)->get();
        return response()->json($courses);
    }

    // Создать новый курс
    public function store(Request $request)
    {
        if ($request->user()->role !== 'teacher') return response()->json(['message' => 'Нет доступа'], 403);

        $course = new \App\Models\Course();
        $course->title = $request->input('title');
        $course->user_id = $request->input('user_id');
        $course->progress_percentage = 0; // Начинаем с нуля
        $course->save();

        return response()->json($course);
    }

    // Удалить курс
    public function destroy(Request $request, $id)
    {
        if ($request->user()->role !== 'teacher' && $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Нет доступа'], 403);
        }
        
        \App\Models\Course::destroy($id);
        return response()->json(['message' => 'Курс удален']);
    }
}