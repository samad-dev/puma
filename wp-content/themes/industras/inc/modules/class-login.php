<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Industras_Login' ) ) :
	class Industras_Login {
		public function __construct() {
			add_action( 'wp_ajax_industras_login', array( $this, 'ajax_login' ) );
			add_action( 'wp_ajax_nopriv_industras_login', array( $this, 'ajax_login' ) );

			add_action( 'wp_enqueue_scripts', array( $this, 'scripts' ), 10 );
		}

		public function scripts(){
			global $industras_version;
			wp_enqueue_script( 'industras-ajax-login', get_template_directory_uri() . '/assets/js/frontend/login.js', array('jquery'), $industras_version, true );
		}

		public function ajax_login() {
			do_action( 'industras_ajax_verify_captcha' );
			check_ajax_referer( 'ajax-industras-login-nonce', 'security-login' );
			$info                  = array();
			$info['user_login']    = $_REQUEST['username'];
			$info['user_password'] = $_REQUEST['password'];
			$info['remember']      = $_REQUEST['remember'];

			$user_signon = wp_signon( $info, false );
			if ( is_wp_error( $user_signon ) ) {
				wp_send_json( array(
					'status' => false,
					'msg'    => esc_html__( 'Wrong username or password. Please try again!!!', 'industras' )
				) );
			} else {
				wp_set_current_user( $user_signon->ID );
				wp_send_json( array(
					'status' => true,
					'msg'    => esc_html__( 'Signin successful, redirecting...', 'industras' )
				) );
			}
		}
	}
new Industras_Login();
endif;
