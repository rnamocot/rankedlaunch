<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin:0;padding:0;background:#fafafa;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Inter,Helvetica,Arial,sans-serif;color:#171717;-webkit-font-smoothing:antialiased;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $votes ? 'The top launches' : 'New apps' }} from {{ $week }}, in one short email.</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fafafa;">
        <tr>
            <td align="center" style="padding:40px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
                    <tr>
                        <td style="padding:0 4px 20px;font-size:15px;font-weight:600;letter-spacing:-0.3px;">
                            <a href="{{ route('home', ['ref' => 'newsletter']) }}" style="color:#171717;text-decoration:none;">RankedLaunch</a>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#ffffff;border:1px solid #ebebec;border-radius:18px;padding:28px;">
                            <h1 style="margin:0 0 6px;font-size:24px;line-height:1.2;font-weight:700;letter-spacing:-0.6px;">{{ $votes ? 'Last week’s top launches' : 'New apps from last week' }}</h1>
                            <p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#6b6b70;">{{ $week }} · {{ $total }} new {{ Str::plural('app', $total) }}{{ $votes ? ', ranked by upvotes' : '. Be the first to upvote one.' }}</p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                @foreach ($launches as $product)
                                    <tr>
                                        <td width="56" style="padding:12px 0;vertical-align:top;border-top:1px solid #ebebec;">
                                            <a href="{{ route('product', [$product, 'ref' => 'newsletter']) }}"><img src="{{ $product->logoUrl() }}" width="44" height="44" alt="" style="display:block;border-radius:10px;border:1px solid #ebebec;"></a>
                                        </td>
                                        <td style="padding:12px 0;vertical-align:top;border-top:1px solid #ebebec;">
                                            <a href="{{ route('product', [$product, 'ref' => 'newsletter']) }}" style="font-size:15px;font-weight:600;color:#171717;text-decoration:none;">{{ $product->name }}</a>
                                            <div style="margin-top:2px;font-size:14px;line-height:1.45;color:#3a3a3d;">{{ $product->tagline }}</div>
                                            <div style="margin-top:4px;font-size:12px;color:#6b6b70;">{{ $product->category?->name ?? 'App' }}@if ($product->votes_count) · {{ number_format($product->votes_count) }} {{ Str::plural('upvote', $product->votes_count) }}@endif</div>
                                        </td>
                                    </tr>
                                @endforeach
                            </table>

                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:16px;"><tr>
                                <td style="background:#171717;border-radius:10px;">
                                    <a href="{{ route('home', ['ref' => 'newsletter']) }}" style="display:inline-block;padding:12px 20px;font-size:14px;font-weight:600;color:#ffffff;text-decoration:none;">See today’s launches &rarr;</a>
                                </td>
                            </tr></table>
                            @if ($recapUrl)
                                <p style="margin:14px 0 0;font-size:14px;"><a href="{{ $recapUrl }}?ref=newsletter" style="color:#171717;">Read the full weekly recap</a></p>
                            @endif
                            @if ($upcoming)
                                <p style="margin:12px 0 0;font-size:13px;color:#6b6b70;">{{ $upcoming }} more {{ $upcoming === 1 ? 'is' : 'are' }} already booked for this week.</p>
                            @endif
                        </td>
                    </tr>
                    @if ($guide)
                        <tr><td style="height:14px;"></td></tr>
                        <tr>
                            <td style="background:#ffffff;border:1px solid #ebebec;border-radius:18px;padding:24px 28px;">
                                <div style="font-size:12px;color:#6b6b70;">Guide of the week</div>
                                <a href="{{ $guide['url'] }}?ref=newsletter" style="display:block;margin-top:4px;font-size:16px;line-height:1.35;font-weight:600;color:#171717;text-decoration:none;">{{ $guide['title'] }}</a>
                                <div style="margin-top:6px;font-size:14px;line-height:1.55;color:#3a3a3d;">{{ $guide['description'] }}</div>
                            </td>
                        </tr>
                    @endif
                    <tr>
                        <td style="padding:20px 4px 0;font-size:12px;line-height:1.6;color:#6b6b70;">
                            Building something? <a href="{{ route('launch', ['ref' => 'newsletter']) }}" style="color:#171717;">Launch it free</a>.<br>
                            You’re getting this because you subscribed at rankedlaunch.com.
                            <a href="{{ $unsubscribeUrl }}" style="color:#6b6b70;">Unsubscribe</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
