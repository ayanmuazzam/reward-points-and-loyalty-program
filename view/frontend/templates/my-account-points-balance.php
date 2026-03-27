<?php
/**
 * My Account points balance display
 *
 * @var int    $balance
 * @var float  $points_value
 * @var string $message
 * @var array|null $tier        Current loyalty tier (name, min_points, multiplier, color)
 * @var string     $tier_basis  Basis used for tiers (lifetime_earned, balance, spent)
 * @var float      $tier_metric Raw metric value for current user (points or amount)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="fme-par-my-account-points">
	<div class="fme-par-points-balance-card">
		<p class="fme-par-points-message"><?php echo esc_html( $message ); ?></p>
		<?php if ( $points_value > 0 ) : ?>
			<p class="fme-par-points-value">
			<?php 
			echo wp_kses_post( 
				sprintf(
					/* translators: %s: points value */
					__( 'Worth %s', 'reward-points-and-loyalty-program' ), wc_price( $points_value ) ) 
			); 
			?>
			</p>
		<?php endif; ?>

		<?php if ( ! empty( $tier ) && is_array( $tier ) ) : ?>
			<?php
			$tier_name   = isset( $tier['name'] ) ? (string) $tier['name'] : '';
			$tier_color  = isset( $tier['color'] ) ? (string) $tier['color'] : '';
			$multiplier  = isset( $tier['multiplier'] ) ? (float) $tier['multiplier'] : 1.0;
			$metric      = isset( $tier_metric ) ? (float) $tier_metric : 0.0;

			// Human‑readable basis label.
			$basis_label = '';
			if ( isset( $tier_basis ) ) {
				switch ( $tier_basis ) {
					case 'balance':
						$basis_label = __( 'Current Points Balance', 'reward-points-and-loyalty-program' );
						break;
					case 'spent':
						$basis_label = __( 'Total Amount Spent', 'reward-points-and-loyalty-program' );
						break;
					case 'lifetime_earned':
					default:
						$basis_label = __( 'Lifetime Points Earned', 'reward-points-and-loyalty-program' );
						break;
				}
			}
			?>
			<div class="fme-par-loyalty-tier" style="margin-top: 10px;">
				<div class="fme-par-loyalty-tier-badge" style="<?php echo $tier_color ? 'display:inline-block;padding:4px 10px;border-radius:20px;background-color:' . esc_attr( $tier_color ) . ';color:#ffffff;font-weight:600;' : 'font-weight:600;'; ?>">
					<?php 
					echo esc_html( 
						sprintf( 
							/* translators: %s: tier name */
							__( 'Your Tier: %s', 'reward-points-and-loyalty-program' ), $tier_name ) 
					); 
					?>
				</div>
				<p class="fme-par-loyalty-tier-meta" style="margin-top:6px;font-size:12px;color:#555;">
					<?php
					/* translators: 1: tier basis label, 2: metric value, 3: multiplier */
					echo esc_html(
						sprintf(
							/* translators: 1: tier basis label, 2: metric value, 3: multiplier */
							__( '%1$s: %2$s. Tier multiplier: x%3$s on earned points.', 'reward-points-and-loyalty-program' ),
							$basis_label,
							( 'spent' === ( $tier_basis ?? '' ) ) ? wc_price( $metric ) : number_format_i18n( $metric ),
							number_format_i18n( $multiplier, 2 )
						)
					);
					?>
				</p>
			</div>
		<?php endif; ?>
	</div>
</div>
