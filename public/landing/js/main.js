'use strict';
// DOM: ejecutar únicamente cuando la estructura HTML esté disponible.
document.addEventListener('DOMContentLoaded', () => {
  const $ = (selector) => document.querySelector(selector);
  const $$ = (selector) => [...document.querySelectorAll(selector)];
  const cookieNotice = $('#cookie-notice');
  if (cookieNotice) {
    try { cookieNotice.hidden = localStorage.getItem('gantek_cookie_notice') === 'seen'; }
    catch { cookieNotice.hidden = false; }
    $('#cookie-notice-dismiss')?.addEventListener('click', () => {
      try { localStorage.setItem('gantek_cookie_notice', 'seen'); } catch {}
      cookieNotice.hidden = true;
    });
  }
  const menu = $('.menu'), links = $('#links');
  const closeMenu = () => { links?.classList.remove('open'); menu?.setAttribute('aria-expanded','false'); };
  menu?.addEventListener('click', () => { const open = links.classList.toggle('open'); menu.setAttribute('aria-expanded', String(open)); });
  $$('#links a').forEach(a => a.addEventListener('click', closeMenu));
  document.addEventListener('keydown', e => { if(e.key === 'Escape') closeMenu(); });
  // Filtros: dataset, classList, atributos ARIA y propiedad hidden.
  $$('.chip[data-filter]').forEach(btn => btn.addEventListener('click', () => {
    $$('.chip[data-filter]').forEach(b => { b.classList.toggle('active', b === btn); b.setAttribute('aria-pressed', String(b === btn)); });
    $$('.feature').forEach(card => { card.hidden = btn.dataset.filter !== 'all' && card.dataset.category !== btn.dataset.filter; });
  }));
  // Galería: delegación de eventos y actualización de nodos sin innerHTML.
  const dialog = $('#gallery'); let opener;
  document.addEventListener('click', event => { const trigger = event.target.closest('[data-preview]'); if (!trigger || !dialog) return; opener = trigger; $('#gallery-image').setAttribute('src',trigger.dataset.preview); $('#gallery-image').alt = trigger.dataset.caption; $('#gallery-caption').textContent = trigger.dataset.caption; dialog.showModal(); });
  $('.close')?.addEventListener('click', () => dialog.close());
  dialog?.addEventListener('click', e => { if(e.target === dialog) dialog.close(); });
  dialog?.addEventListener('close', () => opener?.focus());
  const assetBase = new URL('../assets/', document.currentScript?.src || document.querySelector('script[src*="main.js"]').src);
  const slides = [['ganado','Ganado registrado'],['ia','Asistente GanTek'],['mobile','Resumen de producción']]; let current = 0;
  function renderSlide(){ const [file,label]=slides[current]; const src=new URL(`${file}.webp`, assetBase).href; $('#phone-image').src=src; $('#phone-image').alt=label; $('#phone-preview').dataset.preview=src; $('#phone-preview').dataset.caption=label; $('#slide-label').textContent=`${label} · ${current+1} de ${slides.length}`; }
  $('#prev')?.addEventListener('click',()=>{ current=(current+slides.length-1)%slides.length;renderSlide(); });
  $('#next')?.addEventListener('click',()=>{ current=(current+1)%slides.length;renderSlide(); });
  const APK_URL = ''; // Sustituir por la URL pública real de la APK.
  $('#apk')?.addEventListener('click', () => { if(APK_URL) location.href=APK_URL; else $('#apk-status').textContent='La APK todavía no está publicada. Puedes acceder a GanTek Web desde el menú.'; });
  const contactAlert = $('#form-status') || $('#contact-errors');
  if (contactAlert) {
    document.querySelector('#contacto')?.scrollIntoView({ behavior: 'instant' });
    contactAlert.focus({ preventScroll: true });
  }
  const contactForm = $('#contact-form');
  const contactFeedback = $('#contact-feedback');
  const contactSuccess = $('#contact-success');
  $('#contact-success-close')?.addEventListener('click', () => contactSuccess.close());
  contactForm?.addEventListener('submit', async event => {
    event.preventDefault();
    const button = contactForm.querySelector('button[type="submit"]');
    const originalLabel = button.textContent;
    button.disabled = true;
    button.textContent = 'Enviando...';
    contactFeedback.hidden = true;
    $('#form-status')?.remove();
    $('#contact-errors')?.remove();
    try {
      const response = await fetch(contactForm.action, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: new FormData(contactForm),
      });
      const result = await response.json();
      if (!response.ok) {
        const errors = result.errors ? Object.values(result.errors).flat().join(' ') : result.message;
        throw new Error(response.status === 429 ? 'Has enviado varios mensajes. Espera un momento e inténtalo de nuevo.' : errors || 'No pudimos enviar tu mensaje.');
      }
      contactForm.reset();
      $('#contact-success-message').textContent = result.message;
      contactSuccess.showModal();
    } catch (error) {
      contactFeedback.textContent = error instanceof TypeError ? 'No pudimos conectar con el servidor. Revisa tu conexión e inténtalo de nuevo.' : error.message || 'No pudimos enviar tu mensaje. Inténtalo de nuevo.';
      contactFeedback.hidden = false;
      contactFeedback.focus({ preventScroll: true });
    } finally {
      button.disabled = false;
      button.textContent = originalLabel;
    }
  });
  // Scroll y navegación contextual.
  const top = $('#top'); window.addEventListener('scroll', () => { if(top) top.hidden=window.scrollY<500; },{passive:true});
  top?.addEventListener('click',()=>window.scrollTo({top:0,behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth'}));
  if ('IntersectionObserver' in window) { const observer = new IntersectionObserver(entries => { entries.forEach(entry => { if(entry.isIntersecting) $$('#links a[href^="#"]').forEach(a => { const active=a.hash===`#${entry.target.id}`; a.classList.toggle('current',active); if(active) a.setAttribute('aria-current','location'); else a.removeAttribute('aria-current'); }); }); },{rootMargin:'-20% 0px -50% 0px'}); $$('main section[id]').forEach(s=>observer.observe(s)); }
  $$('[data-print]').forEach(b=>b.addEventListener('click',()=>window.print()));
  if($('#year')) $('#year').textContent=new Date().getFullYear();
});
