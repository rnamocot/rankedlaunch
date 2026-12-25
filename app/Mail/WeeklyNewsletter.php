<?php

namespace App\Mail;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class WeeklyNewsletter extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array{monday: Carbon, launches: Collection<int, Product>, total: int, votes: int, guide: array<string, mixed>|null, recapUrl: string|null, upcoming: int}  $issue
     */
    public function __construct(public array $issue, public string $unsubscribeUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine());
    }

    /** One-click unsubscribe (RFC 8058), which Gmail and Yahoo expect on newsletters. */
    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->unsubscribeUrl.'>, <mailto:'.config('rankedlaunch.contact_email').'?subject=unsubscribe>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.newsletter', text: 'emails.newsletter-text', with: $this->issue + [
            'subjectLine' => $this->subjectLine(),
            'week' => $this->issue['monday']->copy()->subWeek()->format('M j').' to '.$this->issue['monday']->copy()->subDay()->format('M j'),
        ]);
    }

    private function subjectLine(): string
    {
        $names = $this->issue['launches']->take(2)->map(fn (Product $product) => Str::limit($product->name, 28))->implode(', ');
        $more = $this->issue['launches']->count() - 2;

        return $names === '' ? 'This week on RankedLaunch' : $names.($more > 0 ? " and {$more} more ".Str::plural('launch', $more) : '');
    }
}
