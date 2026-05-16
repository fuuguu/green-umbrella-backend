<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // Функция РЕГИСТРАЦИИ
    public function register(Request $request)
    {
        // 1. Проверяем, что прислал React (правильные ли данные)
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|unique:users',
            'password' => 'required|string|min:6',
            'role' => 'sometimes|string|in:student,teacher,admin' // role необязателен, по умолчанию будет student
        ]);

        // 2. Создаем пользователя в БД
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password), // Обязательно хешируем пароль!
            'role' => $request->role ?? 'student',
        ]);

        // 3. Создаем токен доступа
        $token = $user->createToken('auth_token')->plainTextToken;

        // 4. Отвечаем React-у
        return response()->json([
            'user' => $user,
            'token' => $token
        ]);
    }

    // Функция ВХОДА (Логин)
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        // Проверяем, есть ли юзер и совпадает ли пароль
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Неверный email или пароль'], 401);
        }

        // Выдаем новый токен
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token
        ]);
    }

    // Функция ВЫХОДА
    public function logout(Request $request)
    {
        // Удаляем текущий токен
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Успешный выход']);
    }
}