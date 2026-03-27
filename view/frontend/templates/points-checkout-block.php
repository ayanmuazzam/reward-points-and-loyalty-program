<?php
/**
 * Checkout page points block
 *
 * @var int    $points_earned
 * @var int    $user_balance
 * @var float  $points_value
 * @var bool   $can_redeem
 * @var string $checkout_earning_msg
 * @var string $cart_redemption_msg
 * @var PointsService $points_service
 * @var CartRedemption $points_model
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$has_balance = $user_balance > 0;
?>
<div class="fme-par-checkout-points-block fme-par-points-notice"<?php echo ! empty( $container_style ) ? ' style="' . esc_attr( $container_style ) . '"' : ''; ?> role="region" aria-label="<?php esc_attr_e( 'Points and rewards', 'reward-points-and-loyalty-program' ); ?>">
	<header class="fme-par-notice-header">
		<div class="fme-par-points-icon" aria-hidden="true">
			<span>★</span>
		</div>
		<div class="fme-par-notice-header-inner">
			<span class="fme-par-notice-title"><?php esc_html_e( 'Rewards', 'reward-points-and-loyalty-program' ); ?></span>
			<?php if ( $has_balance ) : ?>
				<div class="fme-par-points-meta">
					<span class="fme-par-pill fme-par-pill-balance">
						<?php
						printf(
							/* translators: %s: points balance */
							esc_html__( 'Balance: %s pts', 'reward-points-and-loyalty-program' ),
							esc_html( number_format_i18n( $user_balance ) )
						);
						?>
					</span>
					<?php if ( $points_value > 0 ) : ?>
						<span class="fme-par-pill fme-par-pill-soft fme-par-pill-value">
							<?php
							printf(
								/* translators: %s: points value */
								esc_html__( 'Worth %s', 'reward-points-and-loyalty-program' ),
								wp_kses_post( wc_price( $points_value ) )
							);
							?>
						</span>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</header>

	<div class="fme-par-points-content">
		<?php if ( $points_earned > 0 ) : ?>
			<section class="fme-par-notice-earning" aria-live="polite">
				<p class="fme-par-checkout-earning-msg"><?php echo esc_html( $checkout_earning_msg ); ?></p>
			</section>
		<?php endif; ?>

		<?php if ( $can_redeem ) : ?>
			<section class="fme-par-notice-redemption">
				<p class="fme-par-checkout-redemption-msg"><?php echo wp_kses_post( $cart_redemption_msg ); ?></p>
				<div class="fme-par-redeem-form">
					<div class="fme-par-redeem-row">
						<label for="fme_par_checkout_points_input" class="fme-par-redeem-label"><?php esc_html_e( 'Points to redeem', 'reward-points-and-loyalty-program' ); ?></label>
						<div class="fme-par-redeem-actions">
							<?php
							$max_discount = $points_service->getMaxDiscountForCart( WC()->cart->get_subtotal() );
							$max_points   = $points_service->discountValueToPoints( $max_discount );
							$max_points   = min( $max_points, $user_balance );
							$allow_partial = $points_service->isPartialRedemptionAllowed();
							?>
							<?php if ( $allow_partial ) : ?>
								<input type="number" id="fme_par_checkout_points_input" class="fme-par-points-input" min="0" max="<?php echo esc_attr( $max_points ); ?>" value="0" data-max="<?php echo esc_attr( $max_points ); ?>" data-balance="<?php echo esc_attr( $user_balance ); ?>" placeholder="0" aria-describedby="fme_par_checkout_points_input_hint" />
								<span id="fme_par_checkout_points_input_hint" class="fme-par-input-hint">
								<?php 
								echo esc_html( sprintf( 
									/* translators: %s: maximum points */
									__( 'Max %s', 'reward-points-and-loyalty-program' ), number_format_i18n( $max_points ) ) ); 
								?>
									</span>
								<div class="fme-par-redeem-buttons">
									<button
										type="button"
										class="button fme-par-redeem-btn fme-par-apply-points fme-par-btn-primary"
										data-original-text="<?php echo esc_attr__( 'Apply Points', 'reward-points-and-loyalty-program' ); ?>"
										data-applied-text="<?php echo esc_attr__( 'Applied', 'reward-points-and-loyalty-program' ); ?>"
										<?php echo $points_model->getPointsToRedeem() > 0 ? 'disabled="disabled"' : ''; ?>
									><?php echo esc_html( $points_model->getPointsToRedeem() > 0 ? __( 'Applied', 'reward-points-and-loyalty-program' ) : __( 'Apply Points', 'reward-points-and-loyalty-program' ) ); ?></button>
									<button
										type="button"
										class="button fme-par-redeem-btn fme-par-remove-points fme-par-btn-secondary"
										style="<?php echo $points_model->getPointsToRedeem() > 0 ? '' : 'display:none;'; ?>"
									><?php esc_html_e( 'Remove', 'reward-points-and-loyalty-program' ); ?></button>
								</div>
							<?php else : ?>
								<div class="fme-par-redeem-buttons">
									<button
										type="button"
										class="button fme-par-redeem-btn fme-par-apply-points fme-par-btn-primary"
										data-points="<?php echo esc_attr( $user_balance ); ?>"
										data-original-text="<?php echo esc_attr__( 'Redeem All Points', 'reward-points-and-loyalty-program' ); ?>"
										data-applied-text="<?php echo esc_attr__( 'Applied', 'reward-points-and-loyalty-program' ); ?>"
										<?php echo $points_model->getPointsToRedeem() > 0 ? 'disabled="disabled"' : ''; ?>
									><?php echo esc_html( $points_model->getPointsToRedeem() > 0 ? __( 'Applied', 'reward-points-and-loyalty-program' ) : __( 'Redeem All Points', 'reward-points-and-loyalty-program' ) ); ?></button>
									<button
										type="button"
										class="button fme-par-redeem-btn fme-par-remove-points fme-par-btn-secondary"
										style="<?php echo $points_model->getPointsToRedeem() > 0 ? '' : 'display:none;'; ?>"
									><?php esc_html_e( 'Remove', 'reward-points-and-loyalty-program' ); ?></button>
								</div>
							<?php endif; ?>
						</div>
					</div>
				</div>
				<p class="fme-par-points-feedback" id="fme_par_checkout_feedback" style="display:none;" role="status" aria-live="polite"></p>
			</section>
		<?php elseif ( $has_balance && ! $can_redeem ) : ?>
			<section class="fme-par-notice-min-required">
				<p class="fme-par-checkout-min-required">
					<?php
					echo wp_kses_post(
						sprintf(
							/* translators: %s: minimum cart amount */
							__( 'Minimum cart total of %s required to redeem points.', 'reward-points-and-loyalty-program' ),
							wc_price( $points_service->getMinCartSubtotalForRedemption() )
						)
					);
					?>
				</p>
			</section>
		<?php endif; ?>
	</div>
</div>
