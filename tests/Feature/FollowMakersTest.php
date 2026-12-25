<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class FollowMakersTest extends TestCase
{
    use RefreshDatabase;

    private function launch(User $maker, array $attributes = []): Product
    {
        return Product::create($attributes + [
            'user_id' => $maker->id, 'name' => 'Acme', 'slug' => 'acme', 'url' => 'https://acme.com', 'tagline' => 'Notes that write themselves',
            'description' => str_repeat('x', 50), 'status' => 'approved', 'launch_date' => today(),
        ]);
    }

    public function test_following_a_maker_tells_them_once_and_can_be_undone(): void
    {
        $maker = User::factory()->create();
        $fan = User::factory()->create(['name' => 'Fay Fan']);
        $url = "/@{$maker->username}/follow";

        $this->actingAs($fan)->postJson($url)->assertJson(['active' => true, 'count' => 1]);
        $this->postJson($url)->assertJson(['active' => false, 'count' => 0]);
        $this->postJson($url)->assertJson(['active' => true, 'count' => 1]);

        $this->assertSame(['Fay Fan started following you'], $maker->notifications->pluck('data.message')->all());
        $this->get("/@{$fan->username}")->assertSee('Only you can see this')->assertSee($maker->name);
        $this->actingAs($maker)->get("/@{$fan->username}")->assertDontSee('Only you can see this');
    }

    public function test_followers_hear_about_a_launch_once_and_the_maker_does_not(): void
    {
        Mail::fake();
        $maker = User::factory()->create(['name' => 'Mia Maker']);
        $fan = User::factory()->create();
        $banned = User::factory()->create(['banned_at' => now()]);
        $maker->followers()->attach([$fan->id, $banned->id]);
        $this->launch($maker);
        $this->launch($maker, ['slug' => 'old', 'launch_date' => today()->subWeek()]);

        $this->artisan('launches:send-emails');
        $this->artisan('launches:send-emails');

        $this->assertSame(['Mia Maker launched Acme'], $fan->notifications->pluck('data.message')->all());
        $this->assertCount(0, $banned->notifications);
        $this->assertNotContains('Mia Maker launched Acme', $maker->notifications->pluck('data.message')->all());
    }

    public function test_guests_yourself_and_banned_makers_are_refused(): void
    {
        $maker = User::factory()->create();
        $banned = User::factory()->create(['banned_at' => now()]);

        $this->postJson("/@{$maker->username}/follow")->assertUnauthorized();
        $this->actingAs($maker)->postJson("/@{$maker->username}/follow")->assertStatus(422);
        $this->postJson("/@{$banned->username}/follow")->assertNotFound();
    }
}
