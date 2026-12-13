# Ask This Site

A WordPress plugin that adds an AI chat to a website. It answers visitor questions from the site's own posts and pages, links to the pages it used, and stops spending at a monthly limit you set. It uses the Claude API.

[Try the demo in your browser](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/aaronwsmith12/ai-integration/main/blueprint.json). It loads a made-up bike shop. The demo has no API key, so it shows the matching pages with a labeled sample answer.

## What it does

- Searches your published posts and pages, then asks Claude to answer using only what it found
- Links to the source pages under each answer
- Tracks what you've spent this month and pauses AI answers at your cap
- Limits each visitor to 10 questions in 10 minutes
- Runs in demo mode until you add an API key

## Install

1. On this page, click **Code**, then **Download ZIP**.
2. In WordPress, go to **Plugins > Add New > Upload Plugin** and upload the ZIP.
3. Activate it, then open **Settings > Ask This Site**.

## Settings

| Setting | What it's for |
|---|---|
| Claude API key | From the [Claude Console](https://platform.claude.com/). API credit is billed separately from a Claude subscription. |
| Model | Claude Opus 5.5 gives the best answers. Claude Haiku 5.5 costs much less. |
| Monthly spending cap | In dollars. The default is 5. Set it to 0 to turn AI answers off. |
| Floating bubble | A chat button in the corner of every page. |
| Allowed domains | Other websites that may use your chat. |

To keep the key out of the database, add it to `wp-config.php` instead.

```php
define( 'ATS_API_KEY', 'your-key' );
```

## Adding the chat to a page

- **Block:** add the Ask This Site block.
- **Shortcode:** `[ask_this_site]`, with optional `title` and `placeholder`.
- **Every page:** turn on the floating bubble.
- **A site that isn't WordPress:** copy the embed code from the settings page, paste it into the other site, and add that site's domain to Allowed domains. The content still comes from your WordPress site.

## Privacy and security

- The visitor's question and the text of up to 4 matching pages are sent to Anthropic. Drafts, private pages and password protected pages are never searched.
- The saved API key is never printed back into the settings page.
- Visitor IP addresses are hashed for the rate limit, not stored as they are.
- Allowed domains stops other websites from using your chat in a browser. It can't stop a custom script, so the rate limit and spending cap still matter.

## Limits

- Search matches words, not meaning. A question that shares no words with a page won't find it.
- Only posts and pages are searched. Products and other custom content types are not.
- Each question stands alone. The chat doesn't remember earlier ones.
- Spending is estimated from the token counts in each reply. The last question before the cap can go slightly over it. Set a spending limit in the Claude Console too.
- Behind a proxy or CDN, visitors can share one IP address, and so share one rate limit.

## License

GPL-2.0-or-later
