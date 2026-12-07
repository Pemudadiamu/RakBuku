<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CommunityPost;
use App\Models\Favorite;
use App\Models\LocalBook;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'stats' => [
                'books' => LocalBook::count(),
                'published' => LocalBook::publiclyVisible()->count(),
                'pending' => LocalBook::where('submission_status', 'pending')->count(),
                'categories' => Category::count(),
                'users' => User::count(),
                'community' => CommunityPost::count(),
                'favorites' => Favorite::count(),
            ],
            'pendingSubmissions' => LocalBook::with(['category', 'creator'])
                ->where('submission_status', 'pending')
                ->latest()
                ->limit(5)
                ->get(),
            'recentBooks' => LocalBook::with('category')->latest()->limit(5)->get(),
        ]);
    }
}
