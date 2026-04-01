=== Plugin! Plugin! Plugin! ===
Contributors: you, an AI, and a concerning amount of optimism
Requires at least: 7.0
Requires PHP: 8.1
Tested up to: 7.1
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Describe a plugin. Get a plugin. Try not to think too hard about what that means.

== Description ==

Plugin! Plugin! Plugin! lets you build WordPress plugins by describing what you want in plain English. The AI — which has read more PHP than any living person and has feelings about it — will generate a complete, working plugin and install it directly to your site.

No zip files. No FTP. No copy-pasting from Stack Overflow at 11pm. Just describe the thing, review the code, click a button, and it's there.

**Features:**

* Conversational interface — ask for changes, the AI remembers what it built
* Code review step before anything touches your filesystem, because we're not animals
* One-click install and activation
* One-click update when you inevitably want something slightly different
* Conversation history saved so you can pick up where you left off
* Customisable system prompt for when you want the AI to have a different personality (or no personality at all, if you prefer)

**Requirements:**

WordPress 7.0 introduced the AI Client API that this plugin depends on. If you're on an earlier version, this won't work, and no amount of optimism will change that. You'll also need at least one AI provider plugin installed and configured under Settings → Connectors. The official options are Anthropic, Google, and OpenAI. Pick whichever one you have feelings about.

== Installation ==

1. Ensure you're running WordPress 7.0 or later
2. Install and configure an AI provider plugin via Settings → Connectors
3. Upload and activate Plugin! Plugin! Plugin!
4. Go to Tools → Plugin! Plugin! Plugin!
5. Describe your plugin
6. Review the generated code — yes, actually review it
7. Click "Install & Activate"
8. Pretend you wrote it yourself

== Frequently Asked Questions ==

= Will the AI write good code? =

It will write code that follows WordPress coding standards, uses proper sanitization and escaping, and includes nonce verification. Whether it's *good* is a philosophical question you can take up with the system prompt.

= Can I edit the code before installing? =

Yes. The code panel is fully editable before you hit Install. We recommend using this feature.

= What if the generated plugin breaks my site? =

That's what staging environments are for. This plugin generates real, executable PHP that runs on your site. It tries very hard to generate safe, correct code. It does not always succeed. You have been warned, pleasantly.

= Can I ask for changes after installing? =

Yes. Continue the conversation, the AI will generate updated code, and "Install & Activate" becomes "Update Plugin" — which deactivates the old version, overwrites the file, and reactivates it. It's fine.

= Where is the system prompt? =

`system-prompt.md` in the plugin root. Edit it freely. If you make the AI worse, that's on you.

= Does this work with Gutenberg? =

The Plugin! Plugin! Plugin! interface itself is a classic admin page. Generated plugins can include Gutenberg blocks if you ask for them. Results may vary. The AI has complicated feelings about the block editor.

= Is this safe to use on a production site? =

Technically yes. Emotionally, maybe wait until you've tested a few plugins locally first.

== Changelog ==

= 1.0.0 =
* Initial release
* The AI is ready. Whether you are is a separate question.
