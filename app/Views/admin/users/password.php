<section class="content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-md-8 col-lg-5">
        <div class="card">
          <div class="card-body">
            <h4 class="card-title mb-3">Cambiar contraseña</h4>
            <div class="mb-3">
              <label class="form-label" for="clave">Nueva contraseña</label>
              <input type="password" id="clave" class="form-control" minlength="6" autocomplete="new-password">
            </div>
            <div class="mb-3">
              <label class="form-label" for="confirmacion">Confirmar contraseña</label>
              <input type="password" id="confirmacion" class="form-control" minlength="6" autocomplete="new-password">
            </div>
            <div id="passMensaje" class="small mb-3" role="alert" aria-live="polite"></div>
            <button type="button" id="btnCambiarPass" class="btn btn-dark w-100" onclick="changePass()">Guardar cambios</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
  async function changePass() {
    const clave = document.getElementById('clave').value;
    const confirmacion = document.getElementById('confirmacion').value;
    const mensaje = document.getElementById('passMensaje');
    const boton = document.getElementById('btnCambiarPass');

    const mostrar = (texto, ok) => {
      mensaje.textContent = texto;
      mensaje.className = 'small mb-3 ' + (ok ? 'text-success' : 'text-danger');
    };

    if (clave.length < 6) return mostrar('La contraseña debe tener al menos 6 caracteres.', false);
    if (clave !== confirmacion) return mostrar('Las contraseñas no coinciden.', false);

    const datos = new FormData();
    datos.set('clave', clave);
    datos.set('confirmacion', confirmacion);

    boton.disabled = true;
    try {
      const respuesta = await fetch('/panel/password/upd', { method: 'POST', body: datos, credentials: 'same-origin' });
      const r = await respuesta.json();
      mostrar(r.message_text || 'Ocurrió un error, intenta de nuevo.', Number(r.status) === 1);
      if (Number(r.status) === 1) {
        document.getElementById('clave').value = '';
        document.getElementById('confirmacion').value = '';
      }
    } catch (e) {
      mostrar('Ocurrió un error, intenta de nuevo.', false);
    } finally {
      boton.disabled = false;
    }
  }
</script>
