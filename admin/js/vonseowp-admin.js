jQuery(document).ready(function ($) {
  // AI Logic removed per user request (Simplified UI)

  const tabStorageKey = "vonseowp_active_settings_tab";
  const getValidTab = function (tabName) {
    return tabName && $("#" + tabName + ".von-tab-content").length
      ? tabName
      : "tab-general";
  };

  // Small screens show the tab list as a menu behind one button.
  const $sidebar = $(".von-sidebar");
  const $tabsToggle = $(".von-tabs-toggle");
  const setTabMenu = function (open) {
    $sidebar.toggleClass("von-tabs-open", open);
    $tabsToggle.attr("aria-expanded", open ? "true" : "false");
  };
  if ($tabsToggle.length) {
    $sidebar.addClass("von-tabs-collapsible");
    $tabsToggle.on("click", function () {
      setTabMenu(!$sidebar.hasClass("von-tabs-open"));
    });
    $(document).on("keydown", function (event) {
      if (event.key === "Escape" && $sidebar.hasClass("von-tabs-open")) {
        setTabMenu(false);
        $tabsToggle.trigger("focus");
      }
    });
    $(document).on("click", function (event) {
      if (
        $sidebar.hasClass("von-tabs-open") &&
        !$(event.target).closest(".von-tabs-toggle, .von-tabs-nav").length
      ) {
        setTabMenu(false);
      }
    });
  }

  const activateAdminTab = function (tabName, opts) {
    const options = opts || {};
    const activeTab = getValidTab(tabName);

    $(".von-tab-content").hide();
    $(".von-tab-link").removeClass("active");
    $("#" + activeTab).show();
    $(".von-form-actions").toggle(activeTab !== "tab-transfer");
    const $activeLink = $('.von-tab-link[href="#' + activeTab + '"]');
    $activeLink.addClass("active");
    $(".von-tabs-toggle-current")
      .empty()
      .append($activeLink.find("svg").first().clone())
      .append($("<span>").text($.trim($activeLink.text())));
    if ($sidebar.hasClass("von-tabs-open")) {
      setTabMenu(false);
      // The picked link is now hidden; keep keyboard focus on the menu button.
      $tabsToggle.trigger("focus");
    }

    try {
      window.sessionStorage.setItem(tabStorageKey, activeTab);
    } catch (error) {
      // Some hardened browsers disable sessionStorage; tab switching still works.
    }

    if (
      options.updateHash !== false &&
      window.history &&
      window.history.replaceState
    ) {
      window.history.replaceState(null, "", "#" + activeTab);
    }

    if (options.scroll !== false) {
      window.scrollTo({ top: 0, behavior: "smooth" });
    }
  };

  // Tab switching (used by inline onclick handlers in the settings partial)
  window.openTab = function (evt, tabName) {
    if (evt) evt.preventDefault();
    activateAdminTab(tabName);
  };

  $(".von-settings-form").on("submit", function () {
    const activeTab = $(".von-tab-link.active").attr("href");
    if (activeTab) {
      try {
        window.sessionStorage.setItem(
          tabStorageKey,
          activeTab.replace("#", ""),
        );
      } catch (error) {
        // Saving should never be blocked by tab-state storage.
      }
    }
  });

  const hashTab = window.location.hash
    ? window.location.hash.replace("#", "")
    : "";
  let storedTab = "";
  try {
    storedTab = window.sessionStorage.getItem(tabStorageKey) || "";
  } catch (error) {
    storedTab = "";
  }
  activateAdminTab(hashTab || storedTab || "tab-general", {
    scroll: false,
    updateHash: !!hashTab,
  });

  // --- ROBOTS.TXT RESET ---
  $("#von-reset-robots").on("click", function () {
    if (
      !confirm(
        vonseowp_admin_data.confirm_reset_robots ||
          "Reset robots.txt to the default rules?",
      )
    )
      return;

    const proRules =
      typeof vonseowp_admin_data !== "undefined" &&
      vonseowp_admin_data.default_robots_txt
        ? vonseowp_admin_data.default_robots_txt
        : "User-agent: *";

    $("#vonseowp_robots_txt").val(proRules);
  });

  // --- LLM RESET ---
  // The default comes from the server, so the Reset button and the live endpoint always match.
  $("#von-reset-llm").on("click", function () {
    if (!confirm(vonseowp_admin_data.confirm_reset_llm || "Reset llms.txt to the default template?")) return;
    $("#vonseowp_llms_txt").val(String(vonseowp_admin_data.default_llms_txt || ""));
  });
});
