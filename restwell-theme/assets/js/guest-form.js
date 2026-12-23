/* Guest form: shows one guest at a time to start, and passport questions only when the nationality needs them.
   Without this script every guest shows, and the server ignores the empty ones. */
(function () {
  'use strict';

  var sent = document.querySelector('[data-guest-form-sent], [data-guest-form-errors]');
  if (sent) sent.focus();

  var form = document.querySelector('[data-guest-form]');
  if (!form) return;

  var sets = Array.prototype.slice.call(form.querySelectorAll('[data-guest]'));
  var buttons = form.querySelector('[data-guest-buttons]');
  var addButton = form.querySelector('[data-guest-add]');
  var removeButton = form.querySelector('[data-guest-remove]');
  var status = form.querySelector('[data-guest-status]');

  function controls(root) {
    return Array.prototype.slice.call(root.querySelectorAll('input, select, textarea'));
  }

  function syncPassport(set) {
    var select = set.querySelector('[data-guest-nationality]');
    var option = select.options[select.selectedIndex];
    var panel = set.querySelector('[data-guest-passport]');
    var needed = !!option && option.hasAttribute('data-passport');
    panel.hidden = !needed;
    controls(panel).forEach(function (input) { input.disabled = set.hidden || !needed; });
  }

  function show(count) {
    shown = count;
    sets.forEach(function (set, i) {
      set.hidden = i >= count;
      controls(set).forEach(function (input) { input.disabled = set.hidden; });
      syncPassport(set);
    });
    addButton.hidden = count >= sets.length;
    removeButton.hidden = count < 2;
    removeButton.textContent = 'Remove guest ' + count;
  }

  function setError(input, bad) {
    var field = input.closest('.field');
    var error = field && field.querySelector('.field-error');
    if (field) field.classList.toggle('is-invalid', bad);
    input.setAttribute('aria-invalid', bad ? 'true' : 'false');
    if (error) error.hidden = !bad;
  }

  function isBad(input) {
    if (input.disabled || input.type === 'hidden') return false;
    if (input.required && !input.value.trim()) return true;
    if (input.id === 'leave') {
      var arrive = form.querySelector('#arrive');
      if (arrive && arrive.value && input.value <= arrive.value) return true;
    }
    return !input.checkValidity();
  }

  var shown = 1;
  sets.forEach(function (set, i) {
    if (controls(set).some(function (input) { return input.value; })) shown = i + 1;
  });
  buttons.hidden = false;
  show(shown);

  addButton.addEventListener('click', function () {
    show(shown + 1);
    status.textContent = 'Guest ' + shown + ' added.';
    sets[shown - 1].querySelector('input').focus();
  });

  removeButton.addEventListener('click', function () {
    var set = sets[shown - 1];
    controls(set).forEach(function (input) {
      input.value = '';
      setError(input, false);
    });
    status.textContent = 'Guest ' + shown + ' removed.';
    show(shown - 1);
    (addButton.hidden ? removeButton : addButton).focus();
  });

  form.addEventListener('change', function (event) {
    if (event.target.matches('[data-guest-nationality]')) syncPassport(event.target.closest('[data-guest]'));
  });

  form.addEventListener('input', function (event) {
    var field = event.target.closest('.field');
    if (field && field.classList.contains('is-invalid') && !isBad(event.target)) setError(event.target, false);
  });

  var sending = false;
  form.addEventListener('submit', function (event) {
    var first = null;
    controls(form).forEach(function (input) {
      if (input.type === 'hidden') return;
      var bad = isBad(input);
      setError(input, bad);
      if (bad && !first) first = input;
    });
    if (first || sending) event.preventDefault();
    if (first) first.focus();
    else sending = true;
  });
  window.addEventListener('pageshow', function () { sending = false; });
})();
