<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    private function isAdmin($user) {
        return $user && $user->role === 'admin';
    }

    // Получить всех пользователей
    public function index(Request $request) {
        if (!$this->isAdmin($request->user())) return response()->json(['message' => 'Доступ закрыт'], 403);
        return response()->json(User::all());
    }

    // НОВОЕ: Создать пользователя администратором
    public function store(Request $request) {
        if (!$this->isAdmin($request->user())) return response()->json(['message' => 'Доступ закрыт'], 403);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'role' => 'required|string|in:student,teacher,admin',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
        ]);

        return response()->json($user);
    }

    // Изменить роль или имя пользователя
    // Изменить любые данные пользователя администратором
    public function update(Request $request, $id) {
        if (!$this->isAdmin($request->user())) return response()->json(['message' => 'Доступ закрыт'], 403);

        $user = User::findOrFail($id);
        
        // 1. Обновляем имя, если оно передано
        if ($request->has('name')) $user->name = $request->input('name');
        
        // 2. Обновляем роль, если она передана
        if ($request->has('role')) $user->role = $request->input('role');

        // 3. Обновляем Email (проверяем уникальность только если email изменился)
        if ($request->has('email')) {
            if ($request->input('email') !== $user->email) {
                $request->validate([
                    'email' => 'required|string|email|max:255|unique:users,email'
                ]);
            }
            $user->email = $request->input('email');
        }

        // 4. Обновляем пароль (хэшируем его перед сохранением в базу)
        if ($request->has('password') && !empty($request->input('password'))) {
            $request->validate([
                'password' => 'required|string|min:6'
            ]);
            $user->password = \Illuminate\Support\Facades\Hash::make($request->input('password'));
        }
        
        $user->save();
        return response()->json($user);
    }

    // Удалить пользователя
    public function destroy(Request $request, $id) {
        if (!$this->isAdmin($request->user())) return response()->json(['message' => 'Доступ закрыт'], 403);

        User::destroy($id);
        return response()->json(['message' => 'Пользователь удален']);
    }

    // НОВОЕ: Получить ВСЕ курсы в системе с именами их владельцев
    public function getAllCourses(Request $request) {
        if (!$this->isAdmin($request->user())) return response()->json(['message' => 'Доступ закрыт'], 403);

        $courses = Course::select('courses.*', 'users.name as studentName')
            ->leftJoin('users', 'courses.user_id', '=', 'users.id')
            ->get();

        return response()->json($courses);
    }
}