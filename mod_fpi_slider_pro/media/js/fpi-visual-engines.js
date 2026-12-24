(() => {
  'use strict';

  const init = (root) => {
    if (root.dataset.fpiReady === '1') return;

    const slides = Array.from(root.querySelectorAll('[data-fpi-slide]'));
    if (!slides.length) return;

    root.dataset.fpiReady = '1';
    root.classList.add('is-fpi-ready');

    let active = Math.max(0, slides.findIndex((slide) => slide.classList.contains('is-active')));
    let timer = null;
    const counter = root.querySelector('[data-fpi-counter]');
    const track = root.querySelector('[data-fpi-track]');
    const scrollEngines = ['product_showcase', 'horizontal_cards', 'portfolio_slider'];
    const isScrollLayout = scrollEngines.includes(root.dataset.fpiEngine);
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const pauseOnHover = root.dataset.pauseOnHover !== '0';

    const stop = () => {
      if (timer !== null) {
        window.clearInterval(timer);
        timer = null;
      }
    };

    const syncActiveState = () => {
      slides.forEach((slide, i) => {
        const current = i === active;
        const previous = slides.length > 2 && i === (active - 1 + slides.length) % slides.length;
        const next = i === (active + 1) % slides.length;
        slide.classList.toggle('is-active', current);
        slide.classList.toggle('is-prev', previous);
        slide.classList.toggle('is-next', next);
        slide.classList.toggle('is-far', !current && !previous && !next);
        slide.setAttribute('aria-hidden', isScrollLayout ? 'false' : (current ? 'false' : 'true'));

        slide.querySelectorAll('video').forEach((video) => {
          if (current && root.dataset.fpiEngine === 'video_showcase' && root.dataset.videoAutoplay === '1') {
            video.muted = true;
            const playPromise = video.play();
            if (playPromise && typeof playPromise.catch === 'function') {
              playPromise.catch(() => {});
            }
          } else {
            video.pause();
          }
        });
      });

      root.querySelectorAll('[data-fpi-thumb]').forEach((button) => {
        const selected = Number.parseInt(button.dataset.fpiThumb || '-1', 10) === active;
        button.classList.toggle('is-active', selected);
        button.setAttribute('aria-pressed', selected ? 'true' : 'false');
      });

      if (counter) {
        counter.textContent = `${String(active + 1).padStart(2, '0')} / ${String(slides.length).padStart(2, '0')}`;
      }
    };

    const syncScrollPosition = () => {
      if (!isScrollLayout || !track) return;
      const trackRect = track.getBoundingClientRect();
      const rtl = window.getComputedStyle(track).direction === 'rtl';
      const edge = rtl ? trackRect.right : trackRect.left;
      let nearest = 0;
      let distance = Number.POSITIVE_INFINITY;
      slides.forEach((slide, index) => {
        const rect = slide.getBoundingClientRect();
        const currentDistance = Math.abs((rtl ? rect.right : rect.left) - edge);
        if (currentDistance < distance) {
          distance = currentDistance;
          nearest = index;
        }
      });
      active = nearest;
      syncActiveState();
    };

    let scrollFrame = 0;
    if (isScrollLayout && track) {
      track.addEventListener('scroll', () => {
        if (scrollFrame) return;
        scrollFrame = window.requestAnimationFrame(() => {
          scrollFrame = 0;
          syncScrollPosition();
        });
      }, { passive: true });
    }

    const show = (index) => {
      active = (index + slides.length) % slides.length;
      if (isScrollLayout && slides[active]) {
        slides[active].scrollIntoView({
          behavior: reducedMotion.matches ? 'auto' : 'smooth',
          block: 'nearest',
          inline: 'start'
        });
      }
      syncActiveState();
    };

    const move = (direction) => show(active + direction);

    root.querySelectorAll('[data-fpi-thumb]').forEach((button) => {
      button.addEventListener('click', () => {
        const index = Number.parseInt(button.dataset.fpiThumb || '-1', 10);
        if (Number.isInteger(index) && index >= 0 && index < slides.length) show(index);
        start();
      });
    });

    // Keyboard navigation (RTL-aware) and touch/pen swipes for slide-based engines.
    root.addEventListener('keydown', (event) => {
      if (event.altKey || event.ctrlKey || event.metaKey) return;
      if (event.target.closest('input, textarea, select, [contenteditable="true"]')) return;
      if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
      event.preventDefault();
      const rtl = window.getComputedStyle(root).direction === 'rtl';
      const direction = event.key === 'ArrowRight' ? 1 : -1;
      show(active + (rtl ? -direction : direction));
      start();
    });

    let pointerStart = null;
    root.addEventListener('pointerdown', (event) => {
      if (isScrollLayout || !['touch', 'pen'].includes(event.pointerType)) return;
      if (event.target.closest('button, a, input, textarea, select, [data-fpi-thumb]')) return;
      pointerStart = { x: event.clientX, y: event.clientY };
    }, { passive: true });
    root.addEventListener('pointerup', (event) => {
      if (!pointerStart) return;
      const deltaX = event.clientX - pointerStart.x;
      const deltaY = event.clientY - pointerStart.y;
      pointerStart = null;
      if (Math.abs(deltaX) < 45 || Math.abs(deltaX) < Math.abs(deltaY) * 1.25) return;
      show(active + (deltaX < 0 ? 1 : -1));
      start();
    }, { passive: true });
    root.addEventListener('pointercancel', () => { pointerStart = null; }, { passive: true });

    root.querySelector('[data-fpi-prev]')?.addEventListener('click', () => move(-1));
    root.querySelector('[data-fpi-next]')?.addEventListener('click', () => move(1));

    const canRun = () => (
      slides.length > 1
      && !isScrollLayout
      && root.dataset.autoplay === '1'
      && !reducedMotion.matches
      && !document.hidden
      && !(pauseOnHover && root.matches(':hover'))
      && !root.contains(document.activeElement)
    );

    const start = () => {
      // Always clear the previous interval first. Repeated mouseleave,
      // focusout or visibility events must never create stacked timers.
      stop();

      if (!canRun()) return;

      const configuredSpeed = Number.parseInt(root.dataset.speed || '5000', 10);
      const delay = Number.isFinite(configuredSpeed) ? Math.min(30000, Math.max(1500, configuredSpeed)) : 5000;
      timer = window.setInterval(() => show(active + 1), delay);
    };

    if (pauseOnHover) {
      root.addEventListener('mouseenter', stop);
      root.addEventListener('mouseleave', start);
    }

    root.addEventListener('focusin', stop);
    root.addEventListener('focusout', () => window.setTimeout(start, 0));
    document.addEventListener('visibilitychange', () => {
      if (document.hidden) stop();
      else start();
    });

    if (typeof reducedMotion.addEventListener === 'function') {
      reducedMotion.addEventListener('change', () => {
        if (reducedMotion.matches) stop();
        else start();
      });
    }

    show(active);
    start();
  };

  const boot = () => document.querySelectorAll('.fpi-visual-engine').forEach(init);

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
  } else {
    boot();
  }
})();
