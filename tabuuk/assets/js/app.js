// Telefoonka xaraf laguma qori karo, magacana tiro
const blocked = { phone: /[^0-9+]|(?!^)\+/g, name: /[^\p{L}' \-]/gu };
document.addEventListener('input', e => {
  const rule = blocked[e.target.dataset.only];
  if (rule && rule.test(e.target.value)) e.target.value = e.target.value.replace(rule, '');
});
// Xaqiiji ka hor tirtirid, daabac, "mark all present", iyo session-ka oo nool inta aad wax qorayso
document.addEventListener('submit', e => { const m = e.target.dataset.confirm; if (m && !confirm(m)) e.preventDefault(); });
document.addEventListener('click', e => {
  if (e.target.closest('[data-print]')) window.print();
  const all = e.target.closest('[data-all]');
  if (all) document.querySelectorAll(`input[type=radio][value="${all.dataset.all}"]`).forEach(r => r.checked = true);
});
if (document.body.classList.contains('app')) {
  let last = 0;
  ['input', 'click'].forEach(ev => document.addEventListener(ev, () => {
    if (Date.now() - last > 60000) { last = Date.now(); fetch('index.php?page=ping'); }
  }));
}
