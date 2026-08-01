(()=>{
  const cart=new Map(), code=document.querySelector('#barcode'), box=document.querySelector('#cart');
  const totalEl=document.querySelector('#total'), itemsEl=document.querySelector('#items'), charge=document.querySelector('#charge');
  const paid=document.querySelector('#paid'), change=document.querySelector('#change'), discount=document.querySelector('#discount');
  const paymentMethod=document.querySelector('#paymentMethod'), cashFields=document.querySelector('#cashFields'), electronicFields=document.querySelector('#electronicFields'), paymentReference=document.querySelector('#paymentReference'), paymentConfirmed=document.querySelector('#paymentConfirmed'), paymentDetails=document.querySelector('#paymentDetails');
  let stream=null;
  const money=n=>new Intl.NumberFormat('es-MX',{style:'currency',currency:'MXN'}).format(n);
  function render(){
    const items=[...cart.values()], subtotal=items.reduce((s,i)=>s+i.precio_venta*i.qty,0), total=subtotal*(1-Math.min(100,Math.max(0,+discount.value||0))/100);
    box.innerHTML=items.length?items.map(i=>`<div class="cart-item"><div><b>${escapeHtml(i.nombre)}</b><small>${money(i.precio_venta)} por ${escapeHtml(i.unidad_medida||'pieza')} · Disponibles: ${i.stock}</small></div>${i.unidad_medida==='kg'?`<div class="weight"><input type="number" data-weight="${i.id}" min="0.001" max="${i.stock}" step="0.001" value="${i.qty}"><small>kg</small></div>`:`<div class="qty"><button type="button" data-id="${i.id}" data-d="-1">−</button><span>${i.qty}</span><button type="button" data-id="${i.id}" data-d="1">＋</button></div>`}<strong>${money(i.precio_venta*i.qty)}</strong></div>`).join(''):'<div class="empty">Escanea un producto para comenzar.</div>';
    totalEl.textContent=money(total);itemsEl.value=JSON.stringify(items.map(i=>({id:i.id,qty:i.qty})));charge.disabled=!items.length;
    const cash=paymentMethod.value==='efectivo';cashFields.hidden=!cash;electronicFields.hidden=cash;paymentReference.required=!cash;paymentConfirmed.required=!cash;
    if(!cash)paid.value=total.toFixed(2);
    change.textContent=money(cash?Math.max(0,(+paid.value||0)-total):0);
    paymentDetails.querySelectorAll('[data-payment]').forEach(el=>el.hidden=el.dataset.payment!==paymentMethod.value);
  }
  const escapeHtml=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  async function add(){
    const value=code.value.trim();if(!value)return;
    try{const r=await fetch(`api/product.php?code=${encodeURIComponent(value)}`);const p=await r.json();if(!r.ok)throw Error(p.error);
      const old=cart.get(p.id);if(old){if(old.qty>=old.stock)throw Error('No hay más existencias.');old.qty++}else{if(p.stock<1)throw Error('Producto sin existencias.');cart.set(p.id,{...p,qty:1})}render();code.value='';code.focus();
    }catch(e){alert(e.message)}
  }
  document.querySelector('#addCode').addEventListener('click',add);code.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();add()}});
  box.addEventListener('click',e=>{const b=e.target.closest('button[data-id]');if(!b)return;const i=cart.get(+b.dataset.id);i.qty+=+b.dataset.d;if(i.qty<=0)cart.delete(i.id);else i.qty=Math.min(i.qty,i.stock);render()});
  box.addEventListener('change',e=>{const input=e.target.closest('input[data-weight]');if(!input)return;const i=cart.get(+input.dataset.weight),weight=Math.round((+input.value||0)*1000)/1000;if(weight<=0){cart.delete(i.id)}else{i.qty=Math.min(weight,+i.stock)}render()});
  paid.addEventListener('input',render);discount.addEventListener('input',render);paymentMethod.addEventListener('change',render);
  document.querySelector('#suspendForm')?.addEventListener('submit',e=>{const items=[...cart.values()].map(i=>({id:i.id,qty:i.qty}));if(!items.length){e.preventDefault();alert('Agrega productos primero.');return}document.querySelector('#suspendItems').value=JSON.stringify(items)});
  document.querySelector('#saleForm').addEventListener('submit',e=>{if(paymentMethod.value!=='efectivo'&&(!paymentConfirmed.checked||paymentReference.value.trim().length<4)){e.preventDefault();alert('Confirma el pago electrónico y captura su referencia.');return}if(!confirm('¿Registrar y cobrar esta venta?'))e.preventDefault()});
  document.querySelector('#cameraBtn').addEventListener('click',async()=>{
    const cameraBox=document.querySelector('#cameraBox'),video=document.querySelector('#camera');
    if(stream){stream.getTracks().forEach(t=>t.stop());stream=null;cameraBox.hidden=true;return}
    if(!navigator.mediaDevices?.getUserMedia){alert('Este navegador no permite usar la cámara.');return}
    try{stream=await navigator.mediaDevices.getUserMedia({video:{facingMode:'environment'}});video.srcObject=stream;await video.play();cameraBox.hidden=false;
      if('BarcodeDetector'in window){const detector=new BarcodeDetector({formats:['ean_13','ean_8','upc_a','upc_e','code_128']});const scan=async()=>{if(!stream)return;const found=await detector.detect(video);if(found[0]){code.value=found[0].rawValue;stream.getTracks().forEach(t=>t.stop());stream=null;cameraBox.hidden=true;add();return}requestAnimationFrame(scan)};scan()}
      else alert('La vista de cámara está activa. Si tu navegador no detecta automáticamente, usa un lector físico o escribe el código.');
    }catch{alert('No se pudo abrir la cámara. Revisa el permiso del navegador y que el sitio use HTTPS.')}
  });(window.POS_INITIAL||[]).forEach(i=>cart.set(i.id,{...i,qty:+i.qty}));render();
})();
