<?php
/**
 * Points History table
 *
 * @var array $history
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="fme-par-points-history">
	<table id="fme-par-points-history-table" class="woocommerce-orders-table woocommerce-MyAccount-orders shop_table shop_table_responsive my_account_orders account-orders-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Date', 'reward-points-and-loyalty-program' ); ?></th>
				<th><?php esc_html_e( 'Points', 'reward-points-and-loyalty-program' ); ?></th>
				<th><?php esc_html_e( 'Balance', 'reward-points-and-loyalty-program' ); ?></th>
				<th><?php esc_html_e( 'Type', 'reward-points-and-loyalty-program' ); ?></th>
				<th><?php esc_html_e( 'Note', 'reward-points-and-loyalty-program' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( ! empty( $history ) ) : ?>
				<?php foreach ( $history as $row ) : ?>
					<?php
					$points     = (int) $row['points'];
					$type_label = isset( $row['type_label'] ) ? $row['type_label'] : $row['type'];
					?>
					<tr>
						<td data-title="<?php esc_attr_e( 'Date', 'reward-points-and-loyalty-program' ); ?>">
							<?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $row['created_at'] ) ) ); ?>
						</td>
						<td data-title="<?php esc_attr_e( 'Points', 'reward-points-and-loyalty-program' ); ?>">
							<span class="<?php echo $points >= 0 ? 'points-earned' : 'points-spent'; ?>">
								<?php echo $points >= 0 ? '+' : ''; ?><?php echo esc_html( number_format_i18n( $points ) ); ?>
							</span>
						</td>
						<td data-title="<?php esc_attr_e( 'Balance', 'reward-points-and-loyalty-program' ); ?>">
							<?php echo esc_html( number_format_i18n( $row['balance_after'] ) ); ?>
						</td>
						<td data-title="<?php esc_attr_e( 'Type', 'reward-points-and-loyalty-program' ); ?>">
							<?php echo esc_html( $type_label ); ?>
						</td>
						<td data-title="<?php esc_attr_e( 'Note', 'reward-points-and-loyalty-program' ); ?>">
							<?php echo esc_html( ! empty( $row['note'] ) ? $row['note'] : '-' ); ?>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php else : ?>
				<tr>
					<td colspan="5">
						<?php esc_html_e( 'No points history yet. Earn some points to see your history here.', 'reward-points-and-loyalty-program' ); ?>
					</td>
				</tr>
			<?php endif; ?>
		</tbody>
	</table>
</div>
