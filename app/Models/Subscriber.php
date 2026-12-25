<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

class Subscriber extends Model
{
    protected $fillable = ['email', 'source', 'unsubscribed_at'];

    protected function casts(): array
    {
        return ['unsubscribed_at' => 'datetime', 'newsletter_sent_at' => 'datetime'];
    }

    public function unsubscribeUrl(): string
    {
        return URL::signedRoute('newsletter.unsubscribe', ['subscriber' => $this->id]);
    }

    /** Add someone, or bring them back if they had unsubscribed. */
    public static function join(string $email, ?string $source = null): self
    {
        return self::updateOrCreate(['email' => mb_strtolower($email)], ['source' => $source, 'unsubscribed_at' => null]);
    }
}
