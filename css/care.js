const format = input => {
  const value = input.value;
  const output = input.nextElementSibling;
  if (!output || !output.classList.contains('formatted')) return;
  const date = new Date(input.type === 'date' ? value+'T12:00:00' : '2000-01-01T'+value);
  output.textContent = isNaN(date) ? '' : date.toLocaleString('en-GB',input.type === 'date' ?
    {weekday:'short',day:'numeric',month:'long',year:'numeric'} :
    {hour:'numeric',minute:'2-digit',hour12:true});
  input.classList.toggle('has-format', !!output.textContent);
};
document.querySelectorAll('input[type=date],input[type=time]').forEach(input => {
  format(input);
  input.addEventListener('input',()=>format(input));
  input.addEventListener('click',()=>{try{input.showPicker?.()}catch{}});
});
document.addEventListener('click',e=>document.querySelectorAll('details[open]').forEach(el=>{
  if (!el.contains(e.target) && el.querySelector('.pop')) el.open=false;
}));
document.addEventListener('keydown',e=>{if(e.key==='Escape')document.querySelectorAll('details[open]').forEach(el=>{if(el.querySelector('.pop')){el.open=false;el.querySelector('summary').focus();}})});
document.querySelectorAll('form[data-confirm]').forEach(f=>f.addEventListener('submit',e=>{if(!confirm(f.dataset.confirm))e.preventDefault();}));
document.getElementById('print')?.addEventListener('click',()=>window.print());
