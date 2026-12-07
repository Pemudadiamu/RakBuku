<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\BadgeService;
use Illuminate\Http\Request;

class BadgeController extends Controller
{
    public function __construct(private readonly BadgeService $badges)
    {
    }

    public function index()
    {
        return view('admin.badges.index', [
            'users' => User::with('badges')->orderByDesc('is_admin')->orderBy('name')->paginate(20),
            'specialBadges' => BadgeService::grantableSpecialDefinitions(),
        ]);
    }

    public function grant(Request $request)
    {
        $grantableKeys = array_keys(BadgeService::grantableSpecialDefinitions());

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'badge_key' => ['required', 'in:'.implode(',', $grantableKeys)],
        ]);

        $target = User::findOrFail($validated['user_id']);
        $this->badges->grantSpecial($target, $validated['badge_key']);

        $badgeName = BadgeService::definitions()[$validated['badge_key']]['name'] ?? $validated['badge_key'];

        return back()->with('status', 'Lencana khusus "'.$badgeName.'" berhasil diberikan ke '.$target->name.'.');
    }

    public function revoke(Request $request)
    {
        $grantableKeys = array_keys(BadgeService::grantableSpecialDefinitions());

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'badge_key' => ['required', 'in:'.implode(',', $grantableKeys)],
        ]);

        $target = User::findOrFail($validated['user_id']);
        $this->badges->revokeSpecial($target, $validated['badge_key']);

        return back()->with('status', 'Lencana khusus berhasil dicabut dari '.$target->name.'.');
    }
}
