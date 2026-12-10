/* =========================================================
   NFTA — motion & interaction
   Click handlers are delegated and content is visible by default,
   so a live CMS re-render never leaves it hidden or unclickable.
   ========================================================= */
const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ---------- Scroll reveals: only hide what is still below the fold ---------- */
function reveals(){
  if(reduce || !('IntersectionObserver' in window)) return;
  const io = new IntersectionObserver((entries)=>{
    entries.forEach((e)=>{
      if(!e.isIntersecting) return;
      e.target.classList.remove('pre');
      io.unobserve(e.target);
    });
  }, { rootMargin:'0px 0px -8% 0px' });
  document.querySelectorAll('[data-reveal],[data-card]').forEach((el)=>{
    if(el.getBoundingClientRect().top < window.innerHeight) return;
    el.classList.add('pre');
    io.observe(el);
  });
}

/* ---------- Header, hero photo drift ---------- */
function scrollEffects(){
  const nav = document.getElementById('nav');
  const photo = document.querySelector('.hero__photo');
  const onScroll = ()=>{
    nav?.classList.toggle('is-stuck', window.scrollY > 40);
    const img = photo?.querySelector('img');
    if(img && !reduce && window.scrollY < 900) img.style.transform = `translateY(${window.scrollY * 0.06}px)`;
  };
  window.addEventListener('scroll', onScroll, { passive:true });
  onScroll();
}

/* ---------- Clicks: menu, FAQ, blog filter ---------- */
function clicks(){
  document.addEventListener('click', (e)=>{
    const nav = document.getElementById('nav');
    const burger = e.target.closest('#burger');
    if(burger){
      burger.setAttribute('aria-expanded', nav.classList.toggle('mobile-open'));
      return;
    }
    if(e.target.closest('.nav__links a')) nav?.classList.remove('mobile-open');

    const q = e.target.closest('.faq__q');
    if(q) q.setAttribute('aria-expanded', q.parentElement.classList.toggle('is-open'));

    const cat = e.target.closest('.blog-cat');
    if(cat){
      document.querySelectorAll('.blog-cat').forEach((b)=> b.classList.toggle('is-active', b === cat));
      document.querySelectorAll('.post').forEach((p)=>{
        p.style.display = cat.dataset.cat === 'all' || p.dataset.cat === cat.dataset.cat ? '' : 'none';
        p.classList.remove('pre');
      });
    }
  });
}

/* ---------- Count up large "2500+" style figures ---------- */
function counters(){
  if(reduce) return;
  document.querySelectorAll('.stat b').forEach((el)=>{
    const m = el.textContent.trim().match(/^([\d,]+)(\+|%)$/);
    if(!m) return;
    const target = +m[1].replace(/,/g,'');
    const run = ()=>{
      const t0 = performance.now();
      const step = (now)=>{
        const p = Math.min((now - t0) / 1400, 1);
        el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3))) + m[2];
        if(p < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    };
    new IntersectionObserver((entries, io)=>{
      if(entries[0].isIntersecting){ io.disconnect(); run(); }
    }).observe(el);
  });
}

/* ---------- Photos that fail to load get a designed stand-in ---------- */
function missingPhotos(){
  const mark = (img, missing)=>{
    if(img.tagName === 'IMG') img.closest('figure')?.classList.toggle('is-missing', missing);
  };
  document.addEventListener('error', (e)=> mark(e.target, true), true);
  document.addEventListener('load', (e)=> mark(e.target, false), true);
  document.querySelectorAll('figure img').forEach((img)=>{
    if(img.complete && !img.naturalWidth) mark(img, true);
  });
}

/* ---------- Cursor + magnetic buttons (fine pointers only) ---------- */
function customCursor(){
  if(reduce || !window.gsap) return;
  if(!window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;

  const dot = document.createElement('div'); dot.className = 'cursor-dot';
  const ring = document.createElement('div'); ring.className = 'cursor-ring';
  document.body.append(dot, ring);
  document.documentElement.classList.add('has-cursor');
  gsap.set([dot, ring], { xPercent:-50, yPercent:-50 });

  const dx = gsap.quickTo(dot,'x',{duration:.1,ease:'power3'});
  const dy = gsap.quickTo(dot,'y',{duration:.1,ease:'power3'});
  const rx = gsap.quickTo(ring,'x',{duration:.4,ease:'power3'});
  const ry = gsap.quickTo(ring,'y',{duration:.4,ease:'power3'});

  let magnet = null;
  window.addEventListener('pointermove', (e)=>{
    document.documentElement.classList.add('cursor-ready');
    dx(e.clientX); dy(e.clientY); rx(e.clientX); ry(e.clientY);
    ring.classList.toggle('is-active', Boolean(e.target.closest('a, button')));

    const btn = e.target.closest('.btn');
    if(magnet && magnet !== btn) gsap.to(magnet, { x:0, y:0, duration:.5, ease:'elastic.out(1,0.4)' });
    magnet = btn;
    if(btn){
      const r = btn.getBoundingClientRect();
      gsap.to(btn, { x:(e.clientX - r.left - r.width/2) * .18, y:(e.clientY - r.top - r.height/2) * .25, duration:.35 });
    }
  });
  document.documentElement.addEventListener('mouseleave', ()=> document.documentElement.classList.remove('cursor-ready'));
}

window.addEventListener('load', ()=>{
  missingPhotos();
  reveals();
  scrollEffects();
  clicks();
  counters();
  customCursor();
});
