<?php
namespace FME_PAR\Etc\CustomField;

use FME_PAR\Core\Woo\IWooField;
use FME_PAR\Models\PointsAndRewards;
use FME_PAR\Models\UserPoints;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manage Points Log table (admin).
 *
 * Renders a WooCommerce‑styled list of customer points (balance, earned, redeemed).
 * Search, sort, and pagination are handled client-side by DataTables.
 *
 * Used as a custom field type inside the "Manage Points" settings section.
 */
class ManagePointTable extends IWooField {

	/**
	 * Render the field content (inside the standard Woo settings row).
	 *
	 * @param string $section_key Section key.
	 * @param string $field_key   Field key.
	 * @param array  $field       Field config.
	 * @return string
	 */
	public function renderField( $section_key, $field_key, $field ) {
		$points_model   = PointsAndRewards::boot();
		$user_points    = UserPoints::boot();
		$rows           = $points_model->getCustomersPointsOverview();

		ob_start();
		?>
		<div class="fme-par-points-log-wrap">
			<p class="description" style="margin-top:0;">
				<?php esc_html_e( 'Overview of customer points: current balance, total points collected, and total points redeemed. Use the table search to filter by customer.', 'reward-points-and-loyalty-program' ); ?>
			</p>

			<div class="fme-par-points-log-wrap-inner">
				<table id="fme-par-points-table" class="wp-list-table widefat fixed striped fme-par-points-table">
					<thead>
						<tr>
							<th scope="col" class="manage-column column-email"><?php esc_html_e( 'Email', 'reward-points-and-loyalty-program' ); ?></th>
							<th scope="col" class="manage-column column-balance"><?php esc_html_e( 'Point Balance', 'reward-points-and-loyalty-program' ); ?></th>
							<th scope="col" class="manage-column column-collected"><?php esc_html_e( 'Points Collection', 'reward-points-and-loyalty-program' ); ?></th>
							<th scope="col" class="manage-column column-redeemed"><?php esc_html_e( 'Points Redeemed', 'reward-points-and-loyalty-program' ); ?></th>
							<th scope="col" class="manage-column column-actions"><?php esc_html_e( 'Actions', 'reward-points-and-loyalty-program' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( ! empty( $rows ) ) : ?>
							<?php foreach ( $rows as $row ) : ?>
								<?php
								$user_id        = (int) $row['user_id'];
								$user_email     = $row['user_email'];
								$user_name      = $row['display_name'] ? $row['display_name'] : sprintf( 
									/* translators: %d: user ID */
									__( 'User #%d', 'reward-points-and-loyalty-program' ), $user_id );
								$user_link      = $user_id ? get_edit_user_link( $user_id ) : '';
								$balance        = $user_points->getPointsBalance( $user_id );
								$total_earned   = isset( $row['total_earned'] ) ? (int) $row['total_earned'] : 0;
								$total_redeemed = isset( $row['total_redeemed'] ) ? (int) $row['total_redeemed'] : 0;
								?>
								<tr>
									<td>
										<?php if ( $user_link ) : ?>
											<a href="<?php echo esc_url( $user_link ); ?>">
												<?php echo esc_html( $user_email ); ?>
											</a>
										<?php else : ?>
											<?php echo esc_html( $user_email ); ?>
										<?php endif; ?>
										<br />
										<span class="description"><?php echo esc_html( $user_name ); ?></span>
									</td>
									<td>
										<?php echo esc_html( number_format_i18n( $balance ) ); ?>
									</td>
									<td>
										<?php echo esc_html( number_format_i18n( $total_earned ) ); ?>
									</td>
									<td>
										<?php echo esc_html( number_format_i18n( $total_redeemed ) ); ?>
									</td>
									<td>
										<div class="row-actions visible">
											<?php if ( $user_link ) : ?>
												<span class="view">
													<a href="<?php echo esc_url( $user_link ); ?>">
														<?php esc_html_e( 'View customer', 'reward-points-and-loyalty-program' ); ?>
													</a>
												</span>
											<?php endif; ?>
										</div>

										<div class="fme-par-adjust-points-inline" data-user-id="<?php echo esc_attr( $user_id ); ?>">
											<button type="button" class="button-link fme-par-adjust-points-toggle">
												<?php esc_html_e( 'Adjust points', 'reward-points-and-loyalty-program' ); ?>
											</button>
											<div class="fme-par-adjust-points-form" style="margin-top:6px; display:none;">
												<input
													type="number"
													class="small-text fme-par-adjust-amount"
													min="1"
													step="1"
													placeholder="<?php esc_attr_e( 'Points', 'reward-points-and-loyalty-program' ); ?>"
													style="width:80px;"
												/>
												<select class="fme-par-adjust-mode">
													<option value="add"><?php esc_html_e( 'Add', 'reward-points-and-loyalty-program' ); ?></option>
													<option value="remove"><?php esc_html_e( 'Remove', 'reward-points-and-loyalty-program' ); ?></option>
												</select>
												<input
													type="text"
													class="regular-text fme-par-adjust-note"
													placeholder="<?php esc_attr_e( 'Note (visible in log)', 'reward-points-and-loyalty-program' ); ?>"
													style="margin-top:4px; width:100%;"
												/>
												<button type="button" class="button button-primary fme-par-adjust-submit" style="margin-top:4px;">
													<?php esc_html_e( 'Apply', 'reward-points-and-loyalty-program' ); ?>
												</button>
												<div class="fme-par-adjust-feedback" style="margin-top:4px;"></div>
											</div>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
					<tfoot>
						<tr>
							<th scope="col" class="manage-column column-email"><?php esc_html_e( 'Email', 'reward-points-and-loyalty-program' ); ?></th>
							<th scope="col" class="manage-column column-balance"><?php esc_html_e( 'Point Balance', 'reward-points-and-loyalty-program' ); ?></th>
							<th scope="col" class="manage-column column-collected"><?php esc_html_e( 'Points Collection', 'reward-points-and-loyalty-program' ); ?></th>
							<th scope="col" class="manage-column column-redeemed"><?php esc_html_e( 'Points Redeemed', 'reward-points-and-loyalty-program' ); ?></th>
							<th scope="col" class="manage-column column-actions"><?php esc_html_e( 'Actions', 'reward-points-and-loyalty-program' ); ?></th>
						</tr>
					</tfoot>
				</table>
			</div>
		</div>

		<script type="text/javascript">
		(function($) {

			// Initialise DataTable for the points table (client‑side search + pagination).
			$(document).ready(function() {
				var $table = $('#fme-par-points-table'); 
				if ($table.length && $.fn.DataTable) {
					$table.DataTable({
						pageLength: 10,
						order: [],
						language: {
							search: '<?php echo esc_js( __( 'Search:', 'reward-points-and-loyalty-program' ) ); ?>',
							emptyTable: '<?php echo esc_js( __( 'No customers with points history.', 'reward-points-and-loyalty-program' ) ); ?>'
						}
					});
				}
			});
		})(jQuery);
		</script>
		<?php

		return ob_get_clean();
	}
}

