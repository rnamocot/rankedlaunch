<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

class AvatarUrlTest extends TestCase
{
    public function test_social_thumbnails_are_upgraded_to_sharp_sizes(): void
    {
        $avatar = fn (?string $url) => (new User)->forceFill(['avatar' => $url])->avatarUrl();

        $this->assertSame('https://lh3.googleusercontent.com/a/abc=s256-c', $avatar('https://lh3.googleusercontent.com/a/abc=s96-c'));
        $this->assertSame('https://pbs.twimg.com/profile_images/1/me_400x400.jpg', $avatar('https://pbs.twimg.com/profile_images/1/me_normal.jpg'));
        $this->assertSame('https://avatars.githubusercontent.com/u/1?v=4&s=256', $avatar('https://avatars.githubusercontent.com/u/1?v=4'));
        $this->assertSame('https://example.com/me.png', $avatar('https://example.com/me.png'));
        $this->assertNull($avatar(null));
    }
}
