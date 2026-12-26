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
    const isMultiCardLayout = isScrollLayout || root.dataset.fpiEngine === 'bento_showcase';
    const isStaticGrid = root.dataset.fpiEngine === 'bento_showcase';
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const pauseOnHover = root.dataset.pauseOnHover !== '0';
    const loop = root.dataset.loop !== '0';
    const drag = root.dataset.drag !== '0';
    const progress = root.querySelector('[data-fpi-progress]');
    const safeEmbedUrl = (raw) => {
      try {
        const url = new URL(raw, window.location.href);
        const allowedHosts = new Set([
          'www.youtube-nocookie.com',
          'player.vimeo.com',
          'www.aparat.com',
          'www.namasha.com'
        ]);
        if (url.protocol !== 'https:' || !allowedHosts.has(url.hostname.toLowerCase()) || url.username || url.password) return '';
        return url;
      } catch (_error) {
        return null;
      }
    };
    const playPauseButton = root.querySelector('[data-fpi-playpause]');
    let userPaused = false;
    let userRequestedPlay = false;

    const stop = () => {
      if (timer !== null) {
        window.clearInterval(timer);
        timer = null;
      }
    };

    const syncActiveState = () => {
      slides.forEach((slide, i) => {
        const current = i === active;
        const previous = loop ? (slides.length > 2 && i === (active - 1 + slides.length) % slides.length) : i === active - 1;
        const next = loop ? i === (active + 1) % slides.length : i === active + 1;
        slide.classList.toggle('is-active', current);
        slide.classList.toggle('is-prev', previous);
        slide.classList.toggle('is-next', next);
        slide.classList.toggle('is-far', !current && !previous && !next);
        slide.setAttribute('aria-hidden', isMultiCardLayout ? 'false' : (current ? 'false' : 'true'));
        // aria-hidden alone leaves descendants in the keyboard tab order.
        slide.inert = !isMultiCardLayout && !current;

        slide.querySelectorAll('video').forEach((video) => {
          video.controls = root.dataset.videoControls !== '0';
          video.muted = root.dataset.videoMuted !== '0';
          video.loop = root.dataset.videoLoop === '1';
          if (current && root.dataset.videoAutoplay === '1') {
            const playPromise = video.play();
            if (playPromise && typeof playPromise.catch === 'function') {
              playPromise.catch(() => {});
            }
          } else {
            video.pause();
          }
        });

        slide.querySelectorAll('iframe[data-fpi-embed-src]').forEach((frame) => {
          if (current) {
            if (frame.dataset.fpiLoaded !== '1') {
              const embed = safeEmbedUrl(frame.dataset.fpiEmbedSrc);
              if (embed) {
                embed.searchParams.set('autoplay', root.dataset.videoAutoplay === '1' ? '1' : '0');
                frame.src = embed.toString();
                frame.dataset.fpiLoaded = '1';
              } else {
                frame.removeAttribute('src');
                delete frame.dataset.fpiLoaded;
              }
            }
          } else if (frame.dataset.fpiLoaded === '1') {
            frame.src = 'about:blank';
            delete frame.dataset.fpiLoaded;
          }
        });
      });

    root.querySelectorAll('[data-fpi-thumb]').forEach((button) => {
        const selected = Number.parseInt(button.dataset.fpiThumb || '-1', 10) === active;
        button.classList.toggle('is-active', selected);
        button.setAttribute('aria-pressed', selected ? 'true' : 'false');
      });

      root.querySelectorAll('[data-fpi-dot]').forEach((button) => {
        const selected = Number.parseInt(button.dataset.fpiDot || '-1', 10) === active;
        button.classList.toggle('is-active', selected);
        button.setAttribute('aria-pressed', selected ? 'true' : 'false');
      });

      if (counter) {
        counter.textContent = `${String(active + 1).padStart(2, '0')} / ${String(slides.length).padStart(2, '0')}`;
      }
      if (progress) {
        progress.style.width = `${((active + 1) / slides.length) * 100}%`;
        progress.parentElement?.setAttribute('aria-valuenow', String(active + 1));
      }
      root.querySelector('[data-fpi-prev]')?.toggleAttribute('disabled', !loop && active === 0);
      root.querySelector('[data-fpi-next]')?.toggleAttribute('disabled', !loop && active === slides.length - 1);
      if (playPauseButton) {
        const paused = userPaused || (root.dataset.autoplay !== '1' && !userRequestedPlay);
        playPauseButton.setAttribute('aria-pressed', paused ? 'true' : 'false');
        playPauseButton.setAttribute('aria-label', paused ? 'Play autoplay' : 'Pause autoplay');
        playPauseButton.textContent = paused ? '▶' : 'Ⅱ';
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
      active = loop ? (index + slides.length) % slides.length : Math.max(0, Math.min(slides.length - 1, index));
      if (isScrollLayout && slides[active]) {
        slides[active].scrollIntoView({
          behavior: reducedMotion.matches ? 'auto' : 'smooth',
          block: 'nearest',
          inline: 'start'
        });
      }
      syncActiveState();
    };

    // Bind dot actions once; syncActiveState() runs on every slide change.
    root.querySelectorAll('[data-fpi-dot]').forEach((button) => {
      button.addEventListener('click', () => {
        const index = Number.parseInt(button.dataset.fpiDot || '-1', 10);
        if (Number.isInteger(index) && index >= 0 && index < slides.length) show(index);
        start();
      });
    });

    const move = (direction) => {
      const next = active + direction;
      if (!loop && (next < 0 || next >= slides.length)) { stop(); return; }
      show(next);
    };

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
      if (!drag || isScrollLayout || !['mouse', 'touch', 'pen'].includes(event.pointerType)) return;
      if (event.pointerType === 'mouse' && event.button !== 0) return;
      if (event.target.closest('button, a, input, textarea, select, [data-fpi-thumb]')) return;
      pointerStart = { x: event.clientX, y: event.clientY, pointerId: event.pointerId };
      if (event.pointerType === 'mouse' && root.setPointerCapture) {
        try { root.setPointerCapture(event.pointerId); } catch (_error) {}
      }
    }, { passive: true });
    root.addEventListener('pointerup', (event) => {
      if (!pointerStart || event.pointerId !== pointerStart.pointerId) return;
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

    playPauseButton?.addEventListener('click', () => {
      if (userPaused || (root.dataset.autoplay !== '1' && !userRequestedPlay)) {
        userPaused = false;
        userRequestedPlay = true;
        start();
      } else {
        userPaused = true;
        stop();
      }
      syncActiveState();
    });

    root.querySelector('[data-fpi-fullscreen]')?.addEventListener('click', async () => {
      try {
        if (document.fullscreenElement) await document.exitFullscreen();
        else if (root.requestFullscreen) await root.requestFullscreen();
      } catch (_error) {}
    });

    let lastWheelAt = 0;
    root.addEventListener('wheel', (event) => {
      if (root.dataset.mousewheel !== '1' || Math.abs(event.deltaY) <= Math.abs(event.deltaX)) return;
      if (event.target.closest('button, a, input, textarea, select')) return;
      const now = Date.now();
      if (now - lastWheelAt < 350) return;
      lastWheelAt = now;
      event.preventDefault();
      move(event.deltaY > 0 ? 1 : -1);
      start();
    }, { passive: false });

    if (root.classList.contains('fpi-mouse-parallax')) {
      root.addEventListener('pointermove', (event) => {
        if (event.pointerType !== 'mouse') return;
        const rect = root.getBoundingClientRect();
        const x = ((event.clientX - rect.left) / Math.max(1, rect.width) - 0.5) * -10;
        const y = ((event.clientY - rect.top) / Math.max(1, rect.height) - 0.5) * -8;
        root.style.setProperty('--fpi-mouse-x', `${x.toFixed(1)}px`);
        root.style.setProperty('--fpi-mouse-y', `${y.toFixed(1)}px`);
      });
      root.addEventListener('pointerleave', () => {
        root.style.setProperty('--fpi-mouse-x', '0px');
        root.style.setProperty('--fpi-mouse-y', '0px');
      });
    }

    const canRun = () => {
      const playControlFocused = document.activeElement && document.activeElement.closest('[data-fpi-playpause]');
      const focusPaused = root.contains(document.activeElement) && !playControlFocused;
      return (
      slides.length > 1
      && !isStaticGrid
      && (root.dataset.autoplay === '1' || userRequestedPlay)
      && !userPaused
      && !reducedMotion.matches
      && !document.hidden
      && !(pauseOnHover && root.matches(':hover') && !playControlFocused)
      && !focusPaused
    );
    };

    const start = () => {
      // Always clear the previous interval first. Repeated mouseleave,
      // focusout or visibility events must never create stacked timers.
      stop();

      if (!canRun()) return;

      const configuredSpeed = Number.parseInt(root.dataset.speed || '5000', 10);
      const delay = Number.isFinite(configuredSpeed) ? Math.min(30000, Math.max(1000, configuredSpeed)) : 5000;
      timer = window.setInterval(() => move(1), delay);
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
