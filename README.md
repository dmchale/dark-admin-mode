# Dark Admin Mode

A dark Administration Color Scheme for the WordPress admin. Each user opts in from Users → Profile; activating the plugin selects it for the activating user only, and deactivating restores everyone's previous scheme.

Install `dark-admin-mode.zip` from the [latest release](https://github.com/dmchale/dark-admin-mode/releases/latest) (not the "Source code" zips, which unpack under the wrong folder name). Installed sites update from GitHub Releases through the bundled [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) (`lib/`, MIT).

## Supported plugins

Some plugins draw their own admin screens instead of using core's markup. Dark Admin Mode styles those only for the plugins listed here, and each one gets its own stylesheet that loads only while that plugin is active.

| Plugin | Tested version |
| --- | --- |
| [Formidable Forms](https://wordpress.org/plugins/formidable/) (Lite, Pro and the Views add-on) | Lite 7.1.1, Pro 7.1.1, Views 5.13 |
| [Advanced Custom Fields](https://wordpress.org/plugins/advanced-custom-fields/) (free and PRO) | free 6.8.12, PRO 6.8.12 |
| [Yoast SEO](https://wordpress.org/plugins/wordpress-seo/) | 28.9 |
| [Disable Comments](https://wordpress.org/plugins/disable-comments/) | 2.9.2 |
| [NinjaFirewall (WP Edition)](https://wordpress.org/plugins/ninjafirewall/) | 4.10.1 |
| [NinjaScanner](https://wordpress.org/plugins/ninjascanner/) | 3.3.1 |
| [Wordfence Security](https://wordpress.org/plugins/wordfence/) | 9.1.1 |

Support covers the latest release of each plugin, and only that release. If a supported plugin looks wrong, first update it to its latest version. If it still looks wrong, it changed after I tested it. Open an issue with a screenshot, and in the meantime turn its styling off:

* **For yourself:** Users → Profile → *Dark Admin Mode plugin styles*. Every supported plugin is on by default; untick one to leave its screens as the plugin draws them.
* **For the whole site:** remove its slug with the `dark_admin_mode_integrations` filter, e.g. `add_filter( 'dark_admin_mode_integrations', fn( $i ) => array_diff_key( $i, [ 'formidable' => true ] ) );`

Previews of your site's front end, such as Formidable's Styles preview and the Views editor canvas, are left as the plugin draws them, and so is the content area of the classic editor (like the block editor's canvas, it shows your theme's editor styles).

### Requesting a plugin

Open an issue naming the plugin, with a link to its wordpress.org page (or its GitHub repo). Screenshots and notes on what to look at help most: alert bars on the dashboard? A fully custom settings area that needs a re-skin? Something else? I'll do my best with "can you make this plugin look better", but specific examples help. Free plugins are the easiest to support, since anyone can install them.

For premium plugins, assume I don't own a license. Supporting a plugin means testing every new release, which takes a licensed copy that receives updates. The best person to ask for support for a premium plugin is its author: if that's you and you'd like your plugin supported, open an issue and offer a license or test copy, and we'll work out the details privately. I won't ask users to share their copies of your paid plugins.

## Screenshots

![The Plugins screen in Dark Admin Mode](screenshots/plugins.png)

![Choosing Dark Admin Mode under Users → Profile → Administration Color Scheme](screenshots/color-scheme.png)

## Development

Plain PHP and CSS loaded directly by WordPress; there's no build step.

```bash
composer install          # dev tooling only (PHPCS); nothing in vendor/ ships
vendor/bin/phpcs          # coding standards (.phpcs.xml.dist)
bin/plugin-check.sh       # builds the release copy (minus .distignore), runs Plugin Check, then zips it to build/dark-admin-mode.zip
```

## License

GPL-2.0-or-later. Bundled Plugin Update Checker: MIT (`lib/plugin-update-checker/license.txt`).
