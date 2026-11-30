(function () {
  "use strict";
  const tolerance = 2;
  const dragThreshold = 7;
  let cleanups = [];

  function connect(carousel) {
    const track = carousel.querySelector("[data-carousel-track]");
    const controls = carousel.querySelector("[data-carousel-buttons]");
    const previous = carousel.querySelector("[data-carousel-prev]");
    const next = carousel.querySelector("[data-carousel-next]");
    const status = carousel.querySelector("[data-carousel-count]");
    const totalLabel = status.textContent;
    const slides = Array.from(track.children);
    const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
    let drag;
    let blockedClickUntil = 0;
    let frame = 0;
    let scrollFrame = 0;

    const limit = () => Math.max(0, track.scrollWidth - track.clientWidth);
    const clamp = (value) => Math.max(0, Math.min(limit(), value));

    function stops() {
      const last = limit();
      const first = slides[0].offsetLeft;
      return slides.map((slide) => slide.offsetLeft - first)
        .filter((offset) => offset < last - tolerance)
        .concat(last);
    }

    function update() {
      frame = 0;
      const max = limit();
      const left = clamp(track.scrollLeft);
      const canScroll = max > tolerance;
      controls.hidden = !canScroll;
      track.toggleAttribute("data-scrollable", canScroll);
      previous.setAttribute("aria-disabled", String(left <= tolerance));
      next.setAttribute("aria-disabled", String(left >= max - tolerance));

      const stride = slides.length > 1 ? slides[1].offsetLeft - slides[0].offsetLeft : 0;
      if (!canScroll || stride <= 0) {
        status.textContent = totalLabel;
        return;
      }
      const first = Math.min(slides.length, Math.floor((left + tolerance) / stride) + 1);
      const lastFullyVisible = Math.floor((left + track.clientWidth - slides[0].offsetWidth + tolerance) / stride) + 1;
      const last = Math.max(first, Math.min(slides.length, lastFullyVisible));
      const range = first === last ? String(first) : `${first}–${last}`;
      status.textContent = `${range} dari ${totalLabel}`;
    }

    function scheduleUpdate() {
      if (!frame) frame = requestAnimationFrame(update);
    }

    function stopScroll() {
      cancelAnimationFrame(scrollFrame);
      scrollFrame = 0;
    }

    function scrollTo(left, smooth = true) {
      stopScroll();
      const from = clamp(track.scrollLeft);
      const target = clamp(left);
      track.scrollTo({ left: from, behavior: "instant" });

      function settle() {
        track.scrollLeft = target;
        scheduleUpdate();
        scrollFrame = 0;
      }

      if (!smooth || reducedMotion.matches || Math.abs(from - target) <= tolerance) {
        settle();
        return;
      }

      const start = performance.now();
      const duration = Math.min(410, 210 + Math.abs(target - from) * 0.23);
      const slide = (now) => {
        const progress = Math.min(1, (now - start) / duration);
        if (progress === 1 || reducedMotion.matches) {
          settle();
          return;
        }
        const eased = 1 - (1 - progress) ** 3;
        track.scrollLeft = from + (target - from) * eased;
        scrollFrame = requestAnimationFrame(slide);
      };
      scrollFrame = requestAnimationFrame(slide);
    }

    function step(direction) {
      const left = clamp(track.scrollLeft);
      const positions = stops();
      const destination = direction > 0
        ? positions.find((position) => position > left + tolerance)
        : positions.reverse().find((position) => position < left - tolerance);
      if (destination !== undefined) scrollTo(destination);
    }

    previous.addEventListener("click", () => step(-1));
    next.addEventListener("click", () => step(1));
    track.addEventListener("scroll", scheduleUpdate, { passive: true });
    track.addEventListener("wheel", stopScroll, { passive: true });
    track.addEventListener("keydown", (event) => {
      if (event.target !== track || event.altKey || event.ctrlKey || event.metaKey) return;
      switch (event.key) {
        case "ArrowLeft": step(-1); break;
        case "ArrowRight": step(1); break;
        case "Home": scrollTo(0, false); break;
        case "End": scrollTo(limit(), false); break;
        default: return;
      }
      event.preventDefault();
    });

    track.addEventListener("pointerdown", (event) => {
      stopScroll();
      blockedClickUntil = 0;
      // Trackpads and touchscreens use the browser's native horizontal scrolling.
      if (event.pointerType !== "mouse" || event.button !== 0 || limit() <= tolerance) return;
      drag = { id: event.pointerId, x: event.clientX, y: event.clientY, left: track.scrollLeft, lastX: event.clientX, time: event.timeStamp, velocity: 0, active: false };
      track.setAttribute("data-pressing", "");
    });

    track.addEventListener("pointermove", (event) => {
      if (drag?.id !== event.pointerId) return;
      if (!(event.buttons & 1)) {
        finishDrag(event, false);
        return;
      }
      const distance = event.clientX - drag.x;
      if (!drag.active) {
        if (Math.abs(distance) < dragThreshold || Math.abs(distance) < Math.abs(event.clientY - drag.y)) return;
        drag.active = true;
        track.setPointerCapture(event.pointerId);
        track.setAttribute("data-dragging", "");
      }
      event.preventDefault();
      const elapsed = event.timeStamp - drag.time;
      if (elapsed > 0) drag.velocity = (drag.lastX - event.clientX) / elapsed;
      drag.lastX = event.clientX;
      drag.time = event.timeStamp;
      track.scrollLeft = clamp(drag.left - distance);
    });

    function finishDrag(event, glide) {
      if (drag?.id !== event.pointerId) return;
      const gesture = drag;
      drag = undefined;
      track.removeAttribute("data-pressing");
      if (!gesture.active) return;
      if (track.hasPointerCapture(event.pointerId)) track.releasePointerCapture(event.pointerId);
      blockedClickUntil = performance.now() + 350;
      const moving = glide && !reducedMotion.matches && event.timeStamp - gesture.time < 85;
      const drift = moving ? Math.max(-140, Math.min(140, gesture.velocity * 95)) : 0;
      const destination = clamp(track.scrollLeft + drift);
      const closest = stops().reduce((best, offset) =>
        Math.abs(offset - destination) < Math.abs(best - destination) ? offset : best,
      );
      track.removeAttribute("data-dragging");
      scrollTo(closest);
    }

    track.addEventListener("pointerup", (event) => finishDrag(event, true));
    track.addEventListener("pointercancel", (event) => finishDrag(event, false));
    track.addEventListener("lostpointercapture", (event) => finishDrag(event, false));
    track.addEventListener("pointerleave", (event) => {
      if (!drag?.active) finishDrag(event, false);
    });
    track.addEventListener("dragstart", (event) => event.preventDefault());
    track.addEventListener("click", (event) => {
      if (event.detail && performance.now() < blockedClickUntil) {
        event.preventDefault();
        event.stopPropagation();
      }
    }, true);

    const resize = new ResizeObserver(scheduleUpdate);
    resize.observe(track);
    update();
    return () => {
      resize.disconnect();
      cancelAnimationFrame(frame);
      stopScroll();
    };
  }

  window.PasarinCarousel = {
    mount(root) {
      for (const cleanup of cleanups) cleanup();
      cleanups = Array.from(root.querySelectorAll("[data-carousel]"), connect);
    },
  };
})();
