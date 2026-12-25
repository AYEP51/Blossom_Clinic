(() => {
 document.querySelectorAll('input[type="password"]').forEach((input,index)=>{
  if(input.parentElement.classList.contains('password-control')) return;
  const wrap=document.createElement('div'); wrap.className='password-control'; input.before(wrap);wrap.append(input);
  input.id ||= `secret-${index}`;
  const b=document.createElement('button'); b.type='button'; b.setAttribute('aria-controls',input.id);
  const draw=()=>{ b.setAttribute('aria-label',input.type==='password'?'Show password':'Hide password');b.setAttribute('aria-pressed',String(input.type==='text'));b.innerHTML=`<i data-lucide="${input.type==='password'?'eye':'eye-off'}"></i>`;window.lucide?.createIcons();};
  b.onclick=()=>{input.type=input.type==='password'?'text':'password';draw();};wrap.append(b);draw();
 });
 document.querySelectorAll('form').forEach(form=>{
  form.addEventListener('invalid',e=>{const el=e.target;el.setAttribute('aria-invalid','true');el.title ||= 'Wrong format. '+(el.type==='email'?'Enter an email address such as name@gmail.com.':el.pattern?'Follow the format shown for this field.':'Complete this field using the required format.');},true);
  form.addEventListener('input',e=>e.target.removeAttribute('aria-invalid'));
 });
 // Search the complete visible rows, including nested details, without changing queue order.
 const hasPageSearch=!!document.querySelector('.main-content .search-form input[name="search"]');
 const isDashboard=location.pathname.endsWith('/dashboard');
 const isProfileOrSettings=location.pathname.endsWith('/profile')||location.pathname.endsWith('/account/settings');
 (!hasPageSearch&&!isDashboard&&!isProfileOrSettings?document.querySelectorAll('.data-table:not([data-no-table-search])'):[]).forEach((table,index)=>{
  if(table.closest('.report-sheet, .print-report, .no-table-search, .settings-shell')) return;
  const toolbar=document.createElement('div');toolbar.className='table-tools search-unified-inline';
  const wrap=document.createElement('div');wrap.className='search-input-wrap';
  const icon=document.createElement('i');icon.setAttribute('data-lucide','search');icon.setAttribute('aria-hidden','true');
  const label=document.createElement('label');label.className='sr-only';label.textContent='Filter this table';
  const input=document.createElement('input');input.type='search';input.placeholder='Filter table by name, ID, queue, or status...';input.id=`table-search-${index}`;label.htmlFor=input.id;
  wrap.append(icon,label,input);
  const count=document.createElement('span');count.className='table-search-count status-pill pill-compact';count.setAttribute('role','status');count.hidden=true;
  toolbar.append(wrap,count);table.parentElement.before(toolbar);
  window.lucide?.createIcons?.();
  const rows=Array.from(table.tBodies[0]?.rows||[]);
  input.oninput=()=>{const q=input.value.normalize('NFKC').toLocaleLowerCase().trim();const words=q.split(/\s+/).filter(Boolean);let n=0; rows.forEach(row=>{const text=row.textContent.normalize('NFKC').toLocaleLowerCase();row.hidden=!words.every(w=>text.includes(w));if(!row.hidden)n++;});count.hidden=!q;count.textContent=q?`${n} row${n===1?'':'s'}`:'';};
 });
 if(!matchMedia('(prefers-reduced-motion: reduce)').matches){
  const observer=new IntersectionObserver(entries=>entries.forEach(e=>{if(e.isIntersecting){e.target.classList.add('bloom-visible');observer.unobserve(e.target);}}),{threshold:.08});
  document.querySelectorAll('.main-content > .grid > .panel,.main-content .metric-card,.avatar-picker').forEach(e=>{e.classList.add('bloom-reveal');observer.observe(e);});
 }
})();
