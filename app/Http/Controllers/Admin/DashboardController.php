<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\LocalBook;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'stats' => [
                'books' => LocalBook::count(),
                'published' => LocalBook::where('is_published', true)->count(),
                'categories' => \App\Models\Category::count(),
                'users' => User::count(),
                'favorites' => Favorite::count(),
            ],
            'recentBooks' => LocalBook::with('category')->latest()->limit(5)->get(),
        ]);
    }
}
