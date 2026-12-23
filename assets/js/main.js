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

  // Let the first question establish the PHP session before another form requests one.
  let questionQueue = Promise.resolve();
  document.querySelectorAll("[data-form]").forEach((form) => {
    const status = form.querySelector("[data-form-status]");
    const submitButton = form.querySelector('[type="submit"]');
    const question = form.querySelector("[data-question]");
    const retry = form.querySelector("[data-retry]");
    const answer = form.elements.namedItem("answer");

    async function loadQuestion() {
      submitButton.disabled = true;
      retry.hidden = true;
      answer.disabled = true;
      answer.value = "";
      question.textContent = "Loading spam check…";
      try {
        const url = new URL(form.action);
        url.searchParams.set("challenge", form.dataset.form);
        const request = questionQueue.then(() => fetch(url, { cache: "no-store" }));
        questionQueue = request.catch(() => {});
        const response = await request;
        const data = await response.json();
        if (!response.ok || !data.id || !data.question) {
          throw new Error("Missing question");
        }
        form.elements.namedItem("challenge_id").value = data.id;
        question.textContent = data.question;
        answer.disabled = false;
        submitButton.disabled = false;
      } catch {
        question.textContent = "Could not load the spam check.";
        retry.hidden = false;
      }
    }

    if (question) {
      retry.addEventListener("click", loadQuestion);
      submitButton.disabled = true;
      if ("IntersectionObserver" in window) {
        const observer = new IntersectionObserver(([entry]) => {
          if (entry.isIntersecting) {
            observer.disconnect();
            loadQuestion();
          }
        }, { rootMargin: "400px" });
        observer.observe(form);
      } else {
        loadQuestion();
      }
    }

    form.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (submitButton.disabled) {
        return;
      }
      form.classList.add("was-validated");

      if (!form.checkValidity()) {
        form.querySelector(":invalid")?.focus();
        return;
      }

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
          submitButton.innerHTML = originalButtonHtml;
          refreshIcons();
          if (question) {
            form.classList.remove("was-validated");
            loadQuestion();
          } else {
            submitButton.disabled = false;
          }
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
