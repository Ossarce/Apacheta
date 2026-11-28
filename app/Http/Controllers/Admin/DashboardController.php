<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Entry;
use App\Models\Report;
use App\Models\Spot;
use App\Models\User;

// Panel /admin (superusuario): resumen del sitio y accesos a cada sección
class DashboardController extends Controller
{
    public function __invoke()
    {
        $stats = [
            'users' => User::count(),
            'spots' => Spot::count(),
            'entries' => Entry::count(),
            'comments' => Comment::count(),
            'reports' => Report::pendingSubjectsCount(),
        ];

        return view('admin.index', compact('stats'));
    }
}
