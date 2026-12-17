document.querySelectorAll('form').forEach(f=>f.addEventListener('submit',e=>{
  if(f.dataset.confirm&&!confirm(f.dataset.confirm)){e.preventDefault();return}
  if(f.method==='post')f.querySelectorAll('button').forEach(b=>b.disabled=true);
}));
const grain=document.getElementById('grain'),qty=document.getElementById('qty');
if(grain){const check=()=>{const s=grain.selectedOptions[0].dataset.stock;
  qty.setCustomValidity(s!==undefined&&+qty.value>+s?'Insufficient stock. Available: '+s+' kg':'')};
  grain.onchange=qty.oninput=check;}
const p=document.getElementById('print');if(p)p.onclick=()=>print();
window.addEventListener('load',()=>document.querySelectorAll('canvas').forEach(c=>{
  if(window.Chart)new Chart(c,{type:'bar',data:{labels:JSON.parse(c.dataset.labels),datasets:JSON.parse(c.dataset.sets)}});
}));
