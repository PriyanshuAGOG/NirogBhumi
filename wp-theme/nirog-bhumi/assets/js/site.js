/* The redesigned pages: join form, WoW video, copying a link, the sun slider. */
(function () {
  'use strict';
  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
  var rupees = function (n) { return '₹' + Number(n).toLocaleString('en-IN'); };

  // Phone menu: hold the page still while it is open.
  var menu = $('.nw-menu');
  if (menu) {
    menu.addEventListener('toggle', function () { document.documentElement.classList.toggle('nw-menu-open', menu.open); });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && menu.open) { menu.open = false; $('summary', menu).focus(); }
    });
    window.addEventListener('pageshow', function (event) { if (event.persisted) { menu.open = false; } });
  }

  // About opens on hover, and on click for touch and keyboard.
  $$('[data-drop]').forEach(function (drop) {
    var button = $('button', drop);
    var set = function (open) { drop.classList.toggle('is-open', open); button.setAttribute('aria-expanded', open ? 'true' : 'false'); };
    button.addEventListener('click', function () { set(!drop.classList.contains('is-open')); });
    drop.addEventListener('keydown', function (event) { if (event.key === 'Escape') { set(false); button.focus(); } });
    document.addEventListener('click', function (event) { if (!drop.contains(event.target)) { set(false); } });
    drop.addEventListener('focusout', function (event) { if (event.relatedTarget && !drop.contains(event.relatedTarget)) { set(false); } });
  });

  // The bar at the bottom of a phone waits until the first button has scrolled
  // away, and leaves while the prices, the form or the footer are on screen.
  var bar = $('[data-bar]');
  if (bar && 'IntersectionObserver' in window) {
    var inView = [];
    var watch = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        inView = inView.filter(function (el) { return el !== entry.target; });
        if (entry.isIntersecting) { inView.push(entry.target); }
      });
      bar.classList.toggle('is-away', inView.length > 0);
    });
    $$('[data-bar-show],[data-bar-hide],.nw-footer').forEach(function (el) { watch.observe(el); });
  }

  // Article cards: arrows, swiping, and a slow slide that stops at the first touch.
  $$('[data-cards]').forEach(function (cards) {
    var row = $('[data-cards-row]', cards), back = $('[data-cards-back]', cards), next = $('[data-cards-next]', cards);
    var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches, timer = 0, held = false;
    var atEnd = function () { return row.scrollLeft >= row.scrollWidth - row.clientWidth - 4; };
    var paint = function () {
      back.parentNode.hidden = row.scrollWidth <= row.clientWidth + 4;
      back.disabled = row.scrollLeft < 4;
      next.disabled = atEnd();
    };
    var move = function (way) {
      var step = row.children[1].offsetLeft - row.children[0].offsetLeft;
      row.scrollBy({ left: way * step, behavior: calm ? 'auto' : 'smooth' });
    };
    var hold = function () { held = true; clearInterval(timer); };
    back.addEventListener('click', function () { move(-1); });
    next.addEventListener('click', function () { move(1); });
    row.addEventListener('scroll', paint, { passive: true });
    window.addEventListener('resize', paint);
    ['pointerdown', 'pointerenter', 'touchstart', 'wheel', 'focusin'].forEach(function (name) { cards.addEventListener(name, hold, { passive: true }); });
    if (!calm && 'IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        clearInterval(timer);
        if (entries[entries.length - 1].isIntersecting && !held) {
          timer = setInterval(function () { if (atEnd()) { hold(); } else { move(1); } }, 3500);
        }
      }, { threshold: 0.6 }).observe(row);
    }
    paint();
  });

  // Join: keep every price on the page in step with the choices.
  var join = $('[data-join]');
  if (join) {
    var prices = JSON.parse(join.dataset.prices);
    var count = join.elements.people, most = Number(join.dataset.most);
    var tier = function (n) { return n >= 5 ? 5 : (n >= 3 ? 3 : 1); };
    var settle = function () { count.value = Math.min(most, Math.max(2, Math.round(Number(count.value)) || 2)); };
    var paint = function () {
      var circle = join.elements.who.value === 'circle';
      var people = circle ? Math.min(most, Math.max(2, Math.round(Number(count.value)) || 2)) : 1;
      var all = circle && join.elements.pay.value === 'all';
      var each = prices[tier(people)];
      var now = all ? each * people : each;
      var full = prices.regular * (all ? people : 1);
      var set = function (key, text) { $$('[data-' + key + ']').forEach(function (el) { el.textContent = text; }); };
      $('[data-pay]').hidden = !circle;
      $('[data-count]').hidden = !circle;
      $('[data-less]').disabled = people <= 2;
      $('[data-more]').disabled = people >= most;
      $$('[data-tier]').forEach(function (li) { li.classList.toggle('is-on', circle && Number(li.dataset.tier) === (people >= 5 ? 5 : (people >= 3 ? 3 : 2))); });
      set('each', rupees(each));
      if (circle) { set('all', rupees(each * people)); set('size', people); }
      set('now', rupees(now));
      set('full', rupees(full));
      set('save', rupees(full - now));
      set('who', !circle ? 'One place' : (all ? 'A Circle of ' + people + ', all places' : 'Your place in a Circle of ' + people));
      $$('[data-save-row]').forEach(function (row) { row.hidden = full <= now; });
    };
    var step = function (by) { settle(); count.value = Math.min(most, Math.max(2, Number(count.value) + by)); paint(); };
    $('[data-less]').addEventListener('click', function () { step(-1); });
    $('[data-more]').addEventListener('click', function () { step(1); });
    count.addEventListener('blur', function () { settle(); paint(); });
    join.addEventListener('input', paint);
    join.addEventListener('change', paint);
    paint();
  }

  // Never send a payment form twice.
  $$('[data-join],[data-once]').forEach(function (form) {
    form.addEventListener('submit', function () {
      var button = $('button:not([type=button])', form);
      if (button) { setTimeout(function () { button.disabled = true; }, 0); }
    });
  });
  window.addEventListener('pageshow', function (event) {
    if (event.persisted) { $$('button[disabled]').forEach(function (b) { b.disabled = false; }); }
  });
  var wrong = $('[aria-invalid=true]');
  if (wrong) { wrong.focus(); }

  // Refund: say how much comes back for the places chosen.
  var steps = $('[data-refund-steps]');
  if (steps) {
    var amounts = JSON.parse(steps.dataset.refundSteps), first = steps.textContent, boxes = $$('[data-seat]');
    boxes.forEach(function (box) {
      box.addEventListener('change', function () {
        var n = boxes.filter(function (b) { return b.checked; }).length;
        steps.textContent = n ? 'You get back ' + amounts[n] + (n < boxes.length ? '. The places that stay keep the Circle price for their number.' : ', which is all you paid.') : first;
      });
    });
    steps.closest('form').addEventListener('submit', function (event) {
      if (!boxes.some(function (b) { return b.checked; })) {
        event.preventDefault();
        event.stopImmediatePropagation();
        steps.textContent = 'Please choose at least one place.';
        boxes[0].focus();
      }
    }, true);
  }

  // Invitations: one more pair of boxes at a time, up to ten.
  var invites = $('[data-invites]'), another = $('[data-invite-add]');
  if (invites && another) {
    another.hidden = false;
    another.addEventListener('click', function () {
      var row = invites.lastElementChild.cloneNode(true);
      $$('input', row).forEach(function (box) { box.value = ''; box.required = false; });
      invites.appendChild(row);
      $('input', row).focus();
      another.hidden = invites.children.length >= 10;
    });
  }

  var copy = $('[data-copy]');
  if (copy) {
    if (!navigator.clipboard) { copy.hidden = true; }
    copy.addEventListener('click', function () {
      navigator.clipboard.writeText($('[data-copy-text]').textContent.trim()).then(function () { copy.textContent = 'Copied'; });
    });
  }

  // The WoW video loads only when someone asks for it.
  var video = $('[data-wow-video]');
  if (video) {
    video.addEventListener('click', function () {
      var url = video.dataset.wowVideo, frame = document.createElement('div'), player;
      var yt = url.match(/(?:youtu\.be\/|v=|embed\/|shorts\/)([\w-]{11})/), vimeo = url.match(/vimeo\.com\/(?:video\/)?(\d+)/);
      frame.className = 'nw-video-frame';
      if (yt || vimeo) {
        player = document.createElement('iframe');
        player.src = yt ? 'https://www.youtube-nocookie.com/embed/' + yt[1] + '?autoplay=1&rel=0' : 'https://player.vimeo.com/video/' + vimeo[1] + '?autoplay=1';
        player.allow = 'autoplay; fullscreen; picture-in-picture';
        player.allowFullscreen = true;
      } else {
        player = document.createElement('video');
        player.src = url; player.controls = true; player.autoplay = true; player.playsInline = true;
        player.poster = $('img', video).currentSrc;
      }
      player.title = 'What WoW is';
      frame.appendChild(player);
      video.replaceWith(frame);
      player.focus();
    });
  }

  // Philosophy: scrolling takes the sun from morning to night. The picture stays in view
  // while its tall box goes by. The four buttons jump to a time of day.
  var day = $('[data-day]');
  if (day) {
    var texts = [
      ['Wake up with the sun.', 'Step outside for a few minutes of morning light.', '#f8d9bd', '#bccb8c'],
      ['Eat your main meal while the sun is high.', 'Keep it fresh, local and close to the way it grew.', '#cfe7f0', '#a9c46c'],
      ['Go out into the light and move.', 'Fresh air is free, and the dog agrees.', '#f5c596', '#a8b56c'],
      ['When the day ends, let it end, and sleep.', 'An early night makes an early morning easy.', '#8391c4', '#7f9474']
    ];
    var pin = $('[data-day-pin]', day), sun = $('[data-sun]', day), scenes = $$('[data-scene]', day), buttons = $$('[data-day-at]', day), last = 0, waiting = false;
    var show = function (t) {
      var i = t < 24 ? 0 : t < 52 ? 1 : t < 80 ? 2 : 3, u = Math.min(1, t / 80);
      sun.style.left = (9 + u * 82) + '%';
      sun.style.top = (i === 3 ? 125 : 60 - Math.sin(Math.PI * u) * 42) + '%';
      sun.style.opacity = i === 3 ? 0 : 1;
      $('[data-moon]', day).style.opacity = i === 3 ? 1 : 0;
      if (i === last) { return; }
      last = i;
      scenes.forEach(function (s, k) { s.classList.toggle('is-on', k === i); });
      buttons.forEach(function (b, k) { b.setAttribute('aria-pressed', k === i ? 'true' : 'false'); });
      $('[data-sky]', day).style.backgroundColor = texts[i][2];
      $('[data-hill]', day).style.backgroundColor = texts[i][3];
      $('[data-day-head]', day).textContent = texts[i][0];
      $('[data-day-say]', day).textContent = texts[i][1];
    };
    day.classList.add('is-scroll');
    // How far the page moves while the picture stays still. None on very short screens.
    var travel = function () { return day.offsetHeight - pin.offsetHeight; };
    var stop = function () { return parseFloat(getComputedStyle(pin).top) || 0; };
    var follow = function () {
      waiting = false;
      var room = travel();
      if (room > 50) { show(Math.max(0, Math.min(100, (stop() - day.getBoundingClientRect().top) / room * 100))); }
    };
    var ask = function () { if (!waiting) { waiting = true; requestAnimationFrame(follow); } };
    window.addEventListener('scroll', ask, { passive: true });
    window.addEventListener('resize', ask);
    follow();
    buttons.forEach(function (b) {
      b.addEventListener('click', function () {
        var at = Number(b.dataset.dayAt), room = travel();
        if (room <= 50) { show(at); return; }
        window.scrollTo({ top: window.scrollY + day.getBoundingClientRect().top - stop() + room * at / 100, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
      });
    });
  }
}());
