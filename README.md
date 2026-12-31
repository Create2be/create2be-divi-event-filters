# Create2be – Divi Event Filters

**[⬇ Download the plugin (ZIP)](https://github.com/Create2be/create2be-divi-event-filters/releases/latest/download/create2be-divi-event-filters.zip)** — do not use the green **Code** button, which does not provide an installable version.

Lets visitors filter events by month and year in Divi, based on an ACF date field.

**Version** 1.3.2 · **PHP** 8.0 or later · **Divi** 5 · **Advanced Custom Fields**

## Installation

1. Download the ZIP with the link above.
2. In WordPress, go to **Plugins → Add Plugin → Upload Plugin**.
3. Select the ZIP, install it, then activate the plugin.

Do not use GitHub's **Code → Download ZIP** button: the folder it contains has a different name, and WordPress would install it as a separate plugin.

To update, upload the new ZIP over the previous version. WordPress does not announce new versions: use **Watch → Custom → Releases** on GitHub to be notified.

## Background

An ACF field stores a full date, such as `2027-05-03 20:00:00`. Divi's Post Filter module needs separate values to offer a choice by month or year.

The plugin creates these values and keeps them up to date. It suits any public post type dated with ACF: events, concerts, training courses, or WooCommerce products sold as tickets. By default, it uses the `product` post type and the `date_heure_debut` field.

## Fields created

| Field | Format | Example |
|---|---|---|
| `c2b_event_month` | Month, 01 to 12 | `05` |
| `c2b_event_year` | Year | `2027` |
| `c2b_event_year_month` | YYYYMM | `202705` |
| `c2b_event_day_filter` | DD/MM | `03/05` |

These fields are recalculated on every save. Existing content is indexed in the background, in batches of 50, in all site languages. The source date is never modified.

The `[c2b_event_day_filter]` shortcode displays the day and month of the current post.

## Setup

1. Go to **Tools → Create2be – Event Filters**.
2. Choose the post type and enter the name of the ACF date field.
3. Save: indexing starts automatically.
4. In Divi's Post Filter module, use `c2b_event_month` (text) and `c2b_event_year` (number).

## Display options

These are off by default and apply to modules with the CSS class shown.

| Option | CSS class | Effect |
|---|---|---|
| Translate months | `c2b_event_month_filter` | Replaces `05` with "May", in the page language |
| Sort years | `c2b_event_year_filter` | Lists years from most recent to oldest |
| Return to page 1 | either class above | Resets pagination together with the filters |
| Show more events | `c2b_more`, on the Pagination module | Replaces pagination with a button that loads more items in the page (EN, FR, NL) |

For the load-more button, keep numeric pagination with a next link and use only one loop per section. If an error occurs, Divi's pagination is restored.

## Limitations

- Accepted date formats: `Y-m-d H:i:s`, `Ymd` and `Y-m-d`. The first two are the ones ACF stores in the database.
- Background indexing depends on WP-Cron. A manual process is available on the settings page.
- The display options rely on Divi 5 HTML and must be tested after a major update.

## Deactivation and removal

- **Deactivating** the plugin stops indexing but keeps its settings and the fields it created.
- **Deleting** the plugin removes its settings and the four `c2b_event_*` fields from all content, on every site of a multisite network. ACF source dates are kept. If another copy of the plugin is installed, its data is kept too.

Before deleting the plugin, remove the Divi filters that use these fields from your pages. To update, upload the new ZIP over the previous version without deleting the plugin. If you reinstall it after deletion, you will need to configure it again; the fields will then be recalculated.

## Changelog

- **1.3.2**: deleting a duplicate copy of the plugin no longer removes the data used by the other copy.
- **1.3.1**: the "Show more events" button now works on sites with a language directory in the URL (Polylang).
- **1.3.0**: settings and created fields are removed on uninstall.
- **1.2.1**: previous version, without cleanup on uninstall.

## Automated tests

[GitHub Actions](https://github.com/Create2be/create2be-divi-event-filters/actions) tests the plugin every week, and on every code change, with the current versions of WordPress and Advanced Custom Fields, as well as with the upcoming version of WordPress. Divi is a commercial product and is not part of these tests: try the plugin on a staging site first, and again after every major Divi update.

The settings page is currently in French only.

## License

[GPL v2 or later](LICENSE). Provided without warranty.

Developed by [Create2be](https://create2.be). Independent project, not affiliated with Elegant Themes or Advanced Custom Fields.
