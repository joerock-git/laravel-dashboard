<?php

namespace App\Http\Controllers;

use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

/** หน้าบทบาทและสิทธิ์อยู่ใน RoleController */
class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('User/Index', [
            'users' => User::with('department:id,name', 'roles:id,name,display_name')->orderBy('id')->get(),
        ]);
    }
}
