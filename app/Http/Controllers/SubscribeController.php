<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use Illuminate\Http\Request;

class SubscribeController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'source' => ['nullable', 'string', 'max:40'],
            'website' => ['prohibited'], // honeypot: bots fill hidden fields
        ]);

        Subscriber::join($data['email'], $data['source'] ?? null);

        return back()->with('subscribed', true)->withFragment('newsletter');
    }
}
