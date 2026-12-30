/* Your stay: the document names above the book. Each is a real link to the full-screen reader; here they swap the book in place. */
(function () {
  'use strict';
  var nav = document.querySelector('[data-stay-tabs]');
  if (!nav) return;
  var book = document.getElementById('stay-book');
  var full = document.getElementById('stay-full');
  var wrap = document.getElementById('stay-full-wrap');
  var locked = document.getElementById('stay-locked');
  var pattern = document.getElementById('stay-locked-pattern');

  function mark(el) {
    nav.querySelectorAll('[aria-current]').forEach(function (x) { x.removeAttribute('aria-current'); });
    el.setAttribute('aria-current', 'true');
  }

  nav.addEventListener('click', function (event) {
    var shut = event.target.closest('[data-locked]');
    var link = event.target.closest('a[data-embed]');
    if (shut) {
      mark(shut);
      locked.textContent = pattern.textContent.replace('%s', shut.getAttribute('data-locked'));
      locked.hidden = false;
      if (book) book.hidden = true;
      if (wrap) wrap.hidden = true;
      return;
    }
    if (!link || !book) return;
    event.preventDefault();
    mark(link);
    locked.hidden = true;
    book.hidden = false;
    wrap.hidden = false;
    book.title = book.getAttribute('data-title-pattern').replace('%s', link.getAttribute('data-title'));
    book.src = link.getAttribute('data-embed');
    full.href = link.href;
    full.textContent = full.getAttribute('data-pattern').replace('%s', link.getAttribute('data-title'));
  });
})();
