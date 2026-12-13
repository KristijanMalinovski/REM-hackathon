// Apartment photo gallery (Swiper): crossfading slideshow that plays through the apartment room by room, with thumbnails,
// a progress line, a counter and a pause button. Bundled into public/js/gallery.js (+ gallery.css) by `npm run build:3d`;
// loaded only when an apartment is opened. Without JS the slides are a plain scroll-snap row.
import Swiper from 'swiper';
import { A11y, Autoplay, EffectFade, FreeMode, Keyboard, Navigation, Thumbs } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/effect-fade';
import 'swiper/css/free-mode';
import 'swiper/css/thumbs';

const pad = n => String(n).padStart(2, '0');

export function gallery(el, thumbsEl, { onRoom }) {
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const $ = s => el.querySelector(s);
  const bar = $('[data-g-bar]'), count = $('[data-g-count]'), play = $('[data-g-play]');
  el.querySelectorAll('[hidden]').forEach(b => { b.hidden = false; });
  let stopped = reduce; // the visitor's (or the system's) choice to stop the slideshow wins over opening/closing

  const thumbs = thumbsEl && new Swiper(thumbsEl, {
    modules: [FreeMode, Thumbs], slidesPerView: 'auto', spaceBetween: 6, freeMode: true, watchSlidesProgress: true,
  });

  const update = s => {
    count.textContent = `${pad(s.activeIndex + 1)} / ${pad(s.slides.length)}`;
    onRoom(+s.slides[s.activeIndex].dataset.room);
  };
  const sw = new Swiper(el, {
    modules: [A11y, Autoplay, EffectFade, Keyboard, Navigation, Thumbs],
    effect: 'fade', fadeEffect: { crossFade: true }, speed: reduce ? 0 : 1000, rewind: true,
    autoplay: { delay: 5200, disableOnInteraction: false, pauseOnMouseEnter: true },
    keyboard: { enabled: true, onlyInViewport: true },
    navigation: { prevEl: $('[data-g-prev]'), nextEl: $('[data-g-next]') },
    thumbs: thumbs ? { swiper: thumbs, autoScrollOffset: 2 } : undefined,
    a11y: { slideRole: 'group', prevSlideMessage: $('[data-g-prev]').getAttribute('aria-label'), nextSlideMessage: $('[data-g-next]').getAttribute('aria-label') },
    on: {
      init: update,
      slideChange: update,
      autoplayTimeLeft: (s, ms, left) => { bar.style.transform = `scaleX(${1 - left})`; },
      autoplayStop: () => { bar.style.transform = 'scaleX(0)'; },
    },
  });

  const label = () => {
    play.setAttribute('aria-pressed', String(stopped));
    play.setAttribute('aria-label', stopped ? play.dataset.play : play.dataset.pause);
    el.classList.toggle('is-stopped', stopped);
  };
  play.addEventListener('click', () => { stopped = !stopped; stopped ? sw.autoplay.stop() : sw.autoplay.start(); label(); });
  if (stopped) sw.autoplay.stop();
  label();

  return {
    toRoom(i) { const n = sw.slides.findIndex(s => +s.dataset.room === i); if (n >= 0) sw.slideTo(n); },
    play() { sw.update(); thumbs?.update(); if (!stopped) sw.autoplay.start(); },
    stop() { sw.autoplay.stop(); },
  };
}
