<?php
namespace FME_PAR\Core\Woo\DefaultFields;

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class MediaImage extends \FME_PAR\Core\Woo\IWooField {

	public function renderField( $section_key, $field_key, $field ) {
		$image_url = isset( $field['value'] ) ? $field['value'] : '';
		$html = '<div class="media-field' . ( isset( $field['classes'] ) ? ' ' . esc_attr( $field['classes'] ) : '' ) . '">';
		$html .= '<input type="hidden" 
            id="' . esc_attr( $section_key . '_' . $field_key ) . '"
            name="' . esc_attr( $section_key . '[' . $field_key . ']' ) . '"
            value="' . esc_attr( $image_url ) . '">';
		$html .= '<div class="image-upload-container" style="border: 2px dashed #ccc; padding: 10px; text-align: center; cursor: pointer;">';
		$html .= '<img src="' . esc_url($image_url) . '" class="preview-image" style="' . ( empty($image_url) ? 'display:none;' : '' ) . 'width: 50px; height: 50px;">';//phpcs:ignore 
		$html .= '<div class="upload-icon" style="' . ( ! empty( $image_url ) ? 'display:none;' : '' ) . '"><svg width="50" height="50" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg></div>';
		$html .= '</div>';
		$html .= '<button type="button" class="button remove-media" ' . ( empty( $image_url ) ? 'style="display:none;"' : '' ) . '><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>';
		$html .= '</div>';
		$html .= '<script>
            jQuery(document).ready(function($) {
                var frames = {};
                
                function initMediaSelector(container) {
                    var parent = container.closest(".media-field");
                    var fieldId = parent.find("input[type=hidden]").attr("id");
                    
                    if (frames[fieldId]) {
                        frames[fieldId].open();
                        return;
                    }
                    
                    frames[fieldId] = wp.media({
                        title: "Select or Upload Media",
                        button: {
                            text: "Use this media"
                        },
                        multiple: false
                    });
                    
                    frames[fieldId].on("select", function() {
                        var attachment = frames[fieldId].state().get("selection").first().toJSON();
                        var input = parent.find("input[type=hidden]");
                        input.val(attachment.url);
                        parent.find(".preview-image").attr("src", attachment.url).show();
                        parent.find(".upload-icon").hide();
                        parent.find(".remove-media").show();
                        input.trigger("change");
                    });
                    
                    frames[fieldId].open();
                }
                
                $(".image-upload-container").off("click").on("click", function(e) {
                    e.preventDefault();
                    initMediaSelector($(this));
                });
                
                $(".remove-media").off("click").on("click", function(e) {
                    e.preventDefault();
                    var parent = $(this).closest(".media-field");
                    var input = parent.find("input[type=hidden]");
                    input.val("");
                    parent.find(".preview-image").attr("src", "").hide();
                    parent.find(".upload-icon").show();
                    $(this).hide();
                    input.trigger("change");
                });
            });
        </script>';
		return $html;
	}
}
