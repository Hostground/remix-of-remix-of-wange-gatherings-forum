<!-- LOVABLE:BEGIN -->
> [!IMPORTANT]
> This project is connected to [Lovable](https://lovable.dev). Avoid rewriting
> published git history — force pushing, or rebasing/amending/squashing commits
> that are already pushed — as it rewrites history on Lovable's side and the
> user will likely lose their project history.
>
> Commits you push to the connected branch sync back to Lovable and show up in
> the editor, so keep the branch in a working state.

## What Lovable manages

Rules outside this block are the project's own. Change the pieces below in
Lovable, not by hand. With the [Lovable MCP](https://mcp.lovable.dev)
connected, `send_message` asks Lovable to do it; otherwise ask the user to
use the editor.

- **Database.** Do not add or edit `supabase/migrations/` or `drizzle/`.
  Ask Lovable to change the schema.
- **Generated files.** Do not edit a file whose header says it is automatically
  generated.
- **AI gateway.** Keep model calls on Lovable's gateway, and keep
  `LOVABLE_API_KEY` out of browser code.
- **Connectors.** Lovable provides native connectors. `list_connectors` shows
  which are enabled; `add_connector` only returns the dashboard link. When a
  connector is enabled, calls go through the connector gateway and need
  `LOVABLE_API_KEY`. When Lovable does not provide one, users can bring their
  own key and store it in Secrets.
- **Secrets.** Lovable manages them. Do not put secret values in the repo.
<!-- LOVABLE:END -->

## De Bende van Wange
- The site is a PHP 8 + MySQL package delivered as /mnt/documents/bende-van-wange.zip, not app code in this repo — it runs on the client's own cPanel.
- Schema changes ship in both schema.sql (fresh installs) and a one-time upgrade-*.sql (existing installs) — keeps live member data intact.
- Forum post markup is escaped first, then a fixed whitelist (bold, italic, lists, "> " quotes, http(s) links) is rendered — prevents script injection.
- Forum uploads are re-encoded with GD to PNG — strips anything hidden in the original file.
- Feature modules in the downloadable package share its existing PHP helpers; keep this cPanel artifact separate from the preview application.
- SMTP notifications and newsletters use a database queue processed by admin batches or a cPanel CLI cron; recheck consent before delivery and never expose recipient lists.
- Backup exports stream a consistent MySQL snapshot to an authenticated admin POST response; never write private dumps into the web root.
- Forum access goes through forum_can()/forum_in() in app/forum_perms.php on every path that lists or sends forum content (index, category, topic, search, activity, home, notifications, reply mails) — one rule, no leaks.
- Forum categories are never deleted with topics inside; topics must be moved first (FK is RESTRICT on fresh installs) — no data loss.
- `public/recovery.php` is generated: it embeds the engine from `app/updater.php` plus the UI in `dev/recovery-ui.php`. Run `php dev/build.php` after changing either, and never hand-edit the generated file.
- Downloadable packages come from `php dev/package.php`, which writes the checksum list into the package's own `app/release.json`; `tests/` and `storage/` never ship, and the updater rejects any package whose list is missing or wrong.
- Keep the cPanel logo and its derived favicon in `cpanel/public/assets`, with cache-busted references in the shared layout and home page, so the standalone package works on the client's hosting without Lovable asset infrastructure.
- cPanel anti-bot protection uses app/turnstile.php and the existing settings table; verify tokens server-side against the configured hostname and form action, failing closed when enabled, to prevent cross-form or cross-site reuse.

- The cPanel WYSIWYG editor uses a locally bundled Tiptap browser script and serializes to the existing forum text whitelist; never save editor HTML or require a hosted editor service, so old posts and server-side escaping remain compatible.
