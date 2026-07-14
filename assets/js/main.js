/* ZOOM RENT A CAR — front-end interactions */
(function () {
  'use strict';

  /* ---------- Header scroll state ---------- */
  var header = document.getElementById('siteHeader');
  if (header) {
    var onScroll = function () {
      header.classList.toggle('scrolled', window.scrollY > 30);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* ---------- Mobile nav ---------- */
  var navToggle = document.getElementById('navToggle');
  var mainNav = document.getElementById('mainNav');
  var navOverlay = document.getElementById('navOverlay');
  function closeNav() {
    if (!mainNav) return;
    mainNav.classList.remove('open');
    navToggle && navToggle.classList.remove('open');
    navToggle && navToggle.setAttribute('aria-expanded', 'false');
    navOverlay && navOverlay.classList.remove('show');
  }
  if (navToggle && mainNav) {
    navToggle.addEventListener('click', function () {
      var open = mainNav.classList.toggle('open');
      navToggle.classList.toggle('open', open);
      navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      navOverlay && navOverlay.classList.toggle('show', open);
    });
    navOverlay && navOverlay.addEventListener('click', closeNav);
    mainNav.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', closeNav);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeNav();
    });
  }

  /* ---------- Smooth scroll for same-page anchors (works with <base>) ---------- */
  document.querySelectorAll('a[href^="#"]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      var id = a.getAttribute('href').slice(1);
      var t = id && document.getElementById(id);
      if (t) { e.preventDefault(); t.scrollIntoView({ behavior: 'smooth' }); }
    });
  });

  /* ---------- Reveal on scroll ---------- */
  var reveals = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && reveals.length) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) {
          en.target.classList.add('visible');
          io.unobserve(en.target);
        }
      });
    }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });
    reveals.forEach(function (el) { io.observe(el); });
  } else {
    reveals.forEach(function (el) { el.classList.add('visible'); });
  }

  /* ---------- Banner slider ---------- */
  var track = document.getElementById('bannerTrack');
  if (track) {
    var slides = track.children.length;
    var idx = 0;
    var dots = document.querySelectorAll('.banner-dot');
    var isRtl = document.documentElement.dir === 'rtl';
    var timer = null;

    function go(i) {
      idx = (i + slides) % slides;
      var x = idx * 100;
      track.style.transform = 'translateX(' + (isRtl ? x : -x) + '%)';
      dots.forEach(function (d, di) { d.classList.toggle('active', di === idx); });
    }
    var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function auto() {
      clearInterval(timer);
      if (slides > 1 && !reducedMotion) timer = setInterval(function () { go(idx + 1); }, 5200);
    }
    // Pause auto-rotation while the user is reading / interacting
    track.addEventListener('mouseenter', function () { clearInterval(timer); });
    track.addEventListener('mouseleave', auto);
    dots.forEach(function (d) {
      d.addEventListener('click', function () {
        go(parseInt(d.getAttribute('data-slide'), 10));
        auto();
      });
    });
    // Swipe support
    var startX = null;
    track.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; clearInterval(timer); }, { passive: true });
    track.addEventListener('touchend', function (e) {
      if (startX === null) return;
      var dx = e.changedTouches[0].clientX - startX;
      if (Math.abs(dx) > 45) {
        var dir = dx < 0 ? 1 : -1;
        if (isRtl) dir = -dir;
        go(idx + dir);
        auto();
      }
      startX = null;
    }, { passive: true });
    auto();
  }

  /* ---------- Fleet filtering ---------- */
  var grid = document.getElementById('carsGrid');
  if (grid) {
    var cards = Array.prototype.slice.call(grid.querySelectorAll('.car-card'));
    var chips = document.querySelectorAll('#categoryChips .chip');
    var fTrans = document.getElementById('fTrans');
    var fFuel = document.getElementById('fFuel');
    var fMin = document.getElementById('fMin');
    var fMax = document.getElementById('fMax');
    var fAvail = document.getElementById('fAvail');
    var fClear = document.getElementById('fClear');
    var noResults = document.getElementById('noResults');
    var activeCat = 'all';

    // Persist filters for the session (survive visiting a car page and coming back)
    function saveFilters() {
      try {
        sessionStorage.setItem('fleetFilters', JSON.stringify({
          cat: activeCat,
          trans: fTrans ? fTrans.value : '',
          fuel: fFuel ? fFuel.value : '',
          min: fMin ? fMin.value : '',
          max: fMax ? fMax.value : '',
          avail: fAvail ? fAvail.checked : false
        }));
      } catch (e) {}
    }
    function restoreFilters() {
      try {
        var s = JSON.parse(sessionStorage.getItem('fleetFilters') || 'null');
        if (!s) return;
        activeCat = s.cat || 'all';
        chips.forEach(function (c) { c.classList.toggle('active', c.getAttribute('data-filter-cat') === activeCat); });
        if (fTrans) fTrans.value = s.trans || '';
        if (fFuel) fFuel.value = s.fuel || '';
        if (fMin) fMin.value = s.min || '';
        if (fMax) fMax.value = s.max || '';
        if (fAvail) fAvail.checked = !!s.avail;
      } catch (e) {}
    }

    function applyFilters() {
      var trans = fTrans ? fTrans.value : '';
      var fuel = fFuel ? fFuel.value : '';
      var min = fMin && fMin.value !== '' ? parseFloat(fMin.value) : null;
      var max = fMax && fMax.value !== '' ? parseFloat(fMax.value) : null;
      var availOnly = fAvail ? fAvail.checked : false;
      var visible = 0;
      saveFilters();

      cards.forEach(function (card) {
        var ok = true;
        if (activeCat !== 'all') {
          var cardCats = (card.getAttribute('data-cat') || '').split(',');
          if (cardCats.indexOf(activeCat) === -1) ok = false;
        }
        if (ok && trans && card.getAttribute('data-trans') !== trans) ok = false;
        if (ok && fuel && card.getAttribute('data-fuel') !== fuel) ok = false;
        var price = parseFloat(card.getAttribute('data-price')) || 0;
        if (ok && min !== null && price < min) ok = false;
        if (ok && max !== null && price > max) ok = false;
        if (ok && availOnly && card.getAttribute('data-status') !== 'available') ok = false;
        card.classList.toggle('filtered-out', !ok);
        if (ok) visible++;
      });
      if (noResults) noResults.hidden = visible !== 0;
    }

    chips.forEach(function (chip) {
      chip.addEventListener('click', function () {
        chips.forEach(function (c) { c.classList.remove('active'); });
        chip.classList.add('active');
        activeCat = chip.getAttribute('data-filter-cat');
        applyFilters();
      });
    });
    [fTrans, fFuel, fAvail].forEach(function (el) {
      el && el.addEventListener('change', applyFilters);
    });
    [fMin, fMax].forEach(function (el) {
      el && el.addEventListener('input', applyFilters);
    });
    fClear && fClear.addEventListener('click', function () {
      activeCat = 'all';
      chips.forEach(function (c) { c.classList.toggle('active', c.getAttribute('data-filter-cat') === 'all'); });
      if (fTrans) fTrans.value = '';
      if (fFuel) fFuel.value = '';
      if (fMin) fMin.value = '';
      if (fMax) fMax.value = '';
      if (fAvail) fAvail.checked = false;
      try { sessionStorage.removeItem('fleetFilters'); } catch (e) {}
      applyFilters();
    });

    restoreFilters();
    applyFilters();
  }

  /* ---------- Detail gallery: swipeable (scroll-snap) ---------- */
  var swiper = document.getElementById('gallerySwiper');
  if (swiper) {
    var gDots = document.querySelectorAll('.gallery-dot');
    var gThumbs = document.querySelectorAll('.gallery-thumb');
    var slideCount = swiper.children.length;
    var isRtlPage = document.documentElement.dir === 'rtl';

    function currentIndex() {
      var w = swiper.clientWidth;
      if (!w) return 0;
      var i = Math.round(Math.abs(swiper.scrollLeft) / w);
      return Math.max(0, Math.min(slideCount - 1, i));
    }
    function markActive(i) {
      gDots.forEach(function (d, di) { d.classList.toggle('active', di === i); });
      gThumbs.forEach(function (t, ti) { t.classList.toggle('active', ti === i); });
    }
    function scrollToSlide(i) {
      var x = swiper.clientWidth * i;
      swiper.scrollTo({ left: isRtlPage ? -x : x, behavior: 'smooth' });
    }

    var scrollTimer = null;
    swiper.addEventListener('scroll', function () {
      clearTimeout(scrollTimer);
      scrollTimer = setTimeout(function () { markActive(currentIndex()); }, 80);
    }, { passive: true });

    gDots.forEach(function (d) {
      d.addEventListener('click', function () { scrollToSlide(parseInt(d.getAttribute('data-slide'), 10)); });
    });
    gThumbs.forEach(function (t) {
      t.addEventListener('click', function () { scrollToSlide(parseInt(t.getAttribute('data-slide'), 10)); });
    });

    /* ---------- Lightbox (fullscreen photo view) ---------- */
    var slideImgs = Array.prototype.slice.call(swiper.querySelectorAll('img'));
    if (slideImgs.length) {
      var lb = document.createElement('div');
      lb.className = 'lightbox';
      lb.innerHTML =
        '<button class="lb-close" aria-label="Close">×</button>' +
        (slideImgs.length > 1 ? '<button class="lb-prev" aria-label="Previous">‹</button><button class="lb-next" aria-label="Next">›</button>' : '') +
        '<img alt="">' +
        '<span class="lb-counter"></span>';
      document.body.appendChild(lb);
      var lbImg = lb.querySelector('img');
      var lbCounter = lb.querySelector('.lb-counter');
      var lbIdx = 0;

      function lbShow(i) {
        lbIdx = (i + slideImgs.length) % slideImgs.length;
        lbImg.src = slideImgs[lbIdx].src;
        lbCounter.textContent = slideImgs.length > 1 ? (lbIdx + 1) + ' / ' + slideImgs.length : '';
      }
      function lbOpen(i) { lbShow(i); lb.classList.add('open'); document.documentElement.style.overflow = 'hidden'; }
      function lbClose() { lb.classList.remove('open'); document.documentElement.style.overflow = ''; }

      slideImgs.forEach(function (img, i) {
        img.style.cursor = 'zoom-in';
        img.addEventListener('click', function () { lbOpen(i); });
      });
      lb.querySelector('.lb-close').addEventListener('click', lbClose);
      lb.addEventListener('click', function (e) { if (e.target === lb) lbClose(); });
      var prev = lb.querySelector('.lb-prev'), next = lb.querySelector('.lb-next');
      prev && prev.addEventListener('click', function () { lbShow(lbIdx - 1); });
      next && next.addEventListener('click', function () { lbShow(lbIdx + 1); });
      document.addEventListener('keydown', function (e) {
        if (!lb.classList.contains('open')) return;
        if (e.key === 'Escape') lbClose();
        if (e.key === 'ArrowLeft') lbShow(lbIdx - 1);
        if (e.key === 'ArrowRight') lbShow(lbIdx + 1);
      });
      // Swipe in lightbox
      var lbStartX = null;
      lb.addEventListener('touchstart', function (e) { lbStartX = e.touches[0].clientX; }, { passive: true });
      lb.addEventListener('touchend', function (e) {
        if (lbStartX === null) return;
        var dx = e.changedTouches[0].clientX - lbStartX;
        if (Math.abs(dx) > 45) lbShow(lbIdx + (dx < 0 ? 1 : -1));
        lbStartX = null;
      }, { passive: true });
    }
  }
})();
