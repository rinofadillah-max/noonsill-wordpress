/* The sums of inc/sun.php, for the browser. nnSun = {lat, m: {1: [declination, solar noon], …}} */
window.NN=(()=>{
	const R=Math.PI/180,IN={N:[0,1],S:[0,-1],W:[1,0],E:[-1,0]};
	const sun=(t,m)=>{const [d0,noon]=nnSun.m[m],d=d0*R,f=nnSun.lat*R,h=(t-noon)*15*R;
		return[Math.asin(Math.sin(f)*Math.sin(d)+Math.cos(f)*Math.cos(d)*Math.cos(h)),Math.atan2(Math.sin(h),Math.cos(h)*Math.sin(f)-Math.tan(d)*Math.cos(f))+Math.PI]};
	const seg=(r,w,o,l)=>{const[,,x,y,W,H]=r;if(w==='N'||w==='S'){const v=y+(w==='S'?H:0);return[x+o,v,x+o+l,v]}const v=x+(w==='E'?W:0);return[v,y+o,v,y+o+l]};
	const clip=(p,b)=>{for(const[i,v,g]of[[0,b[0],1],[0,b[2],-1],[1,b[1],1],[1,b[3],-1]]){const o=[],n=p.length;for(let k=0;k<n;k++){const a=p[(k+n-1)%n],c=p[k],A=(a[i]-v)*g>=0,B=(c[i]-v)*g>=0;
		if(A!==B){const t=(v-a[i])/(c[i]-a[i]);o.push([a[0]+t*(c[0]-a[0]),a[1]+t*(c[1]-a[1])])}if(B)o.push(c)}p=o;if(!p.length)break}return p};
	const area=p=>Math.abs(p.reduce((s,c,k)=>{const a=p[(k+p.length-1)%p.length];return s+a[0]*c[1]-c[0]*a[1]},0))/2;
	const patches=(pl,t,m)=>{let[al,az]=sun(t,m);if(al<3*R)return[];az-=pl.rot*R;const vx=-Math.sin(az),vy=Math.cos(az),T=1/Math.tan(al),a=.5*T,b=2.2*T,out=[];
		for(const[i,w,o,l]of pl.win){if(vx*IN[w][0]+vy*IN[w][1]<.12)continue;const r=pl.rooms[i],[x0,y0,x1,y1]=seg(r,w,o,l);
			const p=clip([[x0+vx*a,y0+vy*a],[x1+vx*a,y1+vy*a],[x1+vx*b,y1+vy*b],[x0+vx*b,y0+vy*b]],[r[2]+.05,r[3]+.05,r[2]+r[4]-.05,r[3]+r[5]-.05]);
			if(p.length>2&&area(p)>.25)out.push([i,p])}return out};
	const lit=(pl,t,m)=>[...new Set(patches(pl,t,m).map(p=>p[0]))].sort((a,b)=>a-b);
	const spans=(pl,rooms,m)=>{const out=[];let on=null;for(let q=36;q<=121;q++){const l=q<=120&&lit(pl,q/6,m).some(i=>rooms.includes(i));if(l&&on===null)on=q/6;else if(!l&&on!==null){out.push([on,(q-1)/6]);on=null}}return out};
	const clock=t=>{const m=Math.round(t*60),h=Math.floor(m/60);return(h+11)%12+1+':'+String(m%60).padStart(2,'0')+(m<720?' am':' pm')};
	const path=ps=>ps.map(([,p])=>'M'+p.map(q=>q[0].toFixed(3)+' '+q[1].toFixed(3)).join('L')+'Z').join('');
	const list=a=>a.length<2?a.join(''):a.slice(0,-1).join(', ')+' and '+a[a.length-1];
	return{sun,patches,lit,spans,clock,path,list};
})();
