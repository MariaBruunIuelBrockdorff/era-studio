{
  // Preview only: the form sends nothing. On WordPress it becomes a WPForms form that mails info@erastudio.dk.
  const f = document.getElementById('projektform');
  if (f) {
    f.addEventListener('submit', e => {
      e.preventDefault();
      if (!f.reportValidity()) return;
      const box = document.createElement('div');
      box.className = 'ok full';
      box.textContent = 'Tak. Dette er et udkast, så formularen sender ikke noget endnu. På den rigtige side går forespørgslen direkte til info@erastudio.dk.';
      f.replaceChildren(box);
      box.scrollIntoView({block: 'center'});
    });
  }
}
