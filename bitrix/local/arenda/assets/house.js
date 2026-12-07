(function(){
  var hero = document.querySelector('.hero'), widget = document.querySelector('.book-widget');

  /* Масштаб ПК-версии — как на лендинге */
  function fit(){
    /* ширину берём без полосы прокрутки, иначе правый край страницы обрезается */
    var pc = innerWidth > 600, scale = pc ? document.documentElement.clientWidth / 800 : 1;
    document.body.style.zoom = scale;
    hero.style.height = pc ? Math.max(300, innerHeight * 0.68 / scale) + 'px' : '';
    /* модуль бронирования рисуем в натуральную величину, без общего увеличения */
    if (widget) widget.style.zoom = pc ? 1 / scale : 1;
  }
  fit(); addEventListener('resize', fit);

  /* Плавающая кнопка: появляется, когда первый экран прокручен, и прячется у блока бронирования */
  var fab = document.querySelector('.fab'), book = document.getElementById('booking'), seen = { hero: true, book: false };
  function fabUpd(){ fab.classList.toggle('on', !seen.hero && !seen.book); }
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function(en){ seen.hero = en[0].isIntersecting; fabUpd(); }, { threshold: 0 }).observe(hero);
    new IntersectionObserver(function(en){ seen.book = en[0].isIntersecting; fabUpd(); }, { threshold: 0 }).observe(book);
  } else { fab.classList.add('on'); }

  /* Мобильное меню */
  var head = document.getElementById('top'), burger = document.getElementById('burger');
  function closeMenu(){ head.classList.remove('open'); burger.setAttribute('aria-expanded', false); }
  burger.addEventListener('click', function(){ burger.setAttribute('aria-expanded', head.classList.toggle('open')); });
  document.querySelectorAll('#m-menu a').forEach(function(a){ a.addEventListener('click', closeMenu); });
  document.addEventListener('click', function(e){ if (head.classList.contains('open') && !head.contains(e.target)) closeMenu(); });

  /* «Забронировать»: раскрываем модуль Bnovo только с этим домом */
  var inited = false;
  document.addEventListener('click', function(e){
    var btn = e.target.closest ? e.target.closest('.js-book') : null;
    if (!btn) return;
    e.preventDefault();
    if (typeof BookingIframe !== 'undefined') {
      book.classList.add('open');
      if (!inited) {
        inited = true;
        new BookingIframe({
          html_id: 'booking_iframe',
          uid: book.getAttribute('data-uid'),
          lang: 'ru',
          width: 'auto',
          height: 'auto',
          rooms: book.getAttribute('data-room'), /* только этот дом */
          IsMobile: '0',
          scroll_to_rooms: '0'
        }).init();
      }
    }
    book.scrollIntoView({ behavior: 'smooth', block: 'start' });
    /* если плавная прокрутка не довела до блока (фоновая вкладка, медленное устройство) — переходим сразу */
    setTimeout(function(){
      if (Math.abs(book.getBoundingClientRect().top) > 120) book.scrollIntoView({ block: 'start' });
    }, 1300);
  });

  /* Карусели: точки + стрелки (на телефоне) */
  document.querySelectorAll('[data-carousel]').forEach(function(track){
    var section = track.closest('section'), dotsBox = section.querySelector('[data-dots]');
    var per = +(track.getAttribute('data-per') || 1), items = track.children.length, prev, next, list;
    function pages(){ return Math.ceil(items / per); }
    function step(){ var cs = getComputedStyle(track); return track.clientWidth - (parseFloat(cs.paddingLeft) || 0) - (parseFloat(cs.paddingRight) || 0) + (parseFloat(cs.columnGap) || 0); }
    function current(){ var s = step(); return s > 0 ? Math.min(pages() - 1, Math.round(track.scrollLeft / s)) : 0; }
    function go(i){ track.scrollTo({ left: i * step(), behavior: 'smooth' }); }
    function update(){
      if (!list) return;
      var c = current();
      [].forEach.call(list.children, function(b, i){ b.classList.toggle('on', i === c); });
      prev.disabled = c === 0; next.disabled = c >= pages() - 1;
    }
    if (!dotsBox || pages() < 2) return;
    dotsBox.classList.add('has');
    prev = document.createElement('button'); prev.className = 'arrow'; prev.type = 'button'; prev.setAttribute('aria-label', 'Назад'); prev.textContent = '‹';
    next = document.createElement('button'); next.className = 'arrow'; next.type = 'button'; next.setAttribute('aria-label', 'Вперёд'); next.textContent = '›';
    list = document.createElement('div'); list.className = 'dots-list';
    for (var i = 0; i < pages(); i++) (function(i){
      var b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', 'Слайд ' + (i + 1));
      b.addEventListener('click', function(){ go(i); }); list.appendChild(b);
    })(i);
    prev.addEventListener('click', function(){ go(Math.max(0, current() - 1)); });
    next.addEventListener('click', function(){ go(Math.min(pages() - 1, current() + 1)); });
    dotsBox.appendChild(prev); dotsBox.appendChild(list); dotsBox.appendChild(next);
    track.addEventListener('scroll', function(){ requestAnimationFrame(update); }, { passive: true });
    update();
  });

  /* Галерея на ПК: стрелки листают по 5 фото */
  var gal = document.querySelector('.gallery'), gp = document.querySelector('.gal-prev'), gn = document.querySelector('.gal-next');
  function galUpd(){ gp.disabled = gal.scrollLeft < 5; gn.disabled = gal.scrollLeft + gal.clientWidth >= gal.scrollWidth - 5; }
  gp.addEventListener('click', function(){ gal.scrollBy({ left: -gal.clientWidth, behavior: 'smooth' }); });
  gn.addEventListener('click', function(){ gal.scrollBy({ left: gal.clientWidth, behavior: 'smooth' }); });
  gal.addEventListener('scroll', galUpd, { passive: true }); galUpd(); addEventListener('load', galUpd);

  /* Просмотр фото с перелистыванием */
  var d = document.getElementById('light'), big = d.querySelector('img'), shots = [].slice.call(gal.querySelectorAll('img')), cur = 0;
  function show(i){ cur = (i + shots.length) % shots.length; big.src = shots[cur].getAttribute('data-big') || shots[cur].src; big.alt = shots[cur].alt; }
  shots.forEach(function(im, i){ im.addEventListener('click', function(){ show(i); d.showModal(); }); });
  d.querySelector('.close').onclick = function(){ d.close(); };
  d.querySelector('.prev').onclick = function(){ show(cur - 1); };
  d.querySelector('.next').onclick = function(){ show(cur + 1); };
  d.onclick = function(e){ if (e.target === d) d.close(); };
  d.addEventListener('keydown', function(e){ if (e.key === 'ArrowLeft') show(cur - 1); if (e.key === 'ArrowRight') show(cur + 1); });
})();
