/**
 * Shared behaviours: mobile nav, desktop nav dropdowns, FAQ accordion,
 * gallery lightbox, interior/home header solidify.
 */
(function () {
  'use strict';

  /* ---------- Scrollbar width ----------
   * 100vw includes the scrollbar gutter (html reserves it with
   * scrollbar-gutter: stable), so photos that bleed to the page edge
   * (--bleed) overshot it by half the gutter. Expose the gutter's width so
   * the CSS can take it off; without script the sections still clip. The
   * body's width is the real layout width either way.
   */
  function setScrollbarWidth() {
    var bar = window.innerWidth - document.body.clientWidth;
    document.documentElement.style.setProperty('--scrollbar-w', Math.max(0, bar) + 'px');
  }
  setScrollbarWidth();
  window.addEventListener('resize', setScrollbarWidth, { passive: true });

  /* ---------- Gallery lightbox ----------
   * Supports multiple [data-gallery] roots on one page (e.g. room tours +
   * equipment gallery). Slides are scoped to the gallery that opened.
   */
  var galleries = document.querySelectorAll('[data-gallery]');
  var lightbox = document.getElementById('gallery-lightbox');
  if (galleries.length && lightbox) {
    var imageEl = lightbox.querySelector('[data-lightbox-image]');
    var captionEl = lightbox.querySelector('[data-lightbox-caption]');
    var statusEl = lightbox.querySelector('[data-lightbox-status]');
    var closeBtn = lightbox.querySelector('[data-lightbox-close]');
    var prevBtn = lightbox.querySelector('[data-lightbox-prev]');
    var nextBtn = lightbox.querySelector('[data-lightbox-next]');
    var slides = [];
    var index = 0;
    var lastFocus = null;

    function collectSlides(galleryRoot) {
      /* Primary openers (.gallery__open img) plus non-tabbable extras
         (img[data-gallery-slide]) keep lightbox sets complete without
         focusable nodes inside aria-hidden / visually-hidden stores. */
      return Array.prototype.map.call(
        galleryRoot.querySelectorAll('.gallery__open img, img[data-gallery-slide]'),
        function (img) {
          return {
            url: img.currentSrc || img.src,
            alt: img.alt || ''
          };
        }
      );
    }

    function showSlide(nextIndex) {
      if (!slides.length) return;
      index = (nextIndex + slides.length) % slides.length;
      var slide = slides[index];
      imageEl.src = slide.url;
      imageEl.alt = slide.alt;
      captionEl.textContent = slide.alt;
      captionEl.hidden = !slide.alt;
      statusEl.textContent = (index + 1) + ' / ' + slides.length;
    }

    function setLightboxBackgroundInert(isInert) {
      Array.prototype.forEach.call(document.body.children, function (el) {
        if (el === lightbox || el.id === 'wpadminbar') return;
        if (isInert) el.setAttribute('inert', '');
        else el.removeAttribute('inert');
      });
    }

    function openLightbox(galleryRoot, startIndex) {
      slides = collectSlides(galleryRoot);
      if (!slides.length) return;
      lastFocus = document.activeElement;
      showSlide(typeof startIndex === 'number' ? startIndex : 0);
      lightbox.removeAttribute('hidden');
      document.documentElement.classList.add('lightbox-open');
      document.body.classList.add('lightbox-open');
      setLightboxBackgroundInert(true);
      closeBtn.focus();
    }

    function closeLightbox() {
      lightbox.setAttribute('hidden', '');
      document.documentElement.classList.remove('lightbox-open');
      document.body.classList.remove('lightbox-open');
      setLightboxBackgroundInert(false);
      imageEl.removeAttribute('src');
      slides = [];
      if (lastFocus && typeof lastFocus.focus === 'function') {
        lastFocus.focus();
      }
    }

    Array.prototype.forEach.call(galleries, function (gallery) {
      gallery.addEventListener('click', function (event) {
        var trigger = event.target.closest('[data-gallery-open]');
        if (!trigger || !gallery.contains(trigger)) return;
        var start = parseInt(trigger.getAttribute('data-gallery-index'), 10);
        openLightbox(gallery, isNaN(start) ? 0 : start);
      });
    });

    closeBtn.addEventListener('click', closeLightbox);
    function onNavActivate(button, delta) {
      showSlide(index + delta);
      window.setTimeout(function () { button.blur(); }, 0);
    }
    prevBtn.addEventListener('click', function () { onNavActivate(prevBtn, -1); });
    nextBtn.addEventListener('click', function () { onNavActivate(nextBtn, 1); });
    lightbox.addEventListener('click', function (event) {
      if (event.target === lightbox) closeLightbox();
    });

    /* Touch: a mostly horizontal swipe moves between photos. Vertical
       gestures are left alone so the page can't be scrolled by accident. */
    var touchStartX = null;
    var touchStartY = null;
    lightbox.addEventListener('touchstart', function (event) {
      if (event.touches.length !== 1) { touchStartX = null; return; }
      touchStartX = event.touches[0].clientX;
      touchStartY = event.touches[0].clientY;
    }, { passive: true });
    lightbox.addEventListener('touchend', function (event) {
      if (touchStartX === null || !event.changedTouches.length) return;
      var dx = event.changedTouches[0].clientX - touchStartX;
      var dy = event.changedTouches[0].clientY - touchStartY;
      touchStartX = null;
      if (Math.abs(dx) < 50 || Math.abs(dx) < Math.abs(dy) * 1.5) return;
      showSlide(index + (dx < 0 ? 1 : -1));
    }, { passive: true });

    document.addEventListener('keydown', function (event) {
      if (lightbox.hasAttribute('hidden')) return;
      if (event.key === 'Escape') {
        event.preventDefault();
        closeLightbox();
      } else if (event.key === 'ArrowLeft') {
        event.preventDefault();
        showSlide(index - 1);
      } else if (event.key === 'ArrowRight') {
        event.preventDefault();
        showSlide(index + 1);
      }
    });
  }

  /* ---------- FAQ accordion ----------
   * Instant open/close (no height animation). Mid-animation cancels were
   * leaving panels stuck closed/open on the FAQ page; class + hidden is enough.
   * Bind every [data-faq-accordion] root — pages can have more than one.
   */
  function setFaqItemOpen(item, isOpen) {
    if (!item) return;
    var trigger = item.querySelector('.faq-item__trigger');
    var panel = item.querySelector('.faq-item__panel');
    item.classList.toggle('is-open', !!isOpen);
    if (trigger) {
      trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    }
    if (panel) {
      if (isOpen) {
        panel.removeAttribute('hidden');
      } else {
        panel.setAttribute('hidden', '');
      }
      /* Clear any leftover inline styles from the previous animated version. */
      panel.style.height = '';
      panel.style.opacity = '';
      panel.style.overflow = '';
    }
  }

  function bindFaqAccordion(faqRoot) {
    if (!faqRoot || faqRoot.__faqBound) return;
    faqRoot.__faqBound = true;

    faqRoot.addEventListener('click', function (event) {
      var trigger = event.target.closest('.faq-item__trigger');
      if (!trigger || !faqRoot.contains(trigger)) return;

      event.preventDefault();
      var item = trigger.closest('.faq-item');
      if (!item || item.hidden) return;
      var willOpen = !item.classList.contains('is-open');

      faqRoot.querySelectorAll('.faq-item').forEach(function (other) {
        setFaqItemOpen(other, other === item && willOpen);
      });
    });
  }

  document.querySelectorAll('[data-faq-accordion]').forEach(bindFaqAccordion);

  /* A link to a question (#faq-q3, e.g. from the FAQ hero) opens its answer:
     any topic filter is cleared first so the question is showing. */
  function openFaqFromHash() {
    var id = window.location.hash.slice(1);
    if (!id) return;
    var trigger = document.getElementById(id);
    if (!trigger || !trigger.classList.contains('faq-item__trigger')) return;
    var item = trigger.closest('.faq-item');
    var root = trigger.closest('[data-faq-accordion]');
    if (!item || !root) return;
    if (item.hidden) {
      var all = document.querySelector('[data-faq-filters] [data-filter="all"]');
      if (all) all.click();
    }
    root.querySelectorAll('.faq-item').forEach(function (other) {
      setFaqItemOpen(other, other === item);
    });
    trigger.scrollIntoView({ block: 'start' });
  }
  openFaqFromHash();
  window.addEventListener('hashchange', openFaqFromHash);

  /* ---------- FAQ category pills ---------- */
  var pillRoot = document.querySelector('[data-faq-filters]');
  var faqRootForFilters = pillRoot
    ? (pillRoot.closest('section') || document).querySelector('[data-faq-accordion]')
    : null;
  if (pillRoot && faqRootForFilters) {
    var faqCols = faqRootForFilters.querySelectorAll('.faq-list__col');
    pillRoot.addEventListener('click', function (event) {
      var btn = event.target.closest('button[data-filter]');
      if (!btn) return;
      var filter = btn.getAttribute('data-filter') || 'all';
      pillRoot.querySelectorAll('button[data-filter]').forEach(function (b) {
        var on = b === btn;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
      var visible = [];
      faqRootForFilters.querySelectorAll('.faq-item').forEach(function (item) {
        var cat = item.getAttribute('data-cat') || 'all';
        var show = filter === 'all' || cat === filter;
        item.hidden = !show;
        if (show) visible.push(item);
        setFaqItemOpen(item, false);
      });
      /* Two static columns in markup — rebalance visible items so one column
         does not go blank while the other keeps every match. */
      if (faqCols.length === 2) {
        var mid = Math.ceil(visible.length / 2);
        visible.forEach(function (item, i) {
          faqCols[i < mid ? 0 : 1].appendChild(item);
        });
      }
      /* Open the first visible item so a filtered view isn't a wall of +. */
      if (visible.length) {
        setFaqItemOpen(visible[0], true);
      }
    });
  }

  /* ---------- Wheelchair-width fit-check ---------- */
  var fitCheck = document.querySelector('[data-fit-check]');
  if (fitCheck) {
    var fitNumber = fitCheck.querySelector('[data-fit-number]');
    var fitSummary = fitCheck.querySelector('[data-fit-summary]');
    var fitGauges = fitCheck.querySelectorAll('[data-fit-gauge]');
    var fitUnitBtns = fitCheck.querySelectorAll('[data-fit-unit]');
    var fitPresets = fitCheck.querySelectorAll('[data-fit-preset]');
    var FIT_MIN = 500;
    var FIT_MAX = 1050;
    var MM_PER_IN = 25.4;
    var fitUnit = 'mm';
    var fitWidth = 700;

    var toMm = function (value) {
      var mm = fitUnit === 'in' ? value * MM_PER_IN : value;
      return Math.round(Math.min(FIT_MAX, Math.max(FIT_MIN, mm)));
    };

    var formatLength = function (mm) {
      return fitUnit === 'in' ? (mm / MM_PER_IN).toFixed(1) + 'in' : Math.round(mm) + 'mm';
    };

    var joinList = function (items) {
      if (items.length === 1) return items[0];
      return items.slice(0, -1).join(', ') + ' and ' + items[items.length - 1];
    };

    var syncNumberBounds = function () {
      var inches = fitUnit === 'in';
      fitNumber.min = inches ? (FIT_MIN / MM_PER_IN).toFixed(1) : String(FIT_MIN);
      fitNumber.max = inches ? (FIT_MAX / MM_PER_IN).toFixed(1) : String(FIT_MAX);
      fitNumber.step = inches ? '0.1' : '1';
    };

    var renderFit = function (skipNumber) {
      if (!skipNumber) {
        fitNumber.value = fitUnit === 'in' ? (fitWidth / MM_PER_IN).toFixed(1) : String(fitWidth);
      }

      var failing = [];
      var tightOnes = [];

      fitGauges.forEach(function (gauge) {
        var doorWidth = parseInt(gauge.getAttribute('data-door-width'), 10);
        var fill = gauge.querySelector('[data-fit-fill]');
        var spec = gauge.querySelector('[data-fit-spec]');
        var result = gauge.querySelector('[data-fit-result]');
        var name = gauge.getAttribute('data-fit-name');

        // No upper clamp: the fill is the chair sitting in the opening, so a
        // chair wider than the door has to overhang the jamb marks. Clamped
        // to 100% it sat flush inside the aperture and read as a perfect fit.
        fill.style.width = (fitWidth / doorWidth) * 100 + '%';
        fill.textContent = formatLength(fitWidth);
        if (spec) spec.textContent = formatLength(doorWidth);

        var clearance = doorWidth - fitWidth;
        var fits = clearance >= 0;
        var tight = fits && clearance < 50;
        gauge.classList.toggle('fit-bar--tight', tight);
        gauge.classList.toggle('fit-bar--no', !fits);
        if (!fits) {
          result.textContent = 'Short by ' + formatLength(-clearance);
          failing.push(name);
        } else if (tight) {
          result.textContent = formatLength(clearance) + ' clearance, tight';
          tightOnes.push(name);
        } else {
          result.textContent = formatLength(clearance) + ' clearance';
        }
      });

      var summaryState = 'ok';
      var summaryText = 'Fits both doorways comfortably.';
      if (failing.length) {
        summaryState = 'no';
        summaryText = failing.length === fitGauges.length
          ? 'Wider than both doorways.'
          : 'Wider than ' + joinList(failing) + '.';
      } else if (tightOnes.length) {
        summaryState = 'tight';
        summaryText = tightOnes.length === fitGauges.length
          ? 'Fits, but tightly, at both doorways.'
          : 'Fits, but tightly, at ' + joinList(tightOnes) + '.';
      }
      fitSummary.textContent = summaryText;
      fitSummary.classList.toggle('fit-check__summary--tight', summaryState === 'tight');
      fitSummary.classList.toggle('fit-check__summary--no', summaryState === 'no');

      fitPresets.forEach(function (presetBtn) {
        var pressed = parseInt(presetBtn.getAttribute('data-fit-preset'), 10) === fitWidth;
        presetBtn.setAttribute('aria-pressed', pressed ? 'true' : 'false');
      });
    };

    // Typing re-renders the answer without rewriting the field under the cursor.
    fitNumber.addEventListener('input', function () {
      var raw = parseFloat(fitNumber.value);
      if (isNaN(raw)) return;
      fitWidth = toMm(raw);
      renderFit(true);
    });
    // On leaving the field, show the (clamped) value that was used.
    fitNumber.addEventListener('change', function () {
      var raw = parseFloat(fitNumber.value);
      if (!isNaN(raw)) fitWidth = toMm(raw);
      renderFit();
    });

    fitUnitBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (btn.getAttribute('data-fit-unit') === fitUnit) return;
        fitUnit = btn.getAttribute('data-fit-unit');
        fitUnitBtns.forEach(function (b) {
          b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
        syncNumberBounds();
        renderFit();
      });
    });

    fitPresets.forEach(function (presetBtn) {
      presetBtn.addEventListener('click', function () {
        var mm = parseInt(presetBtn.getAttribute('data-fit-preset'), 10);
        if (isNaN(mm)) return;
        fitWidth = Math.min(FIT_MAX, Math.max(FIT_MIN, mm));
        renderFit();
      });
    });

    fitWidth = toMm(parseFloat(fitNumber.value) || 700);
    syncNumberBounds();
    renderFit();
  }

  /* ---------- Desktop dropdowns (The Bungalow, Plan your trip) ---------- */
  var dropdownItems = Array.prototype.slice.call(
    document.querySelectorAll('.nav__item--has-dropdown')
  );

  function closeDropdown(item) {
    if (!item) return;
    var trigger = item.querySelector('.nav__trigger');
    item.classList.remove('is-open');
    if (trigger) trigger.setAttribute('aria-expanded', 'false');
  }

  function closeAllDropdowns(except) {
    dropdownItems.forEach(function (item) {
      if (item !== except) closeDropdown(item);
    });
  }

  function openDropdown(item) {
    if (!item) return;
    var trigger = item.querySelector('.nav__trigger');
    closeAllDropdowns(item);
    item.classList.add('is-open');
    if (trigger) trigger.setAttribute('aria-expanded', 'true');
  }

  dropdownItems.forEach(function (item) {
    var trigger = item.querySelector('.nav__trigger');
    var menu = item.querySelector('.nav__dropdown');
    if (!trigger || !menu) return;

    trigger.addEventListener('click', function (event) {
      event.preventDefault();
      if (item.classList.contains('is-open')) closeDropdown(item);
      else openDropdown(item);
    });
  });

  if (dropdownItems.length) {
    document.addEventListener('click', function (event) {
      var inside = dropdownItems.some(function (item) {
        return item.contains(event.target);
      });
      if (!inside) closeAllDropdowns();
    });

    document.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape') return;
      var openItem = dropdownItems.find(function (item) {
        return item.classList.contains('is-open');
      });
      if (!openItem) return;
      var openTrigger = openItem.querySelector('.nav__trigger');
      closeDropdown(openItem);
      if (openTrigger) openTrigger.focus();
    });
  }

  /* ---------- Mobile nav + header solidify ---------- */
  var toggle = document.querySelector('.nav-toggle');
  var panel = document.getElementById('mobile-nav');
  var header = document.querySelector('.site-header');
  var hero = document.querySelector('.hero');
  var isInterior = document.body.classList.contains('page--interior')
    && !document.body.classList.contains('has-photo-hero');

  if (toggle && panel && header) {
    // The mobile sheet covers the page: keep keyboard focus on visible controls.
    var menuBackground = [];
    function setMenuBackground(inert) {
      if (inert) {
        menuBackground = Array.from(document.querySelectorAll('main, .site-footer'))
          .filter(function (el) { return !el.hasAttribute('inert'); });
        menuBackground.forEach(function (el) { el.setAttribute('inert', ''); });
      } else {
        menuBackground.forEach(function (el) { el.removeAttribute('inert'); });
        menuBackground = [];
      }
    }
    function closeMenu() {
      setMenuBackground(false);
      panel.classList.remove('is-open');
      header.classList.remove('is-menu-open');
      document.body.classList.remove('nav-open');
      toggle.setAttribute('aria-expanded', 'false');
      toggle.setAttribute('aria-label', 'Open menu');
    }

    function openMenu() {
      setMenuBackground(true);
      header.classList.remove('is-scroll-away');
      panel.classList.add('is-open');
      header.classList.add('is-menu-open');
      document.body.classList.add('nav-open');
      toggle.setAttribute('aria-expanded', 'true');
      toggle.setAttribute('aria-label', 'Close menu');
    }

    function updateSolidHeader() {
      if (isInterior) {
        header.classList.add('is-solid');
        return;
      }
      /*
       * Solidify when hero copy is about to pass under the fixed header —
       * same probe on mobile and desktop. Use the visible copy, not
       * .hero__content (its padding-top sits under the header at rest).
       */
      var probe = hero
        ? (hero.querySelector('.hero__text') || hero.querySelector('.hero__content'))
        : null;
      if (probe) {
        var headerBottom = header.getBoundingClientRect().bottom;
        var probeTop = probe.getBoundingClientRect().top;
        header.classList.toggle('is-solid', probeTop <= headerBottom + 16);
        return;
      }
      header.classList.toggle('is-solid', window.scrollY > 48);
    }

    toggle.addEventListener('click', function () {
      if (panel.classList.contains('is-open')) closeMenu();
      else openMenu();
    });

    panel.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', closeMenu);
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Tab' && panel.classList.contains('is-open')) {
        var controls = Array.from(header.querySelectorAll('a[href], button:not([disabled])'))
          .filter(function (el) { return el.getClientRects().length && getComputedStyle(el).visibility !== 'hidden'; });
        var first = controls[0];
        var last = controls[controls.length - 1];
        if (event.shiftKey && document.activeElement === first) {
          event.preventDefault();
          last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
          event.preventDefault();
          first.focus();
        }
      }
      if (event.key === 'Escape' && panel.classList.contains('is-open')) {
        closeMenu();
        toggle.focus();
      }
    });

    document.addEventListener('click', function (event) {
      if (
        panel.classList.contains('is-open') &&
        !panel.contains(event.target) &&
        !toggle.contains(event.target)
      ) {
        closeMenu();
      }
    });

    var lastHeaderY = window.scrollY || 0;
    function updateHeaderScrollAway() {
      var y = window.scrollY || 0;
      var delta = y - lastHeaderY;
      lastHeaderY = y;
      if (
        header.classList.contains('is-menu-open') ||
        y < 16 ||
        !window.matchMedia('(max-width: 639px)').matches
      ) {
        header.classList.remove('is-scroll-away');
        return;
      }
      if (delta > 8) {
        header.classList.add('is-scroll-away');
      } else if (delta < -8) {
        header.classList.remove('is-scroll-away');
      }
    }

    window.addEventListener('scroll', function () {
      updateSolidHeader();
      updateHeaderScrollAway();
    }, { passive: true });
    window.addEventListener('resize', function () {
      if (window.matchMedia('(min-width: 1024px)').matches && panel.classList.contains('is-open')) closeMenu();
      updateSolidHeader();
      updateHeaderScrollAway();
    });
    updateSolidHeader();
    updateHeaderScrollAway();
  }

  /*
   * WP's admin bar is position:absolute below 783px and scrolls away.
   * A fixed header that always clears 46px then leaves a gap of page copy
   * above the logo. Shift only while the bar is still in view.
   */
  (function syncMobileAdminBarHeader() {
    var root = document.documentElement;
    var mq = window.matchMedia('(max-width: 782px)');
    function updateAdminBarShift() {
      var bar = document.getElementById('wpadminbar');
      if (!document.body.classList.contains('admin-bar') || !bar || !mq.matches) {
        root.style.setProperty('--admin-bar-header-shift', '0px');
        return;
      }
      var barH = bar.offsetHeight || 46;
      var shift = window.scrollY < barH ? barH : 0;
      root.style.setProperty('--admin-bar-header-shift', shift + 'px');
    }
    window.addEventListener('scroll', updateAdminBarShift, { passive: true });
    window.addEventListener('resize', updateAdminBarShift);
    if (mq.addEventListener) {
      mq.addEventListener('change', updateAdminBarShift);
    } else if (mq.addListener) {
      mq.addListener(updateAdminBarShift);
    }
    updateAdminBarShift();
  })();

  /* ---------- Soft scroll reveal ---------- */
  var revealNodes = document.querySelectorAll('[data-reveal]');
  if (revealNodes.length) {
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion || !('IntersectionObserver' in window)) {
      revealNodes.forEach(function (node) {
        node.classList.add('is-inview');
      });
    } else {
      /* threshold requires that fraction of the ELEMENT's own height to be
         visible, not the viewport's — a tall mobile-stacked section (e.g. a
         3-card grid) can sit visibly on screen yet never reach 15% of its
         own height, leaving it permanently opacity:0. threshold:0 fires on
         any overlap instead, so height no longer matters. */
      var revealObserver = new IntersectionObserver(
        function (entries) {
          entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-inview');
            revealObserver.unobserve(entry.target);
          });
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0 }
      );
      revealNodes.forEach(function (node) {
        revealObserver.observe(node);
      });
    }
  }

  /*
   * Horizontal-only: element.scrollIntoView() also moves the page, so a
   * focused/active chip would yank the document. Keep the chip inside the
   * scroller with a little inset so labels aren't clipped at the edge.
   */
  function scrollChipIntoScroller(el) {
    if (!el || !el.closest) return;
    var scroller = el.closest('.subnav__list, .pill-tabs');
    if (!scroller) return;
    var sRect = scroller.getBoundingClientRect();
    var eRect = el.getBoundingClientRect();
    var inset = 12;
    if (eRect.left < sRect.left + inset) {
      scroller.scrollLeft += eRect.left - sRect.left - inset;
    } else if (eRect.right > sRect.right - inset) {
      scroller.scrollLeft += eRect.right - sRect.right + inset;
    }
  }

  /* ---------- Sticky TOC scroll-spy ---------- */
  var tocRoot = document.querySelector('[data-toc]');
  if (tocRoot) {
    var tocLinks = Array.prototype.slice.call(tocRoot.querySelectorAll('a[href^="#"]'));
    var tocSections = tocLinks
      .map(function (link) {
        var id = link.getAttribute('href').slice(1);
        return id ? document.getElementById(id) : null;
      })
      .filter(Boolean);
    var tocActiveId = '';

    function setActiveToc(id) {
      var changed = id !== tocActiveId;
      tocActiveId = id;
      var activeLink = null;
      tocLinks.forEach(function (link) {
        var match = link.getAttribute('href') === '#' + id;
        link.classList.toggle('is-active', match);
        if (match) {
          link.setAttribute('aria-current', 'location');
          activeLink = link;
        } else {
          link.removeAttribute('aria-current');
        }
      });
      if (changed && activeLink) {
        scrollChipIntoScroller(activeLink);
      }
    }

    if (tocSections.length) {
      var tocPinnedUntil = 0;

      function tocMarkerY() {
        var header = document.querySelector('.site-header');
        var headerH = header ? header.offsetHeight : 0;
        var subnavH = tocRoot.offsetHeight || 0;
        /*
         * Reading line ~1/3 down the viewport (never above sticky chrome).
         * Activates the section you're looking at, not only once its top
         * kisses the header — short bands were losing to the previous item.
         */
        return Math.max(headerH + subnavH + 8, window.innerHeight * 0.33);
      }

      function syncActiveToc() {
        if (Date.now() < tocPinnedUntil) return;
        var marker = tocMarkerY();
        var current = tocSections[0].id;
        var containing = null;
        tocSections.forEach(function (section) {
          var rect = section.getBoundingClientRect();
          if (rect.top <= marker && rect.bottom > marker) {
            containing = section.id;
          }
        });
        if (containing) {
          setActiveToc(containing);
          return;
        }
        tocSections.forEach(function (section) {
          if (section.getBoundingClientRect().top <= marker) {
            current = section.id;
          }
        });
        setActiveToc(current);
      }

      function applyHashToc() {
        var hash = window.location.hash.slice(1);
        if (!hash) return;
        var matched = false;
        tocSections.forEach(function (section) {
          if (section.id === hash) {
            matched = true;
          }
        });
        if (matched) {
          setActiveToc(hash);
          tocPinnedUntil = Date.now() + 900;
        }
      }

      function syncSubnavHeight() {
        var sticky = window.getComputedStyle(tocRoot).position === 'sticky';
        var h = sticky ? tocRoot.offsetHeight || 0 : 0;
        var value = h ? h + 'px' : '0px';
        document.documentElement.style.setProperty('--subnav-h', value);
        document.body.style.setProperty('--subnav-h', value);
      }

      function syncSubnavScrollAffordance() {
        var list = tocRoot.querySelector('.subnav__list');
        if (!list) return;
        var overflow = list.scrollWidth > list.clientWidth + 1;
        tocRoot.classList.toggle('is-scrollable', overflow);
        if (!overflow) {
          tocRoot.classList.remove('is-at-start', 'is-at-end');
          return;
        }
        tocRoot.classList.toggle('is-at-start', list.scrollLeft <= 2);
        tocRoot.classList.toggle('is-at-end', list.scrollLeft + list.clientWidth >= list.scrollWidth - 2);
      }

      /*
       * The subnav has no bounded containing block (its tab sections are
       * plain <main> siblings alongside whatever follows, e.g. a mid-cta),
       * so native sticky release never happens. Hide it once the last
       * tracked section has scrolled fully past, so it can't overlap
       * unrelated content below.
       */
      function syncSubnavVisibility() {
        var header = document.querySelector('.site-header');
        var headerH = header ? header.offsetHeight : 0;
        var subnavH = tocRoot.offsetHeight || 0;
        var lastSection = tocSections[tocSections.length - 1];
        var pastEnd = lastSection.getBoundingClientRect().bottom <= headerH + subnavH;
        tocRoot.classList.toggle('is-past-content', pastEnd);
      }

      var tocTicking = false;
      function requestTocSync() {
        if (tocTicking) return;
        tocTicking = true;
        window.requestAnimationFrame(function () {
          syncSubnavHeight();
          syncActiveToc();
          syncSubnavVisibility();
          syncSubnavScrollAffordance();
          tocTicking = false;
        });
      }

      var subnavList = tocRoot.querySelector('.subnav__list');
      window.addEventListener('scroll', requestTocSync, { passive: true });
      window.addEventListener('resize', requestTocSync);
      window.addEventListener('hashchange', function () {
        applyHashToc();
        requestTocSync();
      });
      if (subnavList) {
        subnavList.addEventListener('scroll', syncSubnavScrollAffordance, { passive: true });
      }
      tocLinks.forEach(function (link) {
        link.addEventListener('click', function () {
          var id = (link.getAttribute('href') || '').slice(1);
          if (!id) return;
          setActiveToc(id);
          tocPinnedUntil = Date.now() + 900;
          window.setTimeout(requestTocSync, 920);
        });
      });
      applyHashToc();
      syncSubnavHeight();
      syncActiveToc();
      syncSubnavVisibility();
      syncSubnavScrollAffordance();
      window.addEventListener('load', function () {
        applyHashToc();
        requestTocSync();
      });
    }
  }

  /* ---------- OTP code inputs (guest guide) ---------- */
  var otpGroups = document.querySelectorAll('[data-otp-group]');
  if (otpGroups.length) {
    otpGroups.forEach(function (group) {
      var otpInputs = Array.prototype.slice.call(group.querySelectorAll('input'));
      if (!otpInputs.length) return;
      var form = group.closest('form');
      var hidden = form ? form.querySelector('[data-otp-value]') : null;

      function syncHidden() {
        if (!hidden) return;
        hidden.value = otpInputs.map(function (i) { return i.value || ''; }).join('');
        hidden.disabled = false;
      }

      if (form) {
        form.addEventListener('submit', syncHidden);
      }

      otpInputs.forEach(function (input, index) {
        input.addEventListener('input', function () {
          input.value = input.value.replace(/[^0-9]/g, '').slice(0, 1);
          syncHidden();
          if (!input.value) return;
          var next = otpInputs[index + 1];
          if (next) {
            next.focus();
          } else if (form && otpInputs.every(function (i) { return i.value; })) {
            syncHidden();
            if (form.requestSubmit) form.requestSubmit();
            else form.submit();
          }
        });

        input.addEventListener('keydown', function (event) {
          if (event.key === 'Backspace' && !input.value && index > 0) {
            otpInputs[index - 1].focus();
          }
        });

        input.addEventListener('paste', function (event) {
          var pasted = (event.clipboardData || window.clipboardData).getData('text');
          var digits = (pasted || '').replace(/[^0-9]/g, '').split('');
          if (!digits.length) return;
          event.preventDefault();
          otpInputs.forEach(function (i) { i.value = ''; });
          digits.slice(0, otpInputs.length).forEach(function (digit, i) {
            otpInputs[i].value = digit;
          });
          syncHidden();
          var lastFilled = Math.min(digits.length, otpInputs.length) - 1;
          if (lastFilled === otpInputs.length - 1) {
            if (form) {
              if (form.requestSubmit) form.requestSubmit();
              else form.submit();
            }
          } else if (lastFilled >= 0) {
            otpInputs[lastFilled + 1].focus();
          }
        });
      });
    });
  }

  /* ---------- Guest guide keysafe reveal + print ---------- */
  var keysafeBtn = document.getElementById('gg-keysafe-reveal');
  var keysafeVal = document.getElementById('gg-keysafe-value');
  if (keysafeBtn && keysafeVal) {
    keysafeBtn.addEventListener('click', function () {
      var revealed = keysafeBtn.getAttribute('aria-expanded') === 'true';
      if (revealed) {
        keysafeVal.classList.add('is-blurred');
        keysafeBtn.setAttribute('aria-expanded', 'false');
        keysafeBtn.textContent = keysafeBtn.getAttribute('data-label-reveal') || 'Tap to reveal';
      } else {
        keysafeVal.classList.remove('is-blurred');
        keysafeBtn.setAttribute('aria-expanded', 'true');
        keysafeBtn.textContent = keysafeBtn.getAttribute('data-label-hide') || 'Hide';
      }
    });
  }
  document.querySelectorAll('[data-gg-print]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      window.print();
    });
  });

  /* ---------- Multi-step enquiry form ---------- */
  var multistep = document.querySelector('[data-multistep]');
  if (multistep) {
    var msForm = multistep.querySelector('[data-multistep-form]');
    var msPanels = Array.prototype.slice.call(multistep.querySelectorAll('.form-step'));
    var msIndicatorItems = Array.prototype.slice.call(multistep.querySelectorAll('[data-step-item]'));
    var msConnectors = Array.prototype.slice.call(multistep.querySelectorAll('.step-indicator__connector'));
    var msSuccess = multistep.querySelector('[data-step-success]');
    var msCurrent = 1;

    function msPanelFor(step) {
      return msPanels.filter(function (panel) {
        return Number(panel.getAttribute('data-step-panel')) === step;
      })[0];
    }

    /*
     * Marks every failing [required] field in the panel — red border/outline
     * plus its paired .field-error (via aria-describedby) un-hidden — rather
     * than relying only on the browser's reportValidity() bubble, which is
     * inconsistent across browsers and easy to miss on a checkbox.
     * Returns the first invalid field, or null if the panel is clean.
     */
    function msFieldError(input) {
      var wrapper = input && input.closest ? input.closest('.field') : null;
      return wrapper ? wrapper.querySelector('.field-error') : null;
    }

    function msNamed(name) {
      var root = msForm || multistep;
      return root ? root.querySelector('[name="' + name + '"]') : document.querySelector('[name="' + name + '"]');
    }

    function msSyncHealthConsentRequired() {
      var healthBox = msNamed('enq_health_consent');
      if (!healthBox) return;
      var care = msNamed('enq_care');
      var access = msNamed('enq_accessibility');
      var hasNotes = (care && care.value.trim() !== '') || (access && access.value.trim() !== '');
      healthBox.required = hasNotes;
      if (hasNotes) return;
      var wrapper = healthBox.closest('.field');
      if (wrapper) wrapper.classList.remove('is-invalid');
      healthBox.setAttribute('aria-invalid', 'false');
      var errorEl = msFieldError(healthBox);
      if (errorEl) errorEl.hidden = true;
    }

    /*
     * A departure must come after the arrival: [data-after-field] names the
     * field it has to follow. Set as a custom validity so checkValidity() and
     * the inline error treat it like any other constraint (audit I21).
     */
    function msSyncDateOrder() {
      Array.prototype.slice.call((msForm || multistep).querySelectorAll('[data-after-field]')).forEach(function (input) {
        var start = msNamed(input.getAttribute('data-after-field'));
        var bad = start && start.value && input.value && input.value <= start.value;
        input.setCustomValidity(bad ? 'after' : '');
      });
    }

    function msValidatePanel(panel) {
      if (!panel) return null;
      msSyncHealthConsentRequired();
      msSyncDateOrder();
      // Every constrained field, not only [required]: min/max on guests and the
      // date order would otherwise pass step 2 unchecked (audit I21).
      var fields = Array.prototype.slice.call(panel.querySelectorAll('input, select, textarea')).filter(function (input) {
        return input.willValidate && input.type !== 'hidden';
      });
      var firstInvalid = null;
      fields.forEach(function (input) {
        var wrapper = input.closest('.field');
        var ok = input.checkValidity();
        if (wrapper) wrapper.classList.toggle('is-invalid', !ok);
        input.setAttribute('aria-invalid', ok ? 'false' : 'true');
        var errorEl = msFieldError(input);
        if (errorEl) errorEl.hidden = ok;
        if (!ok && !firstInvalid) firstInvalid = input;
      });
      return firstInvalid;
    }

    multistep.addEventListener('input', msClearFieldError);
    multistep.addEventListener('change', msClearFieldError);
    function msClearFieldError(event) {
      var input = event.target;
      if (input && (input.name === 'enq_care' || input.name === 'enq_accessibility')) {
        msSyncHealthConsentRequired();
      }
      if (input && input.type === 'date') {
        msSyncDateOrder();
        // Changing the arrival can fix or break the departure; re-check it.
        var dependant = (msForm || multistep).querySelector('[data-after-field="' + input.name + '"]');
        if (dependant && dependant.closest('.field') && dependant.closest('.field').classList.contains('is-invalid') && dependant.checkValidity()) {
          dependant.closest('.field').classList.remove('is-invalid');
          dependant.setAttribute('aria-invalid', 'false');
          var depError = msFieldError(dependant);
          if (depError) depError.hidden = true;
        }
      }
      var wrapper = input.closest ? input.closest('.field') : null;
      if (!wrapper || !wrapper.classList.contains('is-invalid') || !input.checkValidity()) return;
      wrapper.classList.remove('is-invalid');
      input.setAttribute('aria-invalid', 'false');
      var errorEl = msFieldError(input);
      if (errorEl) errorEl.hidden = true;
    }
    msSyncHealthConsentRequired();

    function msGoToStep(step) {
      msCurrent = step;
      msPanels.forEach(function (panel) {
        panel.hidden = Number(panel.getAttribute('data-step-panel')) !== step;
      });
      msIndicatorItems.forEach(function (item) {
        var n = Number(item.getAttribute('data-step-item'));
        item.classList.toggle('is-current', n === step);
        item.classList.toggle('is-complete', n < step);
        if (n === step) item.setAttribute('aria-current', 'step');
        else item.removeAttribute('aria-current');
      });
      msConnectors.forEach(function (connector, i) {
        connector.classList.toggle('is-complete', i < step - 1);
      });
      var panel = msPanelFor(step);
      var firstField = panel ? panel.querySelector('input, select, textarea') : null;
      if (firstField) firstField.focus({ preventScroll: true });
      multistep.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
    }

    multistep.addEventListener('click', function (event) {
      var next = event.target.closest('[data-step-next]');
      var prev = event.target.closest('[data-step-prev]');
      if (next) {
        var invalid = msValidatePanel(msPanelFor(msCurrent));
        if (invalid) {
          invalid.focus({ preventScroll: true });
          invalid.scrollIntoView({
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
            block: 'center'
          });
          return;
        }
        msGoToStep(msCurrent + 1);
      } else if (prev) {
        msGoToStep(msCurrent - 1);
      }
    });

    if (msForm) {
      msForm.addEventListener('submit', function (event) {
        var invalid = msValidatePanel(msPanelFor(msCurrent));
        if (invalid) {
          event.preventDefault();
          invalid.focus({ preventScroll: true });
          invalid.scrollIntoView({
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
            block: 'center'
          });
          return;
        }
        // Live WordPress enquire form: allow native POST after validation.
        if (msForm.getAttribute('data-live-submit') === '1') {
          return;
        }
        event.preventDefault();
        msIndicatorItems.forEach(function (item) {
          item.classList.add('is-complete');
          item.classList.remove('is-current');
          item.removeAttribute('aria-current');
        });
        msConnectors.forEach(function (connector) { connector.classList.add('is-complete'); });
        msForm.hidden = true;
        if (msSuccess) {
          msSuccess.hidden = false;
          msSuccess.scrollIntoView({
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
            block: 'start'
          });
          msSuccess.focus();
        }
      });
    }

    var msRestart = msSuccess ? msSuccess.querySelector('[data-step-restart]') : null;
    if (msRestart) {
      msRestart.addEventListener('click', function () {
        if (msForm) {
          msForm.reset();
          msForm.hidden = false;
        }
        msSuccess.hidden = true;
        msSyncHealthConsentRequired();
        msGoToStep(1);
      });
    }
  }

  /* Access statement rooms are collapsible; print every one so the paper copy
     is the whole register, then restore what the reader had open. */
  var accRooms = document.querySelectorAll('details.acc-register, details.acc-room');
  if (accRooms.length) {
    var accRoomsWereOpen = [];
    window.addEventListener('beforeprint', function () {
      accRoomsWereOpen = [];
      accRooms.forEach(function (room) {
        accRoomsWereOpen.push(room.open);
        room.open = true;
      });
    });
    window.addEventListener('afterprint', function () {
      accRooms.forEach(function (room, i) {
        if (accRoomsWereOpen.length) {
          room.open = accRoomsWereOpen[i];
        }
      });
    });
  }

  /* A link to a room or item inside the collapsed access register (#equip-wet-room)
     should land on it, so open the closed <details> around the target. */
  function openDetailsAround(hash) {
    if (!hash || hash.length < 2) {
      return;
    }
    var target = document.getElementById(decodeURIComponent(hash.slice(1)));
    var node = target;
    var opened = false;
    while (node) {
      if (node.tagName === 'DETAILS' && !node.open) {
        node.open = true;
        opened = true;
      }
      node = node.parentElement;
    }
    if (opened && target) {
      target.scrollIntoView();
    }
  }
  if (document.querySelector('details.acc-register')) {
    openDetailsAround(window.location.hash);
    window.addEventListener('hashchange', function () {
      openDetailsAround(window.location.hash);
    });
  }

  /* Keep focused chips in view inside horizontally scrolling subnav / FAQ filters. */
  document.addEventListener('focusin', function (event) {
    scrollChipIntoScroller(event.target);
  });

  /* ---------- Sharper cover-cropped photos ----------
   * sizes="auto" tells the browser the box's width, but a photo cropped with
   * object-fit: cover into a box taller than its own shape shows only part of
   * its width, so it needs more pixels than the box is wide (a 16:10 room shot
   * in a 700x650 box needs ~1040px, and auto picked the 800w file). Set sizes
   * to the width the crop really needs: before a lazy photo loads, and again
   * once it has loaded and its real shape is known, but only if the file it
   * got is visibly short, so a photo downloads at most one more time.
   */
  function srcsetWidth(img) {
    var current = img.currentSrc;
    var found = 0;
    if (!current) return 0;
    img.srcset.split(',').forEach(function (part) {
      var bits = part.trim().split(/\s+/);
      if (bits[1] && /w$/.test(bits[1]) && current.indexOf(bits[0].split('/').pop()) !== -1) {
        found = parseInt(bits[1], 10);
      }
    });
    return found;
  }
  function fitCoverSize(img) {
    if (img.getAttribute('fetchpriority') === 'high') return;
    if (window.getComputedStyle(img).objectFit !== 'cover') return;
    var boxW = img.clientWidth;
    var boxH = img.clientHeight;
    if (!boxW || !boxH) return;
    /* The file's real shape once it has loaded; the width/height attributes
       before that (some templates give 4:3 attributes to 16:10 files). */
    var ratio = img.naturalWidth && img.naturalHeight
      ? img.naturalWidth / img.naturalHeight
      : parseFloat(img.getAttribute('width')) / parseFloat(img.getAttribute('height'));
    if (!ratio || !isFinite(ratio)) return;
    var need = Math.ceil(Math.max(boxW, boxH * ratio));
    if (need <= boxW * 1.05) return;
    if (img.complete && img.naturalWidth) {
      var have = srcsetWidth(img);
      if (have && have >= need * (window.devicePixelRatio || 1) * 0.9) return;
    }
    img.sizes = need + 'px';
  }
  function fitCoverSizes() {
    Array.prototype.forEach.call(document.querySelectorAll('img[srcset]'), fitCoverSize);
  }
  fitCoverSizes();
  window.addEventListener('load', fitCoverSizes);
  document.addEventListener('load', function (event) {
    var img = event.target;
    if (img && img.tagName === 'IMG' && img.srcset) fitCoverSize(img);
  }, true);

  /* Tabs ([data-tabs], Funding routes): the panels are stacked in the markup
     and the tab list ships hidden, so without script every route shows. With
     it, one panel at a time; arrow keys, Home and End move between tabs, and
     a link to a panel's id (#nhs) opens that tab. */
  Array.prototype.forEach.call(document.querySelectorAll('[data-tabs]'), function (root) {
    var list = root.querySelector('[role="tablist"]');
    if (!list) return;
    var tabs = Array.prototype.slice.call(list.querySelectorAll('[role="tab"]'));
    var panels = tabs.map(function (tab) { return document.getElementById(tab.getAttribute('aria-controls')); });
    if (!tabs.length || panels.indexOf(null) !== -1) return;
    function select(index, focus) {
      tabs.forEach(function (tab, i) {
        var on = i === index;
        tab.setAttribute('aria-selected', on ? 'true' : 'false');
        tab.tabIndex = on ? 0 : -1;
        panels[i].hidden = !on;
      });
      if (focus) tabs[index].focus();
    }
    panels.forEach(function (panel, i) {
      panel.setAttribute('role', 'tabpanel');
      panel.setAttribute('aria-labelledby', tabs[i].id);
      panel.tabIndex = 0;
    });
    tabs.forEach(function (tab, i) {
      tab.addEventListener('click', function () { select(i, false); });
      tab.addEventListener('keydown', function (event) {
        var to = null;
        if (event.key === 'ArrowRight') to = (i + 1) % tabs.length;
        else if (event.key === 'ArrowLeft') to = (i - 1 + tabs.length) % tabs.length;
        else if (event.key === 'Home') to = 0;
        else if (event.key === 'End') to = tabs.length - 1;
        if (to === null) return;
        event.preventDefault();
        select(to, true);
      });
    });
    function fromHash(scroll) {
      var id = window.location.hash.slice(1);
      for (var i = 0; i < panels.length; i++) {
        if (panels[i].id === id) {
          select(i, false);
          if (scroll) root.scrollIntoView({ block: 'start' });
          return true;
        }
      }
      return false;
    }
    list.hidden = false;
    root.classList.add('is-tabbed');
    if (!fromHash(true)) select(0, false);
    window.addEventListener('hashchange', function () { fromHash(true); });
  });

})();
