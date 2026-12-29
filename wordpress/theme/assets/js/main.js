/* =========================================================
   NFTA — motion & interaction (multi-page safe)
   GSAP + ScrollTrigger
   ========================================================= */
document.documentElement.classList.remove('no-js');

const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
gsap.registerPlugin(ScrollTrigger);

/* ---------- Reveals (CSS-transition, geometry-triggered) ----------
   Reveal = toggling an `.is-in` class, so the visible end-state is
   guaranteed by CSS regardless of GSAP/rAF. Headings clip-rise, body
   copy fades, cards stagger (delay set per grid position). A plain
   time-throttled scroll handler drives it — no observer, no rAF. */
function cards(){
  // set per-card stagger delay based on position within its grid
  const groups = new Map();
  document.querySelectorAll('[data-card]').forEach((el)=>{
    const p = el.parentElement;
    const i = (groups.get(p) || 0);
    el.style.transitionDelay = (i * 0.08) + 's';
    groups.set(p, i + 1);
  });
}

/* One reveal pass. Queries the DOM fresh every time rather than working
   from a snapshot: site-render.js wipes and rebuilds every [data-cms-list]
   container AFTER this script runs (it is a deferred module), and again
   whenever Firebase content arrives, so the card nodes present at boot are
   not the ones on screen. A snapshot leaves those rebuilt cards at
   opacity 0 forever. */
const REVEAL_SEL = '[data-reveal]:not(.is-in),[data-card]:not(.is-in)';

/* Reveal everything still hidden — the no-motion and no-IntersectionObserver
   fallback, and the last-resort failsafe. */
function revealCheck(){
  document.querySelectorAll(REVEAL_SEL).forEach(el=> el.classList.add('is-in'));
}

function revealAll(){
  if(revealAll.bound){ revealAll.scan(); return; }
  revealAll.bound = true;

  if(reduce || !('IntersectionObserver' in window)){
    revealAll.scan = revealCheck;
  } else {
    // Reveal once, then stop watching: no replay on scroll back up.
    const io = new IntersectionObserver((entries)=>{
      entries.forEach((en)=>{
        if(!en.isIntersecting) return;
        en.target.classList.add('is-in');
        io.unobserve(en.target);
      });
    }, { rootMargin: '0px 0px -10% 0px', threshold: 0.01 });

    revealAll.scan = ()=>{
      document.querySelectorAll(REVEAL_SEL).forEach((el)=>{
        if(el.__revealWatched) return;
        el.__revealWatched = true;
        io.observe(el);
      });
    };

    /* Safety net, always on. Some embedded webviews accept observe() and send
       the first callback, then never report an element scrolling in, which
       would leave everything below the fold permanently invisible. Trying to
       auto-detect that is unreliable, so a cheap geometry sweep runs alongside:
       throttled to 70ms over ~40 elements, it is a no-op wherever IO is doing
       its job, and it guarantees the page is never blank where IO is not. */
    let last = 0;
    const sweep = ()=>{
      const line = window.innerHeight * 0.9;
      document.querySelectorAll(REVEAL_SEL).forEach((el)=>{
        if(el.getBoundingClientRect().top < line) el.classList.add('is-in');
      });
    };
    const onScroll = ()=>{ const n = Date.now(); if(n - last > 70){ last = n; sweep(); } };
    window.addEventListener('scroll', onScroll, { passive:true });
    window.addEventListener('resize', onScroll, { passive:true });
    document.addEventListener('load', onScroll, true);   // images reflow the page
    revealAll.sweep = sweep;
  }

  /* site-render.js wipes and rebuilds every [data-cms-list] after this script
     runs, and again when Firebase content arrives, so the nodes observed at
     boot are not the ones on screen. Re-scan (and restagger) after any render. */
  let queued = 0;
  new MutationObserver(()=>{
    clearTimeout(queued);
    queued = setTimeout(()=>{ cards(); revealAll.scan(); }, 50);
  }).observe(document.body, { childList:true, subtree:true });

  revealAll.scan();
}

/* ---------- Intro: preloader + hero on home, light on inner pages ---------- */
function intro(){
  const pre = document.getElementById('preloader');

  if (reduce){
    if(pre) pre.style.display = 'none';
    document.body.classList.add('is-loaded');
    revealAll();
    return;
  }

  if (pre){   // home
    const tl = gsap.timeline({ onComplete(){ document.body.classList.add('is-loaded'); } });
    tl.to('.preloader__word span', { y:0, opacity:1, stagger:.08, duration:.5, ease:'power3.out' })
      .to('.preloader__bar i', { width:'100%', duration:.9, ease:'power2.inOut' }, '-=.2')
      .to('.preloader__word span', { y:'-110%', opacity:0, stagger:.04, duration:.4, ease:'power3.in' }, '+=.15')
      .to('#preloader', { yPercent:-100, duration:.7, ease:'power4.inOut' }, '-=.1')
      .set('#preloader', { display:'none' })
      .from('.hero2__text > *', { y:28, opacity:0, stagger:.1, duration:.75, ease:'power3.out' }, '-=.25')
      .from('.hero2__visual', { y:44, opacity:0, scale:.96, duration:.9, ease:'power3.out' }, '-=.55')
      .from('.hero2__accent', { scaleY:0, transformOrigin:'bottom', duration:.7, ease:'power3.out' }, '-=.7')
      .from('.hero2__badge', { scale:.6, opacity:0, duration:.5, ease:'back.out(1.7)' }, '-=.35');
    revealAll();
    // failsafe: never leave the page stuck behind the preloader / hidden hero
    setTimeout(()=>{
      if(document.body.classList.contains('is-loaded')) return;
      const p = document.getElementById('preloader'); if(p) p.style.display = 'none';
      gsap.set('.hero2__text > *, .hero2__visual, .hero2__accent, .hero2__badge', { clearProps:'opacity,transform,scale' });
      document.body.classList.add('is-loaded');
    }, 3500);
  } else {   // inner pages
    document.body.classList.add('is-loaded');
    gsap.from('.page-hero__inner > *', { y:30, opacity:0, stagger:.1, duration:.85, ease:'power3.out', delay:.1 });
    revealAll();
  }
}

/* ---------- Marquee loop ---------- */
function marquee(){
  const group = document.querySelector('.marquee__group');
  if(!group) return;
  const w = group.getBoundingClientRect().width;
  gsap.to('.marquee__track', {
    x:-w, duration:18, ease:'none', repeat:-1,
    modifiers:{ x: gsap.utils.unitize(x => parseFloat(x) % w) }
  });
}

/* ---------- Parallax ---------- */
function parallax(){
  if(reduce || !document.querySelector('[data-parallax]')) return;
  gsap.utils.toArray('[data-parallax]').forEach((el)=>{
    const scope = el.closest('.forged') || el.parentElement;
    gsap.to(el, {
      yPercent: parseFloat(el.dataset.parallax) / 4,
      ease:'none',
      scrollTrigger:{ trigger:scope, start:'top bottom', end:'bottom top', scrub:true }
    });
  });
}

/* ---------- Hero parallax + scrub ---------- */
function heroDrift(){
  const hero = document.querySelector('.hero2');
  if(reduce || !hero) return;
  const st = { trigger:hero, start:'top top', end:'bottom top', scrub:true };
  gsap.to('.hero2__img img', { yPercent:-10, ease:'none', scrollTrigger:st });
  gsap.to('.hero2__accent', { yPercent:14, ease:'none', scrollTrigger:{ ...st } });
  gsap.to('.hero2__badge',  { yPercent:-24, ease:'none', scrollTrigger:{ ...st } });
}

/* ---------- Count-up stat numbers ---------- */
function counters(){
  const els = [...document.querySelectorAll('.stat b')];
  if(!els.length) return;
  els.forEach((el)=>{
    const m = el.textContent.trim().match(/^(\D*)([\d,]+)(.*)$/);
    if(!m){ el.dataset.done = '1'; return; }
    el.dataset.prefix = m[1]; el.dataset.target = m[2].replace(/,/g,''); el.dataset.suffix = m[3];
    if(!reduce) el.textContent = m[1] + '0' + m[3];   // start at 0
  });
  const run = (el)=>{
    if(el.dataset.done) return; el.dataset.done = '1';
    const target = +el.dataset.target, pre = el.dataset.prefix, suf = el.dataset.suffix;
    const finish = ()=>{ el.textContent = pre + target + suf; };
    if(reduce){ finish(); return; }
    const o = { v:0 };
    gsap.to(o, { v:target, duration:1.7, ease:'power2.out',
      onUpdate(){ el.textContent = pre + Math.round(o.v) + suf; }, onComplete:finish });
    setTimeout(finish, 2200);   // guarantee final value even if the ticker is starved
  };
  if(reduce || !('IntersectionObserver' in window)){ els.forEach(run); return; }
  const io = new IntersectionObserver((entries)=>{
    entries.forEach((en)=>{
      if(!en.isIntersecting) return;
      run(en.target);
      io.unobserve(en.target);      // count once, never replay
    });
  }, { rootMargin: '0px 0px -10% 0px', threshold: 0.01 });
  els.forEach(el=> io.observe(el));
}

/* ---------- Pointer tilt ---------- */
function tilt(){
  if(reduce) return;
  gsap.utils.toArray('[data-tilt]').forEach((el)=>{
    const strength = 7;
    el.addEventListener('pointermove', (e)=>{
      const r = el.getBoundingClientRect();
      const px = (e.clientX - r.left) / r.width - .5;
      const py = (e.clientY - r.top) / r.height - .5;
      gsap.to(el, { rotateY:px*strength, rotateX:-py*strength, transformPerspective:900, transformOrigin:'center', duration:.5, ease:'power2.out' });
    });
    el.addEventListener('pointerleave', ()=> gsap.to(el, { rotateX:0, rotateY:0, duration:.6, ease:'power3.out' }));
  });
}

/* ---------- Nav sticky + mobile ---------- */
function nav(){
  const el = document.getElementById('nav');
  if(!el) return;
  ScrollTrigger.create({
    start:'top -60',
    onUpdate:(self)=> el.classList.toggle('is-stuck', self.scroll() > 60),
    onRefresh:(self)=> el.classList.toggle('is-stuck', self.scroll() > 60)
  });
  const burger = document.getElementById('burger');
  burger?.addEventListener('click', ()=>{
    const open = el.classList.toggle('mobile-open');
    burger.setAttribute('aria-expanded', open);
  });
  el.querySelectorAll('.nav__links a').forEach(a =>
    a.addEventListener('click', ()=> el.classList.remove('mobile-open')));
}

/* ---------- Contact form ----------
   Actual submission (Firestore + WhatsApp fallback) is handled by
   assets/js/site-render.js, which owns the submit listener. This just
   animates the "thanks" note in once site-render reveals it. */
function form(){
  const f = document.querySelector('.contact__form');
  if(!f) return;
  const note = f.querySelector('.form-note');
  if(!note) return;
  const mo = new MutationObserver(()=>{
    if(!note.hidden) gsap.fromTo(note, { opacity:0, y:8 }, { opacity:1, y:0, duration:.4 });
  });
  mo.observe(note, { attributes:true, attributeFilter:['hidden'] });
}

/* ---------- FAQ accordion (GSAP height, no layout-thrash CSS) ---------- */
/* Delegated from the document: the FAQ items live inside a [data-cms-list]
   that site-render.js wipes and rebuilds after this script runs (and again
   when Firebase content lands), so handlers bound to the buttons themselves
   are thrown away and the accordion stops opening. */
function faq(){
  document.addEventListener('click', (e)=>{
    const btn = e.target.closest('.faq__q');
    if(!btn) return;
    const item = btn.closest('.faq__item');
    const panel = item && item.querySelector('.faq__a');
    if(!item || !panel) return;

    const open = !item.classList.contains('is-open');
    item.classList.toggle('is-open', open);
    btn.setAttribute('aria-expanded', open);
    if(reduce){ panel.style.height = open ? 'auto' : '0px'; return; }
    gsap.killTweensOf(panel);
    if(open){
      gsap.set(panel, { height:'auto' });
      const h = panel.offsetHeight;            // measured px
      gsap.fromTo(panel, { height:0 }, {
        height:h, duration:.42, ease:'power2.out',
        onComplete(){ panel.style.height = 'auto'; }   // reflow-safe when open
      });
    } else {
      const h = panel.offsetHeight;            // lock current px before collapsing
      gsap.fromTo(panel, { height:h }, { height:0, duration:.32, ease:'power2.in' });
    }
  });
}

/* ---------- Custom cursor + magnetic buttons ----------
   Signature interaction. Skipped on touch / coarse pointers and
   for reduced-motion, where the native cursor stays. */
function customCursor(){
  if(reduce) return;
  if(!window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;

  const dot = document.createElement('div'); dot.className = 'cursor-dot';
  const ring = document.createElement('div'); ring.className = 'cursor-ring';
  document.body.append(dot, ring);
  document.documentElement.classList.add('has-cursor');
  gsap.set([dot, ring], { xPercent:-50, yPercent:-50 });

  const dx = gsap.quickTo(dot,'x',{duration:.12,ease:'power3'});
  const dy = gsap.quickTo(dot,'y',{duration:.12,ease:'power3'});
  const rx = gsap.quickTo(ring,'x',{duration:.42,ease:'power3'});
  const ry = gsap.quickTo(ring,'y',{duration:.42,ease:'power3'});

  let seen = false;
  window.addEventListener('pointermove', (e)=>{
    if(!seen){ seen = true; document.documentElement.classList.add('cursor-ready'); }
    dx(e.clientX); dy(e.clientY); rx(e.clientX); ry(e.clientY);
  });
  document.addEventListener('mouseleave', ()=> document.documentElement.classList.remove('cursor-ready'));
  document.addEventListener('mouseenter', ()=> seen && document.documentElement.classList.add('cursor-ready'));
  window.addEventListener('pointerdown', ()=> ring.classList.add('is-down'));
  window.addEventListener('pointerup',   ()=> ring.classList.remove('is-down'));

  // ring grows over interactive targets
  document.querySelectorAll('a, button, .prog, .plan, .member, [data-cursor]').forEach((el)=>{
    el.addEventListener('pointerenter', ()=>{ ring.classList.add('is-active'); dot.classList.add('is-active'); });
    el.addEventListener('pointerleave', ()=>{ ring.classList.remove('is-active'); dot.classList.remove('is-active'); });
  });

  // magnetic pull on buttons
  document.querySelectorAll('.btn').forEach((btn)=>{
    const strength = 0.35;
    btn.addEventListener('pointermove', (e)=>{
      const r = btn.getBoundingClientRect();
      gsap.to(btn, {
        x:(e.clientX - (r.left + r.width/2)) * strength,
        y:(e.clientY - (r.top + r.height/2)) * strength,
        duration:.4, ease:'power3.out'
      });
    });
    btn.addEventListener('pointerleave', ()=> gsap.to(btn, { x:0, y:0, duration:.55, ease:'elastic.out(1,0.4)' }));
  });
}

/* ---------- Failsafe ----------
   Last-resort guarantee: reveal anything still hidden and near the
   viewport, even if the scroll handler never ran. */
function revealFailsafe(){
  setTimeout(()=>{
    const vh = window.innerHeight;
    document.querySelectorAll('[data-reveal]:not(.is-in),[data-card]:not(.is-in)').forEach((el)=>{
      if(el.getBoundingClientRect().top < vh * 1.15) el.classList.add('is-in');
    });
  }, 2000);
}

/* ---------- FAQPage structured data (A7 / AEO) ----------
   Built from the rendered accordion rather than hand-copied into each page,
   so it can never drift from the answers the CMS is actually showing. */
function faqSchema(){
  const items = [...document.querySelectorAll('.faq__item')];
  if(items.length < 2) return;

  const build = ()=>{
    const qa = items.map((it)=>{
      const q = it.querySelector('.faq__q');
      const a = it.querySelector('.faq__a');
      if(!q || !a) return null;
      const question = q.textContent.trim();
      const answer = a.textContent.trim().replace(/\s+/g, ' ');
      if(!question || !answer) return null;
      return { '@type':'Question', name:question,
               acceptedAnswer:{ '@type':'Answer', text:answer } };
    }).filter(Boolean);
    if(qa.length < 2) return;

    let tag = document.getElementById('faq-schema');
    if(!tag){
      tag = document.createElement('script');
      tag.type = 'application/ld+json';
      tag.id = 'faq-schema';
      document.head.appendChild(tag);
    }
    tag.textContent = JSON.stringify({
      '@context':'https://schema.org', '@type':'FAQPage', mainEntity:qa
    });
  };

  build();
  // Re-emit once the CMS has swapped the copy in.
  let queued = 0;
  new MutationObserver(()=>{ clearTimeout(queued); queued = setTimeout(build, 80); })
    .observe(document.body, { childList:true, subtree:true, characterData:true });
}

/* ---------- Tagline reveal ----------
   Splits each line into words and lights them one at a time as they cross
   the trigger line, in reading order. One IntersectionObserver, no scroll
   handler. Re-splits after site-render.js rewrites the copy from the CMS. */
function taglineReveal(){
  const text = document.querySelector('.tagline__text');
  if(!text) return;

  const split = ()=>{
    const lines = [...text.querySelectorAll('.tagline__line')];
    if(!lines.length) return;
    /* Guard on the spans actually being there, not on the text: site-render.js
       rewrites each line's textContent from the CMS, which deletes the spans
       while leaving the same words behind. */
    if(lines.every(l=> l.querySelector('.tagline__w'))) return;

    const io = (!reduce && 'IntersectionObserver' in window)
      ? new IntersectionObserver((entries)=>{
          entries.forEach((en)=>{
            if(!en.isIntersecting) return;
            en.target.classList.add('is-lit');
            io.unobserve(en.target);
          });
        }, { rootMargin: '0px 0px -45% 0px', threshold: 0.01 })
      : null;

    lines.forEach((line)=>{
      const words = line.textContent.trim().split(/\s+/);
      line.dataset.split = words.join(' ');
      line.textContent = '';
      words.forEach((w, i)=>{
        const span = document.createElement('span');
        span.className = 'tagline__w';
        // "coach" carries the promise — give it the brand accent once lit.
        if(/^coach\b/i.test(w)) span.classList.add('tagline__w--key');
        span.textContent = w;
        line.appendChild(span);
        if(i < words.length - 1) line.appendChild(document.createTextNode(' '));
        if(io) io.observe(span); else span.classList.add('is-lit');
      });
    });

    /* Same safety net as revealAll: a throttled position sweep runs alongside
       the observer, lighting words in reading order wherever IO does not
       deliver, rather than leaving the statement stuck at 28% opacity. */
    if(io){
      let last = 0;
      const sweep = ()=>{
        const line = window.innerHeight * 0.62;
        text.querySelectorAll('.tagline__w:not(.is-lit)').forEach((s)=>{
          if(s.getBoundingClientRect().top < line) s.classList.add('is-lit');
        });
      };
      const onScroll = ()=>{ const n = Date.now(); if(n - last > 70){ last = n; sweep(); } };
      window.addEventListener('scroll', onScroll, { passive:true });
      window.addEventListener('resize', onScroll, { passive:true });
      sweep();
    }
  };

  split();
  // The CMS rewrites .tagline__line text after boot; re-split when it does.
  let queued = 0;
  new MutationObserver(()=>{ clearTimeout(queued); queued = setTimeout(split, 60); })
    .observe(text, { childList:true, subtree:true, characterData:true });
}


/* Delegated for the same reason as faq(): both the category pills and the
   post cards are [data-cms-list] items that get replaced after boot. */
/* ---------- Blog category filter ---------- */
function blogFilter(){
  document.addEventListener('click', (e)=>{
    const btn = e.target.closest('.blog-cat');
    if(!btn) return;
    const cats = [...document.querySelectorAll('.blog-cat')];
    const posts = [...document.querySelectorAll('.post')];
    if(!cats.length || !posts.length) return;
    cats.forEach(b=> b.classList.toggle('is-active', b === btn));
    const cat = btn.dataset.cat;
    posts.forEach((p)=>{
      const show = cat === 'all' || p.dataset.cat === cat;
      p.style.display = show ? '' : 'none';
      if(show && !reduce){ gsap.fromTo(p, { opacity:0, y:16 }, { opacity:1, y:0, duration:.45, ease:'power2.out' }); }
    });
  });
}

/* ---------- Boot ---------- */
window.addEventListener('load', ()=>{
  cards();          // set card stagger delays before any reveal
  intro();          // intro() triggers revealAll()
  marquee();
  parallax();
  heroDrift();
  counters();
  tilt();
  nav();
  form();
  faq();
  faqSchema();
  taglineReveal();
  blogFilter();
  customCursor();
  ScrollTrigger.refresh();
  revealFailsafe();
});
