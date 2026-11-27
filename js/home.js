/* Home-only: intro + orbit parallax */

(() => {
  const INTRO_KEY = "zexter-intro-v5";
  const intro = document.querySelector(".intro");
  if (intro) {
    const percentEl = intro.querySelector("[data-intro-percent]");
    const barEl = intro.querySelector("[data-intro-bar]");
    const seen = sessionStorage.getItem(INTRO_KEY);
    let finished = false;

    const setProgress = (p) => {
      const value = Math.round(p * 100);
      if (percentEl) percentEl.textContent = String(value);
      if (barEl) barEl.style.transform = `scaleX(${p})`;
    };

    const finish = () => {
      if (finished) return;
      finished = true;
      setProgress(1);
      intro.classList.add("is-done");
      document.documentElement.classList.remove("is-intro");
      sessionStorage.setItem(INTRO_KEY, "1");
    };

    if (seen) {
      /* Returning within the same tab/session — skip splash */
      setProgress(1);
      intro.classList.add("is-done");
    } else {
      document.documentElement.classList.add("is-intro");
      setProgress(0);

      const duration = 2800;
      const start = performance.now();
      /* Smooth ease-in-out: slow start, glide, soft settle into 100% */
      const easeInOutQuart = (t) =>
        t < 0.5 ? 8 * t * t * t * t : 1 - Math.pow(-2 * t + 2, 4) / 2;

      const tick = (now) => {
        if (finished) return;
        const t = Math.min(1, (now - start) / duration);
        setProgress(easeInOutQuart(t));
        if (t < 1) {
          requestAnimationFrame(tick);
        } else {
          setTimeout(finish, 420);
        }
      };
      requestAnimationFrame(tick);
      /* Failsafe: never leave visitors stuck on the splash */
      setTimeout(finish, duration + 2000);
    }

    window.addEventListener("pageshow", (event) => {
      if (event.persisted) finish();
    });
  }

  const constellation = document.querySelector(".constellation");
  if (!constellation) return;
  if (matchMedia("(hover: none), (pointer: coarse)").matches) return;
  if (matchMedia("(prefers-reduced-motion: reduce)").matches) return;

  const nodes = constellation.querySelectorAll(".orbit-node");
  constellation.addEventListener("mousemove", (e) => {
    const rect = constellation.getBoundingClientRect();
    const nx = (e.clientX - rect.left) / rect.width - 0.5;
    const ny = (e.clientY - rect.top) / rect.height - 0.5;
    nodes.forEach((node, i) => {
      const depth = (i % 3) * 6 + 8;
      const base = getComputedStyle(node).getPropertyValue("--a") || "0deg";
      node.style.transform = `rotate(${base}) translateY(calc(min(210px, 39vw) * -1)) rotate(calc(${base} * -1)) translate(${nx * depth}px, ${ny * depth}px)`;
    });
  });

  constellation.addEventListener("mouseleave", () => {
    nodes.forEach((node) => {
      node.style.transform = "";
    });
  });
})();
