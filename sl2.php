<?php
/**
* Plugin Name: SL2
* Plugin URI: https://libraries.scml.pt/plugins/scml-sl2/
* Description: SL2 extended - Custom login system for SCML websites.
* Version: 2.0.0
* Requires at least: 5.2
* Requires PHP:      7.2
* Author: DISTI/SCML
* Author URI: https://pedromatias.dev
* License: GPL-2.0+
* License URI: http://www.gnu.org/licenses/gpl-2.0.txt
* Text Domain:       sl2
* Domain Path:       /languages
*/

class SL2_Class {
/** 
* 
* To keep the initialization fast, only add filter and action 
* hooks in the constructor. 
*/
  public function __construct() {
    add_shortcode( 'sl2_login_form', array( $this, 'render_login_form' ) );
    add_action('login_form_login', array( $this, 'redirect_to_custom_login' ));
    add_filter( 'authenticate', array( $this, 'maybe_redirect_at_authenticate' ), 101, 3 );
    add_filter( 'login_redirect', array( $this, 'redirect_after_login' ), 10, 3 );
    add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );
  }

/**
* Enqueue plugin styles
*/
  public function enqueue_styles() {
    // Load on all pages - the CSS is namespaced so it won't affect other pages
    // This ensures it loads even when has_shortcode() doesn't detect it properly
    global $post;
    if ( is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'sl2_login_form' ) ) {
        wp_enqueue_style( 'sl2-login-form', plugin_dir_url( __FILE__ ) . 'assets/css/login-form.css', array(), '1.1.2' );
    }
  }
  

/** 
* Plugin activation hook. 
* 
* Creates all WordPress pages needed by the plugin. 
*/
  public static function plugin_activated() {
    // Information needed for creating the plugin's pages 
    // mamber-login for the login page
    // account page page for the account page
    $page_definitions = array(
        'disti-nwc' => array(
            'title' => __( 'Sign In', 'sl2_login' ),
            'content' => '[sl2_login_form]' // This is the shortcode for the login form [custom-login-form]
        ),
        'member-account' => array(
            'title' => __( 'Your Account', 'sl2_login' ),
            'content' => '[account-info]'
        ),
    );
    foreach ( $page_definitions as $slug => $page ) {
        // Check that the page doesn't exist already 
        $query = new WP_Query( 'pagename=' . $slug );
        if ( ! $query->have_posts() ) {
            // Add the page using the data from the array above 
            wp_insert_post(
                array(
                    'post_content'   => $page['content'],
                    'post_name'      => $slug,
                    'post_title'     => $page['title'],
                    'post_status'    => 'publish',
                    'post_type'      => 'page',
                    'ping_status'    => 'closed',
                    'comment_status' => 'closed',
                )
            );
        }
    }
  }

/**
* Render the login form 
*/
  public function render_login_form( $attributes, $content = null ) {
    // Parse shortcode attributes 
    $default_attributes = array( 'show_title' => false );
    $attributes = shortcode_atts( $default_attributes, $attributes );
    $show_title = $attributes['show_title'];
    if ( is_user_logged_in() ) {
        return __( 'You are already signed in.', 'personalize-login' );
    }
    
    // Pass the redirect parameter to the WordPress login functionality: by default,
    // don't specify a redirect, but if a valid redirect URL has been passed as
    // request parameter, use it.
    $attributes['redirect'] = '';
    if ( isset( $_REQUEST['redirect_to'] ) ) {
        $attributes['redirect'] = wp_validate_redirect( sanitize_text_field( wp_unslash( $_REQUEST['redirect_to'] ) ), $attributes['redirect'] );
    }

    // Error messages
    $errors = array();
    if ( isset( $_REQUEST['login'] ) ) {
        $error_codes = explode( ',', sanitize_text_field( wp_unslash( $_REQUEST['login'] ) ) );
        foreach ( $error_codes as $code ) {
            $errors []= $this->get_error_message( $code );
        }
    }
    $attributes['errors'] = $errors;

    // Render the login form using an external template 
    return $this->get_template_html( 'login_form', $attributes );
  }

/**
* Renders the contents of the given template to a string and returns it.
*
* @param string $template_name The name of the template to render (without .php)
* @param array $attributes The PHP variables for the template
*
* @return string The contents of the template.
*/
  private function get_template_html( $template_name, $attributes = null ) {
    if ( ! $attributes ) {
        $attributes = array();
    }

    // Sanitize template name to prevent path traversal
    $template_name = preg_replace( '/[^a-z0-9_\-]/', '', $template_name );

    // Build the full template path
    $template_path = plugin_dir_path( __FILE__ ) . 'templates/' . $template_name . '.php';

    // Verify the template file exists and is within the templates directory
    if ( ! file_exists( $template_path ) || strpos( realpath( $template_path ), realpath( plugin_dir_path( __FILE__ ) . 'templates' ) ) !== 0 ) {
        return '';
    }

    ob_start();
    do_action( 'sl2_before_' . $template_name );
    require( $template_path );
    do_action( 'sl2_after_' . $template_name );
    $html = ob_get_contents();
    ob_end_clean();

    return $html;
  }

/**
 * Redirect the user to the custom login page instead of wp-login.php.
 */
  public function redirect_to_custom_login() {
    if ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] === 'GET' ) {
        $redirect_to = isset( $_REQUEST['redirect_to'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['redirect_to'] ) ) : null;
        if ( is_user_logged_in() ) {
            $this->redirect_logged_in_user( $redirect_to );
            exit;
        }
        // The rest are redirected to the login page
        $login_url = home_url( 'disti-nwc' );
        if ( ! empty( $redirect_to ) ) {
            $login_url = add_query_arg( 'redirect_to', $redirect_to, $login_url );
        }
        wp_redirect( $login_url );
        exit;
    }
  }

/**
 * Redirect logged-in users to the admin dashboard
 * @param string $redirect_to An optional redirect_to URL
 */
  private function redirect_logged_in_user( $redirect_to = null ) {
    // All logged-in users are redirected to the admin dashboard
    if ( $redirect_to ) {
        wp_safe_redirect( $redirect_to );
    } else {
        wp_redirect( admin_url() );
    }
  }

/**
* Redirect the user after authentication if there were any errors.
*
* @param Wp_User|Wp_Error $user The signed in user, or the errors that have occurred during login.
* @param string $username The user name used to log in.
* @param string $password The password used to log in.
*
* @return Wp_User|Wp_Error The logged in user, or error information if there were errors.
*/
  function maybe_redirect_at_authenticate( $user, $username, $password ) {
    // Check if the earlier authenticate filter functions have found errors
    if ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] === 'POST' ) {
        // Note: wp_login_form() already includes CSRF protection via WordPress nonces
        if ( is_wp_error( $user ) ) {
            $error_codes = join( ',', $user->get_error_codes() );
            $login_url = home_url( 'disti-nwc' );
            $login_url = add_query_arg( 'login', $error_codes, $login_url );
            wp_redirect( $login_url );
            exit;
        }
    }
    return $user;
  }

/**
 * Finds and returns a matching error message for the given error code.
 * @param string $error_code The error code to look up.
 * @return string An error message.
 */
  private function get_error_message( $error_code ) {
    switch ( $error_code ) {
        case 'empty_username':
            return __( 'Esqueceu-se do nome utilizador? Utilize o seu email.', 'sl2' );
        case 'empty_password':
            return __( 'Necessita introduzir a sua password.', 'sl2' );
        case 'invalid_username':
            return __( "Não encontrámos nenhum utilizador com esse endereço de email. Confirme o email e tente de novo.", 'sl2' );
        case 'incorrect_password':
            $err = __( "A password introduzida não corresponde. <a href='%s'>Esqueceu-se da password</a>?", 'sl2' );
            return sprintf( $err, wp_lostpassword_url() );
        default:
            break;
    }
    return __( 'Ocorreu um erro desconhecido. Por favor tente mais tarde.', 'sl2' );
  }

  /** 
* Returns the URL to which the user should be redirected after the (successful) login. 
* 
* @param string $redirect_to The redirect destination URL. 
* @param string $requested_redirect_to The requested redirect destination URL passed as a parameter. 
* @param WP_User|WP_Error $user WP_User object if login was successful, WP_Error object otherwise. 
* 
* @return string Redirect URL 
*/
public function redirect_after_login( $redirect_to, $requested_redirect_to, $user ) {
  $redirect_url = admin_url();
  if ( ! isset( $user->ID ) ) {
      return $redirect_url;
  }

  // All users are redirected to the admin dashboard after login
  if ( $requested_redirect_to != '' ) {
      // Use the requested redirect if one was specified
      $redirect_url = $requested_redirect_to;
  } else {
      // Default: redirect to admin dashboard
      $redirect_url = admin_url();
  }

  return wp_validate_redirect( $redirect_url, admin_url() );
}

}

// Initialize the plugin 
$sl2 = new SL2_Class();

// Create the custom pages at plugin activation 
register_activation_hook( __FILE__, array( 'SL2_Class', 'plugin_activated' ) );