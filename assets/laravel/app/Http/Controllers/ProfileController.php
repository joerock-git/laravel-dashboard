<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Profile/Show');
    }

    public function updateTheme(Request $request)
    {
        $data = $request->validate(['theme' => ['required', 'in:light,dark']]);
        $request->user()->update($data);

        return back();
    }
}
