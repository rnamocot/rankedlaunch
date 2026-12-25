<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestVoteTest extends TestCase
{
    use RefreshDatabase;

    private function launch(string $name, array $attributes = []): Product
    {
        return Product::create($attributes + [
            'user_id' => User::factory()->create()->id, 'name' => $name, 'slug' => str($name)->slug(), 'url' => 'https://x.test',
            'tagline' => 't', 'description' => str_repeat('x', 50), 'status' => 'approved', 'launch_date' => today()->subDay(),
        ]);
    }

    public function test_a_guests_upvote_counts_after_they_create_an_account(): void
    {
        $product = $this->launch('Acme');
        $this->launch('Quiet App');

        $this->postJson('/apps/acme/vote/remember')->assertOk()->assertJson(['url' => route('register')]);
        $this->assertSame(0, $product->fresh()->votes_count); // nothing counted yet
        $this->get('/register')->assertSee('One step to upvote Acme');

        $this->post('/register', ['name' => 'New Fan', 'email' => 'fan@example.com', 'password' => 'long-password'])->assertRedirect('/apps/acme');

        $this->assertSame(1, $product->fresh()->votes_count);
        $this->get('/apps/acme')->assertSee('Your upvote for Acme is counted.')->assertSee('Try these next')->assertSee('Quiet App');
    }

    public function test_signing_in_never_removes_or_doubles_an_existing_vote(): void
    {
        $product = $this->launch('Acme', ['votes_count' => 1]);
        $user = User::factory()->create();
        Vote::create(['user_id' => $user->id, 'product_id' => $product->id]);

        $this->postJson('/apps/acme/vote/remember')->assertOk();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/apps/acme');

        $this->assertSame(1, $product->fresh()->votes_count);
        $this->assertSame(1, Vote::count());
    }

    public function test_an_old_remembered_vote_is_not_counted(): void
    {
        $product = $this->launch('Acme');
        $user = User::factory()->create();

        $this->postJson('/apps/acme/vote/remember')->assertOk();
        $this->travel(31)->minutes();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertSame(0, $product->fresh()->votes_count);
    }

    public function test_unlaunched_apps_cannot_be_remembered(): void
    {
        $this->launch('Secret', ['status' => 'pending']);

        $this->postJson('/apps/secret/vote/remember')->assertNotFound();
        $this->get('/apps/secret/vote/remember')->assertStatus(405);
    }

    public function test_apps_without_upvotes_invite_the_first_one(): void
    {
        $app = Product::create([
            'user_id' => User::factory()->create()->id, 'name' => 'Fresh', 'slug' => 'fresh', 'url' => 'https://fresh.test', 'tagline' => 'Brand new',
            'description' => str_repeat('x', 50), 'status' => 'approved', 'launch_date' => today(),
        ]);

        $this->get('/apps/fresh')->assertSee('Be the first to upvote</span>', false);
        $this->get('/')->assertSee('Be first</span>', false);

        $app->forceFill(['votes_count' => 3])->save();
        $this->get('/apps/fresh')->assertDontSee('Be the first to upvote</span>', false)->assertSee('3</span>', false);
    }
}
