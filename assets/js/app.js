// Confirm dialogs: <form data-confirm="Are you sure?">
document.addEventListener('submit', function (ev) {
  var msg = ev.target.getAttribute && ev.target.getAttribute('data-confirm');
  if (msg && !confirm(msg)) ev.preventDefault();
});

// Show/Hide password: <button type="button" data-toggle-pw="inputId">
document.addEventListener('click', function (ev) {
  var btn = ev.target.closest ? ev.target.closest('[data-toggle-pw]') : null;
  if (!btn) return;
  var input = document.getElementById(btn.getAttribute('data-toggle-pw'));
  if (!input) return;
  var show = input.type === 'password';
  input.type = show ? 'text' : 'password';
  btn.classList.toggle('on', show);
});

// Duplicate check before upload: hash the file in the browser (SHA-256) and ask the server.
document.addEventListener('change', async function (ev) {
  var inp = ev.target;
  if (!inp.hasAttribute || !inp.hasAttribute('data-dupcheck') || !inp.files.length) return;
  var box = document.getElementById('dup-msg');
  if (!box || !window.crypto || !crypto.subtle) return;   // needs https or localhost; server still checks on upload
  box.className = ''; box.textContent = 'Checking for duplicates...';
  try {
    var buf = await inp.files[0].arrayBuffer();
    var hash = Array.from(new Uint8Array(await crypto.subtle.digest('SHA-256', buf)))
      .map(function (b) { return b.toString(16).padStart(2, '0'); }).join('');
    var base = document.body.getAttribute('data-base') || '';
    var r = await fetch(base + '/api/check_duplicate.php?hash=' + hash, { credentials: 'same-origin' });
    var j = await r.json();
    if (j.duplicate) {
      box.className = 'alert warning';
      box.textContent = j.ref_no ? 'This exact file already exists: ' + j.ref_no + ' - ' + j.title : 'This exact file already exists in the system.';
    } else { box.className = 'alert success'; box.textContent = 'No duplicate found.'; }
  } catch (e) { box.className = ''; box.textContent = ''; }
});