// node scripts/png-probe.cjs <a.png> <b.png> — يطبع لون عيّنات ويقارن شريط الأعلى (0-36) والكل
const fs=require('fs'),zlib=require('zlib');
function dec(f){const b=fs.readFileSync(f);let p=8,W,H,ct,idat=[];while(p<b.length){const l=b.readUInt32BE(p),t=b.toString('ascii',p+4,p+8),d=b.slice(p+8,p+8+l);if(t==='IHDR'){W=d.readUInt32BE(0);H=d.readUInt32BE(4);ct=d[9]}if(t==='IDAT')idat.push(d);p+=12+l}
const bpp=ct===6?4:3,raw=zlib.inflateSync(Buffer.concat(idat)),st=W*bpp,out=Buffer.alloc(W*H*4);let prev=Buffer.alloc(st);
for(let y=0;y<H;y++){const ft=raw[y*(st+1)],line=Buffer.from(raw.slice(y*(st+1)+1,(y+1)*(st+1)));for(let x=0;x<st;x++){const a=x>=bpp?line[x-bpp]:0,u=prev[x],c=x>=bpp?prev[x-bpp]:0;let v=line[x];if(ft===1)v+=a;else if(ft===2)v+=u;else if(ft===3)v+=(a+u)>>1;else if(ft===4){const pp=a+u-c,pa=Math.abs(pp-a),pb=Math.abs(pp-u),pc=Math.abs(pp-c);v+=(pa<=pb&&pa<=pc)?a:(pb<=pc?u:c)}line[x]=v&255}
for(let x=0;x<W;x++){out[(y*W+x)*4]=line[x*bpp];out[(y*W+x)*4+1]=line[x*bpp+1];out[(y*W+x)*4+2]=line[x*bpp+2];out[(y*W+x)*4+3]=255}prev=line}return{W,H,d:out}}
const A=dec(process.argv[2]),B=dec(process.argv[3]);
const px=(I,x,y)=>{const i=(y*I.W+x)*4;return [I.d[i],I.d[i+1],I.d[i+2]].join(',')};
for(const [x,y] of [[5,5],[600,20],[600,45],[600,700],[600,740],[20,760]])console.log('pt',x,y,'A',px(A,x,y),'B',px(B,x,y));
function band(n,y0,y1,x0,x1){let c=0,t=0;for(let y=y0;y<y1;y++)for(let x=x0;x<x1;x++){const i=(y*A.W+x)*4;t++;if(Math.abs(A.d[i]-B.d[i])+Math.abs(A.d[i+1]-B.d[i+1])+Math.abs(A.d[i+2]-B.d[i+2])>12)c++}console.log(n.padEnd(22),c,'/',t,(c*100/t).toFixed(2)+'%')}
band('top bar 0-36',0,36,0,A.W);band('status 746-768',746,A.H,0,A.W);band('all',0,A.H,0,A.W);
if(process.argv[4]){const [y0,y1,x0,x1]=process.argv[4].split(',').map(Number);band('custom '+process.argv[4],y0,y1,x0,x1)}
