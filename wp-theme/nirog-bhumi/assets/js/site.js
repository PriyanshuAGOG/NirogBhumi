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
    var keep = 'nb-join';
    var paint = function (event) {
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
      // Remember the choice (never a name or number) for someone who comes back with the Back button.
      if (event) { try { sessionStorage.setItem(keep, JSON.stringify({ circle: circle, people: people, all: all })); } catch (e) {} }
    };
    var step = function (by) { settle(); count.value = Math.min(most, Math.max(2, Number(count.value) + by)); paint(true); };
    $('[data-less]').addEventListener('click', function () { step(-1); });
    $('[data-more]').addEventListener('click', function () { step(1); });
    count.addEventListener('blur', function () { settle(); paint(true); });
    join.addEventListener('input', paint);
    join.addEventListener('change', paint);
    join.addEventListener('submit', function () { paint(true); });
    paint();
    window.addEventListener('pageshow', function (event) {
      var visit = performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null, was = null;
      if (!event.persisted && visit && visit.type === 'back_forward') {
        try { was = JSON.parse(sessionStorage.getItem(keep)); } catch (e) {}
        if (was) {
          join.elements.who.value = was.circle ? 'circle' : 'me';
          join.elements.pay.value = was.all ? 'all' : 'each';
          if (was.circle) { count.value = was.people; }
        }
      }
      paint(); // The browser may have filled the boxes again by itself.
    });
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
        steps.textContent = n ? 'You get back ' + amounts[n] + (n < boxes.length ? '. The places that stay keep the Circle price for their number.' : ', which is what you paid.') : first;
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

  // A link to one question, such as /faqs/#circle, or one part of a policy, opens it.
  var openAsked = function () {
    var asked = location.hash.length > 1 && document.getElementById(location.hash.slice(1));
    if (asked && asked.tagName === 'DETAILS') { asked.open = true; asked.scrollIntoView(); }
  };
  openAsked();
  window.addEventListener('hashchange', openAsked);

  // The WoW video loads only when someone asks for it: here, or with a link to /wow/#watch.
  // Some browsers do not let a page begin with sound. Then it begins silently, with a button for the sound.
  var video = $('[data-wow-video]');
  if (video) {
    var play = function (arrived) {
      if (!video) { return; }
      var url = video.dataset.wowVideo, frame = document.createElement('div'), player;
      var yt = url.match(/(?:youtu\.be\/|v=|embed\/|shorts\/)([\w-]{11})/), vimeo = url.match(/vimeo\.com\/(?:video\/)?(\d+)/);
      var quiet = arrived && !(navigator.userActivation && navigator.userActivation.hasBeenActive);
      frame.className = 'nw-video-frame';
      if (yt || vimeo) {
        player = document.createElement('iframe');
        player.src = yt ? 'https://www.youtube-nocookie.com/embed/' + yt[1] + '?autoplay=1&playsinline=1&rel=0' + (quiet ? '&mute=1' : '') : 'https://player.vimeo.com/video/' + vimeo[1] + '?autoplay=1' + (quiet ? '&muted=1' : '');
        player.allow = 'autoplay; fullscreen; picture-in-picture';
        player.allowFullscreen = true;
      } else {
        player = document.createElement('video');
        player.src = url; player.controls = true; player.playsInline = true;
        player.poster = $('img', video).currentSrc;
      }
      player.title = 'What WoW is';
      frame.appendChild(player);
      video.replaceWith(frame);
      video = null;
      player.focus({ preventScroll: true });
      if (!player.play) { return; }
      player.play().catch(function (error) {
        if (error.name !== 'NotAllowedError') { return; }
        var sound = document.createElement('button');
        sound.type = 'button'; sound.className = 'nw-video__sound'; sound.textContent = 'Tap for sound';
        sound.addEventListener('click', function () { player.muted = false; player.currentTime = 0; player.play(); });
        player.addEventListener('volumechange', function () { if (!player.muted) { sound.remove(); } });
        player.muted = true;
        frame.appendChild(sound);
        player.play().catch(function () { player.muted = false; sound.remove(); });
      });
    };
    var arrive = function () {
      if (location.hash !== '#watch' || !video) { return; }
      history.replaceState(history.state, '', location.pathname + location.search); // So that a refresh does not start it again.
      video.scrollIntoView({ block: 'nearest' });
      play(true);
    };
    video.addEventListener('click', function () { play(false); });
    window.addEventListener('hashchange', arrive);
    arrive();
  }

  // Philosophy: scrolling takes the sun from morning to night. The picture stays in view
  // while its tall box goes by. The four buttons jump to a time of day.
  var day = $('[data-day]');
  if (day) {
    var texts = [
      ['Wake up with the sun.', 'Step outside for a few minutes of morning light.', '#f8d9bd', '#bccb8c'],
      ['Eat your main meal at midday.', 'Choose fresh, seasonal food that is grown near you.', '#cfe7f0', '#a9c46c'],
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

// Billing details: the state list follows the chosen country.
(function () {
  var country = document.querySelector('[data-bill-country]');
  var box = document.querySelector('[data-bill-states]');
  if (!country || !box) return;
  var all = JSON.parse(box.getAttribute('data-bill-states'));
  var list = box.querySelector('[data-state-list]'), text = box.querySelector('[data-state-text]');
  var label = box.querySelector('[data-state-label]');
  var pin = document.getElementById('b-postcode'), pinLabel = document.querySelector('[data-postcode-label]');
  var shown = country.value;
  function update() {
    if (country.value === shown) return;
    shown = country.value;
    var states = all[shown], india = shown === 'IN';
    list.length = 1;
    Object.keys(states || {}).forEach(function (code) { list.add(new Option(states[code], code)); });
    list.value = '';
    text.value = '';
    list.hidden = list.disabled = !states;
    list.required = !!states;
    text.hidden = text.disabled = !!states;
    label.textContent = states ? 'State' : 'State or region (optional)';
    pin.required = india;
    pinLabel.textContent = india ? 'PIN code' : 'Postal code (optional)';
  }
  country.addEventListener('change', update);
  country.addEventListener('input', update);
})();
