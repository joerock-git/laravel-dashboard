<?php

namespace App\Http\Controllers;

use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('User/Index', [
            'users' => User::with('department:id,name', 'roles:id,name,display_name')->orderBy('id')->get(),
        ]);
    }

    public function roles(): Response
    {
        return Inertia::render('User/Roles', [
            'roles' => Role::with('permissions:id,name')->orderBy('id')->get(),
        ]);
    }
}
