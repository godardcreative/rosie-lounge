=== Rosie's Movement Lounge ===
Requires at least: 6.4
Requires PHP: 8.0
Stable tag: 0.2.4
License: GPLv2 or later

Client build for rosiemoves.com by Limantour Design Studio. Not distributed.

== How it fits together ==

* FluentCommunity owns membership. Each class is tagged with the spaces that may watch it.
* Videos live in Cloudflare Stream with signed URLs required and embedding limited to this domain.
* Rosie uploads from Movement Library, Add New Class. The file goes from her browser straight to Cloudflare.
* Publishing a class with a ready video posts a note in each tagged space, under the class author.

== Setup ==

1. Cloudflare: create an API token with only Account, Stream, Edit for the one account.
2. Preferred: add to wp-config.php
   define( 'ROSIE_LOUNGE_CF_ACCOUNT_ID', '...' );
   define( 'ROSIE_LOUNGE_CF_API_TOKEN', '...' );
   Otherwise enter them under Movement Library, Settings.
3. Create a page, add [rosie_lounge_library], and choose it under Movement Library, Settings.
4. Add the class author (Rosie) to each space so feed posts can go up under her name.

== Logs ==

Integration logs are written to wp-content/uploads/rosie-lounge-logs-<random>/ (WP Engine's Nginx
ignores .htaccess, so the folder name is the protection). Tokens are never logged.
