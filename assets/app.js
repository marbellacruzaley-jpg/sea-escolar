// Confirmaciones con ventana propia y validación de formularios
(function () {
  const html = '<div class="modal fade" id="mConfirm" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-body p-4"><h2 class="h5 mb-2">Confirmar</h2><p class="mb-0" id="mConfirmTxt"></p></div><div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button type="button" class="btn btn-danger" id="mConfirmOk">Sí, continuar</button></div></div></div></div>';
  document.body.insertAdjacentHTML('beforeend', html);
  const modalEl = document.getElementById('mConfirm');
  let pendiente = null;
  document.addEventListener('submit', function (e) {
    const f = e.target;
    if (f.dataset.confirm && !f.dataset.ok) {
      e.preventDefault();
      pendiente = f;
      document.getElementById('mConfirmTxt').textContent = f.dataset.confirm;
      bootstrap.Modal.getOrCreateInstance(modalEl).show();
      return;
    }
    if (f.classList.contains('needs-check') && !f.checkValidity()) {
      e.preventDefault();
      f.classList.add('was-validated');
      const bad = f.querySelector(':invalid');
      if (bad) bad.focus();
    }
  }, true);
  document.getElementById('mConfirmOk').addEventListener('click', function () {
    if (!pendiente) return;
    pendiente.dataset.ok = '1';
    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
    pendiente.requestSubmit ? pendiente.requestSubmit() : pendiente.submit();
  });
  // Marcar / desmarcar todos (asistencia)
  document.querySelectorAll('[data-check-all]').forEach(function (b) {
    b.addEventListener('click', function () {
      const on = b.dataset.state !== '1';
      document.querySelectorAll(b.dataset.checkAll).forEach(function (c) { c.checked = on; });
      b.dataset.state = on ? '1' : '0';
      b.textContent = on ? 'Desmarcar todos' : 'Marcar todos';
    });
  });
})();
