=== Tidy Tables by MRDX ===
Contributors: muradzaytoun
Tags: database, cleanup, revisions, transients, postmeta
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

See how much dead weight your database carries, then delete what you tick: orphaned post meta, expired transients and post revisions.

== Description ==

Tidy Tables does one job: it shows you the rows in your database that nothing uses any more, and deletes the ones you choose.

* Orphaned post meta: rows whose post no longer exists.
* Expired transients: cached values whose expiry has passed and that nothing has read since.
* Post revisions: every saved version of every post.

The page shows the count for each one before you touch anything, so you can see whether a cleanup is worth doing at all. Tick what you want gone, press the button, and it tells you exactly how many rows it removed.

It only runs for a user who can manage options, it uses a nonce on the form, and it does nothing until you press the button.

== Installation ==

1. Go to Plugins, Add New, Upload Plugin.
2. Choose mrdx-tidy-tables-1.0.1.zip and click Install Now.
3. Activate it.
4. Open Tools, Tidy Tables.

== Frequently Asked Questions ==

= Is it safe to delete these rows? =

Orphaned meta and expired transients are safe on almost every site: nothing references them. Revisions are different - they are your editing history, so they are not ticked by default and you decide each time.

= Can I undo a cleanup? =

No. Take a database backup first if the numbers are large. Any backup plugin will do.

= Does it touch anything outside these three things? =

No. No tables are created, no options are added, nothing is scheduled, and it makes no network requests.

== Screenshots ==

1. The Tidy Tables page under Tools: the row count for each item, before anything is deleted.
2. After a cleanup: how many rows were removed, with the counts updated.

== Changelog ==

= 1.0.1 =
New name and slug: the plugin is now Tidy Tables by MRDX, with the slug mrdx-tidy-tables, so it is no longer confused with other database cleanup plugins. No code or behaviour changed.

= 1.0.0 =
First release.
