<?php

namespace App\Notifications;

use App\Models\SaleInquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class SaleInquiryReceived extends Notification
{
    use Queueable;

    public function __construct(public SaleInquiry $inquiry) {}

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
        $product = $this->inquiry->listing->product;

        return [
            'message' => "{$this->inquiry->user->name} is interested in buying {$product->name}",
            'excerpt' => Str::limit($this->inquiry->message, 120),
            'url' => route('launch.hub', $product).'#sell',
            'image' => $product->logoUrl(),
        ];
    }
}
