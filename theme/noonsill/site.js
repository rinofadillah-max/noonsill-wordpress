(()=>{
	const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>[...r.querySelectorAll(s)];
	document.documentElement.classList.add('js');

	// Menu on small screens
	const tg=$('.nn-toggle');
	if(tg){const set=o=>{tg.setAttribute('aria-expanded',o);tg.textContent=o?'Close':'Menu'};
		tg.onclick=()=>set(tg.getAttribute('aria-expanded')!=='true');
		addEventListener('keydown',e=>{if(e.key==='Escape'&&tg.getAttribute('aria-expanded')==='true'){set(false);tg.focus()}})}

	if(!window.NN||!window.nnSun)return;
	const MONTH=['','January','February','March','April','May','June','July','August','September','October','November','December'];
	const COUNT=['No','One','Two','Three','Four','Five','Six','Seven','Eight','Nine','Ten','Eleven','Twelve'];
	const ROOM={kitchen:['in the kitchen','kitchen'],living:['in the living room','living room'],bed:['in a bedroom','bedroom'],study:['in the study','study'],any:['','kitchen']};
	const KINDS=['kitchen','living','dining','bed','study','bath','hall'];
	const plans=new Map(),plan=svg=>{if(!plans.has(svg))plans.set(svg,JSON.parse(svg.dataset.plan));return plans.get(svg)};
	const first=s=>s.charAt(0).toUpperCase()+s.slice(1);
	const names=(pl,l)=>NN.list([...new Set([...l].sort((a,b)=>KINDS.indexOf(pl.rooms[a][1])-KINDS.indexOf(pl.rooms[b][1])||a-b).map(i=>pl.rooms[i][0].toLowerCase()))]);
	const sunin=(pl,t,m)=>{const l=NN.lit(pl,t,m);return l.length?'Sun in the '+names(pl,l):'No direct sun inside'};
	const pct=t=>(t-6)/14*100+'%';
	const bar=(el,spans)=>{$$('i',el).forEach(i=>i.remove());spans.forEach(([a,z])=>{const i=document.createElement('i');i.style.left=pct(a);i.style.width=(z-a)/14*100+'%';el.prepend(i)})};
	const draw=(svg,name,t,m)=>{const pl=plan(svg);$('.s',svg).setAttribute('d',NN.path(NN.patches(pl,t,m)));svg.setAttribute('aria-label',`Floor plan of ${name} at ${NN.clock(t)} in ${MONTH[m]}. ${sunin(pl,t,m)}.`)};
	const hex=c=>[1,3,5].map(i=>parseInt(c.slice(i,i+2),16));
	const bars=$$('.nn-day a');
	const sky=t=>{if(!bars.length)return;const f=i=>hex(getComputedStyle(bars[Math.min(13,Math.max(0,i))]).getPropertyValue('--c').trim()),a=f(Math.floor(t)-6),b=f(Math.floor(t)-5),q=t%1;
		const c='#'+a.map((v,i)=>Math.round(v+(b[i]-v)*q).toString(16).padStart(2,'0')).join('');document.body.style.setProperty('--sky',c);$('meta[name=theme-color]')?.setAttribute('content',c)};
	const mark=t=>bars.forEach(a=>+a.dataset.at===Math.floor(t)?a.setAttribute('aria-current','true'):a.removeAttribute('aria-current'));

	// Search: the front page and the list of homes
	const form=$('#nn-ask'),cards=$$('.nn-results .nn-card');
	if(form){
		const el=n=>form.elements[n],val=n=>el(n)?el(n).value:'';
		const hero=$('[data-hero]');
		let first_=true;
		const go=()=>{
			const room=val('room'),t=+val('at'),m=+val('month'),price=+val('price')||0,deal=val('deal')||(price?(price>=1e4?'sale':'rent'):''),beds=+val('beds')||0,area=val('area');
			let n=0;
			cards.forEach(c=>{const svg=$('.nn-plan',c),pl=plan(svg),kind=room==='any'?'kitchen':room,of=pl.rooms.flatMap((r,i)=>r[1]===kind?[i]:[]);
				const ok=(!deal||c.dataset.deal===deal)&&(!beds||+c.dataset.beds>=beds)&&(!area||c.dataset.area===area)&&(!price||+c.dataset.price<=price)&&(room==='any'||NN.lit(pl,t,m).some(i=>of.includes(i)));
				c.hidden=!ok;if(!ok)return;n++;draw(svg,c.dataset.name,t,m);
				const s=NN.spans(pl,of,m),b=$('.nn-bar',c);bar(b,s);$('b',b).style.left=pct(t);
				const x=[...s].sort((a,b)=>(b[1]-b[0])-(a[1]-a[0]))[0];$('.nn-card__sun p',c).textContent=x?`${first(ROOM[kind][1])} sun ${NN.clock(x[0])} to ${NN.clock(x[1])}`:`No direct sun in the ${ROOM[kind][1]}`;
				const a=$('h3 a',c),u=new URL(a.href);u.searchParams.set('at',t);u.searchParams.set('month',m);a.href=u});
			const h=$('[data-title]');
			if(h)h.textContent=room==='any'?(n?`${COUNT[n]??n} home${n===1?'':'s'} at ${NN.clock(t)}`:'Nothing fits these filters'):NN.sun(t,m)[0]<3*Math.PI/180?`The sun isn’t up at ${NN.clock(t)} in ${MONTH[m]}`:`${COUNT[n]??n} home${n===1?'':'s'} with sun ${ROOM[room][0]} at ${NN.clock(t)}`;
			const none=$('.nn-none');if(none)none.hidden=n>0;
			$('button:not([form])',form).textContent=n?`Show ${n} home${n===1?'':'s'}`:'Show the homes';
			if(hero){const svg=$('.nn-plan',hero);draw(svg,hero.dataset.name,t,m);$('[data-cap]',hero).textContent=`${hero.dataset.name} at ${NN.clock(t)}. ${sunin(plan(svg),t,m)}.`}
			mark(t);sky(t);
			if(!first_){const u=new URL(location);for(const k of['room','at','month','deal','price','beds','area']){const v=val(k);v?u.searchParams.set(k,v):u.searchParams.delete(k)}history.replaceState(null,'',u)}
			first_=false};
		form.addEventListener('change',go);
		$$('[form=nn-ask]').forEach(s=>s.addEventListener('change',go));
		form.addEventListener('submit',e=>{if(!cards.length)return;e.preventDefault();$('#homes').scrollIntoView({behavior:matchMedia('(prefers-reduced-motion:reduce)').matches?'auto':'smooth'})});
		bars.forEach(a=>a.addEventListener('click',e=>{if(e.metaKey||e.ctrlKey||e.shiftKey)return;e.preventDefault();el('at').value=a.dataset.at;go()}));
		if(cards.length)go();
	}

	// One home
	const one=$('[data-home]');
	if(one){
		const svg=$('.nn-one__plan .nn-plan'),pl=plan(svg),name=$('h1',one).textContent,mo=$('[data-month]'),play=$('[data-play]');
		let t=+(new URLSearchParams(location.search).get('at'))||8,raf=0;if(!(t>=6&&t<20))t=8;
		const live=$('.nn-live');
		const show=()=>{const m=+mo.value;draw(svg,name,t,m);$('[data-clock]').textContent=NN.clock(t);$('[data-sunin]').textContent=sunin(pl,t,m);mark(t);sky(t)};
		const months=()=>{const m=+mo.value;$('[data-monthname]').textContent=MONTH[m];$$('.nn-measure [data-room]').forEach(r=>{const s=NN.spans(pl,[+r.dataset.room],m);bar($('.nn-bar',r),s);$('[data-hours]',r).textContent=s.length?s.map(x=>NN.clock(x[0])+' to '+NN.clock(x[1])).join(', '):'No direct sun'})};
		const stop=()=>{cancelAnimationFrame(raf);raf=0;play.textContent='Play the day';live.setAttribute('aria-live','polite');t=Math.round(t*2)/2;if(t>=20)t=19;show()};
		mo.addEventListener('change',()=>{months();show()});
		bars.forEach(a=>a.addEventListener('click',e=>{if(e.metaKey||e.ctrlKey||e.shiftKey)return;e.preventDefault();if(raf)stop();t=+a.dataset.at;show()}));
		$('[data-names]').addEventListener('change',e=>svg.classList.toggle('nn-plan--names',e.target.checked));
		play.addEventListener('click',()=>{if(raf){stop();return}play.textContent='Stop';live.setAttribute('aria-live','off');let last=0,shown=-1;t=6;
			const step=now=>{if(last)t+=(now-last)/900;last=now;if(t>=19.9){t=19;stop();return}const q=Math.round(t*12)/12;if(q!==shown){const k=t;t=shown=q;show();t=k}raf=requestAnimationFrame(step)};raf=requestAnimationFrame(step)});
		months();show();
		const f=$('.nn-form');
		if(f){const busy=JSON.parse(f.dataset.busy),day=$('#nn-date');
			const slots=()=>{const m=+day.value.slice(5,7);$$('.nn-slot',f).forEach(l=>{const r=$('input',l),h=+r.value,dark=NN.sun(h,m)[0]<=3*Math.PI/180,gone=dark||busy[day.value].includes(h),lt=NN.lit(pl,h,m);l.hidden=dark;r.disabled=gone;if(gone)r.checked=false;
				$('[data-lit]',l).textContent=lt.length?first(names(pl,lt)):'No direct sun';$('[data-state]',l).textContent=gone?'Taken':''})};
			day.addEventListener('change',slots)}
		const d=$('.nn-done');if(d&&location.hash==='#viewing')d.focus();
		const er=$('.nn-form [aria-invalid]');if(er)er.focus();
	}
})();
