// Reveal on scroll
const observer = new IntersectionObserver((entries)=>{
  for (const e of entries){
    if (e.isIntersecting){
      e.target.classList.add('is-visible');
      observer.unobserve(e.target);
    }
  }
},{threshold:0.18});

document.querySelectorAll('.reveal').forEach(el=>observer.observe(el));

// Smooth scroll for nav links
document.querySelectorAll('a[href^="#"]').forEach(a=>{
  a.addEventListener('click',(ev)=>{
    const href = a.getAttribute('href');
    if (href && href.length > 1){
      const target = document.querySelector(href);
      if (target){
        ev.preventDefault();
        target.scrollIntoView({behavior:'smooth', block:'start'});
      }
    }
  });
});

// Change header on scroll
const header = document.querySelector('.site-header');
const onScroll = ()=>{
  if (!header) return;
  if (window.scrollY > 10){
    header.style.boxShadow = '0 8px 24px rgba(0,0,0,.06)';
  } else {
    header.style.boxShadow = 'none';
  }
};
window.addEventListener('scroll', onScroll, {passive:true});
onScroll();
