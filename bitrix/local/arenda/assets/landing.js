(function(){
  var mob = matchMedia('(max-width:600px)');

  /* Масштаб ПК-версии (как у Сергея) */
  function fit(){
    var scale = innerWidth > 600 ? document.documentElement.clientWidth / 800 : 1;
    document.body.style.zoom = scale;
    if (innerWidth > 600) document.querySelector('.hero').style.height = (innerHeight / scale) + 'px';
  }
  fit(); addEventListener('resize', fit);

  /* Фон первого экрана на телефоне — берём уже встроенное фото Дома Енота */
  document.querySelectorAll('[data-m-bg]').forEach(function(el){
    var img = document.querySelector(el.getAttribute('data-m-bg'));
    if (img) el.style.setProperty('--hero-m', 'url("' + img.src + '")');
  });

  /* Плавающая кнопка: появляется, когда первый экран прокручен */
  var fab = document.querySelector('.fab'), hero = document.querySelector('.hero');
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function(en){ fab.classList.toggle('on', !en[0].isIntersecting); }, { threshold: 0 }).observe(hero);
  } else { fab.classList.add('on'); }

  /* Мобильное меню */
  var head = document.getElementById('top'), burger = document.getElementById('burger');
  burger.addEventListener('click', function(){
    var open = head.classList.toggle('open');
    burger.setAttribute('aria-expanded', open);
  });
  document.querySelectorAll('#m-menu a').forEach(function(a){ a.addEventListener('click', function(){ head.classList.remove('open'); burger.setAttribute('aria-expanded', false); }); });
  document.addEventListener('click', function(e){ if (head.classList.contains('open') && !head.contains(e.target)) { head.classList.remove('open'); burger.setAttribute('aria-expanded', false); } });

  /* Карусели: точки + стрелки (на телефоне) */
  document.querySelectorAll('[data-carousel]').forEach(function(track){
    var section = track.closest('section'), dotsBox = section.querySelector('[data-dots]');
    var per = +(track.getAttribute('data-per') || 1);
    var items = track.children.length;
    function pages(){ return Math.ceil(items / per); }
    function step(){ return track.clientWidth - (parseFloat(getComputedStyle(track).paddingLeft) || 0) - (parseFloat(getComputedStyle(track).paddingRight) || 0) + (parseFloat(getComputedStyle(track).columnGap) || 0); }
    function current(){ var s = step(); return s > 0 ? Math.min(pages() - 1, Math.round(track.scrollLeft / s)) : 0; }
    function go(i){ track.scrollTo({ left: i * step(), behavior: 'smooth' }); }
    var prev, next, list;
    function build(){
      if (!dotsBox || pages() < 2) return;
      dotsBox.classList.add('has');
      dotsBox.innerHTML = '';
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
      update();
    }
    function update(){
      if (!list) return;
      var c = current();
      [].forEach.call(list.children, function(b, i){ b.classList.toggle('on', i === c); });
      prev.disabled = c === 0; next.disabled = c >= pages() - 1;
    }
    track.addEventListener('scroll', function(){ requestAnimationFrame(update); }, { passive: true });
    build();
  });

  /* Галерея на ПК: стрелки листают по 5 фото */
  var gal = document.querySelector('.gallery'), gp = document.querySelector('.gal-prev'), gn = document.querySelector('.gal-next');
  function galUpd(){ gp.disabled = gal.scrollLeft < 5; gn.disabled = gal.scrollLeft + gal.clientWidth >= gal.scrollWidth - 5; }
  gp.addEventListener('click', function(){ gal.scrollBy({ left: -gal.clientWidth, behavior: 'smooth' }); });
  gn.addEventListener('click', function(){ gal.scrollBy({ left: gal.clientWidth, behavior: 'smooth' }); });
  gal.addEventListener('scroll', galUpd, { passive: true }); galUpd();

  /* Просмотр фото */
  var d = document.getElementById('light');
  document.querySelectorAll('.gallery img').forEach(function(i){ i.addEventListener('click', function(){ d.querySelector('img').src = i.getAttribute('data-big') || i.src; d.showModal(); }); });
  d.querySelector('button').onclick = function(){ d.close(); };
  d.onclick = function(e){ if (e.target === d) d.close(); };
})();
