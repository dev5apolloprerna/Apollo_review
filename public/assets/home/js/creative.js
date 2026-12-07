/* v8: decorative injections removed (replaced by markup + v8.js). Keeps FAQ single-open accordion. */
(()=>{
const qa=(s,p=document)=>[...p.querySelectorAll(s)];
const reduced=matchMedia('(prefers-reduced-motion: reduce)').matches;
qa('.faq details').forEach(d=>d.addEventListener('toggle',()=>{if(d.open){qa('.faq details').forEach(o=>{if(o!==d)o.open=false});const p=d.querySelector('p');if(!reduced&&p)p.animate([{opacity:0,transform:'translateY(-8px)'},{opacity:1,transform:'none'}],{duration:300});}}));
})();
