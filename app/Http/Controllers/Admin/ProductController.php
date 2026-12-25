<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\LaunchEmail;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\MakerMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public const STATUSES = ['draft', 'awaiting_payment', 'pending', 'approved', 'rejected'];

    public function index(Request $request)
    {
        $status = $request->routeIs('admin.auto-approved') ? 'auto' : $request->query('status');
        $plan = $request->query('plan');
        $q = trim((string) $request->query('q'));

        $products = Product::with('user', 'category')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('url', 'like', "%{$q}%")->orWhere('tagline', 'like', "%{$q}%")))
            ->when($status === 'live', fn ($query) => $query->live())
            ->when($status === 'scheduled', fn ($query) => $query->where('status', 'approved')->whereDate('launch_date', '>', today()))
            ->when(in_array($status, self::STATUSES), fn ($query) => $query->where('status', $status))
            ->when($status === 'auto', fn ($query) => $query->where('status', 'approved')->whereNotNull('auto_approved_at')->orderByDesc('auto_approved_at'))
            ->when($plan, fn ($query) => $query->where('plan', $plan))
            ->when($status === 'pending', fn ($query) => $query->orderByRaw("plan = 'free'")->orderBy('launch_date'), fn ($query) => $query->latest())
            ->paginate(30)
            ->withQueryString();

        $counts = Product::selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('admin.products.index', compact('products', 'status', 'plan', 'q', 'counts'));
    }

    public function edit(Product $product)
    {
        $product->load('user', 'payments');

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => Category::orderBy('sort')->get(),
            'activity' => ActivityLog::where('product_id', $product->id)->latest('created_at')->limit(15)->get(),
            'newAccountVotes' => $product->votes()->whereHas('user', fn ($q) => $q->where('created_at', '>=', now()->subDay()))->count(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'slug' => ['required', 'alpha_dash', 'max:80', Rule::unique('products')->ignore($product->id)],
            'url' => ['required', 'url:http,https', 'max:255'],
            'tagline' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:5000'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'pricing_type' => ['required', Rule::in(array_keys(Product::PRICING_TYPES))],
            'plan' => ['required', Rule::in(array_keys(config('rankedlaunch.plans')))],
            'status' => ['required', Rule::in(self::STATUSES)],
            'launch_date' => ['nullable', 'date'],
            'featured_until' => ['nullable', 'date'],
            'is_dofollow' => ['boolean'],
            'rejection_reason' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
        ]);

        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('logos', 'public');
        } else {
            unset($data['logo']);
        }

        $data['is_dofollow'] = $request->boolean('is_dofollow');

        $product->fill($data);
        $changes = array_keys($product->getDirty());
        $product->save();

        if ($changes) {
            ActivityLog::record('moderation', "Admin edited {$product->name}: ".implode(', ', $changes), $product, $request->user());
        }

        return back()->with('status', 'Saved.');
    }

    public function approve(Request $request, Product $product, MakerMailer $mailer)
    {
        $wasApproved = $product->status === 'approved';
        $product->forceFill(['status' => 'approved', 'rejection_reason' => null, 'review_notes' => null, 'auto_approved_at' => null])->save();

        if (! $wasApproved) {
            ActivityLog::record('review', "{$product->name} approved", $product, $request->user());
            $mailer->send($product, 'approved');
        }

        return back()->with('status', "{$product->name} approved.");
    }

    public function reject(Request $request, Product $product, MakerMailer $mailer)
    {
        $product->forceFill([
            'auto_approved_at' => null,
            'status' => 'rejected',
            'rejection_reason' => $request->input('reason') ?: 'Does not meet our listing guidelines.',
        ])->save();

        ActivityLog::record('review', "{$product->name} rejected: {$product->rejection_reason}", $product, $request->user());
        $mailer->send($product, 'rejected');

        return back()->with('status', "{$product->name} rejected.");
    }

    public function feature(Request $request, Product $product)
    {
        $product->update(['featured_until' => $product->isFeatured() ? null : now()->addDays(7)]);
        ActivityLog::record('moderation', $product->isFeatured() ? "{$product->name} featured for 7 days" : "{$product->name} unfeatured", $product, $request->user());

        return back()->with('status', $product->isFeatured() ? "{$product->name} featured for 7 days." : "{$product->name} unfeatured.");
    }

    /** Add 7 featured days, counted from the current end date (or from now if it already ended). */
    public function extendFeature(Request $request, Product $product): RedirectResponse
    {
        $from = $product->isFeatured() ? $product->featured_until : now();
        $product->update(['featured_until' => $from->copy()->addDays(7)]);
        ActivityLog::record('moderation', "{$product->name} featured until {$product->featured_until->format('M j')}", $product, $request->user());

        return back()->with('status', "{$product->name} is featured until {$product->featured_until->format('M j, Y')}.");
    }

    /** Recalculate votes_count from the votes table (after removing fake votes). */
    public function recount(Product $product)
    {
        $product->update(['votes_count' => $product->votes()->count()]);

        return back()->with('status', "Votes recounted: {$product->votes_count}.");
    }

    public function email(Request $request, Product $product, MakerMailer $mailer)
    {
        $type = $request->validate(['type' => ['required', Rule::in(LaunchEmail::TYPES)]])['type'];

        return back()->with('status', $mailer->send($product->load('user'), $type) ? "“{$type}” email sent." : 'Email could not be sent. Check System for mail settings.');
    }

    /**
     * Hand a product (usually a claimed directory listing) to another user, found by email or username.
     * A listing stops being a listing: the new owner manages it like any launch from their hub.
     */
    public function transfer(Request $request, Product $product)
    {
        $data = $request->validate(['owner' => ['required', 'string', 'max:255']], ['owner.required' => 'Enter the maker’s email or username.']);
        $owner = trim(ltrim($data['owner'], '@'));

        $user = User::where('email', $owner)->orWhere('username', $owner)->first();
        if (! $user) {
            return back()->withErrors(['owner' => "No account found for “{$owner}”. Ask the maker to sign up first."], 'transfer')->withInput();
        }
        if ($user->id === $product->user_id) {
            return back()->withErrors(['owner' => "{$user->name} already owns {$product->name}."], 'transfer')->withInput();
        }

        $previous = $product->user?->name ?? 'deleted user';
        $wasListing = $product->isListing();
        $product->forceFill([
            'user_id' => $user->id,
            ...($wasListing ? ['source' => null, 'source_id' => null, 'source_url' => null, 'source_author' => null] : []),
        ])->save();

        ActivityLog::record('moderation', "Transferred {$product->name} from {$previous} to {$user->name}".($wasListing ? ' (claimed listing)' : ''), $product, $request->user());

        return back()->with('status', "{$product->name} now belongs to {$user->name}.");
    }

    public function destroy(Request $request, Product $product)
    {
        $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => 'Tick the box to confirm deletion.']);

        $name = $product->name;
        if ($product->logo && ! str_starts_with($product->logo, 'http')) {
            Storage::disk('public')->delete($product->logo);
        }
        Storage::disk('public')->delete($product->screenshots ?? []);
        $product->delete();

        ActivityLog::record('moderation', "Deleted product {$name}", user: $request->user());

        return redirect()->route('admin.products.index')->with('status', "{$name} deleted.");
    }
}
