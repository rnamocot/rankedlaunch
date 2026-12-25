<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\LaunchEmail;
use App\Models\ActivityLog;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/** Preview every maker email with a real app, and send a test copy to yourself. */
class EmailController extends Controller
{
    /** @var array<string, array{0: string, 1: string}> type => [name, when it's sent] */
    public const TYPES = [
        'booked' => ['Booked', 'Right after a maker books a launch day.'],
        'approved' => ['Approved', 'When you approve a listing in Review.'],
        'rejected' => ['Rejected', 'When you reject a listing (includes your reason).'],
        'tomorrow' => ['Launching tomorrow', 'The day before launch, with a checklist.'],
        'live' => ['You’re live', 'On launch day, when the app goes live, with a ready-made post to share.'],
        'results' => ['Results', 'The day after launch: rank, upvotes, visits.'],
        'pro_offer' => ['Pro offer 1', '3 days after a Free launch: their numbers and a second launch week.'],
        'pro_offer_2' => ['Pro offer 2', '10 days after a Free launch: see where visitors come from.'],
        'pro_offer_3' => ['Pro offer 3', '24 days after a Free launch: the last one, short.'],
        'checkout_reminder' => ['Unfinished payment', 'About 3 hours after someone leaves checkout without paying. Sent once per app.'],
    ];

    public function index(Request $request): View
    {
        $type = array_key_exists((string) $request->query('type'), self::TYPES) ? (string) $request->query('type') : 'pro_offer';
        $products = Product::with('user')->whereNull('source')->whereNotNull('launch_date')->latest('launch_date')->limit(50)->get();
        $product = $products->firstWhere('id', (int) $request->query('product')) ?? $products->first();

        return view('admin.emails', [
            'types' => self::TYPES,
            'type' => $type,
            'products' => $products,
            'product' => $product,
            'subject' => $product ? (new LaunchEmail($product, $type))->envelope()->subject : null,
        ]);
    }

    /** The email's HTML, shown inside an iframe on the index page. */
    public function preview(Request $request, Product $product): Response
    {
        $type = $request->validate(['type' => ['required', Rule::in(array_keys(self::TYPES))]])['type'];

        return response((new LaunchEmail($product, $type))->forRecipient($request->user())->render());
    }

    public function test(Request $request, Product $product): RedirectResponse
    {
        $type = $request->validate(['type' => ['required', Rule::in(array_keys(self::TYPES))]])['type'];
        $email = $request->user()->deliverableEmail();

        if (! $email) {
            return back()->withErrors(['email' => 'Your account has no real email address to send to.']);
        }

        try {
            Mail::to($email)->send((new LaunchEmail($product, $type))->forRecipient($request->user()));
            ActivityLog::record('email', "Sent a test “{$type}” email to {$email}", $product, $request->user());
        } catch (Throwable $e) {
            Log::error('Test email failed', ['type' => $type, 'error' => $e->getMessage()]);

            return back()->withErrors(['email' => 'Sending failed: '.str($e->getMessage())->limit(140)]);
        }

        return back()->with('status', 'Test “'.self::TYPES[$type][0]."” email sent to {$email}.");
    }
}
