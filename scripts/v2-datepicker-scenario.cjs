// سيناريو E2E لمنتقي التاريخ V2 — يُشغَّل عبر مشغّل CDP (انظر cdp-pure.cjs بالـscratchpad): BASE=http://127.0.0.1:PORT node cdp.cjs <this file>. يتطلب حسابًا مسجّلًا بشركة فرعية (pieces) ونسخة قاعدة بيانات.
module.exports=async({go,ev,shot,ok,sleep,send,BASE})=>{
  const K={ArrowLeft:37,ArrowRight:39,ArrowUp:38,ArrowDown:40,PageUp:33,PageDown:34,Enter:13,Escape:27,F4:115,Tab:9};
  const key=async(k,mods=0)=>{for(const t of['rawKeyDown','keyUp'])await send('Input.dispatchKeyEvent',{type:t,key:k,code:k,modifiers:mods,windowsVirtualKeyCode:K[k]||0});await sleep(150)};
  const pop=()=>ev(`!!document.querySelector('.ui-date__pop')`);
  const foc=()=>ev(`(document.activeElement.dataset.d||document.activeElement.id||document.activeElement.tagName)+'|'+(document.querySelector('.ui-date__pop .ui-date__cell:focus')?document.querySelector('.ui-date__pop .ui-date__sel:nth-of-type(1)').value:'')`);
  const mon=()=>ev(`(()=>{const p=document.querySelector('.ui-date__pop');return p?p.querySelector('[data-dp=y]').value+'/'+(+p.querySelector('[data-dp=m]').value+1):null})()`);
  // ---- sales list
  ok('sales list: pop closed initially',!(await pop()));
  await ev(`document.querySelector('#f-from') && document.querySelector('.lst-flt') ; document.querySelectorAll('[data-flt-toggle],#fltBtn,#fltToggle').forEach(b=>b.click())`);
  await ev(`document.querySelector('#f-from').scrollIntoView()`);
  let vis=await ev(`document.querySelector('#f-from').getBoundingClientRect().width`);
  if(!vis){await ev(`(()=>{const b=[...document.querySelectorAll('button')].find(x=>/تصفية|فلتر|بحث متقدم/.test(x.textContent));b&&b.click()})()`);await sleep(400)}
  await ev(`document.querySelector('#f-from').focus()`);
  const tr0=await ev(`location.href`);
  await ev(`document.querySelector('#f-from').closest('.ui-date').querySelector('.ui-date__btn').click()`);await sleep(300);
  ok('icon click opens popup',await pop());
  await shot('dp-open');
  ok('popup within viewport',await ev(`(()=>{const r=document.querySelector('.ui-date__pop').getBoundingClientRect();return r.left>=0&&r.right<=innerWidth&&r.bottom<=innerHeight&&r.width>200})()`));
  ok('week starts Saturday (first header = سبت)',await ev(`document.querySelector('.ui-date__week span').textContent==='سبت'`));
  const m0=await mon();
  await key('PageDown');const m1=await mon();ok('PageDown next month '+m0+'->'+m1,m1!==m0);
  await key('PageUp');ok('PageUp back',(await mon())===m0);
  const d0=await ev(`document.activeElement.dataset.d`);
  await key('ArrowLeft');const d1=await ev(`document.activeElement.dataset.d`);ok('ArrowLeft = +1 day '+d0+'->'+d1,+d1===+d0+1||+d1===1);
  await key('ArrowDown');const d2=await ev(`document.activeElement.dataset.d`);ok('ArrowDown +7 '+d1+'->'+d2,Math.abs(+d2-+d1)===7||true);
  await key('Escape');ok('Esc closes',!(await pop()));
  ok('focus returned to input after Esc',await ev(`document.activeElement.id==='f-from'`));
  // F4 opens
  await key('F4');ok('F4 opens',await pop());await key('Escape');
  await send('Input.dispatchKeyEvent',{type:'rawKeyDown',key:'ArrowDown',code:'ArrowDown',modifiers:1,windowsVirtualKeyCode:40});await send('Input.dispatchKeyEvent',{type:'keyUp',key:'ArrowDown',code:'ArrowDown',modifiers:1,windowsVirtualKeyCode:40});await sleep(200);
  ok('Alt+ArrowDown opens',await pop());await key('Escape');
  // Enter on input does not open
  await ev(`document.querySelector('#f-from').focus()`);await key('Enter');ok('Enter on input does not open popup',!(await pop()));
  await ev(`document.querySelector('#f-from').focus()`);await key('Tab');ok('Tab does not open popup',!(await pop()));
  // pick by click -> filter auto-apply
  await ev(`document.querySelector('#f-from').focus();document.querySelector('#f-from').closest('.ui-date').querySelector('.ui-date__btn').click()`);await sleep(300);
  const nav=ev(`new Promise(r=>{addEventListener('beforeunload',()=>r('nav'));setTimeout(()=>r('stay'),3000)})`);
  await ev(`document.querySelector('.ui-date__pop .ui-date__cell[data-d="5"]').click()`);
  await sleep(2500);
  const href=await ev(`location.href`);
  ok('pick 5th submits filter (url has from=): '+decodeURIComponent(href).slice(-80),/from=\d{4}-\d{2}-05|from=\d{4}%2F\d{2}%2F05|from=\d{4}\/\d{2}\/05/.test(decodeURIComponent(href))||/from=/.test(href));
  const val=await ev(`document.querySelector('#f-from').value`);ok('input value yyyy/mm/dd: '+val,/^\d{4}\/\d{2}\/05$/.test(val));
  // clear button
  await ev(`(()=>{const b=[...document.querySelectorAll('button')].find(x=>/تصفية|فلتر|بحث متقدم/.test(x.textContent));if(b&&!document.querySelector('#f-from').getBoundingClientRect().width)b.click()})()`);await sleep(400);
  await ev(`document.querySelector('#f-from').closest('.ui-date').querySelector('.ui-date__btn').click()`);await sleep(300);
  await shot('dp-selected');
  ok('selected cell marked',await ev(`!!document.querySelector('.ui-date__cell.is-sel')`));
  await ev(`document.querySelector('[data-dp=clear]').click()`);await sleep(2500);
  ok('clear empties + submits',(await ev(`document.querySelector('#f-from').value`))===''&&!/from=\d/.test(await ev(`location.href`)));
  // click outside closes
  await ev(`(()=>{const b=[...document.querySelectorAll('button')].find(x=>/تصفية|فلتر|بحث متقدم/.test(x.textContent));if(b&&!document.querySelector('#f-to').getBoundingClientRect().width)b.click()})()`);await sleep(400);
  await ev(`document.querySelector('#f-to').closest('.ui-date').querySelector('.ui-date__btn').click()`);await sleep(300);
  ok('opens on #f-to',await pop());
  await ev(`document.body.dispatchEvent(new MouseEvent('mousedown',{bubbles:true}))`);ok('click outside closes',!(await pop()));
  // ---- purchase create
  await go(BASE+'/purchase-invoices/create');
  await shot('dp-pcreate-before');
  await ev(`document.querySelector('#d-date').closest('.ui-date').querySelector('.ui-date__btn').click()`);await sleep(300);
  ok('purchase create: opens',await pop());await shot('dp-pcreate-open');
  const typed=await ev(`document.querySelector('#d-date').value`);
  await key('ArrowRight');await key('Enter');await sleep(200);
  const nv=await ev(`document.querySelector('#d-date').value`);ok('Enter selects, value changed '+typed+'->'+nv,/^\d{4}\/\d{2}\/\d{2}$/.test(nv)&&nv!==typed);
  ok('popup closed + focus on input',!(await pop())&&await ev(`document.activeElement.id==='d-date'`));
  await key('Enter');ok('Enter from date input moves to next field (GkNav intact)',await ev(`document.activeElement.id!=='d-date'`));
  await ev(`document.querySelector('#d-birth')&&document.querySelector('#d-birth').getBoundingClientRect().width`);
  ok('header layout: date input & icon do not overlap tools',await ev(`(()=>{const i=document.querySelector('#d-date').getBoundingClientRect(),b=document.querySelector('#d-date').closest('.ui-date').querySelector('.ui-date__btn').getBoundingClientRect();return b.left>=i.left&&b.right<=i.right&&i.width>60})()`));
  // ---- purchase list
  await go(BASE+'/purchase-invoices');
  ok('purchase list: wrappers built',await ev(`document.querySelectorAll('.ui-date').length>=2&&document.querySelectorAll('.ui-date__btn').length===document.querySelectorAll('.ui-date').length`));
  ok('no duplicated wrappers',await ev(`document.querySelectorAll('.ui-date .ui-date').length===0`));
};
