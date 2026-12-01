<?php

namespace App\Http\Controllers;

use App\Models\User;

class UserController extends Controller
{
    public function index()
    {
        return User::select('id', 'name', 'email')->paginate(10);
    }

    public function show(User $user)
    {
        return response()->json(
            $user->only(['id', 'name', 'email'])
        );
    }
}
