<?php

namespace App\Services;

use App\Models\ChatMessage;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Red count badges for the admin sidebar.
 *
 * "Products" counts what still needs a decision (waiting for review). The other sections count
 * what arrived since this admin last opened that section; first-time admins see the last 7 days.
 */
class AdminBadges
{
    /** Route name pattern that marks a section as seen when opened. */
    public const SECTIONS = [
        'auto_approved' => 'admin.auto-approved',
        'users' => 'admin.users.index',
        'payments' => 'admin.payments',
        'subscribers' => 'admin.subscribers.index',
        'chat' => 'admin.chat',
    ];

    /**
     * @return array{products: int, auto_approved: int, drafts: int, awaiting_payment: int, users: int, payments: int, subscribers: int, chat: int}
     */
    public function for(User $admin): array
    {
        $statusCounts = Product::whereIn('status', ['pending', 'draft', 'awaiting_payment'])
            ->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');

        return [
            'products' => (int) ($statusCounts['pending'] ?? 0),
            'auto_approved' => Product::where('status', 'approved')->where('auto_approved_at', '>', $this->seenAt($admin, 'auto_approved'))->count(),
            'drafts' => (int) ($statusCounts['draft'] ?? 0),
            'awaiting_payment' => (int) ($statusCounts['awaiting_payment'] ?? 0),
            'users' => User::where('created_at', '>', $this->seenAt($admin, 'users'))->count(),
            'payments' => Payment::where('status', 'paid')->where('created_at', '>', $this->seenAt($admin, 'payments'))->count(),
            'subscribers' => Subscriber::whereNull('unsubscribed_at')->where('created_at', '>', $this->seenAt($admin, 'subscribers'))->count(),
            'chat' => ChatMessage::where('created_at', '>', $this->seenAt($admin, 'chat'))->count(),
        ];
    }

    /** Record that the admin opened a section just now. */
    public function markSeen(User $admin, string $section): void
    {
        $seen = $admin->admin_seen ?? [];
        $seen[$section] = now()->toIso8601String();

        $admin->forceFill(['admin_seen' => $seen])->saveQuietly();
    }

    private function seenAt(User $admin, string $section): Carbon
    {
        $value = $admin->admin_seen[$section] ?? null;

        return $value ? Carbon::parse($value) : now()->subDays(7);
    }
}
