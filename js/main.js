(function(){
'use strict';
var $=function(s,c){return (c||document).querySelector(s)}, $$=function(s,c){return Array.prototype.slice.call((c||document).querySelectorAll(s))};
var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

/* Navigation */
var tog=$('.nav__toggle'), menu=$('#menu');
tog.addEventListener('click',function(){var o=menu.classList.toggle('open');tog.setAttribute('aria-expanded',o)});
$$('#menu a').forEach(function(a){a.addEventListener('click',function(){menu.classList.remove('open');tog.setAttribute('aria-expanded',false)})});

/* Countdown */
var cd=$('.countdown');
if(cd){var t=new Date(cd.dataset.target).getTime();
  var tick=function(){var d=Math.max(0,t-Date.now())/1000;
    $('[data-cd=d]',cd).textContent=Math.floor(d/86400);
    $('[data-cd=h]',cd).textContent=Math.floor(d%86400/3600);
    $('[data-cd=m]',cd).textContent=Math.floor(d%3600/60);
    $('[data-cd=s]',cd).textContent=Math.floor(d%60);};
  tick();setInterval(tick,1000);}

/* Reveal on scroll */
var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}})},{threshold:.15});
$$('.section .wrap > *, .cat, .tier, .facts li').forEach(function(el){el.classList.add('reveal');io.observe(el)});

/* Formular */
var form=$('#form');
if(form){
  var msg=$('.form__msg',form);
  var update=function(){
    var k=(form.querySelector('input[name=kategorie]:checked')||{}).value;
    var team=k==='Team', minor=k==='Kinder'||k==='Jugendliche';
    $('.only-team',form).hidden=!team;
    var m=$('.only-minor',form); m.hidden=!minor; m.querySelector('input').required=minor;
  };
  $$('input[name=kategorie]',form).forEach(function(r){r.addEventListener('change',update)});
  form.addEventListener('submit',function(e){
    e.preventDefault(); msg.className='form__msg'; msg.textContent='';
    var bad=[];
    $$('input,textarea',form).forEach(function(el){el.classList.remove('invalid');
      if(el.closest('[hidden]')||el.closest('.hp'))return;
      if(!el.checkValidity()){bad.push(el); if(el.type!=='radio') el.classList.add('invalid');}});
    var y=parseInt(form.jahrgang.value,10), k=(form.querySelector('input[name=kategorie]:checked')||{}).value;
    if(bad.length){msg.className='form__msg err';msg.textContent='Bitte alle Pflichtfelder (*) korrekt ausfüllen'+(bad.some(function(b){return b.type==='radio'})?' und eine Kategorie wählen.':'.');bad[0].focus();return;}
    var age=2027-y, ranges={Kinder:[9,13],Jugendliche:[14,17],Erwachsene:[18,110]};
    if(ranges[k] && (age<ranges[k][0]||age>ranges[k][1]) && form.dataset.warned!==k+y){form.dataset.warned=k+y;msg.className='form__msg err';msg.textContent='Jahrgang '+y+' passt nicht zur Kategorie '+k+' ('+ranges[k][0]+'–'+ranges[k][1]+' Jahre). Bitte prüfen oder nochmals auf «Anmeldung absenden» klicken.';return;}
    var btn=$('button[type=submit]',form); btn.disabled=true; btn.textContent='Wird gesendet…';
    fetch(form.action,{method:'POST',body:new FormData(form),headers:{'Accept':'application/json'}})
      .then(function(r){return r.json()})
      .then(function(j){
        if(j.ok){form.reset();update();msg.className='form__msg ok';msg.textContent='Danke! Deine Anmeldung ist angekommen. Du bekommst gleich eine Bestätigung per Mail.';}
        else{msg.className='form__msg err';msg.textContent=j.error||'Das hat nicht geklappt. Bitte später nochmals versuchen.';}
      })
      .catch(function(){msg.className='form__msg err';msg.textContent=/claude/.test(location.hostname)?'Vorschau: Das Formular sendet erst auf dem echten Hosting (Infomaniak).':'Das hat nicht geklappt. Bitte später nochmals versuchen oder an info@seifenkistenrallye.ch schreiben.';})
      .then(function(){btn.disabled=false;btn.textContent='Anmeldung absenden';});
  });
}

/* Archiv */
$$('.tabs button').forEach(function(b){b.addEventListener('click',function(){
  $$('.tabs button').forEach(function(x){x.setAttribute('aria-selected',x===b)});
  $$('.year').forEach(function(p){p.hidden=p.dataset.panel!==b.dataset.year});
})});
var lb=$('#lightbox');
$$('[data-gallery]').forEach(function(g){
  var y=g.dataset.gallery, list=(window.GALLERY||{})[y]||[];
  if(!list.length){g.hidden=true;return;}
  list.forEach(function(src){var b=document.createElement('button');b.innerHTML='<img loading="lazy" alt="Seifenkistenrallye '+y+'" src="img/archiv/'+y+'/thumb/'+src+'">';
    b.addEventListener('click',function(){lb.querySelector('img').src='img/archiv/'+y+'/'+src;lb.showModal()});g.appendChild(b);});
});
if(lb){lb.querySelector('button').addEventListener('click',function(){lb.close()});lb.addEventListener('click',function(e){if(e.target===lb)lb.close()});}

/* Karte */
if(window.L && $('#map')){
  var R=window.ROUTE;
  var map=L.map('map',{scrollWheelZoom:false,zoomSnap:.25});
  var attr='© <a href="https://www.swisstopo.admin.ch/" target="_blank">swisstopo</a>';
  var karte=L.tileLayer('https://wmts.geo.admin.ch/1.0.0/ch.swisstopo.pixelkarte-farbe/default/current/3857/{z}/{x}/{y}.jpeg',{maxZoom:19,maxNativeZoom:18,attribution:attr});
  var luft=L.tileLayer('https://wmts.geo.admin.ch/1.0.0/ch.swisstopo.swissimage/default/current/3857/{z}/{x}/{y}.jpeg',{maxZoom:20,maxNativeZoom:19,attribution:attr});
  luft.addTo(map); var isLuft=true;
  var lb2=$('#layer'); lb2.textContent='Karte';
  lb2.addEventListener('click',function(){if(isLuft){map.removeLayer(luft);karte.addTo(map);lb2.textContent='Luftbild';}else{map.removeLayer(karte);luft.addTo(map);lb2.textContent='Karte';}isLuft=!isLuft;});
  map.fitBounds(L.latLngBounds(R),{padding:[60,60]});
  if(innerWidth>760) map.panBy([140,0],{animate:false});

  // Länge
  var cum=[0];for(var i=1;i<R.length;i++)cum.push(cum[i-1]+map.distance(R[i-1],R[i]));
  var total=cum[cum.length-1];

  L.polyline(R,{color:'#000',weight:14,opacity:.55,lineCap:'round'}).addTo(map);
  var line=L.polyline([],{color:'#fdc300',weight:8,lineCap:'round',className:'route-glow'}).addTo(map);
  var dash=L.polyline([],{color:'#e30613',weight:3,dashArray:'10 12'}).addTo(map);

  window.POIS.forEach(function(p){
    var icon=L.divIcon({className:'',html:'<div class="pin pin--'+p.type+'">'+(p.type==='start'?'S':'')+'</div>',iconSize:[34,34],iconAnchor:[17,17]});
    L.marker(p.pos,{icon:icon,title:p.title}).addTo(map).bindPopup('<b>'+p.title+'</b><br>'+p.text);
  });

  var kisteSvg='<svg class="kiste-icon" width="46" height="30" viewBox="0 0 46 30"><path d="M4 18 Q6 8 20 8 L34 10 Q44 12 43 19 L40 21 L6 21 Z" fill="#e30613" stroke="#000" stroke-width="2"/><circle cx="21" cy="7" r="5" fill="#e30613" stroke="#000" stroke-width="2"/><rect x="19" y="5" width="6" height="3" fill="#f9ece1"/><circle cx="11" cy="22" r="5" fill="#000"/><circle cx="35" cy="22" r="5" fill="#000"/><circle cx="11" cy="22" r="2" fill="#f9ece1"/><circle cx="35" cy="22" r="2" fill="#f9ece1"/></svg>';
  var kiste=L.marker(R[0],{icon:L.divIcon({className:'',html:kisteSvg,iconSize:[46,30],iconAnchor:[23,22]}),interactive:false,zIndexOffset:1000});

  var point=function(d){var j=1;while(j<cum.length-1&&cum[j]<d)j++;var f=(d-cum[j-1])/((cum[j]-cum[j-1])||1);
    return {i:j,p:[R[j-1][0]+(R[j][0]-R[j-1][0])*f,R[j-1][1]+(R[j][1]-R[j-1][1])*f],
      a:Math.atan2(-(R[j][0]-R[j-1][0]),(R[j][1]-R[j-1][1])*Math.cos(R[j][0]*Math.PI/180))*180/Math.PI};};
  var raf;
  var run=function(){
    cancelAnimationFrame(raf); kiste.addTo(map);
    if(reduce){line.setLatLngs(R);dash.setLatLngs(R);kiste.setLatLng(R[R.length-1]);return;}
    var dur=6000,t0=performance.now();
    var step=function(now){var t=Math.min(1,(now-t0)/dur), e=t*t*(3-2*t), d=e*total, q=point(d);
      var pts=R.slice(0,q.i);pts.push(q.p);line.setLatLngs(pts);dash.setLatLngs(pts);kiste.setLatLng(q.p);
      var el=kiste.getElement()&&kiste.getElement().querySelector('svg');
      if(el){var a=q.a; el.style.transform='rotate('+a+'deg)'+(Math.abs(a)>90?' scaleY(-1)':'');}
      if(t<1)raf=requestAnimationFrame(step);};
    raf=requestAnimationFrame(step);
  };
  var started=false;
  new IntersectionObserver(function(es){if(es[0].isIntersecting&&!started){started=true;run();}},{threshold:.5}).observe($('#map'));
  $('#replay').addEventListener('click',run);
  map.on('click',function(){map.scrollWheelZoom.enable()});
}
})();
