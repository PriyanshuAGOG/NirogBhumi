(() => {
  "use strict";
  // Method tabs. Without JavaScript every panel stays visible.
  document.querySelectorAll("[data-nbx-tabs]").forEach(root => {
    const tabs = [...root.querySelectorAll('[role="tab"]')];
    const panels = tabs.map(t => document.getElementById(t.getAttribute("aria-controls")));
    const show = i => tabs.forEach((t, n) => {
      t.setAttribute("aria-selected", n === i);
      t.tabIndex = n === i ? 0 : -1;
      panels[n].hidden = n !== i;
    });
    tabs.forEach((t, i) => {
      t.addEventListener("click", () => show(i));
      t.addEventListener("keydown", e => {
        const d = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
        if (!d) return;
        e.preventDefault();
        const n = (i + d + tabs.length) % tabs.length;
        show(n);
        tabs[n].focus();
      });
    });
    root.classList.add("is-ready");
    show(0);
  });

  // Mobile booking bar: hidden while the hero button or the form is on screen.
  const bar = document.querySelector("[data-nbx-sticky]");
  if (bar && "IntersectionObserver" in window) {
    const seen = new Set();
    const io = new IntersectionObserver(entries => {
      entries.forEach(e => (e.isIntersecting ? seen.add(e.target) : seen.delete(e.target)));
      bar.classList.toggle("is-visible", !seen.size);
    });
    const watched = document.querySelectorAll(".nbx-hero-copy .nbx-actions, #consultation-form, .nb-footer");
    watched.length ? watched.forEach(el => io.observe(el)) : bar.classList.add("is-visible");
  }

  // Store category filter: instant, with the category URL as the fallback.
  const tiles = [...document.querySelectorAll("[data-nbx-filter]")];
  if (tiles.length) {
    const cards = [...document.querySelectorAll("[data-nbx-products] .store-tile")];
    tiles.forEach(tile => tile.addEventListener("click", e => {
      if (e.metaKey || e.ctrlKey || e.shiftKey) return;
      e.preventDefault();
      const slug = tile.dataset.nbxFilter;
      tiles.forEach(t => t.setAttribute("aria-current", t === tile ? "true" : "false"));
      cards.forEach(c => { c.hidden = slug !== "all" && !c.classList.contains("product_cat-" + slug); });
    }));
  }
})();
