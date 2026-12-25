=== WP-SCSS ===
Contributors: connectthink, sky-bolt
Tags: sass, scss, css, ScssPhp
Plugin URI: https://github.com/ConnectThink/WP-SCSS
Requires at least: 3.0.1
Tested up to: 7.1
Requires PHP: 7.2
Stable tag: 5.1.1
License: GPLv3 or later
License URI: http://www.gnu.org/copyleft/gpl.html

Compiles .scss files to .css and enqueues them.

== Description ==

Compiles .scss files on your wordpress install using [ScssPhp](https://github.com/scssphp/scssphp/). Includes settings page for configuring directories, error reporting, compiling options, and auto enqueuing.

The plugin only compiles when changes have been made to the scss files. Compiles are made to the matching css file, so disabling this plugin will not take down your stylesheets. In the instance where a matching css file does not exist yet, the plugin will create the appropriate css file in the css directory.

[Get detailed instructions on github](https://github.com/ConnectThink/WP-SCSS)

== Installation ==

1. Upload plugin to plugins directory
2. Active plugin through the 'Plugins' menu in Wordpress
3. Configure plugin options through settings page `settings -> WP-SCSS`.

== Frequently Asked Questions ==

= Can I use a child theme? =

Yes, absolutely. Make sure you define your directories relative to your child theme and that your child theme is active. Otherwise you'll see an error regarding missing directories.


= What version of PHP is required? =

PHP 7.2 is required to run WP-SCSS


= How do I @import subfiles =

You can import other scss files into parent files and compile them into a single css file. To do this, use @import as normal in your scss file. All imported file names *must* start with an underscore. Otherwise they will be compiled into their own css file.

When importing in your scss file, you can leave off the underscore.

> `@import 'subfile';`


= Can I configure the plugin in code? =

Yes. Define WP_SCSS_OPTIONS in wp-config.php as an array using the same keys as the settings page (base_compiling_folder, scss_dir, css_dir, cache_dir, compiling_options, sourcemap_options, errors, enqueue, automatic_compilation, always_recompile). The keys you set override the saved settings. See the readme on GitHub for an example. This is also the way to use a folder outside the Base Location, for example a cache_dir of /../../cache/wp-scss/ to keep the temporary cache files in wp-content/cache/ instead of the theme: the settings page does not accept .. in a path. The web server still needs write access to the cache folder and to the CSS folder.

= Does this plugin support Compass? =

Currently there isn't a way to fully support [compass](https://github.com/chriseppstein/compass) with a php compiler. If you want limited support, you can manually import the compass framework. You'll need both the _compass.scss and compass directory.


> `compass / frameworks / compass / stylesheets /
> `@import 'compass';`

Alternatively, you can include [Bourbon](https://github.com/thoughtbot/bourbon) in a similar fashion.


= Can I use .sass syntax with this Plugin? =

This plugin will only work with .scss format.


= It's not updating my css, what's happening? =

Do you have errors printing to the front end? If not, check the PHP error log (wp-content/debug.log when WP_DEBUG_LOG is enabled). The css will not be updated if there are errors in your sass file(s).

Make sure your directories are properly defined in the settings. Paths are defined from the root of the theme.

Run `wp scss compile` to rebuild all entry points. Other WP-CLI commands skip automatic compilation. To prevent page loads from compiling during a deployment, uncheck Compile Automatically under Settings → WP-SCSS before deploying. This skips timestamp checks and overrides Always Recompile. You can also set automatic_compilation to false in WP_SCSS_OPTIONS. The WP_SCSS_AUTOMATIC_COMPILATION environment variable (0 or 1) in the web server’s PHP environment takes precedence over both.

You can force a compile with the Compile Now button on the settings page. To compile from a deploy script, define WP_SCSS_COMPILE_KEY in wp-config.php and POST action=wpscss_compile&key=YOUR_KEY to wp-admin/admin-post.php.


= I'm having other issues and need help =

If you are having issues with the plugin, create an issue on [github](https://github.com/ConnectThink/WP-SCSS), and we'll do our best to help.


== Changelog ==

= 5.1.1 =
  - Fix: WP-CLI commands no longer log "Trying to access array offset on null" warnings, and compile errors and Always Recompile now work under WP-CLI. [#285](https://github.com/ConnectThink/WP-SCSS/pull/285)
  - Fix: a failed compile can no longer leave files in the cache that go live on the next successful compile, and a failed cache write now stops the compile instead of publishing an older cached file. [#286](https://github.com/ConnectThink/WP-SCSS/pull/286)

= 5.1.0 =
  - New: a Compile Now button on the settings page, and an optional deploy webhook (define WP_SCSS_COMPILE_KEY, then POST to admin-post.php) to compile after a deploy. [#281](https://github.com/ConnectThink/WP-SCSS/pull/281), closes [#48](https://github.com/ConnectThink/WP-SCSS/issues/48)
  - New: define WP_SCSS_OPTIONS in wp-config.php to set the plugin's settings in code; any key you set overrides the saved value. [#282](https://github.com/ConnectThink/WP-SCSS/pull/282), closes [#222](https://github.com/ConnectThink/WP-SCSS/issues/222)
  - Fix: the File source map mode writes the .map file again (it had silently stopped). [#280](https://github.com/ConnectThink/WP-SCSS/pull/280), closes [#207](https://github.com/ConnectThink/WP-SCSS/issues/207)
  - Fix: an unreadable SCSS or CSS directory shows an admin notice instead of a fatal error on every page. [#279](https://github.com/ConnectThink/WP-SCSS/pull/279), closes [#187](https://github.com/ConnectThink/WP-SCSS/issues/187)

= 5.0.0 =
  - Updates ScssPHP to version [1.13.0](https://github.com/scssphp/scssphp/releases/tag/v1.13.0), the final 1.x release, and removes stray ScssPHP 2.x development files that had been bundled by mistake. [#275](https://github.com/ConnectThink/WP-SCSS/pull/275)
  - Fix: PHP 8.4 "implicitly marking parameter as nullable" deprecation notices. Thanks to [FreddyFY](https://github.com/ConnectThink/WP-SCSS/pull/276) and [#273](https://github.com/ConnectThink/WP-SCSS/issues/273)
  - Security: "Show to Logged In Users" now uses the real WordPress login check instead of only testing that a login cookie exists, which any visitor could forge. [#277](https://github.com/ConnectThink/WP-SCSS/pull/277)
  - Security: SCSS, CSS and Cache locations can no longer contain `..`, so they always stay inside the chosen Base Location.
  - Security: an unknown Compiling Mode or Source Map Mode value no longer causes a fatal error on every page load.
  - Changed: "Print to Log" now sends compile errors to the PHP error log (wp-content/debug.log when WP_DEBUG_LOG is on) instead of an error_log.log file inside the SCSS directory, which was readable from the web. Delete any existing error_log.log from your SCSS directory.
  - Changed: when the Error Display setting has never been saved, errors are shown to logged in users only instead of to every visitor.
  - Compiled CSS is now moved into place atomically, so visitors never see a half-written stylesheet.
  - Tested up to WordPress 7.1 and PHP 8.4.

= 4.0.8 =
  - Fix: Cache directory now created with correct permissions (0755 instead of 0644). Thanks to [#272](https://github.com/ConnectThink/WP-SCSS/pull/272)
  - Fix: Cache directory path now always has a trailing slash. Thanks to [rushhee](https://github.com/ConnectThink/WP-SCSS/pull/269)

= 4.0.6 =
  - Fix: Cache directory now correctly respects base_compiling_folder setting instead of always defaulting to plugin directory. Thanks to [MarcGuay](https://github.com/ConnectThink/WP-SCSS/pull/254)
  - Improved settings page text to clarify cache directory behavior
  - Updated GitHub Actions deploy workflow default to dry-run for safety

= 4.0.4 =
  - Fix: Avoid usage of dynamic property for cache_file. Thanks to [FreddyFY](https://github.com/ConnectThink/WP-SCSS/pull/256)
  - Actually update PHP deprecated notices. Missed files in early version bump, svn to wp fail (not a fan of SVN)
  - Add Github Actions deploy script, because dealing with SVN is not fun. [#260](https://github.com/ConnectThink/WP-SCSS/pull/260)
  - Add Claude init files, because it knows PHP better than I do. [#258](https://github.com/ConnectThink/WP-SCSS/pull/258)

= 4.0.3 =
  - Remove PHP Deprecated notices
  - WP version bump to 6.4.2

= 4.0.2 =
  - Full SVN commit to Wordpress
  - With version bump

= 4.0.0 = 
  - DO NOT USE, missing commited files on WP SVN
  - Updates ScssPHP to version [1.11.0](https://github.com/scssphp/scssphp/releases/tag/v1.11.0) thanks to [fabarea](https://github.com/ConnectThink/WP-SCSS/issues/240)

= 3.0.1 =
  - Full SVN commit to Wordpress

= 3.0.0 =
  - DO NOT USE, missing commited files on WP SVN
  - Updates ScssPHP to version [1.10.0](https://github.com/scssphp/scssphp/releases/tag/v1.10.0) thanks to [fabarea](https://github.com/ConnectThink/WP-SCSS/issues/228)

= 2.4.0 = 
  - Changes the base_compiling_folder to store key not path to directory [shadoath](https://github.com/ConnectThink/WP-SCSS/issues/219)
  - This allows deploying from local or staging to production by not saving absolute paths in DB.

= 2.3.5 = 
  - Add 'selected' to wp_kses on select() [shadoath](https://github.com/ConnectThink/WP-SCSS/issues/217)

= 2.3.4 =
  - Add check to compiling_options on load() [alianschiavoncini](https://github.com/ConnectThink/WP-SCSS/issues/209)
  - Add more params to wp_kses in options() [evHaitch ](https://github.com/ConnectThink/WP-SCSS/issues/213)

= 2.3.3 =
  - Fix params passed to wp_kses() [shadoath](https://github.com/ConnectThink/WP-SCSS/pull/211)
  
= 2.3.2 =
  - Add wp_kses() to echos with potential user input [shadoath](https://github.com/ConnectThink/WP-SCSS/pull/208)

= 2.3.1 =
  - Wrap check for WP_SCSS_ALWAYS_RECOMPILE with () [niaccurshi](https://github.com/ConnectThink/WP-SCSS/pull/199)

= 2.3.0 =
  - Update src to use [ScssPHP github repo at 1.5.2](https://github.com/scssphp/scssphp/releases/tag/1.5.2)
  - Update deprecated setFormatter to setOutputStyle and provide db migration [shadoath](https://github.com/ConnectThink/WP-SCSS/pull/195)

= 2.2.0 =
  - Updates to allow compile() from outside the plugin [niaccurshi](https://github.com/ConnectThink/WP-SCSS/pull/190)
  - Update src to use [ScssPHP github repo at 1.2.1](https://github.com/scssphp/scssphp/releases/tag/1.2.1)

= 2.1.6 =
  - When enqueueing CSS files Defer to WordPress for URLs instead of trying to guess them. Change by [mmcev106](https://github.com/ConnectThink/WP-SCSS/pull/185)
  - Allow setting Base Directory to Parent theme folder. [Shadoath](https://github.com/ConnectThink/WP-SCSS/issues/178)

= 2.1.5 =
  - Enqueue CSS files using `realpath` function. Addition by [mmcev106](https://github.com/ConnectThink/WP-SCSS/pull/179)

= 2.1.4 =
  - Set source URL to be home_url('/') not simply `/`. Issue found by [realjjaveweb](https://github.com/ConnectThink/WP-SCSS/issues/128)

= 2.1.3 =
  - Must declare global to use it for $base_compiling_folder.

= 2.1.2 =
  - Correction for enqueueing styles not defaulting to get_stylesheet_directory() [Issue](https://github.com/ConnectThink/WP-SCSS/issues/168)

= 2.1.1 =
  - Bug fixes after merging 2.0.2 and 2.1.0 defaults worked, but new options did not. [Shadoath](https://github.com/ConnectThink/WP-SCSS/issues/165)

= 2.1.0 =
  - Settings dropdown added for choosing additional base compile locations outside of current theme. Suggestion by [pixeldesignstudio ](https://github.com/ConnectThink/WP-SCSS/issues/127)

= 2.0.2 =
  - Added option in settings to enable an 'always recompile' flag. Suggestion by [bick](https://github.com/ConnectThink/WP-SCSS/issues/151)

= 2.0.1 =
  - Bugfix to add filter for option_wpscss_options to remove Leafo if stored in DB. Thanks to [kinky-org](https://github.com/ConnectThink/WP-SCSS/issues/157) for pointing this out
  - Saving plugin settings will update DB with the correct value.

= 2.0.0 =
  - Requires PHP 5.6
  - Update src to use [ScssPHP github repo at 1.0.2](https://github.com/scssphp/scssphp/tree/1.0.2)
  - Added check to make sure 'compiler' function was not already defined. [Shadoath](https://github.com/ConnectThink/WP-SCSS/pull/155)

= 1.2.6 =
  - Create cache dir if it doesn't exist [@XNBlank](https://github.com/ConnectThink/WP-SCSS/pull/135
  - Add cache dir as default [@mhbapcc](https://github.com/ConnectThink/WP-SCSS/pull/144)

= 1.2.5 =
  - Fix error when ".*" folders exist [@chameron](https://github.com/ConnectThink/WP-SCSS/pull/111)
  - Add detailed error description for the directory settings [@andreyc0d3r](https://github.com/ConnectThink/WP-SCSS/pull/121)
  - Fix on SASS compilation trigger [@fazzinipierluigi](https://github.com/ConnectThink/WP-SCSS/pull/122)

= 1.2.4 =
  - Updated scssphp to version 0.7.5
  - Added source map [@iannacone](https://github.com/ConnectThink/WP-SCSS/issues/49)
  - Always define $wpscss_compiler in the global scope [@jazbek](https://github.com/ConnectThink/WP-SCSS/pull/98)

= 1.2.3 =
  - Updated scssphp to version 0.7.2 [@hellerbenjamin](https://github.com/ConnectThink/WP-SCSS/pull/86)
  - Removed depricated screen_icon()

= 1.2.2 =
  - Updated scssphp to version 0.6.6

= 1.2.1 =
  - Changed set version option to update if already exists

= 1.2.0 =
  - Fixed a bug where directory inputs were not getting sanitized [@mmcev106](https://github.com/ConnectThink/WP-SCSS/pull/66)
  - Made the missing directory warning also display if a specified path is a file [@mmcev106](https://github.com/ConnectThink/WP-SCSS/pull/65)
  - Added /vendor to .gitignore [@mmcev106](https://github.com/ConnectThink/WP-SCSS/pull/64)
  - Dont enqueue already enqueued stylesheets [@bobbysmith007](https://github.com/ConnectThink/WP-SCSS/pull/61)

= 1.1.9 =
  - Added filter to set variables via PHP [@ohlle](https://github.com/ohlle)
  - Added option to minify CSS output [@mndewitt](https://github.com/mndewitt)

= 1.1.8 =
Various improvements from pull requests by [@jbrains](https://github.com/jbrains) and [@brainfork](https://github.com/brainfork)

= 1.1.7 =
  - Update scssphp to 0.0.12 - pull from #16 [@GabrielGil](https://github.com/GabrielGil)

= 1.1.6 =
  - Upgraded scss.inc.php to version 0.0.10; via pull request from [kirkhoff](https://github.com/kirkhoff)

= 1.1.5 =
  - Added option to only show errors to logged in users; via pull request from [tolnem](https://github.com/tolnem)

= 1.1.4 =
  - Add suport for subfolders in scss directory

= 1.1.3 =
  - Hotfix for a accidental character

= 1.1.2 =
  - Added support for moved wp-content directories

= 1.1.1 =
  - Added error handling for file permissions issues
  - Changed error log to .log for auto updating errors

= 1.0.0 =
  - Initial Build
