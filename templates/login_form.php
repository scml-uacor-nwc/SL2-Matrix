<div class="scml_login_form_wrapper">
  <div class="login-form-container scml-login-form">
    <h2>DISTI SL2</h2>
      <?php 
        $attributes = array(
          'show_title' => true,
          'errors' => array(),
          'redirect' => home_url()
        );
      ?>
      <?php if ( $attributes['show_title'] ) : ?>
          <h2><?php _e( 'Sign In', 'sl2' ); ?></h2>
      <?php endif; ?>

      <!-- Show errors if there are any -->
      <?php if ( count( $attributes['errors'] ) > 0 ) : ?>
          <?php foreach ( $attributes['errors'] as $error ) : ?>
              <p class="login-error">
                  <?php echo wp_kses_post( $error ); ?>
              </p>
          <?php endforeach; ?>
      <?php endif; ?>

      <?php
          wp_login_form(
              array(
                  'label_username' => __( 'Email', 'sl2' ),
                  'label_log_in' => __( 'Entrar', 'sl2' ),
                  'redirect' => $attributes['redirect'],
              )
          );
      ?>
      
      <a class="forgot-password" href="<?php echo esc_url( wp_lostpassword_url() ); ?>">
          <?php _e( 'Esqueceu-se da sua password?', 'sl2' ); ?>
      </a>
  </div>
</div>
<style>
@import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@200&display=swap');

/* Prevent page scroll when login form is active */
body {
    overflow: hidden !important;
}

.scml_login_form_wrapper * {
  font-family: "Montserrat", sans-serif !important;
}

.scml_login_form_wrapper {
    position: fixed;
    top: 0;
    left: 0;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    min-width: 100vw;
    background: linear-gradient(45deg, #eeeeee, #ffffff);
    z-index: 999999;
    overflow: hidden;
}

.login-form-container {
    background-color: rgba(255, 255, 255, 0.2);
    border: 1px solid #e5e5e5;
    padding: 20px;
    position: relative;
    width: 50%;
    box-shadow: 0 12px 15px 0 rgba(0, 0, 0, .24), 0 17px 50px 0 rgba(0, 0, 0, .19);
    z-index: 1000000;
}

.login-form-container::after {
    content: '';
    position: absolute;
    right: 50px;
    bottom: -30px;
    width: 100px;
    height: 100px;
    background-image: url('<?php echo plugin_dir_url( __FILE__ ) . "../assets/logo.png"; ?>');
    background-repeat: no-repeat;
    background-size: 100px;
    z-index: -1;
}

.login-form-container h2 {
    margin-bottom: 20px;
}

.login-username,
.login-password {
    display: grid;
}

.login-username label,
.login-password label {
    text-transform: uppercase;
    font-weight: bold;
    color: rgba(0, 0, 0, 0.5);
}

.scml-login-form input {
    height: 20px;
    padding: 10px;
    margin-bottom: 20px;
    border: 1px solid #e5e5e5;
    position: relative;
    z-index: 1000001;
}

p.login-remember label {
    display: flex;
    flex-direction: row;
    justify-content: flex-start;
    margin-bottom: 20px;
    border: 0;
}

p.login-remember label input {
    border: none;
    outline: none;
}

.login-error {
    background-color: #f2dede;
    border: 1px solid #ebccd1;
    color: #a94442;
    margin: 0 0 20px;
    padding: 10px 20px;
}

.forgot-password {
    display: block;
    margin-top: 20px;
}

.login-submit input {
    background-color: #707070;
    opacity: 0.8;
    width: 50%;
    height: 40px;
    font-size: 16px;
    cursor: pointer !important;
    color: #fff;
    position: relative;
    z-index: 1000001;
    transition: background-color 0.3s;
    border: none;
}

.login-submit input:hover {
    background-color: #005580;
}
</style>
