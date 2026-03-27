<?php
/**
 * Emails Model
 *
 * Encapsulates settings and helpers for all points-related emails.
 *
 * @package FME_PAR
 * @subpackage Models
 * @since 1.0.0
 */

namespace FME_PAR\Models;

use FME_PAR\Core\Woo\WooSettings;

use function FME_PAR\isTruthy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Emails {
	/**
	 * Singleton instance.
	 *
	 * @var Emails|null
	 */
	private static $instance = null;

	/**
	 * Private constructor for singleton.
	 */
	private function __construct() {}

	/**
	 * Get the singleton instance.
	 *
	 * @return Emails
	 */
	public static function boot() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Build full HTML email body using the shared frontend template.
	 *
	 * @param string $subject Email subject line.
	 * @param string $body    Inner HTML body content.
	 * @return string         Complete HTML document.
	 */
	public function renderTemplate( $subject, $body ) {
		$header_footer_color      = '#2c3e50';
		$header_footer_font_color = '#ffffff';

		if ( function_exists( 'get_theme_mod' ) ) {
			$custom_color = get_theme_mod( 'fme_par_email_header_footer_color', '' );
			if ( ! empty( $custom_color ) ) {
				$header_footer_color = (string) $custom_color;
			}
			$custom_font_color = get_theme_mod( 'fme_par_email_header_footer_font_color', '' );
			if ( ! empty( $custom_font_color ) ) {
				$header_footer_font_color = (string) $custom_font_color;
			}
		}

		// Use the shared frontend email template.
		return \FME_PAR\Core\View::front(
			'email-template-front',
			array(
				'data' => array(
					'subject'                => (string) $subject,
					'body'                   => (string) $body,
					'headerFooterColor'      => $header_footer_color,
					'headerFooterFontColor'  => $header_footer_font_color,
				),
			)
		);
	}

	/**
	 * Get emails section settings.
	 *
	 * @return array
	 */
	public function getSettings() {
		$all = WooSettings::getSettings();
		return isset( $all['emails'] ) && is_array( $all['emails'] ) ? $all['emails'] : array();
	}

	/**
	 * Get a setting value from the emails section.
	 *
	 * @param string $key Setting key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	public function get( $key, $default = null ) {
		$s = $this->getSettings();
		if ( isset( $s[ $key ]['value'] ) ) {
			return $s[ $key ]['value'];
		}
		return $default;
	}

	public function isEarnedEmailEnabled() {
		return isTruthy( $this->get( 'email_earned_enable', true ) );
	}

	public function isRedeemedEmailEnabled() {
		return isTruthy( $this->get( 'email_redeemed_enable', true ) );
	}

	public function isExpiringEmailEnabled() {
		return isTruthy( $this->get( 'email_expiring_enable', true ) );
	}

	public function getEarnedSubject() {
		return (string) $this->get( 'email_earned_subject', __( 'You earned points!', 'reward-points-and-loyalty-program' ) );
	}

	public function getEarnedHeading() {
		return (string) $this->get( 'email_earned_heading', __( 'Points Earned', 'reward-points-and-loyalty-program' ) );
	}

	public function getRedeemedSubject() {
		return (string) $this->get( 'email_redeemed_subject', __( 'You redeemed points!', 'reward-points-and-loyalty-program' ) );
	}

	public function getRedeemedHeading() {
		return (string) $this->get( 'email_redeemed_heading', __( 'Points Redeemed', 'reward-points-and-loyalty-program' ) );
	}

	public function getExpiringSubject() {
		return (string) $this->get( 'email_expiring_subject', __( 'Your points are expiring soon!', 'reward-points-and-loyalty-program' ) );
	}

	public function getExpiringHeading() {
		return (string) $this->get( 'email_expiring_heading', __( 'Points Expiring Soon', 'reward-points-and-loyalty-program' ) );
	}

	public function getSenderName() {
		return (string) $this->get( 'email_sender_name', get_option( 'blogname', 'My Store' ) );
	}

	public function getSenderAddress() {
		return (string) $this->get( 'email_sender_address', get_option( 'admin_email', '' ) );
	}

	/**
	 * Build common email headers including content-type and From, if configured.
	 *
	 * @return array
	 */
	public function getHeaders() {
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		$sender_addr = trim( $this->getSenderAddress() );
		if ( '' !== $sender_addr ) {
			$headers[] = 'From: ' . sanitize_text_field( $this->getSenderName() ) . ' <' . sanitize_email( $sender_addr ) . '>';
		}

		return $headers;
	}
}
