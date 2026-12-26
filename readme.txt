=== Salutio AI Chatbot for Chatyx ===
Contributors: chatyx
Tags: chatbot, ai chatbot, lead generation, customer support, chat
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add your Chatyx AI chatbot to WordPress in a minute, without code: a chat bubble on every page or a chat inside a page with [chatyx].

== Description ==

Salutio is the official WordPress plugin of Chatyx, a service that lets you create an AI chatbot. The chatbot answers your visitors from your own content: the pages of your website and your documents. It is built for small businesses, shops and agencies, and needs no technical skills.

You create and train your chatbot in your Chatyx account, then paste its ID in WordPress: the chat appears on your site with the colours, texts and language you chose in Chatyx.

**What the plugin does**

* Shows your Chatyx chatbot as a floating chat bubble on every public page.
* Or embeds the chat inside a page with the `[chatyx]` shortcode, for a contact, help or FAQ page.
* Checks your chatbot ID with Chatyx and tells you clearly if the chatbot cannot be found or if your domain is not allowed.
* Can wait for the visitor's consent (WP Consent API) before loading anything from Chatyx.
* Loads nothing in your WordPress admin, and nothing on your site until you turn the chat on.
* Adds a single small script to your pages; the chat itself loads after the page.

**What Chatyx does (in your Chatyx account)**

* AI chatbot trained on your website (pages and XML sitemaps) and on your files (PDF, DOCX, TXT, XLSX, CSV).
* Lead generation: when a visitor wants to be contacted, the chatbot shows a form in the conversation, with consent collection. You receive the request by email and find it in your dashboard.
* Conversations and contact requests in one dashboard.
* Chat widget in French and English, light or dark theme, list of allowed domains.
* Chatyx chatbots can also be deployed on WhatsApp and Telegram.
* Specialised features for real estate agencies (listing import from agency pages).

**Free and paid plans**

The plugin is free. Chatyx offers a free plan to get started, with one chatbot. Paid plans add usage, chatbots, sources and support. Plans, limits and the "Powered by Chatyx" mention of the chat are managed by Chatyx, never by the plugin. See [Chatyx pricing](https://chatyx.fr/en/tarifs).

== Installation ==

1. In WordPress, go to Plugins > Add New, search for "Salutio", then install and activate the plugin.
2. If you do not have a Chatyx account yet, [create one for free](https://app.chatyx.fr/register), create your chatbot and add your website or documents as sources.
3. In Chatyx, open your chatbot, go to the Installation tab and copy the embed code.
4. In WordPress, open the Chatyx menu, paste the code (or just the ID) in "Chatbot ID", turn "Show the chat on my site" on, and save.
5. Open your site in a private window: the chat is there. Conversations and contacts appear in your Chatyx dashboard.

To show the chat inside a page instead, choose "Only where I place the [chatyx] shortcode" and add `[chatyx]` to the page (in the block editor, use a Shortcode block).

== Frequently Asked Questions ==

= Do I need a Chatyx account? =

Yes. The chatbot, its knowledge and its conversations live in Chatyx. You can [create a free account](https://app.chatyx.fr/register).

= Where do I find my chatbot ID? =

In Chatyx, open your chatbot and go to the Installation tab. Copy the embed code and paste it in the plugin: it finds the ID by itself. An ID looks like `1b9d6bcd-bbfd-4b2d-9b5d-ab8dfbbd4bed`.

= The plugin says "Domain not allowed". What should I do? =

Your chatbot is restricted to a list of allowed domains in Chatyx, and your site's address is not in it. Open the Installation tab of the chatbot in Chatyx, add your address in "Allowed domains" (for example `https://www.example.com`), then click "Check again" in WordPress. Note that `https://example.com` and `https://www.example.com` are two different addresses.

= Can I change the colours, the name or the welcome message? =

Yes, in Chatyx. The plugin always shows the chatbot as you set it up there, so changes made in Chatyx appear on your site without touching WordPress.

= Can I show the chat only on some pages? =

Yes: choose "Only where I place the [chatyx] shortcode", then add `[chatyx]` to those pages. Developers can also use the `chatyx_load_widget` filter, for example to hide the bubble on the WooCommerce checkout.

= Can I use the floating bubble and the shortcode together? =

Yes. On a page that contains `[chatyx]`, the embedded chat is shown and the bubble is not: there is one chat per page.

= Is the chatbot ID a secret? =

No. It is public by nature: it appears in your pages for the chat to work. It does not give access to your Chatyx account. To prevent other sites from using your chatbot, restrict it to your domains in Chatyx (Installation tab, "Allowed domains").

= Does the plugin slow my site down? =

The plugin adds one small deferred script. The chat itself loads after the page and does not block it. When the chat is off, nothing is loaded.

= I already pasted the Chatyx code in my theme or with a snippet plugin. =

Remove it once the plugin is set up, so that the chat is not loaded twice. The plugin warns you if it finds the code in WPCode (Insert Headers and Footers).

= How does the plugin work with cookie banners? =

By default, the chat loads with the page and asks visitors for their own consent before keeping a conversation in their browser. If your cookie banner supports the WP Consent API, you can ask the plugin to wait until the visitor accepts a consent category before loading anything from Chatyx. Other banners can call `window.chatyxWp.load()`.

= What happens when I deactivate or delete the plugin? =

Deactivating removes the chat from your site immediately and keeps your settings. Deleting the plugin also removes its settings from WordPress. Your chatbots, conversations and contacts stay in your Chatyx account. If you placed `[chatyx]` in pages, remove it too: WordPress shows an inactive shortcode as plain text.

== External services ==

This plugin connects your site to Chatyx, a chatbot service provided by Chatyx (https://chatyx.fr/). It does not work without a Chatyx account.

**Chat widget — chatbot.chatyx.fr and the Chatyx API**

When the chat is turned on, your visitors' browsers load the official Chatyx widget from `https://chatbot.chatyx.fr/chat-widget.js`, on the pages where the chat is shown. The widget then talks to the Chatyx API (`https://lpqcvefosqhrceocfxxk.supabase.co/functions/v1/`, hosted by Supabase) to read the chatbot's appearance, to send the visitor's messages and receive the answers, and to send the details a visitor chooses to enter in a contact form. As with any web request, these servers receive the visitor's IP address, browser information and the address of the page. If you enabled "Wait for the visitor's consent", nothing is loaded until the visitor gives that consent.

**ID check — Chatyx API**

When you save a chatbot ID or click "Check again" in the plugin settings, your WordPress server sends a request to `https://lpqcvefosqhrceocfxxk.supabase.co/functions/v1/chatbot-widget-config` with the chatbot ID and your site's address (in the `Origin` header), to check that the chatbot exists and accepts your domain. This only happens in the admin, when you take one of these actions.

The plugin itself sends no usage statistics and no other data. Links to Chatyx in the settings screen carry campaign parameters (`utm_source=wordpress`) so that Chatyx can count sign-ups coming from the plugin.

* Chatyx terms of use: https://chatyx.fr/conditions-dutilisation
* Chatyx privacy policy: https://chatyx.fr/politique-de-confidentialite
* Supabase privacy policy: https://supabase.com/privacy

== Screenshots ==

1. The Chatyx settings screen: chatbot ID, on/off switch and display mode.
2. The status tells you whether Chatyx found your chatbot and accepts your domain.
3. The floating chat bubble on a WordPress site, with the colours set in Chatyx.
4. The chat embedded in a contact page with the [chatyx] shortcode.
5. The chat on a phone.

== Changelog ==

= 1.0.0 =
* First release: floating chat bubble, [chatyx] shortcode, chatbot ID check, optional wait for consent (WP Consent API), English and French.

== Upgrade Notice ==

= 1.0.0 =
First release.
