(()=>{
	const ed=document.querySelector('.nn-editor');if(!ed)return;
	const data=JSON.parse(ed.querySelector('.nn-data').textContent),form=ed.closest('form');
	const el=(t,a={},kids=[])=>{const e=document.createElement(t);for(const k in a)k==='text'?e.textContent=a[k]:e.setAttribute(k,a[k]);e.append(...kids);return e};
	const sel=(name,label,opts,val)=>{const s=el('select',{name,'aria-label':label},Object.entries(opts).map(([v,t])=>el('option',{value:v,text:t})));s.value=val;return s};
	const num=(name,label,val)=>el('input',{type:'number',step:'0.05',min:'0',name,value:val,'aria-label':label});
	let uid=0;
	const rooms=()=>[...ed.querySelectorAll('[data-kind=rooms] tbody tr')].map(r=>[r.dataset.k,r.querySelector('input').value||'Unnamed room']);
	const row=(kind,v)=>{const k=uid++,tr=el('tr',{'data-k':k}),n=i=>`nn_plan[${kind}][${kind==='rooms'?k:'w'+k}][${i}]`;
		const cells=kind==='rooms'?[el('input',{type:'text',name:n(0),value:v[0],'aria-label':'Name'}),sel(n(1),'Kind',data.kinds,v[1]),num(n(2),'From left',v[2]),num(n(3),'From top',v[3]),num(n(4),'Width',v[4]),num(n(5),'Depth',v[5])]
			:[el('select',{name:n(0),'data-room':v[0],'aria-label':'Room'}),sel(n(1),'Wall',data.walls,v[1]),num(n(2),'Distance',v[2]),num(n(3),'Width',v[3])];
		const rm=el('button',{type:'button',class:'button-link-delete',text:'Remove'});rm.onclick=()=>{tr.remove();refresh()};
		tr.append(...cells.map(c=>el('td',{},[c])),el('td',{},[rm]));return tr};
	const names=()=>{const r=rooms();ed.querySelectorAll('select[data-room]').forEach(s=>{const v=s.value||s.dataset.room;s.replaceChildren(...r.map(([k,t])=>el('option',{value:k,text:t})));if(r.some(([k])=>k===String(v)))s.value=v})};
	for(const kind of['rooms','win']){const t=ed.querySelector(`[data-kind=${kind}]`),b=t.tBodies[0];data[kind].forEach(v=>b.append(row(kind,v)));
		const add=el('button',{type:'button',class:'button',text:kind==='rooms'?'Add a room':'Add a window'});add.onclick=()=>{b.append(row(kind,kind==='rooms'?['','living',0,0,4,4]:[rooms()[0]?.[0]??0,'S',1,1.5]));refresh()};t.after(add)}
	let timer,seq=0;
	const refresh=()=>{names();clearTimeout(timer);timer=setTimeout(async()=>{const me=++seq,f=new FormData();for(const[k,v]of new FormData(form))if(k.startsWith('nn_plan'))f.append(k,v);
		f.append('action','nn_preview');f.append('_ajax_nonce',form.nn_nonce.value);f.append('at',ed.querySelector('.nn-at').value);f.append('month',ed.querySelector('.nn-month').value);
		const r=await fetch(ed.dataset.ajax,{method:'POST',body:f}).then(r=>r.json()).catch(()=>null);
		if(r&&r.success&&me===seq){ed.querySelector('.nn-preview__plan').innerHTML=r.data.svg;ed.querySelector('output').textContent=r.data.clock}},250)};
	names();ed.addEventListener('input',refresh);
})();
