<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserBadge;

class BadgeService
{
    public function __construct(private readonly NotificationService $notifications)
    {
    }

    /**
     * Catalog of badges ordered by display priority (highest first).
     * Special badges are exclusive (auto for Admin or manually granted by Admin).
     * Pastel tokens strictly follow SKILL.md section 9 (text is always `ink`).
     */
    public static function definitions(): array
    {
        return [
            // ---------- Special / Exclusive Badges ----------
            'admin_official' => [
                'key' => 'admin_official',
                'name' => 'Admin',
                'description' => 'Lencana resmi pengelola utama platform RakBuku.',
                'bg' => 'bg-butter border-grape/40',
                'special' => true,
                'auto_admin' => true,
                'icon' => 'shield',
            ],
            'curator' => [
                'key' => 'curator',
                'name' => 'Kurator Resmi',
                'description' => 'Pengkurasi katalog dan moderator bacaan pilihan RakBuku.',
                'bg' => 'bg-lavender/70 border-grape/35',
                'special' => true,
                'auto_admin' => true,
                'icon' => 'star',
            ],
            'verified_author' => [
                'key' => 'verified_author',
                'name' => 'Penulis Terverifikasi',
                'description' => 'Lencana khusus dari Admin untuk penulis karya orisinal terverifikasi.',
                'bg' => 'bg-sage/65 border-sage',
                'special' => true,
                'auto_admin' => false,
                'icon' => 'check',
            ],
            'vip_reader' => [
                'key' => 'vip_reader',
                'name' => 'Pembaca VIP',
                'description' => 'Apresiasi khusus dari Admin untuk pembaca paling aktif di RakBuku.',
                'bg' => 'bg-coral/55 border-coral',
                'special' => true,
                'auto_admin' => false,
                'icon' => 'star',
            ],
            'pioneer' => [
                'key' => 'pioneer',
                'name' => 'Perintis RakBuku',
                'description' => 'Lencana eksklusif untuk anggota perintis komunitas RakBuku.',
                'bg' => 'bg-sky/60 border-sky',
                'special' => true,
                'auto_admin' => false,
                'icon' => 'star',
            ],

            // ---------- Activity / Milestone Badges ----------
            'contributor' => [
                'key' => 'contributor',
                'name' => 'Kontributor Karya',
                'description' => 'Memiliki karya buku atau naskah bacaan yang disetujui Admin.',
                'bg' => 'bg-lavender/45 border-lavender',
                'special' => false,
                'auto_admin' => false,
                'icon' => null,
            ],
            'bookworm' => [
                'key' => 'bookworm',
                'name' => 'Kutu Buku',
                'description' => 'Membaca minimal 5 judul buku atau melampaui progres baca mendalam.',
                'bg' => 'bg-sage/45 border-sage',
                'special' => false,
                'auto_admin' => false,
                'icon' => null,
            ],
            'community_voice' => [
                'key' => 'community_voice',
                'name' => 'Suara Komunitas',
                'description' => 'Aktif berdiskusi, berkomentar, atau memberi ulasan buku.',
                'bg' => 'bg-coral/40 border-coral',
                'special' => false,
                'auto_admin' => false,
                'icon' => null,
            ],
            'collector' => [
                'key' => 'collector',
                'name' => 'Kolektor Rak',
                'description' => 'Menyimpan minimal 5 buku di daftar favorit.',
                'bg' => 'bg-butter/45 border-butter/80',
                'special' => false,
                'auto_admin' => false,
                'icon' => null,
            ],
            'explorer' => [
                'key' => 'explorer',
                'name' => 'Penjelajah Bacaan',
                'description' => 'Membaca minimal 3 judul buku berbeda.',
                'bg' => 'bg-sky/45 border-sky',
                'special' => false,
                'auto_admin' => false,
                'icon' => null,
            ],
            'first_read' => [
                'key' => 'first_read',
                'name' => 'Pembaca Baru',
                'description' => 'Membuka dan membaca buku pertama di RakBuku.',
                'bg' => 'bg-sage/30 border-sage/70',
                'special' => false,
                'auto_admin' => false,
                'icon' => null,
            ],
        ];
    }

    /** Special badges that Admin can manually grant or revoke on any member. */
    public static function grantableSpecialDefinitions(): array
    {
        return array_filter(
            self::definitions(),
            fn (array $meta) => $meta['special'] && $meta['key'] !== 'admin_official'
        );
    }

    /** Grant a special badge to a user and send them a notification. */
    public function grantSpecial(User $user, string $badgeKey): bool
    {
        $grantable = self::grantableSpecialDefinitions();
        if (! isset($grantable[$badgeKey])) {
            return false;
        }

        $badge = UserBadge::firstOrCreate(
            ['user_id' => $user->id, 'badge_key' => $badgeKey],
            ['awarded_at' => now()]
        );

        if ($badge->wasRecentlyCreated) {
            $meta = $grantable[$badgeKey];
            $this->notifications->notify(
                $user,
                'badge_special',
                'Kamu mendapat lencana khusus: '.$meta['name'],
                'Admin memberikan lencana khusus "'.$meta['name'].'" untukmu. '.$meta['description'],
                route('library.index').'#lencana'
            );
        }

        return true;
    }

    /** Revoke a manually granted special badge from a user. */
    public function revokeSpecial(User $user, string $badgeKey): void
    {
        UserBadge::where('user_id', $user->id)
            ->where('badge_key', $badgeKey)
            ->delete();

        if ($user->featured_badge === $badgeKey) {
            $user->update(['featured_badge' => null]);
        }
    }

    /** Evaluate user's activity, unlock any newly earned badges, and notify them. */
    public function syncFor(User $user): array
    {
        $earned = [];

        if ($user->is_admin) {
            $earned[] = 'admin_official';
            $earned[] = 'curator';
        }

        $readCount = $user->readingHistories()->count();
        $deepRead = $user->readingHistories()->where('progress', '>=', 24000)->exists();
        if ($readCount >= 1) {
            $earned[] = 'first_read';
        }
        if ($readCount >= 3) {
            $earned[] = 'explorer';
        }
        if ($readCount >= 5 || ($readCount >= 2 && $deepRead)) {
            $earned[] = 'bookworm';
        }

        if ($user->favorites()->count() >= 5) {
            $earned[] = 'collector';
        }

        $hasCommunity = $user->communityPosts()->exists()
            || $user->communityComments()->exists()
            || $user->loungeMessages()->exists()
            || $user->bookReviews()->exists();
        if ($hasCommunity) {
            $earned[] = 'community_voice';
        }

        $hasApprovedWork = $user->localBooks()
            ->where('submission_status', 'approved')
            ->where('is_published', true)
            ->exists();
        if ($hasApprovedWork) {
            $earned[] = 'contributor';
        }

        $existing = $user->badges()->pluck('badge_key')->all();
        $newlyAwarded = array_values(array_diff($earned, $existing));
        $defs = self::definitions();

        foreach ($newlyAwarded as $key) {
            UserBadge::firstOrCreate(
                ['user_id' => $user->id, 'badge_key' => $key],
                ['awarded_at' => now()]
            );

            if (isset($defs[$key]) && ! $defs[$key]['auto_admin']) {
                $this->notifications->notify(
                    $user,
                    'badge_unlocked',
                    'Lencana baru terbuka: '.$defs[$key]['name'],
                    $defs[$key]['description'],
                    route('library.index').'#lencana'
                );
            }
        }

        return $newlyAwarded;
    }

    /** Return the single badge to show next to the user's name in Community/Reviews. */
    public function primaryBadgeFor(User $user): ?array
    {
        $defs = self::definitions();
        $owned = $user->relationLoaded('badges')
            ? $user->badges->pluck('badge_key')->all()
            : $user->badges()->pluck('badge_key')->all();

        if ($user->is_admin) {
            foreach (['admin_official', 'curator'] as $adminKey) {
                if (! in_array($adminKey, $owned, true)) {
                    $owned[] = $adminKey;
                }
            }
        }

        if ($user->featured_badge && in_array($user->featured_badge, $owned, true) && isset($defs[$user->featured_badge])) {
            return $defs[$user->featured_badge];
        }

        foreach ($defs as $key => $meta) {
            if (in_array($key, $owned, true)) {
                return $meta;
            }
        }

        return null;
    }

    /** Full list of all badges with unlocked state for a user's showcase. */
    public function showcaseFor(User $user): array
    {
        $ownedMap = $user->badges()->pluck('awarded_at', 'badge_key')->all();

        $list = [];
        foreach (self::definitions() as $key => $meta) {
            $unlocked = isset($ownedMap[$key]) || ($meta['auto_admin'] && $user->is_admin);
            $list[] = [
                ...$meta,
                'unlocked' => $unlocked,
                'awarded_at' => $ownedMap[$key] ?? null,
                'is_featured' => $user->featured_badge === $key,
            ];
        }

        return $list;
    }
}
