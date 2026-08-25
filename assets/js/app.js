document.addEventListener("DOMContentLoaded", function () {
  const body = document.body;
  const sidebar = document.getElementById("sidebar");
  const sidebarToggle = document.getElementById("sidebarToggle");

  /*
    |--------------------------------------------------------------------------
    | Mobile Sidebar Overlay
    |--------------------------------------------------------------------------
    */

  let sidebarOverlay = document.querySelector(".sidebar-overlay");

  if (!sidebarOverlay) {
    sidebarOverlay = document.createElement("div");
    sidebarOverlay.className = "sidebar-overlay";
    document.body.appendChild(sidebarOverlay);
  }

  /*
    |--------------------------------------------------------------------------
    | Sidebar Toggle
    |--------------------------------------------------------------------------
    */

  if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener("click", function () {
      if (window.innerWidth <= 991) {
        sidebar.classList.toggle("show");
        sidebarOverlay.classList.toggle("show");
      } else {
        body.classList.toggle("sidebar-collapsed");

        localStorage.setItem(
          "novatec_sidebar_collapsed",
          body.classList.contains("sidebar-collapsed"),
        );
      }
    });
  }

  /*
    |--------------------------------------------------------------------------
    | Close Mobile Sidebar
    |--------------------------------------------------------------------------
    */

  sidebarOverlay.addEventListener("click", function () {
    sidebar.classList.remove("show");
    sidebarOverlay.classList.remove("show");
  });

  /*
    |--------------------------------------------------------------------------
    | Close Sidebar When Menu Is Selected on Mobile
    |--------------------------------------------------------------------------
    */

  if (sidebar) {
    const sidebarLinks = sidebar.querySelectorAll(".sidebar-link");

    sidebarLinks.forEach(function (link) {
      link.addEventListener("click", function () {
        if (window.innerWidth <= 991) {
          sidebar.classList.remove("show");
          sidebarOverlay.classList.remove("show");
        }
      });
    });
  }

  /*
    |--------------------------------------------------------------------------
    | Restore Desktop Sidebar State
    |--------------------------------------------------------------------------
    */

  if (window.innerWidth > 991) {
    const savedState = localStorage.getItem("novatec_sidebar_collapsed");

    if (savedState === "true") {
      body.classList.add("sidebar-collapsed");
    }
  }

  /*
    |--------------------------------------------------------------------------
    | Resize Handler
    |--------------------------------------------------------------------------
    */

  window.addEventListener("resize", function () {
    if (window.innerWidth > 991) {
      sidebar.classList.remove("show");
      sidebarOverlay.classList.remove("show");
    } else {
      body.classList.remove("sidebar-collapsed");
    }
  });

  /*
    |--------------------------------------------------------------------------
    | Global Search Shortcut
    | Ctrl + K
    |--------------------------------------------------------------------------
    */

  document.addEventListener("keydown", function (event) {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "k") {
      event.preventDefault();

      const searchInput = document.querySelector(".global-search input");

      if (searchInput) {
        searchInput.focus();
        searchInput.select();
      }
    }
  });
});

/*
|--------------------------------------------------------------------------
| Preserve Sidebar Scroll Position
|--------------------------------------------------------------------------
*/

(function () {
  const sidebarContent = document.querySelector(".sidebar-content");
  const sidebarScrollKey = "novatec_sidebar_scroll";

  if (!sidebarContent) {
    return;
  }

  /*
    |--------------------------------------------------------------------------
    | Restore sidebar scroll position
    |--------------------------------------------------------------------------
    */

  const savedScroll = sessionStorage.getItem(sidebarScrollKey);

  if (savedScroll !== null) {
    requestAnimationFrame(function () {
      sidebarContent.scrollTop = parseInt(savedScroll, 10) || 0;
    });
  }

  /*
    |--------------------------------------------------------------------------
    | Save sidebar scroll position
    |--------------------------------------------------------------------------
    */

  function saveSidebarScroll() {
    sessionStorage.setItem(
      sidebarScrollKey,
      sidebarContent.scrollTop.toString(),
    );
  }

  sidebarContent.addEventListener("scroll", saveSidebarScroll);

  /*
    |--------------------------------------------------------------------------
    | Save before navigating through sidebar
    |--------------------------------------------------------------------------
    */

  const sidebarLinks = sidebarContent.querySelectorAll("a");

  sidebarLinks.forEach(function (link) {
    link.addEventListener("click", function () {
      saveSidebarScroll();
    });
  });

  /*
    |--------------------------------------------------------------------------
    | Save before leaving page
    |--------------------------------------------------------------------------
    */

  window.addEventListener("beforeunload", function () {
    saveSidebarScroll();
  });
})();
