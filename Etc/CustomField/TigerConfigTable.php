<?php
namespace FME_PAR\Etc\CustomField;

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tier Configuration Table custom field.
 *
 * Renders a dynamic, editable table of loyalty tiers with columns:
 *   - Tier Name        (text input)
 *   - Min Points       (integer number input)
 *   - Points Multiplier (decimal number input)
 *   - Badge Color      (WP color-picker input)
 *   - Actions          (remove button)
 *
 * Data is stored as an indexed array of associative arrays:
 *
 *   array(
 *       array(
 *           'tier_name'         => 'Bronze',
 *           'min_points'        => 0,
 *           'points_multiplier' => 1,
 *           'badge_color'       => '#cd7f32',
 *       ),
 *       ...
 *   )
 *
 * Usage in settings defaults:
 *
 *   'tier_config' => array(
 *       'type'        => 'tier_config_table',
 *       'label'       => 'Tier Configuration',
 *       'description' => 'Define loyalty tiers for your reward program.',
 *       'value'       => array(
 *           array( 'tier_name' => 'Bronze',   'min_points' => 0,    'points_multiplier' => 1,   'badge_color' => '#cd7f32' ),
 *           array( 'tier_name' => 'Silver',   'min_points' => 500,  'points_multiplier' => 1.5, 'badge_color' => '#c0c0c0' ),
 *           array( 'tier_name' => 'Gold',     'min_points' => 2000, 'points_multiplier' => 2,   'badge_color' => '#ffd700' ),
 *           array( 'tier_name' => 'Platinum', 'min_points' => 5000, 'points_multiplier' => 3,   'badge_color' => '#b0c4de' ),
 *       ),
 *   ),
 *
 * @package FME_PAR
 * @since   1.0.0
 */
class TigerConfigTable extends \FME_PAR\Core\Woo\IWooField {

	/**
	 * Renders the complete tier-configuration container (overrides tr-based row).
	 *
	 * This method is called by WooSettingsRenderer when the field type is listed
	 * as a container type, so it must return self-contained HTML (no wrapping <tr>).
	 *
	 * @param string $section_key  Top-level settings section key, used for input names.
	 * @param string $field_key    Field key within the section.
	 * @param array  $field        Field configuration: 'label', 'description', 'value'.
	 * @return string              Full HTML for the tier configuration block.
	 */
	public function renderFieldRow( $section_key, $field_key, $field ) {
		// echo '<pre>';
		// print_r($field);
		// echo '</pre>';

		// Resolve saved rows; fall back to empty list.
		$rows           = ( isset( $field['value'] ) && is_array( $field['value'] ) )
							? array_values( $field['value'] )
							: array();
		$label          = isset( $field['label'] )       ? $field['label']       : __( 'Tier Configuration', 'reward-points-and-loyalty-program' );
		$desc           = isset( $field['description'] ) ? $field['description'] : '';
		$input_name_base = esc_attr( $section_key . '[' . $field_key . ']' );
		$table_id        = 'fme-tier-table-body-' . sanitize_html_class( $field_key );

		ob_start();
		?>
		<div class="fme-tier-config-wrap" style="margin: 10px 0 20px 0;">

			<?php if ( $label ) : ?>
			<h3 style="
				margin: 0 0 0 0;
				padding: 12px 16px;
				font-size: 14px;
				font-weight: 600;
				color: #23282d;
				background: #f9f9f9;
				border: 1px solid #e2e4e7;
				border-bottom: none;
				border-radius: 3px 3px 0 0;
			"><?php echo esc_html( $label ); ?></h3>
			<?php endif; ?>

			<table class="wp-list-table widefat fixed striped fme-tier-table" style="border-radius: 0 0 3px 3px; overflow: hidden;">
				<thead>
					<tr>
						<th class="manage-column" style="width: 28%;"><?php esc_html_e( 'Tier Name', 'reward-points-and-loyalty-program' ); ?></th>
						<th class="manage-column" style="width: 22%;"><?php esc_html_e( 'Min Points Required', 'reward-points-and-loyalty-program' ); ?></th>
						<th class="manage-column" style="width: 22%;"><?php esc_html_e( 'Points Multiplier', 'reward-points-and-loyalty-program' ); ?></th>
						<th class="manage-column" style="width: 16%;"><?php esc_html_e( 'Badge Color', 'reward-points-and-loyalty-program' ); ?></th>
						<th class="manage-column" style="width: 12%; text-align: center;"><?php esc_html_e( 'Remove', 'reward-points-and-loyalty-program' ); ?></th>
					</tr>
				</thead>
				<tbody id="<?php echo esc_attr( $table_id ); ?>">
					<?php
					if ( ! empty( $rows ) ) :
						foreach ( $rows as $index => $row ) :
							/* Sanitize each column value. */
						$tier_name         = isset( $row['name'] )        ? $row['name']        : '';
						$min_points        = isset( $row['min_points'] )  ? $row['min_points']  : 0;
						$points_multiplier = isset( $row['multiplier'] )  ? $row['multiplier']  : 1;
						$badge_color       = isset( $row['color'] )       ? $row['color']       : '#000000';
							?>
					<tr class="fme-tier-row">
						<td>
							<input
								type="text"
								class="regular-text"
								name="<?php echo esc_attr( $input_name_base . '[' . $index . '][name]' ); ?>"
								value="<?php echo esc_attr( $tier_name ); ?>"
								placeholder="<?php esc_attr_e( 'e.g. Bronze', 'reward-points-and-loyalty-program' ); ?>"
								style="width: 100%;"
							/>
						</td>
						<td>
							<input
								type="number"
								class="small-text"
								min="0"
								step="1"
								name="<?php echo esc_attr( $input_name_base . '[' . $index . '][min_points]' ); ?>" 
								value="<?php echo esc_attr( $min_points ); ?>"
								style="width: 80px;"
							/>
						</td>
						<td>
							<input
								type="number"
								class="small-text"
								min="0"
								step="0.01"
								name="<?php echo esc_attr( $input_name_base . '[' . $index . '][multiplier]' ); ?>"
								value="<?php echo esc_attr( $points_multiplier ); ?>"
								style="width: 80px;"
							/>
						</td>
						<td>
							<input
								type="text"
								class="fme-tier-color-picker"
								name="<?php echo esc_attr( $input_name_base . '[' . $index . '][color]' ); ?>"
								value="<?php echo esc_attr( $badge_color ); ?>"
								data-default-color="<?php echo esc_attr( $badge_color ); ?>"
							/>
						</td>
						<td style="text-align: center; vertical-align: middle;">
							<button
								type="button"
								class="button fme-remove-tier-row"
								data-table-id="<?php echo esc_attr( $table_id ); ?>"
								data-name-base="<?php echo esc_attr( $input_name_base ); ?>"
								title="<?php esc_attr_e( 'Remove this tier', 'reward-points-and-loyalty-program' ); ?>"
								style="color: #a00; border-color: #a00; background: #fff4f4; padding: 2px 8px;"
							>&times;</button>
						</td>
					</tr>
							<?php
						endforeach;
					else :
						?>
					<tr class="fme-tier-no-rows">
						<td colspan="5" style="text-align: center; color: #777; font-style: italic; padding: 20px;">
							<?php esc_html_e( 'No tiers configured yet. Click &quot;+ Add Tier&quot; to get started.', 'reward-points-and-loyalty-program' ); ?>
						</td>
					</tr>
					<?php endif; ?>
				</tbody>
			</table>

			<div style="margin-top: 8px; display: flex; align-items: center; gap: 10px;">
				<button
					type="button"
					class="button button-secondary fme-add-tier-row"
					data-table-id="<?php echo esc_attr( $table_id ); ?>"
					data-name-base="<?php echo esc_attr( $input_name_base ); ?>"
				>+ <?php esc_html_e( 'Add Tier', 'reward-points-and-loyalty-program' ); ?></button>

				<?php if ( $desc ) : ?>
				<span class="description" style="margin: 0;"><?php echo esc_html( $desc ); ?></span>
				<?php endif; ?>
			</div>

		</div><!-- .fme-tier-config-wrap -->

		<script type="text/javascript">
		(function($) {

			/* -------------------------------------------------------
			 * Initialise WP colour pickers for all existing rows.
			 * ------------------------------------------------------- */
			function fmeTierInitColorPickers( $context ) {
				$context.find('.fme-tier-color-picker').each(function() {
					if ( ! $(this).hasClass('wp-color-picker') ) {
						$(this).wpColorPicker({
							change: function(event, ui) {
								/* keep the hidden input in sync */
								$(this).val( ui.color.toString() );
							}
						});
					}
				});
			}

			/* -------------------------------------------------------
			 * Re-index all name attributes in a tbody so they remain
			 * sequential after a row is added or removed.
			 * ------------------------------------------------------- */
			function fmeTierReIndex( $tbody, nameBase ) {
				$tbody.find('tr.fme-tier-row').each(function( newIdx ) {
					$(this).find('input[name]').each(function() {
						/* names look like: section[field][0][tier_name] */
						/* we replace the row-index portion                */
						var name = $(this).attr('name');
						name = name.replace(
							new RegExp( nameBase.replace(/[\[\]]/g, '\\$&') + '\\[\\d+\\]' ),
							nameBase + '[' + newIdx + ']'
						);
						$(this).attr('name', name);
					});
				});
			}

			$(document).ready(function() {

				/* Initialise colour pickers on page load. */
				$('.fme-tier-table').each(function() {
					fmeTierInitColorPickers( $(this) );
				});

				/* ---- ADD ROW ---- */
				$(document).on('click', '.fme-add-tier-row', function() {
					var tableId  = $(this).data('table-id');
					var nameBase = $(this).data('name-base');
					var $tbody   = $('#' + tableId);

					/* Remove the "no rows" placeholder if present. */
					$tbody.find('.fme-tier-no-rows').remove();

					var newIdx = $tbody.find('tr.fme-tier-row').length;

					var $row = $(
						'<tr class="fme-tier-row">' +
							'<td>' +
								'<input type="text" class="regular-text"' +
								' name="' + nameBase + '[' + newIdx + '][name]"' +
								' value="" placeholder="<?php echo esc_js( __( 'e.g. Platinum', 'reward-points-and-loyalty-program' ) ); ?>"' +
								' style="width:100%;" />' +
							'</td>' +
							'<td>' +
								'<input type="number" class="small-text" min="0" step="1"' +
								' name="' + nameBase + '[' + newIdx + '][min_points]"' + 
								' value="0" style="width:80px;" />' +
							'</td>' +
							'<td>' +
								'<input type="number" class="small-text" min="0" step="0.01"' +
								' name="' + nameBase + '[' + newIdx + '][multiplier]"' +
								' value="1" style="width:80px;" />' +
							'</td>' +
							'<td>' +
								'<input type="text" class="fme-tier-color-picker"' +
								' name="' + nameBase + '[' + newIdx + '][color]"' +
								' value="#000000" data-default-color="#000000" />' +
							'</td>' +
							'<td style="text-align:center;vertical-align:middle;">' +
								'<button type="button" class="button fme-remove-tier-row"' +
								' data-table-id="' + tableId + '"' +
								' data-name-base="' + nameBase + '"' +
								' style="color:#a00;border-color:#a00;background:#fff4f4;padding:2px 8px;"' +
								' title="<?php echo esc_js( __( 'Remove this tier', 'reward-points-and-loyalty-program' ) ); ?>">&times;</button>' +
							'</td>' +
						'</tr>'
					);

					$tbody.append( $row );

					/* Initialise colour picker on the newly appended row. */
					fmeTierInitColorPickers( $row );
				});

				/* ---- REMOVE ROW ---- */
				$(document).on('click', '.fme-remove-tier-row', function() {
					var tableId  = $(this).data('table-id');
					var nameBase = $(this).data('name-base');
					var $tbody   = $('#' + tableId);

					/* Destroy the colour-picker widget before removal to avoid orphaned DOM. */
					$(this).closest('tr').find('.fme-tier-color-picker').each(function() {
						if ( $(this).hasClass('wp-color-picker') || $(this).iris !== undefined ) {
							try { $(this).wpColorPicker('destroy'); } catch(e) { /* noop */ }
						}
					});

					$(this).closest('tr.fme-tier-row').remove();

					/* Re-index remaining rows. */
					fmeTierReIndex( $tbody, nameBase );

					/* Show placeholder if no rows remain. */
					if ( $tbody.find('tr.fme-tier-row').length === 0 ) {
						$tbody.append(
							'<tr class="fme-tier-no-rows">' +
								'<td colspan="5" style="text-align:center;color:#777;font-style:italic;padding:20px;">' +
								'<?php echo esc_js( __( 'No tiers configured yet. Click &quot;+ Add Tier&quot; to get started.', 'reward-points-and-loyalty-program' ) ); ?>' +
								'</td>' +
							'</tr>'
						);
					}
				});

			}); /* end ready */

		})(jQuery);
		</script>
		<?php
		return ob_get_clean();
	}

	/**
	 * Implements the abstract method from IWooField.
	 *
	 * When called standalone (e.g. from renderFieldRow of the parent), this simply
	 * delegates to the full renderFieldRow method.
	 *
	 * @param string $section_key  Section key.
	 * @param string $field_key    Field key.
	 * @param array  $field        Field configuration.
	 * @return string HTML output.
	 */
	public function renderField( $section_key, $field_key, $field ) {
		return $this->renderFieldRow( $section_key, $field_key, $field );
	}
}
