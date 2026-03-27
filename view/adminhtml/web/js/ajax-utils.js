/**
 * AJAX Utilities
 * Reusable AJAX functions
 */

// Make sure jQuery is available
if (typeof jQuery !== "undefined") {
  (function ($) {

    // Destructure localized data
    const {nonce, ajaxUrl} = FMEPAR_localizedData;

    // Create namespace for barcode utilities
    window.SharedAjaxUtils = window.SharedAjaxUtils || {};

    /**
     * Centralized AJAX handler for barcode operations
     * @param {Object} config - Configuration object
     * @param {string} config.action - WordPress AJAX action
     * @param {Object} config.data - Additional data to send
     * @param {jQuery} config.button - Button element to handle state
     * @param {string} config.loadingText - Text to show while loading
     * @param {Function} config.onSuccess - Success callback
     * @param {Function} config.onError - Error callback
     * @param {Function} config.beforeSend - Before send callback
     * @param {Function} config.complete - Complete callback
     * @param {Object} [config.polling] - Optional polling configuration
     * @param {Function} config.polling.condition - Function that receives response and returns true to continue polling
     * @param {number} [config.polling.interval=2000] - Polling interval in milliseconds
     * @param {number} [config.polling.maxAttempts=30] - Maximum polling attempts
     * @param {Function} [config.polling.onPolling] - Callback executed on each polling attempt
     * @param {Function} [config.polling.onTimeout] - Callback when max attempts reached
     */
    SharedAjaxUtils.handleRequest = function (config) {
      const $button = config.button;
      const hasButton = $button && $button.length > 0;
      const originalText = hasButton ? $button.text() : null;
      let pollingAttempts = 0;
      let pollingTimer = null;

      // Check if polling is enabled
      const pollingEnabled =
        config.polling && typeof config.polling.condition === "function";

      // Polling configuration (only if enabled)
      const pollingConfig = pollingEnabled
        ? {
            condition: config.polling.condition,
            interval: config.polling.interval || 2000,
            maxAttempts: config.polling.maxAttempts || 30,
            onPolling: config.polling.onPolling || null,
            onTimeout: config.polling.onTimeout || null,
          }
        : null;

      // Default callbacks
      const defaultCallbacks = {
        beforeSend: function () {
          if (hasButton) {
            $button
              .prop("disabled", true)
              .addClass("disabled")
              .text(config.loadingText || "Processing...");
          }
        },
        success: function (response) {
          if (response.success) {
            // Check if polling is enabled and condition is met
            if (pollingEnabled && pollingConfig.condition(response)) {
              pollingAttempts++;

              // Check if max attempts reached
              if (pollingAttempts >= pollingConfig.maxAttempts) {
                clearTimeout(pollingTimer);
                if (hasButton) {
                  $button
                    .prop("disabled", false)
                    .removeClass("disabled")
                    .text(originalText);
                }

                const timeoutMessage =
                  "Operation timeout. Maximum polling attempts reached.";
                if (pollingConfig.onTimeout) {
                  pollingConfig.onTimeout(response);
                } else if (config.onError) {
                  config.onError(timeoutMessage, response);
                } else {
                  alert(timeoutMessage);
                }
                return;
              }

              // Execute polling callback
              if (pollingConfig.onPolling) {
                pollingConfig.onPolling(response, pollingAttempts);
              }

              // Schedule next poll
              pollingTimer = setTimeout(function () {
                makeAjaxRequest();
              }, pollingConfig.interval);

              return;
            }

            // Normal success handling (no polling or condition not met)
            clearTimeout(pollingTimer);
            if (config.onSuccess) {
              config.onSuccess(response);
            } else {
              // Default success behavior
              location.reload();
            }
          } else {
            clearTimeout(pollingTimer);
            const errorMessage = response.data?.message || "An error occurred.";
            if (config.onError) {
              config.onError(errorMessage, response);
            } else {
              alert(errorMessage);
            }
          }
        },
        error: function (xhr, status, error) {
          clearTimeout(pollingTimer);
          console.error("AJAX Error:", error);
          const errorMessage = "A network error occurred. Please try again.";
          if (config.onError) {
            config.onError(errorMessage, xhr);
          } else {
            alert(errorMessage);
          }
        },
        complete: function () {
          // Only reset button if not in polling mode
          if (!pollingTimer) {
            if (hasButton) {
              $button
                .prop("disabled", false)
                .removeClass("disabled")
                .text(originalText);
            }
            if (config.complete) {
              config.complete();
            }
          }
        },
      };

      // Merge callbacks
      const callbacks = {
        beforeSend: config.beforeSend || defaultCallbacks.beforeSend,
        success: config.onSuccess
          ? function (response) {
              if (response.success) {
                // Check polling condition first if enabled
                if (pollingEnabled && pollingConfig.condition(response)) {
                  defaultCallbacks.success(response);
                } else {
                  clearTimeout(pollingTimer);
                  config.onSuccess(response);
                }
              } else {
                defaultCallbacks.success(response);
              }
            }
          : defaultCallbacks.success,
        error: config.onError || defaultCallbacks.error,
        complete: config.complete || defaultCallbacks.complete,
      };

      // Function to make AJAX request
      function makeAjaxRequest() {
        // Execute beforeSend callback only on first attempt
        if (pollingAttempts === 0) {
          callbacks.beforeSend();
        }

        // Prepare AJAX data
        const ajaxData = {
          action: config.action,
          nonce: nonce || wp.ajax.settings.nonce,
          ...config.data,
        };

        // Make AJAX request
        $.ajax({
          url: ajaxUrl,
          type: "POST",
          data: ajaxData,
          success: callbacks.success,
          error: callbacks.error,
          complete: callbacks.complete,
        });
      }

      // Start the initial request
      makeAjaxRequest();
    };

    /**
     * Validate product ID from form
     * @param {string} selector - jQuery selector for the product ID field
     * @returns {string|null} - Product ID or null if invalid
     */
    SharedAjaxUtils.validateProductId = function (selector) {
      const productId = $(selector).val();
      if (!productId) {
        alert("Invalid product ID");
        return null;
      }
      return productId;
    };

    /**
     * Validate order ID from data attribute
     * @param {jQuery} $element - jQuery element containing the order ID
     * @returns {string|null} - Order ID or null if invalid
     */
    SharedAjaxUtils.validateOrderId = function ($element) {
      const orderId = $element.data("order-id");
      if (!orderId) {
        alert("Invalid order ID");
        return null;
      }
      return orderId;
    };

    /**
     * Validate variation ID from data attribute
     * @param {jQuery} $element - jQuery element containing the variation ID
     * @returns {string|null} - Variation ID or null if invalid
     */
    SharedAjaxUtils.validateVariationId = function ($element) {
      const variationId = $element.data("variation-id");
      if (!variationId) {
        alert("Invalid variation ID");
        return null;
      }
      return variationId;
    };

    /**
     * Show notice for admin or order barcode operations
     * @param {string} type - Notice type (success, error, warning)
     * @param {string} message - Notice message
     * @param {string} [entity='printing'] - Entity type for notice (e.g., 'printing', 'order-barcode')
     * @param {number} [fadeOutTime=5000] - Time in ms before success notice fades out
     */
    SharedAjaxUtils.showNotice = function (
      type,
      message,
      entity = "printing",
      fadeOutTime = 5000
    ) {
      const noticeClass = `notice notice-${type} fme-${entity}-notice is-dismissible`;
      const noticeHtml = `<div class="${noticeClass}" style="${
        entity === "order-barcode" ? "margin: 15px 0;" : ""
      }"><p>${message}</p><button type="button" class="notice-dismiss"><span class="screen-reader-text">Dismiss this notice.</span></button></div>`;

      $(`.fme-${entity}-notice`).remove();

      // Insert notice at appropriate location
      if (entity === "order" && $(".fme-order-barcode-meta-box").length > 0) {
        $(".fme-order-barcode-meta-box").prepend(noticeHtml);
      } else if ($(".wrap h1").length) {
        $(".wrap h1").after(noticeHtml);
      } else {
        $(".wrap").prepend(noticeHtml);
      }

      $(document).on(
        "click",
        `.fme-${entity}-notice .notice-dismiss`,
        function () {
          $(this).closest(`.fme-${entity}-notice`).remove();
        }
      );

      if (type === "success") {
        setTimeout(function () {
          $(`.fme-${entity}-notice.notice-success`).fadeOut(function () {
            $(this).remove();
          });
        }, fadeOutTime);
      }
    };

    /**
     * Open print window with HTML content
     * @param {string} htmlContent - HTML content to print
     */
    SharedAjaxUtils.openPrintWindow = function (htmlContent) {
      const printWindow = window.open("", "_blank");

      if (printWindow) {
        printWindow.document.write(htmlContent);
        printWindow.document.close();

        printWindow.onload = function () {
          setTimeout(() => printWindow.print(), 500);
        };
      } else {
        SharedAjaxUtils.showNotice(
          "error",
          "Popup blocked. Please allow popups for this site and try again.",
          "printing"
        );
      }
    };

    /**
     * Download PDF from response data
     * @param {Object} response - Response object containing download_url and filename
     */
    SharedAjaxUtils.downloadPDF = function (response) {
      // Create a temporary link and trigger download
      const link = document.createElement("a");
      link.href = response.download_url;
      link.download = response.filename;
      link.style.display = "none";
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
      // Show success notice upon successful download initiation
      SharedAjaxUtils.showNotice("success", response.message, "printing");
    };

    /**
     * Generalized function to monitor progress of any async process
     *
     * @param {Object} options - Configuration options
     * @param {string} options.action - AJAX action name
     * @param {string|jQuery} options.buttonSelector - Button selector or jQuery object to disable/enable during polling
     * @param {string|jQuery} options.progressContainer - Selector or jQuery object for progress message container
     * @param {function} [options.onProgressText] - Custom function to render progress text
     * @param {number} [options.interval=1000] - Polling interval (ms)
     * @param {number} [options.maxAttempts=Number.MAX_SAFE_INTEGER] - Max polling attempts
     */
     SharedAjaxUtils.startProgressMonitoring = function (options) {
      const settings = $.extend(
        {
          interval: 1000,
          maxAttempts: Number.MAX_SAFE_INTEGER,
          onProgressText: function (progress) {
            return `Progress: ${progress}% completed.`;
          },
        },
        options
      );

      const $button =
        settings.buttonSelector instanceof jQuery
          ? settings.buttonSelector
          : $(settings.buttonSelector);

      const $progressContainer =
        settings.progressContainer instanceof jQuery
          ? settings.progressContainer
          : $(settings.progressContainer);

      SharedAjaxUtils.handleRequest({
        action: settings.action,
        button: $button, // Pass the button so it can be managed
        polling: {
          condition: function (response) {
            return response.data.is_generating === true;
          },
          interval: settings.interval,
          maxAttempts: settings.maxAttempts,
          onPolling: function (response, attempt) {
            const progress = response.data.progress || 0;
            $progressContainer.show();
            $progressContainer
              .find("span")
              .text(settings.onProgressText(progress));
          },
        },
        onSuccess: function (response) {
          $progressContainer.hide();
        },
        onError: function (errorMessage) {
          $progressContainer.hide();
        },
      });
    }

    /**
     * Validate product selection and quantity for printing
     * @param {string} productSelector - jQuery selector for product field
     * @param {string} quantitySelector - jQuery selector for quantity field
     * @returns {Object|null} - Object with product_id and quantity or null if invalid
     */
    SharedAjaxUtils.validatePrintingParams = function (
      productSelector,
      quantitySelector
    ) {
      const productId = $(productSelector).val();
      const quantity = $(quantitySelector).val();

      if (!productId) {
        SharedAjaxUtils.showNotice(
          "error",
          "Please select a product first.",
          "printing"
        );
        return null;
      }

      if (!quantity || quantity < 1 || quantity > 100) {
        SharedAjaxUtils.showNotice(
          "error",
          "Please enter a valid quantity between 1 and 100.",
          "printing"
        );
        return null;
      }

      return { product_id: productId, quantity: quantity };
    };
  })(jQuery);
}
