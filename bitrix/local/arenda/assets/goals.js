/* Цели Яндекс Метрики для страниц аренды. В Метрике для каждой нужна цель типа «JavaScript-событие»
   с тем же идентификатором: arenda_podrobnee, arenda_bron_open, arenda_bron_main, arenda_tel */
(function(){
  var ID = 86667874;
  function goal(name, params){ if (typeof ym === 'function') ym(ID, 'reachGoal', name, params || {}); }
  document.addEventListener('click', function(e){
    var a = e.target.closest ? e.target.closest('a') : null;
    if (!a) return;
    var href = a.getAttribute('href') || '', dom = a.getAttribute('data-dom');
    if (href.indexOf('tel:') === 0) goal('arenda_tel');                         /* клик по телефону */
    else if (a.classList.contains('js-book')) goal('arenda_bron_open', { dom: document.body.getAttribute('data-dom') }); /* «Забронировать» на странице дома */
    else if (dom && a.classList.contains('btn')) goal('arenda_podrobnee', { dom: dom });  /* «Подробнее» в карточке дома */
    else if (href === '#rent' && a.classList.contains('btn')) goal('arenda_bron_main');      /* общая «Забронировать» на странице аренды */
  }, true);
})();
