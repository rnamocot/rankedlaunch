<?php

namespace App\Mail;

use App\Models\SaleInquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/** A buyer's message to the maker of an app for sale. Replying goes straight to the buyer. */
class SaleInquiryEmail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public SaleInquiry $inquiry) {}

    public function envelope(): Envelope
    {
        $buyer = $this->inquiry->user;

        return new Envelope(
            replyTo: [new Address($buyer->email, $buyer->name)],
            subject: "Someone is interested in buying {$this->inquiry->listing->product->name}",
        );
    }

    public function content(): Content
    {
        $listing = $this->inquiry->listing;
        $product = $listing->product;
        $buyer = $this->inquiry->user;

        return new Content(view: 'emails.launch', text: 'emails.launch-text', with: [
            'product' => $product,
            'subject' => "Someone is interested in buying {$product->name}",
            'preheader' => Str::limit($this->inquiry->message, 90),
            'heading' => "{$buyer->name} wants to talk about {$product->name}",
            'lines' => [
                $this->inquiry->offer
                    ? 'Their offer: $'.number_format($this->inquiry->offer).'. Your price: $'.number_format($listing->price).'.'
                    : 'Your price: $'.number_format($listing->price).'.',
                "“{$this->inquiry->message}”",
                "Reply to this email to answer {$buyer->name} at {$buyer->email}.",
            ],
            'outro' => 'Stay safe: RankedLaunch doesn’t check buyers or handle payments. Use an escrow service, and don’t share code or passwords before you’re paid.',
            'cta' => ['See all messages', route('launch.hub', $product).'#sell'],
        ]);
    }
}
