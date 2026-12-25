"use strict";

document.addEventListener("DOMContentLoaded", () => {
  const toggle = document.getElementById("sidebarToggle");
  const overlay = document.getElementById("sidebarOverlay");

  if (!toggle || !overlay) {
    return;
  }

  const mobileViewport = window.matchMedia("(max-width: 900px)");

  function setSidebar(open) {
    document.body.classList.toggle("sidebar-open", open);

    toggle.setAttribute("aria-expanded", String(open));
  }

  toggle.addEventListener("click", () => {
    const isOpen = document.body.classList.contains("sidebar-open");

    setSidebar(!isOpen);
  });

  overlay.addEventListener("click", () => {
    setSidebar(false);
    toggle.focus();
  });

  document.addEventListener("keydown", (event) => {
    if (
      event.key === "Escape" &&
      document.body.classList.contains("sidebar-open")
    ) {
      setSidebar(false);
      toggle.focus();
    }
  });

  mobileViewport.addEventListener("change", (event) => {
    if (!event.matches) {
      setSidebar(false);
    }
  });
});
