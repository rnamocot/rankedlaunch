<p>More people now ask an AI assistant “what’s a good app for…” instead of searching. If the answer lists three tools and yours isn’t one of them, you never knew you lost a visitor.</p>

<p>Nobody can guarantee a mention, and anyone selling one is guessing. What you can do is <strong>make your app easy for AI assistants to find, read and describe correctly</strong>. Here is how.</p>

<h2 id="how">How AI assistants find apps</h2>
<p>There are two routes:</p>
<ul>
    <li><strong>What the model learned in training.</strong> This favors products that many sites have written about, and it’s slow to change.</li>
    <li><strong>Live web search.</strong> The assistant searches, opens a few pages and answers from them. A new app has a real chance here.</li>
</ul>
<p>So most of the work is making sure the right pages exist, can be opened and say clear things.</p>

<h2 id="crawlers">Let the right crawlers in</h2>
<p>Each company uses separate crawlers for search and for training, and you can allow one without the other. These are the ones that affect whether you show up in answers:</p>
<table>
    <thead><tr><th>Crawler</th><th>What it’s for</th></tr></thead>
    <tbody>
        <tr><td><code>OAI-SearchBot</code></td><td>ChatGPT’s search results. <a href="https://platform.openai.com/docs/bots" rel="noopener" target="_blank">OpenAI says</a> sites that opt out won’t be shown in its search answers.</td></tr>
        <tr><td><code>Claude-SearchBot</code></td><td>Claude’s search results. <a href="https://support.claude.com/en/articles/8896518-does-anthropic-crawl-data-from-the-web-and-how-can-site-owners-block-the-crawler" rel="noopener" target="_blank">Anthropic says</a> blocking it may reduce how often you appear.</td></tr>
        <tr><td><code>PerplexityBot</code></td><td>Perplexity’s search results. <a href="https://docs.perplexity.ai/guides/bots" rel="noopener" target="_blank">Perplexity recommends</a> allowing it.</td></tr>
        <tr><td><code>GPTBot</code>, <code>ClaudeBot</code></td><td>Training future models. Allowing them is a separate choice.</td></tr>
    </tbody>
</table>
<p>Check two places. First, your <code>robots.txt</code> file. Second, your hosting company or firewall, which can block these crawlers even when <code>robots.txt</code> allows them.</p>

<h2 id="page">Say what your app is, in plain words</h2>
<p>Read your homepage and pretend you know nothing about it. Can you answer these from the text alone?</p>
<ul>
    <li>What is it? (“An invoicing app for freelancers”)</li>
    <li>Who is it for?</li>
    <li>What does it cost, and is there a free plan?</li>
    <li>Which platforms does it run on?</li>
    <li>How is it different from the well-known option?</li>
</ul>
<p>Put the answers in normal text, not only inside images or videos. Some crawlers don’t run JavaScript, so check that the words are in the page’s source and don’t only appear after a script loads.</p>

<h2 id="questions">Publish pages that answer real questions</h2>
<p>People ask assistants long, specific questions. Give each important one a clear page:</p>
<ul>
    <li><strong>A comparison</strong> with the tool you’re most often compared to, written fairly.</li>
    <li><strong>A use case page,</strong> such as “time tracking for small law firms”.</li>
    <li><strong>A pricing page</strong> with real numbers.</li>
    <li><strong>A short FAQ</strong> that uses your customers’ own words.</li>
</ul>

<h2 id="mentions">Get described on other sites</h2>
<p>An assistant is more comfortable naming a product that several independent pages describe the same way. Useful places are launch boards, directories, “best tools for” articles, reviews and honest discussions in communities.</p>
<p>Use the same one-sentence description everywhere. A free <a href="{{ route('submit') }}">RankedLaunch page</a> gives you a permanent public one with your category, price and description, and our list of <a href="{{ route('blog.show', 'product-hunt-alternatives') }}">places to launch</a> has more.</p>
<div class="callout">Don’t post fake reviews or flood forums with your link. It breaks the rules of most sites, and one honest thread is worth more.</div>

<h2 id="test">Test it every month</h2>
<ol>
    <li>Write down ten questions your ideal customer might ask.</li>
    <li>Ask each one in two or three assistants, with web search on.</li>
    <li>Note which tools are named and <strong>which pages are cited</strong>.</li>
    <li>Look at those cited pages. If one is a list that accepts suggestions, ask to be added.</li>
    <li>Check that whatever is said about you is correct, and fix the page it came from if not.</li>
</ol>
<p>Answers change from one day to the next, so look at the trend rather than a single result.</p>
<p>The basics help here as much as they do in search. After you launch on RankedLaunch, the free website audit on your launch page checks your titles, descriptions, share image, mobile setup and speed, and shows what to fix first.</p>
