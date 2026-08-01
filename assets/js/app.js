document.querySelector('.menu-toggle')?.addEventListener('click',()=>document.querySelector('aside')?.classList.toggle('open'));
if('serviceWorker'in navigator&&location.protocol==='https:')navigator.serviceWorker.register('service-worker.js').catch(()=>{});
document.querySelector('.ticket-actions .primary')?.addEventListener('click',()=>window.print());
