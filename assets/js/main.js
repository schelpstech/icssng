(function () {
  const header = document.querySelector("[data-header]");
  const navToggle = document.querySelector("[data-nav-toggle]");
  const navLinks = document.querySelector("[data-nav-links]");
  const scrollTopButton = document.querySelector("[data-scroll-top]");

  function refreshIcons() {
    if (window.lucide) {
      window.lucide.createIcons();
    }
  }

  function closeNavigation() {
    if (!navLinks || !navToggle) {
      return;
    }

    navLinks.classList.remove("is-open");
    navToggle.setAttribute("aria-expanded", "false");
  }

  function updateHeaderState() {
    const scrolled = window.scrollY > 12;
    header?.classList.toggle("is-scrolled", scrolled);
    scrollTopButton?.classList.toggle("is-visible", window.scrollY > 520);
  }

  navToggle?.addEventListener("click", () => {
    const isOpen = navLinks.classList.toggle("is-open");
    navToggle.setAttribute("aria-expanded", String(isOpen));
  });

  document.addEventListener("click", (event) => {
    if (!navLinks || !navToggle) {
      return;
    }

    const clickedInsideNav = navLinks.contains(event.target) || navToggle.contains(event.target);
    if (!clickedInsideNav) {
      closeNavigation();
    }
  });

  document.querySelectorAll('a[href^="#"]').forEach((link) => {
    link.addEventListener("click", () => {
      closeNavigation();
    });
  });

  scrollTopButton?.addEventListener("click", () => {
    window.scrollTo({ top: 0, behavior: "smooth" });
  });

  const revealItems = document.querySelectorAll(".reveal");
  if ("IntersectionObserver" in window) {
    const revealObserver = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add("is-visible");
            revealObserver.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.14 }
    );

    revealItems.forEach((item) => revealObserver.observe(item));
  } else {
    revealItems.forEach((item) => item.classList.add("is-visible"));
  }

  document.querySelectorAll("[data-form]").forEach((form) => {
    form.addEventListener("submit", async (event) => {
      event.preventDefault();
      form.classList.add("was-validated");

      if (!form.checkValidity()) {
        return;
      }

      const status = form.querySelector("[data-form-status]");
      const submitButton = form.querySelector('[type="submit"]');
      const originalButtonHtml = submitButton?.innerHTML;

      if (status) {
        status.className = "alert alert-info";
        status.textContent = "Sending your enquiry…";
      }
      if (submitButton) {
        submitButton.disabled = true;
        submitButton.textContent = "Sending…";
      }

      try {
        const response = await fetch(form.action, {
          method: "POST",
          body: new FormData(form),
          headers: { Accept: "application/json" }
        });
        const result = await response.json().catch(() => ({}));

        if (!response.ok || !result.success) {
          throw new Error(result.message || "We could not send your enquiry. Please try again or contact ICSS by phone.");
        }

        if (status) {
          status.className = "alert alert-success";
          status.textContent = result.message;
          status.focus();
        }
        form.reset();
        form.classList.remove("was-validated");
      } catch (error) {
        if (status) {
          status.className = "alert alert-danger";
          status.textContent = error.message;
          status.focus();
        }
      } finally {
        if (submitButton) {
          submitButton.disabled = false;
          submitButton.innerHTML = originalButtonHtml;
          refreshIcons();
        }
      }
    });
  });

  window.addEventListener("scroll", updateHeaderState, { passive: true });
  window.addEventListener("load", () => {
    refreshIcons();
    updateHeaderState();
  });
})();
