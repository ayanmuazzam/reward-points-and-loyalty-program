jQuery(document).ready(function ($) {
  const table = $("#fme-par-points-history-table");

  if (table.length && $.fn.DataTable) {
    // Check if table has actual data rows (not just the empty state row)
    const hasData = table.find("tbody tr:has(td[data-title])").length > 0;

    if (hasData) {
      table.DataTable({
        pageLength: 10,
        order: [[0, "desc"]],
        searching: false,
        language: {
          emptyTable: "No points history yet.",
        },
      });
    }
  }

  // Entrance animation for cart/checkout points blocks
  function initBlocksVisible() {
    var $blocks = $(
      ".fme-par-cart-points-block, .fme-par-checkout-points-block",
    );
    if (!$blocks.length) return;
    $blocks.each(function () {
      var $block = $(this);
      if ($block.hasClass("fme-par-block-visible")) return;
      $block.addClass("fme-par-block-visible");
    });
  }
  initBlocksVisible();

  function showPointsFeedback($el, message, isError) {
    var $form = $el.closest(".fme-par-redeem-form");
    var $feedback = $form.siblings(".fme-par-points-feedback");
    var $block = $el.closest(
      ".fme-par-cart-points-block, .fme-par-checkout-points-block",
    );
    if ($feedback.length) {
      if (isError) {
        $feedback.text(message);
      } else {
        $feedback.html(message);
      }
      $feedback
        .removeClass("success error fme-par-feedback-visible")
        .addClass(isError ? "error" : "success")
        .show();
      $feedback[0].offsetHeight;
      $feedback.addClass("fme-par-feedback-visible");
      if (!isError && $block.length) {
        $block.addClass("fme-par-block-success");
        setTimeout(function () {
          $block.removeClass("fme-par-block-success");
        }, 600);
      }
    }
  }

  function refreshCart() {
    $(document.body).trigger("update_checkout");
    $(document.body).trigger("wc_update_cart");

    if (
      typeof window.wp !== "undefined" &&
      window.wp.data &&
      typeof window.wp.data.dispatch === "function"
    ) {
      const cartDispatch = wp.data.dispatch("wc/store/cart");
      const checkoutDispatch = wp.data.dispatch("wc/store/checkout");

      // console.log("Refreshing WC Blocks checkout...");

      // Method 1: Invalidate store resolutions
      try {
        if (cartDispatch?.invalidateResolutionForStore) {
          cartDispatch.invalidateResolutionForStore();
          // console.log("Cart store invalidated");
        }

        if (checkoutDispatch?.invalidateResolutionForStore) {
          checkoutDispatch.invalidateResolutionForStore();
          // console.log("Checkout store invalidated");
        }
      } catch (error) {
        console.error("Error invalidating stores:", error);
      }
    }
  }

  $(document).on("click", ".fme-par-apply-points", function () {
    var $btn = $(this);
    var $form = $btn.closest(".fme-par-redeem-form");
    var $removeBtn = $form.find(".fme-par-remove-points");
    var $feedback = $form.siblings(".fme-par-points-feedback");
    var $input = $form.find(".fme-par-points-input");
    var points = 0;
    if ($input.length) {
      points = parseInt($input.val(), 10) || 0;
    } else {
      points = parseInt($btn.data("points"), 10) || 0;
    }
    if (points <= 0) {
      showPointsFeedback($btn, "Please enter points to redeem.", true);
      return;
    }
    if (
      typeof window.SharedAjaxUtils === "undefined" ||
      typeof window.SharedAjaxUtils.handleRequest !== "function"
    ) {
      showPointsFeedback($btn, "AJAX utilities not loaded.", true);
      return;
    }
    window.SharedAjaxUtils.handleRequest({
      action: "fme_par_apply_points",
      data: { points: points },
      button: $btn,
      loadingText: "Applying...",
      beforeSend: function () {
        if ($feedback.length) {
          $feedback.hide().text("").removeClass("success error");
        }
      },
      onSuccess: function (response) {
        showPointsFeedback(
          $btn,
          response.data && response.data.message
            ? response.data.message
            : "Points applied.",
          false,
        );
        // Set button state to Applied + disabled
        var appliedText = $btn.data("applied-text") || "Applied";
        $btn.text(appliedText).prop("disabled", true).addClass("disabled");
        if ($removeBtn.length) {
          $removeBtn.show();
        }
        refreshCart();
      },
      onError: function (message) {
        showPointsFeedback($btn, message || "Request failed.", true);
      },
      complete: function () {
        // nothing
      },
    });
  });

  $(document).on("click", ".fme-par-remove-points", function () {
    var $btn = $(this);
    var $form = $btn.closest(".fme-par-redeem-form");
    var $applyBtn = $form.find(".fme-par-apply-points");
    var $feedback = $form.siblings(".fme-par-points-feedback");
    if (
      typeof window.SharedAjaxUtils === "undefined" ||
      typeof window.SharedAjaxUtils.handleRequest !== "function"
    ) {
      showPointsFeedback($btn, "AJAX utilities not loaded.", true);
      return;
    }
    window.SharedAjaxUtils.handleRequest({
      action: "fme_par_remove_points",
      data: {},
      button: $btn,
      loadingText: "Removing...",
      onSuccess: function () {
        // Reset apply button state and hide remove button
        var originalText =
          $applyBtn.data("original-text") ||
          $applyBtn.text() ||
          "Redeem All Points";
        $applyBtn
          .text(originalText)
          .prop("disabled", false)
          .removeClass("disabled");
        $btn.hide();
        if ($feedback.length) {
          $feedback.hide().text("").removeClass("success error");
        }
        refreshCart();
      },
      onError: function (message) {
        showPointsFeedback($btn, message || "Request failed.", true);
      },
    });
  });
});
