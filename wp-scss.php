<?php
/**
 * Plugin Name: WP-SCSS
 * Plugin URI: https://github.com/ConnectThink/WP-SCSS
 * Description: Compiles scss files live on WordPress.
 * Version: 5.1.1
 * Author: Connect Think
 * Author URI: http://connectthink.com
 * License: GPLv3
 */

/**
 * Plugin Workflow
 *    1. Create plugin global variables
 *    2. Require dependancies
 *        a. scssphp - does scss compiling using php (vendor)
 *        b. wp-scss class - manages compiling
 *        c. options class - builds settings page
 *    3. Registering Settings Page and Options
 *    4. Read correct DB values for version 2.0.1 (Leafo => ScssPhp)
 *    5. Assign plugin settings
 *    6. Instantiate wp_scss object and run compiler
 *    7. Handle Errors
 *    8. Enqueue Styles
 */


/*
 * 1. PLUGIN GLOBAL VARIABLES
 */

// WP-CLI (and anything else that includes plugins from inside a function) gives this file a local scope,
// so declare the variables that later functions read with `global`
global $wpscss_options, $wpscss_settings, $base_compiling_folder;

// Plugin Paths
if (!defined('WPSCSS_PLUGIN_NAME'))
  define('WPSCSS_PLUGIN_NAME', trim(dirname(plugin_basename(__FILE__)), '/'));

if (!defined('WPSCSS_PLUGIN_DIR'))
  define('WPSCSS_PLUGIN_DIR', WP_PLUGIN_DIR . '/' . WPSCSS_PLUGIN_NAME);

if (!defined('WPSCSS_PLUGIN_URL'))
  define('WPSCSS_PLUGIN_URL', WP_PLUGIN_URL . '/' . WPSCSS_PLUGIN_NAME);

// Plugin Version
if (!defined('WPSCSS_VERSION_KEY'))
  define('WPSCSS_VERSION_KEY', 'wpscss_version');

if (!defined('WPSCSS_VERSION_NUM'))
  define('WPSCSS_VERSION_NUM', '5.1.1');

// Add version to options table
if ( get_option( WPSCSS_VERSION_KEY ) !== false ) {

  // The option already exists, so we just update it.
  update_option( WPSCSS_VERSION_KEY, WPSCSS_VERSION_NUM );

} else {

  // The option hasn't been added yet. We'll add it with $autoload set to 'no'.
  $deprecated = null;
  $autoload = 'no';
  add_option( WPSCSS_VERSION_KEY, WPSCSS_VERSION_NUM, $deprecated, $autoload );
}


/*
 * 2. REQUIRE DEPENDENCIES
 *
 *    scssphp - scss compiler
 *    class-wp-scss
 *    options.php - settings for plugin page
 */

include_once WPSCSS_PLUGIN_DIR . '/scssphp/scss.inc.php'; // Sass Compiler (vendor)
include_once WPSCSS_PLUGIN_DIR . '/class/class-wp-scss.php'; // Compiling Manager
include_once WPSCSS_PLUGIN_DIR . '/options.php'; // Options page class


/**
 * 3. REGISTER SETTINGS
 *
 *  Instantiate Options Page
 *  Create link on plugin page to settings page
 */

if( is_admin() ) {
  $wpscss_settings = new Wp_Scss_Settings();
}

add_filter('plugin_action_links', 'wpscss_plugin_action_links', 10, 2);
function wpscss_plugin_action_links($links, $file) {
  static $this_plugin;

  if( !$this_plugin ) {
    $this_plugin = plugin_basename(__FILE__);
  }

  if ($file == $this_plugin) {
    $settings_link = '<a href="' . get_bloginfo('wpurl') . '/wp-admin/admin.php?page=wpscss_options">Settings</a>';
    array_unshift($links, $settings_link);
  }

  return $links;
}

// Register before directory checks so a broken configuration still has a CLI diagnostic.
if ( defined('WP_CLI') && WP_CLI ) {
  /**
   * Compile all SCSS entry points, even when timestamps have not changed.
   *
   * ## EXAMPLES
   *
   *     wp scss compile
   *     wp scss compile --url=https://example.com
   */
  function wpscss_cli_compile() {
    global $wpscss_compiler;

    if ( !isset($wpscss_compiler) ) {
      WP_CLI::error('Check Settings > WP-SCSS. Both SCSS and CSS directories must be configured, exist and be readable.');
    }

    try {
      wp_scss_compile();
    } catch (Exception $e) {
      WP_CLI::error($e->getMessage());
    }

    $errors = $wpscss_compiler->get_compile_errors();
    foreach ( $errors as $error ) {
      WP_CLI::warning($error['file'] . ': ' . $error['message']);
    }
    if ( !empty($errors) ) {
      WP_CLI::error('SCSS compilation failed.');
    }

    WP_CLI::success('SCSS compiled to ' . $wpscss_compiler->get_css_dir());
  }
  WP_CLI::add_command('scss compile', 'wpscss_cli_compile');
}

/**
 * 4. UPDATE DATABASE VALUES
 *
 * Correction for when Leafo is stored in DB
 * as a value in compiling_options
 *
 */

add_filter('option_wpscss_options', 'wpscss_plugin_db_cleanup');
function wpscss_plugin_db_cleanup($option_values){
  if( array_key_exists('compiling_options', $option_values) ) {
    $compiling_options = str_replace("Leafo", "ScssPhp", $option_values['compiling_options']);
    $compiling_options = str_replace("ScssPhp\\ScssPhp\\Formatter\\", "", $compiling_options);
    $compiling_options = str_replace(["Compact", "Crunched"], "compressed", $compiling_options);
    $compiling_options = str_replace("Nested", "expanded", $compiling_options);
    $compiling_options = strtolower($compiling_options);
    $option_values['compiling_options'] = $compiling_options;
  }
  return $option_values;
}

/**
 * 5. PLUGIN SETTINGS
 *
 * Pull settings from options table
 * Scrub empty fields or directories that don't exists
 * Assign settings via settings array to pass to object
 */

// Use current WP functions to get directory values, only store key
function get_base_dir_from_name($name_or_old_path){
  $possible_directories = array(
    'Uploads Directory' => wp_get_upload_dir()['basedir'],
    'WP-SCSS Plugin'    => WPSCSS_PLUGIN_DIR,
  );
  // Won't display if no parent theme as it would have duplicate keys in array
  if(get_stylesheet_directory() === get_template_directory()){
    $possible_directories['Current Theme'] = get_stylesheet_directory();
  }else{
    $possible_directories['Parent Theme'] = get_template_directory();
    $possible_directories['Child Theme'] = get_stylesheet_directory();
  }
  if(array_key_exists($name_or_old_path, $possible_directories)){
    return $possible_directories[$name_or_old_path];
  }else{
    $key = array_search($name_or_old_path, $possible_directories);
    $notice = '<p><strong>WP-SCSS:</strong> <a href="' . get_bloginfo('wpurl') . '/wp-admin/admin.php?page=wpscss_options">Please save your settings</a>';
    if($key){
      $notice .= ' with the Base Location of <b>'. $key .'</b> specified.</p>';
    }else{
      $notice .= ' with the <b>correct</b> Base Location specified.</p>';
    }
    add_action('admin_notices', function() use ($notice){
      echo '<div class="notice notice-info">' . $notice . '</div>';
    });
    return $name_or_old_path;
  }
}

// An unset or unrecognized environment value leaves the site setting in effect.
function wpscss_automatic_compilation_override() {
  $value = getenv('WP_SCSS_AUTOMATIC_COMPILATION');
  if ( $value === false || trim($value) === '' ) {
    return null;
  }
  return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
}

$wpscss_options = get_option( 'wpscss_options' );

// WP_SCSS_OPTIONS (an array defined in wp-config.php) overrides the saved settings, so a setup can live in version control
if ( defined('WP_SCSS_OPTIONS') && is_array(WP_SCSS_OPTIONS) ) {
  $wpscss_code_options = WP_SCSS_OPTIONS;
  foreach ( array('scss_dir', 'css_dir', 'cache_dir') as $dir ) {
    if ( !empty($wpscss_code_options[$dir]) ) {
      $wpscss_code_options[$dir] = trailingslashit($wpscss_code_options[$dir]);
    }
  }
  // The settings form stores checkboxes as '1' and needs_compiling() compares strictly, so accept true/1 too
  foreach ( array('enqueue', 'always_recompile') as $flag ) {
    if ( array_key_exists($flag, $wpscss_code_options) ) {
      $wpscss_code_options[$flag] = $wpscss_code_options[$flag] && $wpscss_code_options[$flag] !== '0' ? '1' : '0';
    }
  }
  $wpscss_options = wpscss_plugin_db_cleanup(array_merge(is_array($wpscss_options) ? $wpscss_options : array(), $wpscss_code_options));
}
$base_compiling_folder = isset($wpscss_options['base_compiling_folder']) ? get_base_dir_from_name($wpscss_options['base_compiling_folder']) : get_stylesheet_directory();
$scss_dir_setting = !empty($wpscss_options['scss_dir']) ? $wpscss_options['scss_dir'] : '';
$css_dir_setting = !empty($wpscss_options['css_dir']) ? $wpscss_options['css_dir'] : '';
$cache_dir_setting = !empty($wpscss_options['cache_dir']) ? $base_compiling_folder.$wpscss_options['cache_dir'] : WPSCSS_PLUGIN_DIR . '/cache/';

// Checks if directories are not yet defined
if( $scss_dir_setting == false || $css_dir_setting == false ) {
  function wpscss_settings_error() {
    echo '<div class="notice notice-error">
      <p><strong>WP-SCSS</strong> requires both directories be specified. <a href="' . get_bloginfo('wpurl') . '/wp-admin/admin.php?page=wpscss_options">Please update your settings.</a></p>
      </div>';
  }
  add_action('admin_notices', 'wpscss_settings_error');
  return 0; //exits

  // Checks if SCSS directory exists and is readable (DirectoryIterator throws a fatal otherwise)
} elseif ( !is_dir($base_compiling_folder . $scss_dir_setting) || !is_readable($base_compiling_folder . $scss_dir_setting) ) {
  add_action('admin_notices', function() use ($base_compiling_folder, $scss_dir_setting){
    echo '<div class="notice notice-error">
      <p><strong>WP-SCSS:</strong> The SCSS directory does not exist or is not readable (' . esc_html($base_compiling_folder . $scss_dir_setting) . '). Please create the directory, check its permissions, or <a href="' . get_bloginfo('wpurl') . '/wp-admin/admin.php?page=wpscss_options">update your settings.</a></p>
      </div>';
  });
  return 0; //exits

  // Checks if CSS directory exists and is readable
} elseif ( !is_dir($base_compiling_folder . $css_dir_setting) || !is_readable($base_compiling_folder . $css_dir_setting) ) {
  add_action('admin_notices', function() use ($base_compiling_folder, $css_dir_setting){
    echo '<div class="notice notice-error">
      <p><strong>WP-SCSS:</strong> The CSS directory does not exist or is not readable (' . esc_html($base_compiling_folder . $css_dir_setting) . '). Please create the directory, check its permissions, or <a href="' . get_bloginfo('wpurl') . '/wp-admin/admin.php?page=wpscss_options">update your settings.</a></p>
      </div>';
  });
  return 0; //exits
}

// Plugin Settings
$wpscss_settings = array(
  'scss_dir'         => $base_compiling_folder . $scss_dir_setting,
  'css_dir'          => $base_compiling_folder . $css_dir_setting,
  'cache_dir'        => $cache_dir_setting,
  'compiling'        => isset($wpscss_options['compiling_options']) ? $wpscss_options['compiling_options'] : 'compressed',
  'always_recompile' => isset($wpscss_options['always_recompile'])  ? $wpscss_options['always_recompile']  : false,
  'errors'           => isset($wpscss_options['errors'])            ? $wpscss_options['errors']            : 'show-logged-in',
  'sourcemaps'       => isset($wpscss_options['sourcemap_options']) ? $wpscss_options['sourcemap_options'] : 'SOURCE_MAP_NONE',
  'enqueue'          => isset($wpscss_options['enqueue'])           ? $wpscss_options['enqueue']           : 0
);


/**
 * 6. INSTANTIATE & EXECUTE COMPILER
 *
 * Passes settings to the object
 * If needs_compiling passes, runs compile method
 */

global $wpscss_compiler;
$wpscss_compiler = new Wp_Scss(
  $wpscss_settings['scss_dir'],
  $wpscss_settings['css_dir'],
  $wpscss_settings['cache_dir'],
  $wpscss_settings['compiling'],
  $wpscss_settings['sourcemaps']
);

// Skip the entire timestamp scan on deployments and during unrelated WP-CLI commands.
$wpscss_settings['automatic_compilation'] = wpscss_automatic_compilation_override();
if ( $wpscss_settings['automatic_compilation'] === null ) {
  $wpscss_settings['automatic_compilation'] = !isset($wpscss_options['automatic_compilation']) || $wpscss_options['automatic_compilation'];
}
if ( !(defined('WP_CLI') && WP_CLI) && $wpscss_settings['automatic_compilation'] ) {
  add_action('wp_loaded', 'wp_scss_needs_compiling');
}

function wp_scss_needs_compiling() {
  global $wpscss_compiler;
  $needs_compiling = apply_filters('wp_scss_needs_compiling', $wpscss_compiler->needs_compiling());
  if ( $needs_compiling ) {
    wp_scss_compile();
    wpscss_handle_errors();
  }
}

function wp_scss_compile() {
  global $wpscss_compiler;
  $variables = apply_filters('wp_scss_variables', array());
  foreach ($variables as $variable_key => $variable_value) {
    if (strlen(trim($variable_value)) == 0) {
      unset($variables[$variable_key]);
    }
  }
  $wpscss_compiler->set_variables($variables);
  $wpscss_compiler->compile();
}

/**
 * 6b. COMPILE ON DEMAND
 *
 * The settings page "Compile Now" button (admins only, nonce-checked) and a deploy webhook:
 * POST action=wpscss_compile and key=WP_SCSS_COMPILE_KEY to admin-post.php, only when that constant is defined.
 * The key is read from the POST body only, so it stays out of URLs and access logs.
 */
function wpscss_compile_request() {
  global $wpscss_compiler;

  $key = defined('WP_SCSS_COMPILE_KEY') ? (string) WP_SCSS_COMPILE_KEY : '';
  $by_key = $key !== '' && isset($_POST['key']) && is_string($_POST['key']) && hash_equals($key, (string) wp_unslash($_POST['key']));

  if ( !$by_key ) {
    if ( !current_user_can('manage_options') ) {
      wp_die('Sorry, you are not allowed to compile SCSS.', '', array('response' => 403));
    }
    check_admin_referer('wpscss_compile');
  }

  wp_scss_compile();
  $errors = $wpscss_compiler->get_compile_errors();

  if ( $by_key ) {
    wp_send_json(array('success' => empty($errors), 'errors' => $errors), empty($errors) ? 200 : 500);
  }

  set_transient('wpscss_compile_result_' . get_current_user_id(), $errors, MINUTE_IN_SECONDS);
  wp_safe_redirect(admin_url('options-general.php?page=wpscss_options&wpscss_compiled=1'));
  exit;
}
add_action('admin_post_wpscss_compile', 'wpscss_compile_request');
add_action('admin_post_nopriv_wpscss_compile', 'wpscss_compile_request');

/**
 * 7. HANDLE COMPILING ERRORS
 *
 * First block handles print errors to front end.
 * This adds a small style block the header to help errors get noticed
 *
 * Second block sends errors to the PHP error log, which is never web-readable
 * (unlike a file inside the theme or uploads directory).
 */

function wpscss_error_styles() {
  echo
    '<style>
      .scss_errors {
        position: fixed;
        top: 0px;
        z-index: 99999;
        width: 100%;
      }
      .scss_errors pre {
        background: #f5f5f5;
        border-left: 5px solid #DD3D36;
        box-shadow: 0 2px 3px rgba(51,51,51, .4);
        color: #666;
        font-family: monospace;
        font-size: 14px;
        margin: 20px 0;
        overflow: auto;
        padding: 20px;
        white-space: pre;
        white-space: pre-wrap;
        word-wrap: break-word;
      }
    </style>';
}

function wpscss_settings_show_errors($errors) {
  $allowed_html = array( 'strong' => array(), 'br' => array(), 'em' => array() );
  echo '<div class="scss_errors"><pre>';
  echo '<h6 style="margin: 15px 0;">Sass Compiling Error</h6>';

  foreach( $errors as $error) {
    echo '<p class="sass_error">';
    echo wp_kses('<strong>'. esc_html($error['file']) .'</strong> <br/><em>"'. esc_html($error['message']) .'"</em>', $allowed_html);
    echo '<p class="sass_error">';
  }

  echo '</pre></div>';

  add_action('wp_print_styles', 'wpscss_error_styles');
}

function wpscss_handle_errors() {
  global $wpscss_settings, $wpscss_compiler;

  $compile_errors = $wpscss_compiler->get_compile_errors();
  // Show to logged in users: we run on wp_loaded (after init), so the real auth check is available
  if ( !is_admin() && $wpscss_settings['errors'] === 'show-logged-in' && is_user_logged_in() && count($compile_errors) > 0) {
    wpscss_settings_show_errors($compile_errors);
    // Show in the header to anyone
  } else if ( !is_admin() && $wpscss_settings['errors'] === 'show' && count($compile_errors) > 0) {
    wpscss_settings_show_errors($compile_errors);
  } else { // Hide errors and send them to the PHP error log.
    foreach ($compile_errors as $error) {
      error_log('WP-SCSS: ' . $error['file'] . ' - ' . $error['message']);
    }
  }
}


/**
 * 8. ENQUEUE STYLES
 */

if ( $wpscss_settings['enqueue'] == '1' ) {
  function wpscss_enqueue_styles() {
    global $wpscss_compiler, $wpscss_options, $base_compiling_folder;
    $wpscss_compiler->enqueue_files($base_compiling_folder, $wpscss_options['css_dir']);
  }
  add_action('wp_enqueue_scripts', 'wpscss_enqueue_styles', 50);
}
