<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** For a maker's followers, on launch day. In-app only, so following never fills an inbox. */
class MakerLaunched extends Notification
{
    use Queueable;

    public function __construct(public Product $product) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{message: string, excerpt: string, url: string, image: ?string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => "{$this->product->user->name} launched {$this->product->name}",
            'excerpt' => $this->product->tagline,
            'url' => route('product', $this->product),
            'image' => $this->product->logoUrl(),
        ];
    }
}
