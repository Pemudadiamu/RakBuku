<?php

namespace App\Http\Controllers;

use App\Services\BadgeService;
use Illuminate\Http\Request;

class LibraryController extends Controller
{
    public function __construct(private readonly BadgeService $badges)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $this->badges->syncFor($user);

        return view('library.index', [
            'continue' => $user->readingHistories()->with('localBook')->latest('last_read_at')->limit(4)->get(),
            'recentFavorites' => $user->favorites()->with('localBook')->latest()->limit(4)->get(),
            'submissionsCount' => $user->localBooks()->count(),
            'pendingSubmissionsCount' => $user->localBooks()->where('submission_status', 'pending')->count(),
            'badges' => $this->badges->showcaseFor($user),
            'primaryBadge' => $this->badges->primaryBadgeFor($user),
        ]);
    }

    public function favorites(Request $request)
    {
        return view('library.favorites', [
            'favorites' => $request->user()->favorites()->with('localBook')->latest()->paginate(12),
        ]);
    }

    public function bookmarks(Request $request)
    {
        return view('library.bookmarks', [
            'bookmarks' => $request->user()->bookmarks()->with('localBook')->latest()->paginate(20),
        ]);
    }

    public function history(Request $request)
    {
        return view('library.history', [
            'history' => $request->user()->readingHistories()->with('localBook')->latest('last_read_at')->paginate(12),
        ]);
    }

    public function setFeaturedBadge(Request $request)
    {
        $validated = $request->validate([
            'badge_key' => ['required', 'string', 'max:40'],
        ]);

        $user = $request->user();
        $owned = $user->badges()->pluck('badge_key')->all();
        if ($user->is_admin) {
            $owned[] = 'admin_official';
            $owned[] = 'curator';
        }

        abort_unless(in_array($validated['badge_key'], $owned, true), 403, 'Lencana ini belum kamu buka.');

        $user->update(['featured_badge' => $validated['badge_key']]);

        return back()->with('status', 'Lencana utama berhasil dipasang di sebelah namamu.');
    }
}
