<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LocalBook;
use App\Services\BadgeService;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class SubmissionController extends Controller
{
    public function __construct(
        private readonly BadgeService $badges,
        private readonly NotificationService $notifications,
    ) {
    }

    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');
        if (! in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
            $status = 'pending';
        }

        $submissions = LocalBook::with(['category', 'creator'])
            ->when($status !== 'all', fn ($q) => $q->where('submission_status', $status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.submissions.index', [
            'submissions' => $submissions,
            'status' => $status,
            'pendingCount' => LocalBook::where('submission_status', 'pending')->count(),
        ]);
    }

    public function approve(LocalBook $localBook)
    {
        $localBook->update([
            'submission_status' => 'approved',
            'rejection_reason' => null,
            'is_published' => true,
            'rights_confirmed_at' => $localBook->rights_confirmed_at ?? now(),
        ]);

        if ($localBook->creator) {
            $this->notifications->notify(
                $localBook->creator,
                'submission_approved',
                'Karyamu disetujui & terbit!',
                'Buku "'.$localBook->title.'" telah lolos validasi Admin dan sekarang bisa dibaca semua orang.',
                route('books.local.show', $localBook)
            );
            $this->badges->syncFor($localBook->creator);
        }

        return back()->with('status', 'Buku "'.$localBook->title.'" berhasil disetujui dan diterbitkan.');
    }

    public function reject(Request $request, LocalBook $localBook)
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'rejection_reason.required' => 'Tuliskan alasan penolakan atau catatan revisi untuk pengunggah.',
        ]);

        $localBook->update([
            'submission_status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
            'is_published' => false,
        ]);

        if ($localBook->creator) {
            $this->notifications->notify(
                $localBook->creator,
                'submission_rejected',
                'Kiriman bukumu perlu revisi',
                'Buku "'.$localBook->title.'" ditolak Admin dengan catatan: '.$validated['rejection_reason'],
                route('submissions.index')
            );
        }

        return back()->with('status', 'Kiriman "'.$localBook->title.'" ditolak dengan catatan revisi.');
    }
}
