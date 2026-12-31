(() => {
 'use strict';
 const flags = window.c2bDisplay || [];
 if(flags.includes('reset')) window.addEventListener('click', event=>{
   const button=event.target.closest?.('.et_pb_post_filter__item-control-reset');
   const form=button?.closest('form.et_pb_post_filter__form[data-target-loop]');
   if(!form || !form.querySelector('.c2b_event_month_filter,.c2b_event_year_filter')) return;
   const key=form.dataset.targetLoop;
   if(!/^loop-[a-zA-Z0-9_-]+$/.test(key))return;
   const url=new URL(location.href);
   const expanded=[...document.querySelectorAll('.c2b-load')].some(b=>
     b.nextElementSibling?.matches('.c2b_more') &&
     b.closest('.et_pb_section')?.querySelector('[data-loop-item][data-loop-key="'+key+'"]'));
   if(!url.searchParams.has(key) && !expanded)return;
   for(const name of [...url.searchParams.keys()]){
     if(name===key || name==='loop_filter-'+key || name.startsWith('loop_filter-'+key+'['))url.searchParams.delete(name);
   }
   event.preventDefault();
   event.stopImmediatePropagation();
   form.reset();
   if(url.href===location.href)location.reload();
   else location.assign(url.href);
 },true);
 const lang = document.documentElement.lang || 'fr';
 const [more,loading] = ({nl:['Meer evenementen tonen','Laden…'],en:['Show more events','Loading…']})[lang.slice(0,2)] || ['Afficher les événements suivants','Chargement…'];
 const fmt = new Intl.DateTimeFormat(lang,{month:'long'});
 const failed = new WeakSet();
 function labels() {
   if(flags.includes('months')) document.querySelectorAll('.c2b_event_month_filter select option').forEach(o=>{
     const v=o.value;
     if(!/^(0[1-9]|1[0-2])$/.test(v)) return;
     const m=fmt.format(new Date(2020,+v-1,1)), label=m[0].toLocaleUpperCase(lang)+m.slice(1);
     if(o.textContent!==label){o.value=v;o.textContent=label;}
   });
   if(flags.includes('years')) document.querySelectorAll('.c2b_event_year_filter select').forEach(s=>{
     const a=[...s.options].filter(o=>/^\d{4}$/.test(o.value));
     if(!a.some((o,i)=>i && +o.value>+a[i-1].value)) return;
     const v=s.value;
     a.sort((x,y)=>y.value-x.value).forEach(o=>s.append(o));
     s.value=v;
   });
 }
 function link(nav,key,page,base){
   for(const a of nav.querySelectorAll('a[href]')){
     const u=new URL(a.getAttribute('href'),base);
     if(u.origin!==location.origin || u.searchParams.get(key)!==String(page)) continue;
     // Divi may omit the language directory (/fr/), which would cause a redirect.
     u.pathname=location.pathname;
     return u;
   }
 }
 const signature = root=>JSON.stringify([...root.querySelectorAll('.et_pb_post_filter__form input,.et_pb_post_filter__form select')].map(e=>[e.value,e.checked]));
 function setup(nav){
   if(failed.has(nav)||nav.previousElementSibling?.classList.contains('c2b-load')) return;
   const root=nav.closest('.et_pb_section')||document;
   const first=root.querySelector('[data-loop-item][data-loop-key]');
   if(!first)return;
   const key=first.dataset.loopKey;
   const selector='[data-loop-item][data-loop-key="'+CSS.escape(key)+'"]';
   const page=Number(new URL(location.href).searchParams.get(key)||1);
   let n=page+1, url=link(nav,key,n,location.href);
   if(!url)return;
   const b=document.createElement('button');
   b.type='button'; b.className='et_pb_button c2b-load'; b.textContent=more;
   nav.before(b);
   const old=nav.style.display;
   nav.style.display='none';
   const reset=()=>{nav.style.display=old;b.remove();};
   const stamp=signature(root);
   const filters=()=>[...document.querySelectorAll('.et_pb_post_filter__form select,.et_pb_post_filter__form input[type=text],.et_pb_post_filter__form input[type=search]')].map(e=>e.value.trim()).filter(Boolean);
   const preserves=u=>filters().every(v=>[...u.searchParams].some(([k,x])=>k!==key && x===v));
   b.onclick=async()=>{
     if(b.disabled)return;
     b.disabled=true;b.textContent=loading;
     const controller=new AbortController(), timer=setTimeout(()=>controller.abort(),15000);
     try{
       if(!preserves(url)||stamp!==signature(root))throw Error();
       const response=await fetch(url,{signal:controller.signal,credentials:'same-origin',redirect:'error'});
       if(!response.ok)throw Error();
       const doc=new DOMParser().parseFromString(await response.text(),'text/html');
       const rows=[...doc.querySelectorAll(selector)];
       const live=[...root.querySelectorAll(selector)];
       if(!first.isConnected||!nav.isConnected||!b.isConnected||stamp!==signature(root)||!rows.length)throw Error();
       const href=r=>r.querySelector('a.et_pb_button[href]')?.getAttribute('href');
       const known=new Set(live.map(href).filter(Boolean));
       if(rows.some(r=>known.has(href(r))))throw Error();
       const nextNav=doc.querySelector('.c2b_more');
       if(!nextNav)throw Error();
       const next=link(nextNav,key,n+1,url);
       rows.forEach((r,i)=>{
         r.dataset.loopItem=String(live.length+i);
         r.querySelectorAll('script').forEach(s=>s.remove());
         if(r.matches('.et_clickable')&&href(r)){
           const open=e=>{if(e.target.closest('a,button,input,select'))return;
             const a=r.querySelector('a.et_pb_button[href]');if(a)a.click();};
           r.addEventListener('click',open);
           r.addEventListener('keydown',e=>{if(e.key==='Enter'&&e.target===r)open(e);});
         }
       });
       live.at(-1).after(...rows);
       url=next;n++;
       b.textContent=more;b.disabled=false;
       rows[0].tabIndex=-1;rows[0].focus({preventScroll:true});
       if(!url)b.style.display='none';
     }catch{failed.add(nav);reset();}
     finally{clearTimeout(timer);}
   };
   const observer=new MutationObserver(()=>{
     if(!first.isConnected||!nav.isConnected||!b.isConnected){
       observer.disconnect();reset();schedule();
     }
   });
   observer.observe(root,{childList:true,subtree:true});
 }
 let pending=false;
 function schedule(){
   if(pending)return;
   pending=true;
   requestAnimationFrame(()=>{
     pending=false;labels();
     if(flags.includes('more'))document.querySelectorAll('.c2b_more').forEach(setup);
   });
 }
 new MutationObserver(schedule).observe(document.body,{childList:true,subtree:true});
 schedule();
})();
