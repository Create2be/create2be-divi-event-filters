# Create2be – Divi Event Filters

**[⬇ Download the plugin (ZIP)](https://github.com/Create2be/create2be-divi-event-filters/releases/latest/download/create2be-divi-event-filters.zip)** — do not use the green **Code** button, which does not provide an installable version.

Lets visitors filter events by month and year in Divi, based on an ACF date field.

**Version** 1.4.0 · **PHP** 8.0 or later · **Divi** 5 · **Advanced Custom Fields**

## Installation

1. Download the ZIP with the link above.
2. In WordPress, go to **Plugins → Add Plugin → Upload Plugin**.
3. Select the ZIP, install it, then activate the plugin.

Do not use GitHub's **Code → Download ZIP** button: the folder it contains has a different name, and WordPress would install it as a separate plugin.

## Updates

From version 1.4.0, new versions appear in **Dashboard → Updates** like any other plugin, and in tools that rely on WordPress update data, such as MainWP. The plugin must be active.

To go from an earlier version to 1.4.0, upload the new ZIP over the previous version. With MainWP, use **Install Plugins → Upload .zip file** and select **Overwrite existing version**.

The site reads a small file attached to the latest GitHub release, when WordPress checks for updates. The plugin sends neither the site address nor any other information about the site; as with any request, GitHub sees the server's IP address. A new version can take up to 12 hours to appear: use **Check again** on the Updates page to see it sooner.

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

Before deleting the plugin, remove the Divi filters that use these fields from your pages. Never delete the plugin to update it: updates keep the settings and the fields. If you reinstall it after deletion, you will need to configure it again; the fields will then be recalculated.

## Changelog

- **1.4.0**: new versions are offered in WordPress and MainWP.
- **1.3.2**: deleting a duplicate copy of the plugin no longer removes the data used by the other copy.
- **1.3.1**: the "Show more events" button now works on sites with a language directory in the URL (Polylang).
- **1.3.0**: settings and created fields are removed on uninstall.
- **1.2.1**: previous version, without cleanup on uninstall.

## Automated tests

[GitHub Actions](https://github.com/Create2be/create2be-divi-event-filters/actions) tests the plugin every week, and on every code change, with the current versions of WordPress and Advanced Custom Fields, as well as with the upcoming version of WordPress. Divi is a commercial product and is not part of these tests: try the plugin on a staging site first, and again after every major Divi update.

The settings page is currently in French only.

## Publishing a new version

1. Change `Version` in `create2be-divi-event-filters.php`, and `Tested up to`, `Requires at least` or `Requires PHP` if needed. Update this README.
2. Push to `main` and wait for the tests to pass.
3. Publish a GitHub release whose tag is the bare version number. Do not mark it as a pre-release.

The release workflow then attaches the ZIP and `update.json`, which announces the version to the sites. Every site with the plugin will be offered this version: test it on a staging site first. If a release is faulty, publish a corrected version with a higher number.

## License

[GPL v2 or later](LICENSE). Provided without warranty.

Developed by [Create2be](https://create2.be). Independent project, not affiliated with Elegant Themes or Advanced Custom Fields.
