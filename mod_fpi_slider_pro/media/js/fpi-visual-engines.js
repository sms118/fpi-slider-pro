(() => {
  'use strict';
  const init = (root) => {
    if (root.dataset.fpiReady === '1') return;
    root.dataset.fpiReady = '1';
    const slides = Array.from(root.querySelectorAll('[data-fpi-slide]'));
    if (!slides.length) return;
    root.classList.add('is-fpi-ready');
    let active = Math.max(0, slides.findIndex(s => s.classList.contains('is-active')));
    let timer = null;
    const counter = root.querySelector('[data-fpi-counter]');
    const show = (index) => {
      active = (index + slides.length) % slides.length;
      slides.forEach((slide, i) => {
        const current = i === active;
        slide.classList.toggle('is-active', current);
        slide.setAttribute('aria-hidden', current ? 'false' : 'true');
        slide.querySelectorAll('video').forEach(video => {
          if (current && root.dataset.fpiEngine === 'video_showcase') {
            video.muted = true;
            const play = video.play();
            if (play && typeof play.catch === 'function') play.catch(() => {});
          } else video.pause();
        });
      });
      if (counter) counter.textContent = `${String(active + 1).padStart(2, '0')} / ${String(slides.length).padStart(2, '0')}`;
    };
    const track = root.querySelector('[data-fpi-track]');
    const scrollEngines = ['product_showcase', 'horizontal_cards', 'portfolio_slider'];
    const isScrollLayout = scrollEngines.includes(root.dataset.fpiEngine);
    const move = (direction) => {
      if (isScrollLayout && track) {
        const first = track.querySelector('[data-fpi-slide]');
        const step = first ? first.getBoundingClientRect().width + 20 : track.clientWidth * .8;
        track.scrollBy({ left: direction * step, behavior: 'smooth' });
        return;
      }
      show(active + direction);
    };
    root.querySelector('[data-fpi-prev]')?.addEventListener('click', () => move(-1));
    root.querySelector('[data-fpi-next]')?.addEventListener('click', () => move(1));
    const start = () => {
      if (slides.length < 2 || isScrollLayout || root.dataset.autoplay !== '1' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      timer = window.setInterval(() => show(active + 1), Math.max(1500, Number(root.dataset.speed || 5000)));
    };
    root.addEventListener('mouseenter', () => { if (timer) window.clearInterval(timer); });
    root.addEventListener('mouseleave', start);
    show(active);
    start();
  };
  const boot = () => document.querySelectorAll('.fpi-visual-engine').forEach(init);
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot, { once: true }); else boot();
})();
