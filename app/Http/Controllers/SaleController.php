<?php

namespace App\Http\Controllers;

use App\Mail\SaleInquiryEmail;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\SaleInquiry;
use App\Models\SaleListing;
use App\Notifications\SaleInquiryReceived;
use App\Services\ChatModerator;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/** Apps for sale: the public list, the maker's listing form, and messages from buyers. */
class SaleController extends Controller
{
    public const SORTS = ['new' => 'Newest', 'low' => 'Lowest price', 'high' => 'Highest price', 'revenue' => 'Most revenue'];

    public function index(Request $request): View
    {
        $sort = array_key_exists($request->query('sort'), self::SORTS) ? $request->query('sort') : 'new';

        $listings = SaleListing::open()->with('product.category', 'product.user')
            ->when($sort === 'low', fn ($query) => $query->orderBy('price'))
            ->when($sort === 'high', fn ($query) => $query->orderByDesc('price'))
            ->when($sort === 'revenue', fn ($query) => $query->orderByDesc('monthly_revenue'))
            ->latest()->latest('id')
            ->paginate(24)->withQueryString();

        return view('for-sale', ['listings' => $listings, 'sort' => $sort, 'sorts' => self::SORTS]);
    }

    /** Put an app up for sale, or change its listing. Saving again after a sale reopens it. */
    public function store(Request $request, Product $product, ChatModerator $moderator): RedirectResponse
    {
        $this->authorizeOwner($request, $product);
        abort_unless($product->canBeSold(), 403, 'Selling is for live Pro apps.');

        $data = $request->validateWithBag('sale', [
            'price' => ['required', 'integer', 'min:1', 'max:100000000'],
            'monthly_revenue' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'monthly_users' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'includes' => ['required', 'array', 'min:1'],
            'includes.*' => [Rule::in(array_keys(SaleListing::INCLUDES))],
            'notes' => ['required', 'string', 'min:40', 'max:2000', $this->cleanText($moderator)],
        ], [
            'includes.required' => 'Choose at least one thing the buyer gets.',
            'notes.min' => 'Tell buyers a bit more, at least 40 characters.',
        ]);

        $listing = SaleListing::updateOrCreate(['product_id' => $product->id], $data + ['sold_at' => null]);
        ActivityLog::record('submission', "{$product->name} ".($listing->wasRecentlyCreated ? 'was listed for sale' : 'sale listing updated')." at \${$listing->price}", $product, $request->user());

        return $this->backToHub($product, $listing->wasRecentlyCreated ? "{$product->name} is now listed for sale." : 'Sale listing saved.');
    }

    public function sold(Request $request, Product $product): RedirectResponse
    {
        $this->authorizeOwner($request, $product);
        $product->saleListing()->firstOrFail()->update(['sold_at' => now()]);
        ActivityLog::record('submission', "{$product->name} was marked as sold", $product, $request->user());

        return $this->backToHub($product, 'Marked as sold. Buyers can’t see the listing any more.');
    }

    /** Take the listing down. Buyers' messages go with it. */
    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $this->authorizeOwner($request, $product);
        $product->saleListing()->firstOrFail()->delete();
        ActivityLog::record('submission', "{$product->name} is no longer for sale", $product, $request->user());

        return $this->backToHub($product, "{$product->name} is no longer for sale.");
    }

    /** Behind sign-in, so guests come back to the message form after signing in. */
    public function contact(Product $product): RedirectResponse
    {
        return redirect()->to(route('product', $product).'#for-sale');
    }

    public function inquire(Request $request, Product $product, ChatModerator $moderator): RedirectResponse
    {
        $buyer = $request->user();
        $listing = SaleListing::open()->where('product_id', $product->id)->firstOrFail();
        abort_if($buyer->id === $product->user_id, 403);

        $back = redirect()->to(route('product', $product).'#for-sale');
        if (! $buyer->deliverableEmail()) {
            return $back->withErrors(['message' => 'Add your email in Account settings first, so the seller can reply.'], 'inquiry');
        }

        $data = $request->validateWithBag('inquiry', [
            'offer' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'message' => ['required', 'string', 'min:20', 'max:2000', $this->cleanText($moderator)],
        ]);

        if ($listing->inquiries()->where('user_id', $buyer->id)->where('created_at', '>=', now()->subDay())->exists()) {
            return $back->withErrors(['message' => 'You already messaged this seller today. They have your email and can reply.'], 'inquiry');
        }

        $inquiry = $listing->inquiries()->create($data + ['user_id' => $buyer->id]);
        $this->tellSeller($inquiry, $product);

        return $back->with('status', 'Message sent. The seller will reply to '.$buyer->email.'.');
    }

    /** The message is saved on the launch page and in notifications, so a failed email loses nothing. */
    private function tellSeller(SaleInquiry $inquiry, Product $product): void
    {
        $product->user?->notify(new SaleInquiryReceived($inquiry));

        if (! $email = $product->user?->deliverableEmail()) {
            return;
        }

        try {
            Mail::to($email)->send(new SaleInquiryEmail($inquiry));
            ActivityLog::record('email', "Sent “sale inquiry” email for {$product->name}", $product);
        } catch (Throwable $e) {
            Log::error('Sale inquiry email failed', ['inquiry' => $inquiry->id, 'error' => $e->getMessage()]);
            ActivityLog::record('email', "FAILED “sale inquiry” email for {$product->name}: ".str($e->getMessage())->limit(120), $product);
        }
    }

    private function cleanText(ChatModerator $moderator): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($moderator): void {
            if ($reason = $moderator->spamReason((string) $value)) {
                $fail($reason);
            }
        };
    }

    private function backToHub(Product $product, string $status): RedirectResponse
    {
        return redirect()->to(route('launch.hub', $product).'#sell')->with('status', $status);
    }

    private function authorizeOwner(Request $request, Product $product): void
    {
        abort_unless($request->user()->id === $product->user_id || $request->user()->is_admin, 403);
    }
}
