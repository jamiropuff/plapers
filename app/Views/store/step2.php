<?php
$nombreUsuario = trim(
  (string) session()->get('Nombres') . ' ' .
    (string) session()->get('Paterno') . ' ' .
    (string) session()->get('Materno')
);
$direcciones = $direcciones ?? [];
$facturaciones = $facturaciones ?? [];
$direccionSeleccionada = (int) ($direccionSeleccionada ?? 0);
$facturacionSeleccionada = (int) ($facturacionSeleccionada ?? 0);
$direccionActiva = null;
$facturacionActiva = null;
foreach ($direcciones as $d) if ((int)($d->id_direccion ?? 0) === $direccionSeleccionada) $direccionActiva = $d;
foreach ($facturaciones as $f) if ((int)($f->id_facturacion ?? 0) === $facturacionSeleccionada) $facturacionActiva = $f;
$valor = static fn($obj, $key) => (string)($obj->{$key} ?? '');
?>
<section class="cart-page pt-130 pb-130 checkout-direcciones">
  <div class="container">
    <h2 class="checkout-title text-white">Por favor llena los siguientes datos antes de continuar</h2>
    <?php if (session()->getFlashdata('checkout_address_error')): ?>
      <div class="alert alert-danger" role="alert"><?= esc(session()->getFlashdata('checkout_address_error')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('checkout_address_success')): ?>
      <div class="alert alert-success" role="status"><?= esc(session()->getFlashdata('checkout_address_success')) ?></div>
    <?php endif; ?>

    <form action="<?= base_url('carrito/paso2/domicilios') ?>" method="post" enctype="multipart/form-data" id="formCheckoutDirecciones">
      <?= csrf_field() ?>
      <input type="hidden" name="id_direccion" id="id_direccion" value="<?= $direccionSeleccionada ?>">
      <input type="hidden" name="id_facturacion" id="id_facturacion" value="<?= $facturacionSeleccionada ?>">
      <input type="hidden" name="nueva_direccion" id="nueva_direccion" value="0">
      <input type="hidden" name="nueva_facturacion" id="nueva_facturacion" value="0">
      <input type="hidden" name="requiere_envio" id="requiere_envio" value="0">

      <input type="hidden" name="productos" id="productos_checkout">
      <input type="hidden" name="id_tipo_envio" id="id_tipo_envio">
      <input type="hidden" name="id_tipo_pago" id="id_tipo_pago">
      <input type="hidden" name="requiere_factura_hidden" id="requiere_factura_hidden">

      <section class="checkout-section" id="seccionEntrega" style="display:none">
        <h4>Dirección de envío</h4>
        <div class="checkout-subtitle">Direcciones registradas:</div>
        <div class="address-cards" id="tarjetasEntrega">
          <button type="button" class="address-card address-new" data-new-address="entrega">Nueva dirección</button>
          <?php foreach ($direcciones as $d):
            $texto = trim($valor($d, 'calle') . ' ' . $valor($d, 'numero') . ($valor($d, 'interior') ? ' Int. ' . $valor($d, 'interior') : '') . ', ' . $valor($d, 'colonia') . ', ' . $valor($d, 'municipio') . ', ' . $valor($d, 'estado') . ', C.P. ' . $valor($d, 'codigo_postal'));
            $data = ['id_direccion' => $valor($d, 'id_direccion'), 'recibe' => $valor($d, 'recibe'), 'calle' => $valor($d, 'calle'), 'numero' => $valor($d, 'numero'), 'interior' => $valor($d, 'interior'), 'telefono' => $valor($d, 'telefono'), 'colonia' => $valor($d, 'colonia'), 'municipio' => $valor($d, 'municipio'), 'estado' => $valor($d, 'estado'), 'codigo_postal' => $valor($d, 'codigo_postal'), 'referencia' => $valor($d, 'referencia'), 'notas_adicionales' => $valor($d, 'notas_adicionales'), 'pais' => $valor($d, 'pais')];
          ?>
            <button type="button" class="address-card <?= $direccionSeleccionada === (int)$valor($d, 'id_direccion') ? 'selected' : '' ?>" data-address="<?= esc(json_encode($data, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), 'attr') ?>">
              <strong><?= esc($valor($d, 'recibe')) ?></strong><span><?= esc($texto) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
        <?php if (!$direcciones): ?><p class="checkout-note">Aún no tienes domicilios guardados. Completa el formulario para registrar uno.</p><?php endif; ?>

        <div class="checkout-form-grid" id="formEntrega">
          <?php
          $camposEntrega = [
            'recibe'            => 'Nombre completo para el envío',
            'calle'             => 'Calle',
            'numero'            => 'Número',
            'interior'          => 'Interior',
            'telefono'          => 'Teléfono',
            'colonia'           => 'Colonia',
            'municipio'         => 'Municipio',
            'estado'            => 'Estado',
            'codigo_postal'     => 'Código Postal',
            'referencia'        => 'Referencia',
            'notas_adicionales' => 'Notas adicionales',
            'pais'              => 'País'
          ];

          foreach ($camposEntrega as $campo => $label):
          ?>
            <div class="checkout-field <?= in_array($campo, ['numero', 'interior', 'telefono']) ? 'small-field' : '' ?>">
              <label for="entrega_<?= esc($campo) ?>" class="form-label">
                <?= esc($label) ?>
              </label>

              <?php if ($campo === 'recibe'): ?>

                <input
                  class="form-control"
                  type="text"
                  id="nombre_completo"
                  value="<?= esc($nombreUsuario) ?>"
                  readonly
                  disabled>

                <input
                  class="form-control"
                  type="hidden"
                  id="entrega_recibe"
                  name="entrega_recibe"
                  value="<?= esc($nombreUsuario) ?>">

              <?php endif; ?>

              <?php if ($campo === 'estado' || $campo === 'pais'): ?>

                <select
                  class="form-select no-nice-select"
                  id="entrega_<?= esc($campo) ?>"
                  name="entrega_<?= esc($campo) ?>"
                  required
                  <?= $direccionActiva ? 'disabled' : '' ?>>
                  <option value="">
                    Selecciona una opción
                  </option>
                </select>

              <?php else: ?>

                <?php if ($campo !== 'recibe'): ?>
                  <input
                    class="form-control"
                    type="text"
                    id="entrega_<?= esc($campo) ?>"
                    name="entrega_<?= esc($campo) ?>"
                    placeholder="<?= esc($label) ?>"
                    value="<?= esc($valor($direccionActiva, $campo)) ?>"
                    <?= $campo === 'recibe' ? 'required' : '' ?>
                    <?= $direccionActiva ? 'disabled' : '' ?>>
                <?php endif; ?>

              <?php endif; ?>
            </div>
          <?php endforeach; ?>

        </div>
        <div class="checkout-actions"><a href="<?= base_url('mis-direcciones') ?>">Administrar domicilios de entrega</a></div>
      </section>

      <section class="checkout-section checkout-billing">
        <h4>Facturación</h4>
        <label class="invoice-toggle" for="requiere_factura">
          <input type="checkbox" id="requiere_factura" name="requiere_factura" value="1" <?= $facturacionSeleccionada ? 'checked' : '' ?>> Requiero factura de mi compra
        </label>
        <div id="seccionFacturacion" class="<?= $facturacionSeleccionada ? '' : 'd-none' ?>">
          <div class="checkout-subtitle">Domicilios fiscales registrados:</div>
          <div class="address-cards" id="tarjetasFacturacion">
            <button type="button" class="address-card address-new" data-new-address="fiscal">Nueva dirección fiscal</button>
            <?php foreach ($facturaciones as $f):
              $titular = (int)($f->tipo_persona ?? 1) === 2 ? $valor($f, 'razon_social') : trim($valor($f, 'nombres') . ' ' . $valor($f, 'paterno') . ' ' . $valor($f, 'materno'));
              $texto = 'RFC ' . $valor($f, 'rfc') . ' · C.P. ' . $valor($f, 'codigo_postal');
              $data = [
                'id_facturacion' => $valor($f, 'id_facturacion'),
                'tipo_persona' => $valor($f, 'tipo_persona'),
                'nombres' => $valor($f, 'nombres'),
                'paterno' => $valor($f, 'paterno'),
                'materno' => $valor($f, 'materno'),
                'razon_social' => $valor($f, 'razon_social'),
                'rfc' => $valor($f, 'rfc'),
                'curp' => $valor($f, 'curp'),
                'calle' => $valor($f, 'calle'),
                'numero' => $valor($f, 'numero'),
                'interior' => $valor($f, 'interior'),
                'colonia' => $valor($f, 'colonia'),
                'municipio' => $valor($f, 'municipio'),
                'estado' => $valor($f, 'estado'),
                'codigo_postal' => $valor($f, 'codigo_postal'),
                'pais' => $valor($f, 'pais'),
                'uso_cfdi' => $valor($f, 'uso')
              ];
            ?>
              <button type="button" class="address-card <?= $facturacionSeleccionada === (int)$valor($f, 'id_facturacion') ? 'selected' : '' ?>" data-billing="<?= esc(json_encode($data, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), 'attr') ?>">
                <strong><?= esc($titular) ?></strong><span><?= esc($texto) ?></span>
              </button>
            <?php endforeach; ?>
          </div>
          <div class="checkout-form-grid" id="formFacturacion">
            <div class="checkout-field">
              <label for="fiscal_tipo_persona" class="form-label">Tipo de persona</label>
              <select class="form-select no-nice-select" id="fiscal_tipo_persona" name="fiscal_tipo_persona" <?= $facturacionActiva ? 'disabled' : '' ?>>
                <option value="1" <?= (int)$valor($facturacionActiva, 'tipo_persona') !== 2 ? 'selected' : '' ?>>Persona física</option>
                <option value="2" <?= (int)$valor($facturacionActiva, 'tipo_persona') === 2 ? 'selected' : '' ?>>Persona moral</option>
              </select>
            </div>
            <?php $camposFiscal = [
              'nombres' => 'Nombre / nombres',
              'paterno' => 'Apellido paterno',
              'materno' => 'Apellido materno',
              'razon_social' => 'Razón social',
              'rfc' => 'RFC',
              'curp' => 'CURP',
              'calle' => 'Calle',
              'numero' => 'Número',
              'interior' => 'Interior',
              'colonia' => 'Colonia',
              'municipio' => 'Alcaldía / Municipio',
              'estado' => 'Estado',
              'codigo_postal' => 'Código Postal',
              'pais' => 'País',
              'uso_cfdi' => 'Uso de CFDI'
            ];
            foreach ($camposFiscal as $campo => $label): ?>
              <div class="checkout-field" data-fiscal-field="<?= esc($campo) ?>">
                <label for="fiscal_<?= esc($campo) ?>" class="form-label"><?= esc($label) ?></label>

                <?php if (in_array($campo, ['estado', 'pais', 'uso_cfdi'], true)): ?>

                  <select
                    class="form-select no-nice-select"
                    id="fiscal_<?= esc($campo) ?>"
                    name="fiscal_<?= esc($campo) ?>"
                    <?= $facturacionActiva ? 'disabled' : '' ?>
                    required>
                    <option value="">Selecciona una opción</option>
                  </select>

                <?php else: ?>

                  <input
                    class="form-control"
                    type="text"
                    id="fiscal_<?= esc($campo) ?>"
                    name="fiscal_<?= esc($campo) ?>"
                    placeholder="<?= esc($label) ?>"
                    value="<?= esc($valor($facturacionActiva, $campo)) ?>"
                    <?= $facturacionActiva ? 'disabled' : '' ?>>

                <?php endif; ?>

              </div>
            <?php endforeach; ?>
            <div class="checkout-field">
              <label for="fiscal_constancia" class="form-label">Constancia de Situación Fiscal <small>(PDF o imagen, máx. 5 MB)</small></label>
              <input type="file" id="fiscal_constancia" name="fiscal_constancia" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
            </div>
          </div>
          <div class="checkout-actions"><a href="<?= base_url('domicilio-fiscal') ?>">Administrar domicilios fiscales</a></div>
        </div>
      </section>

      <div class="checkout-submit">
        <button type="submit" class="btn btn-primary">Siguiente paso</button>
        <a href="<?= base_url('carrito') ?>" class="btn btn-outline-secondary">Regresar al carrito</a>
      </div>
    </form>
  </div>
</section>

<style>
  .checkout-direcciones {
    color: inherit
  }

  .checkout-title {
    text-align: center;
    font-size: 1.35rem;
    font-weight: 400;
    margin: 0 auto 28px;
    padding-bottom: 20px;
    border-bottom: 1px solid #e7e7e7;
    color: var(--bs-body-color, #27364b)
  }

  .checkout-section {
    padding: 12px 0 26px;
    border-bottom: 1px solid #e8e8e8;
    margin-bottom: 20px
  }

  .checkout-section h4 {
    font-size: 1.05rem;
    font-weight: 500;
    margin-bottom: 12px;
    color: inherit
  }

  .checkout-subtitle {
    font-size: .9rem;
    margin-bottom: 10px;
    text-decoration: underline
  }

  .address-cards {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 24px
  }

  .address-card {
    min-height: 68px;
    border: 1px solid transparent;
    border-radius: 4px;
    background: #383535;
    color: #ffffff;
    padding: 12px 14px;
    text-align: center;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    cursor: pointer;
    font: inherit;
    font-size: .8rem
  }

  .address-card span {
    font-size: .68rem;
    line-height: 1.5;
    overflow-wrap: anywhere
  }

  .address-card strong {
    font-size: .8rem;
    font-weight: 500
  }

  .address-card.selected {
    border: 2px solid #ef393e;
    background: #5c5a5a;
    color: #ffffff
  }

  .address-card.address-new {
    background: #ef393e;
    color: white;
    font-weight: 700
  }

  .checkout-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px 20px
  }

  .checkout-field {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 5px
  }

  .checkout-field label {
    font-size: .75rem;
    color: #8b95a5
  }

  .checkout-field input,
  .checkout-field select {
    width: 100%;
    min-height: 36px;
    border: 1px solid #eee;
    border-radius: 4px;
    padding: 7px 12px;
    font-size: .8rem;
    background: #fff;
    color: #495467
  }

  .checkout-field input:disabled,
  .checkout-field select:disabled {
    background: #eee;
    color: #737b88;
    opacity: 1
  }

  .checkout-field input[type=file] {
    padding: 5px
  }

  .checkout-note {
    font-size: .8rem;
    color: #a66b00
  }

  .checkout-actions {
    margin-top: 12px;
    font-size: .8rem
  }

  .checkout-actions a {
    color: #ef393e;
    text-decoration: underline
  }

  .invoice-toggle {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: .8rem;
    margin: 8px 0 18px
  }

  .invoice-toggle input {
    width: 16px;
    height: 16px;
    accent-color: #ef393e
  }

  .checkout-submit {
    display: flex;
    gap: 10px;
    flex-wrap: wrap
  }

  .checkout-submit .btn {
    border-radius: 2px;
    font-size: .8rem;
    padding: 10px 18px
  }

  .checkout-billing {
    border-bottom: 0
  }

  /* Evitar que el formulario recorte los elementos */
  .checkout-direcciones,
  .checkout-direcciones .container,
  .checkout-direcciones .checkout-section,
  .checkout-direcciones .checkout-form-grid,
  .checkout-direcciones .checkout-field {
    overflow: visible !important;
  }

  /* Dar prioridad visual al campo seleccionado */
  .checkout-field:focus-within {
    position: relative;
    z-index: 1000;
  }

  .checkout-field select:focus {
    position: relative;
    z-index: 1001;
  }

  @media(max-width:767px) {
    .address-cards {
      grid-template-columns: 1fr
    }

    .checkout-form-grid {
      grid-template-columns: 1fr;
      gap: 13px
    }

    .checkout-title {
      font-size: 1.1rem
    }

    .checkout-section {
      padding-bottom: 20px
    }
  }
</style>
<script>
  (() => {

    const NOMBRE_USUARIO = <?= json_encode($nombreUsuario ?? '') ?>;
    const selectEstado = document.getElementById('entrega_estado');
    const selectPais = document.getElementById('entrega_pais');

    const selectFiscalEstado = document.getElementById('fiscal_estado');
    const selectFiscalPais = document.getElementById('fiscal_pais');
    const selectFiscalUsoCFDI = document.getElementById('fiscal_uso_cfdi');


    let estadosCatalogo = [];
    let paisesCatalogo = [];
    let usosCFDI = [];

    function actualizarEstadoCampos() {
      // console.log('actualizarEstadoCampos');

      const requiereEnvio = obtenerTipoEnvio() === 'true' ||
        obtenerTipoEnvio() === '1';

      const requiereFactura = document.getElementById(
        'requiere_factura'
      ).checked;

      const entrega = document.getElementById('seccionEntrega');
      const facturacion = document.getElementById('seccionFacturacion');

      // ENTREGA
      entrega.querySelectorAll('input, select, textarea').forEach(campo => {

        // El nombre visible nunca debe ser editable.
        if (campo.id === 'nombre_completo') {
          campo.readOnly = true;
          campo.disabled = true;
          campo.required = false;
          return;
        }

        // El campo oculto siempre debe enviarse al servidor.
        if (campo.id === 'entrega_recibe') {
          campo.disabled = false;
          campo.required = false;
          return;
        }

        if (!requiereEnvio) {
          campo.disabled = true;
          campo.required = false;
        } else {
          campo.disabled = idEntrega.value !== '0';
          campo.required = [
            'entrega_estado',
            'entrega_pais'
          ].includes(campo.id);
        }
      });


      // FACTURACIÓN
      facturacion.querySelectorAll('input, select, textarea').forEach(campo => {
        if (!requiereFactura) {
          campo.disabled = true;
          campo.required = false;
        } else if (campo.id === 'fiscal_constancia') {
          // La constancia se adjunta a la orden, aun con un domicilio fiscal registrado.
          campo.disabled = false;
          campo.required = false;
        } else {
          campo.disabled = idFiscal.value !== '0';
          campo.required = [
            'fiscal_estado',
            'fiscal_pais',
            'fiscal_uso_cfdi'
          ].includes(campo.id);
        }
      });
    }


    async function cargarCatalogosEntrega() {
      // console.log('cargarCatalogosEntrega');

      try {
        const respuesta = await fetch('<?= base_url('catalogos') ?>');

        if (!respuesta.ok) {
          throw new Error('No fue posible consultar los catálogos.');
        }

        const catalogos = await respuesta.json();

        estadosCatalogo = catalogos.estados || [];
        paisesCatalogo = catalogos.paises || [];
        usosCFDI = catalogos.usocfdi || [];

        // Selectores de entrega
        llenarSelect(
          selectEstado,
          estadosCatalogo,
          'id_estado',
          'nombre_estado',
          direccionInicial.estado
        );

        llenarSelect(
          selectPais,
          paisesCatalogo,
          'id_pais',
          'nombre_pais',
          direccionInicial.pais
        );

        // Selectores fiscales
        llenarSelect(
          selectFiscalEstado,
          estadosCatalogo,
          'id_estado',
          'nombre_estado',
          <?= json_encode($valor($facturacionActiva, 'estado')) ?>
        );

        llenarSelect(
          selectFiscalPais,
          paisesCatalogo,
          'id_pais',
          'nombre_pais',
          <?= json_encode($valor($facturacionActiva, 'pais')) ?>
        );

        llenarSelect(
          selectFiscalUsoCFDI,
          usosCFDI,
          'id_uso',
          'nombre_uso',
          <?= json_encode($valor($facturacionActiva, 'uso')) ?>
        );

      } catch (error) {
        console.error('Error cargando catálogos:', error);
      }
    }


    const direccionInicial = {
      estado: <?= json_encode($valor($direccionActiva, 'estado')) ?>,
      pais: <?= json_encode($valor($direccionActiva, 'pais')) ?>
    };

    const catalogosListos = cargarCatalogosEntrega();





    const form = document.getElementById('formCheckoutDirecciones');
    if (!form) return;
    const idEntrega = document.getElementById('id_direccion');
    const idFiscal = document.getElementById('id_facturacion');
    const nuevaEntrega = document.getElementById('nueva_direccion');
    const nuevaFiscal = document.getElementById('nueva_facturacion');
    const seccionFiscal = document.getElementById('seccionFacturacion');
    const requiereFactura = document.getElementById('requiere_factura');
    const seccionEntrega = document.getElementById('seccionEntrega');
    const CHECKOUT_DRAFT_KEY = 'checkoutPaso2Draft';

    // Leer las opciones elegidas en el carrito (paso 1).
    function obtenerBorrador() {
      try {
        return JSON.parse(localStorage.getItem(CHECKOUT_DRAFT_KEY) || '{}') || {};
      } catch (error) {
        return {};
      }
    }

    // El usuario siempre debe elegir tipo de envío y método de pago.
    function opcionesCompletas() {
      const borrador = obtenerBorrador();
      const envioValido = ['true', 'false'].includes(String(borrador.tipo_envio));
      const pagoValido = ['PAYPAL', 'DEPOSITO'].includes(String(borrador.metodo_pago));
      return envioValido && pagoValido;
    }

    function pedirOpciones() {
      if (typeof Swal === 'undefined') {
        alert('Selecciona tu Tipo de envío y tu Método de pago en el carrito para continuar.');
        window.location.href = '<?= base_url('carrito') ?>';
        return;
      }

      Swal.fire({
        icon: 'warning',
        title: 'Faltan datos de tu compra',
        text: 'Selecciona tu Tipo de envío y tu Método de pago en el carrito para continuar.',
        confirmButtonText: 'Ir al carrito',
        confirmButtonColor: '#ef393e',
        allowOutsideClick: false
      }).then(() => {
        window.location.href = '<?= base_url('carrito') ?>';
      });
    }

    // SweetAlert se carga en el footer: esperar a que el documento termine.
    document.addEventListener('DOMContentLoaded', () => {
      if (!opcionesCompletas()) {
        pedirOpciones();
      }
    });

    // Recuperar el tipo de envío guardado en el paso 1.
    function obtenerTipoEnvio() {
      // console.log('obtenerTipoEnvio');

      try {
        const borrador = JSON.parse(localStorage.getItem(CHECKOUT_DRAFT_KEY) || '{}');
        if (borrador.tipo_envio !== undefined && borrador.tipo_envio !== null) {
          return String(borrador.tipo_envio).toLowerCase();
        }
      } catch (error) {
        console.warn('No se pudo leer checkoutPaso2Draft:', error);
      }
      return String(sessionStorage.getItem('tipo_envio') || '').toLowerCase();
    }

    function actualizarVisibilidadEntrega() {
      // console.log('actualizarVisibilidadEntrega');

      const tipoEnvio = obtenerTipoEnvio();
      const requiereEnvio = tipoEnvio === 'true' || tipoEnvio === '1';

      seccionEntrega.style.display = requiereEnvio ? '' : 'none';

      actualizarEstadoCampos();
    }

    actualizarVisibilidadEntrega();

    function llenar(prefix, data, campos, idKey) {
      // console.log('llenar');
      // console.log("data: ", data);

      campos.forEach(campo => {
        const input = document.getElementById(prefix + campo);
        if (!input) return;
        // console.log("campo: ", campo);
        if (['estado', 'pais', 'uso_cfdi'].includes(campo)) {
          input.value = data?.[campo] != null ?
            String(data[campo]) :
            '';
        } else if (campo === 'recibe' && !data) {
          input.value = NOMBRE_USUARIO;
        } else {
          input.value = data?.[campo] ?? '';
        }

        // El nombre visible nunca debe habilitarse.
        // console.log("campos: ", campos);
        // console.log("data: ", data);
        if (campo === 'recibe') {
          // console.log("entro a campo recibe ");
          input.disabled = false;
          return;
        }

        input.disabled = !!data;


        if (campo === 'tipo_persona') input.value = data?.[campo] || '1';
      });

      var nombreCompleto = document.getElementById('nombre_completo');

      if (nombreCompleto) {
        nombreCompleto.readOnly = true;
        nombreCompleto.disabled = true;
      }

      if (idKey === 'entrega') {
        idEntrega.value = data?.id_direccion || '0';
        nuevaEntrega.value = data ? '0' : '1';
        document.querySelectorAll('#tarjetasEntrega .address-card').forEach(b => b.classList.toggle('selected', !!data && b.dataset.address && JSON.parse(b.dataset.address).id_direccion == data.id_direccion));
      } else {
        idFiscal.value = data?.id_facturacion || '0';
        nuevaFiscal.value = data ? '0' : '1';
        document.querySelectorAll('#tarjetasFacturacion .address-card').forEach(b => b.classList.toggle('selected', !!data && b.dataset.billing && JSON.parse(b.dataset.billing).id_facturacion == data.id_facturacion));
      }


      actualizarEstadoCampos();
    }

    const camposEntrega = [
      'recibe',
      'calle',
      'numero',
      'interior',
      'telefono',
      'colonia',
      'municipio',
      'estado',
      'codigo_postal',
      'referencia',
      'notas_adicionales',
      'pais'
    ];
    const camposFiscal = [
      'nombres',
      'paterno',
      'materno',
      'razon_social',
      'rfc',
      'curp',
      'calle',
      'numero',
      'interior',
      'colonia',
      'municipio',
      'estado',
      'codigo_postal',
      'pais',
      'uso_cfdi'
    ];
    document.querySelectorAll('[data-address]').forEach(btn => {
      btn.addEventListener('click', async () => {
        await catalogosListos;

        const data = JSON.parse(btn.dataset.address);

        llenar(
          'entrega_',
          data,
          camposEntrega,
          'entrega'
        );
      });
    });

    document.querySelectorAll('[data-billing]').forEach(btn =>
      btn.addEventListener('click', async () => {
        await catalogosListos;

        const data = JSON.parse(btn.dataset.billing);

        llenar(
          'fiscal_',
          data,
          ['tipo_persona', ...camposFiscal],
          'fiscal'
        );

        document.getElementById('fiscal_tipo_persona').value =
          data.tipo_persona || '1';

        actualizarTipoPersona();
      })
    );

    document.querySelectorAll('[data-new-address]').forEach(btn => {
      btn.addEventListener('click', async () => {
        await catalogosListos;

        const tipo = btn.dataset.newAddress;

        if (tipo === 'entrega') {
          llenar(
            'entrega_',
            null,
            camposEntrega,
            'entrega'
          );
        } else {
          llenar(
            'fiscal_',
            null,
            ['tipo_persona', ...camposFiscal],
            'fiscal'
          );

          actualizarTipoPersona();
        }
      });
    });


    function llenarSelect(select, opciones, campoId, campoTexto, valorSeleccionado = '') {
      // console.log('llenarSelect');

      if (!select) return;

      select.innerHTML = '<option value="">Selecciona una opción</option>';

      opciones.forEach(item => {
        const opcion = document.createElement('option');
        opcion.value = String(item[campoId]);
        opcion.textContent = item[campoTexto];
        select.appendChild(opcion);
      });

      select.value = valorSeleccionado != null ?
        String(valorSeleccionado) :
        '';
    }



    requiereFactura.addEventListener('change', () => {
      seccionFiscal.classList.toggle('d-none', !requiereFactura.checked);

      if (!requiereFactura.checked) {
        idFiscal.value = '0';
        nuevaFiscal.value = '0';
      }

      actualizarEstadoCampos();
    });

    function actualizarTipoPersona() {
      // console.log('actualizarTipoPersona');

      const moral = document.getElementById('fiscal_tipo_persona').value === '2';
      document.querySelector('[data-fiscal-field="razon_social"]').classList.toggle('d-none', !moral);
      ['nombres', 'paterno', 'materno', 'curp'].forEach(c => document.querySelector(`[data-fiscal-field="${c}"]`)?.classList.toggle('d-none', moral));
    }

    document.getElementById('fiscal_tipo_persona').addEventListener('change', actualizarTipoPersona);
    actualizarTipoPersona();
    actualizarEstadoCampos();

    form.addEventListener('submit', event => {

      if (!opcionesCompletas()) {
        event.preventDefault();
        pedirOpciones();
        return;
      }

      // Validar la constancia (opcional): PDF o imagen, máximo 5 MB.
      const constancia = document.getElementById('fiscal_constancia');
      const archivoConstancia = constancia && !constancia.disabled ? constancia.files[0] : null;
      if (archivoConstancia) {
        const extension = archivoConstancia.name.split('.').pop().toLowerCase();
        if (!['pdf', 'jpg', 'jpeg', 'png'].includes(extension) || archivoConstancia.size > 5 * 1024 * 1024) {
          event.preventDefault();
          Swal.fire({
            icon: 'warning',
            title: 'Constancia no válida',
            text: 'La constancia debe ser PDF, JPG o PNG y pesar máximo 5 MB.',
            confirmButtonText: 'Aceptar',
            confirmButtonColor: '#ef393e'
          });
          return;
        }
      }

      const productos = JSON.parse(
        localStorage.getItem('Carrito') || '[]'
      );

      const carritoBackend = productos.map(producto => ({
        id_producto: producto.id_producto,
        cantidad: producto.cantidad,
        personalizacion: producto.personalizacion,
        imagen_personalizada: producto.imagen_personalizada || null
      }));

      document.getElementById('productos_checkout').value =
        JSON.stringify(carritoBackend);

      const tipoEnvio = obtenerTipoEnvio();
      const requiereEnvio = tipoEnvio === 'true';

      const requiereFactura =
        document.getElementById('requiere_factura').checked;

      document.getElementById('requiere_envio').value =
        requiereEnvio ? '1' : '0';

      // Validar domicilio de entrega

      // Validar domicilio de entrega
      if (requiereEnvio) {

        // Si no hay domicilio registrado seleccionado,
        // comprobar que los campos de una nueva dirección estén completos.
        if (Number(idEntrega.value) === 0) {

          const camposEntrega = [{
              id: 'entrega_recibe',
              nombre: 'Nombre completo'
            },
            {
              id: 'entrega_calle',
              nombre: 'Calle'
            },
            {
              id: 'entrega_numero',
              nombre: 'Número'
            },
            {
              id: 'entrega_telefono',
              nombre: 'Teléfono'
            },
            {
              id: 'entrega_colonia',
              nombre: 'Colonia'
            },
            {
              id: 'entrega_municipio',
              nombre: 'Municipio'
            },
            {
              id: 'entrega_estado',
              nombre: 'Estado'
            },
            {
              id: 'entrega_codigo_postal',
              nombre: 'Código Postal'
            },
            {
              id: 'entrega_pais',
              nombre: 'País'
            }
          ];

          const pendientes = [];

          camposEntrega.forEach(campo => {
            const elemento = document.getElementById(campo.id);
            const valor = elemento?.value?.trim() || '';

            if (!valor || valor === '0') {
              pendientes.push(campo.nombre);
            }
          });

          if (pendientes.length > 0) {
            event.preventDefault();

            Swal.fire({
              icon: 'warning',
              title: 'Domicilio incompleto',
              html: `
                    <p>Por favor completa los siguientes campos:</p>
                    <ul style="text-align:left;">
                        ${pendientes.map(campo => `<li>${campo}</li>`).join('')}
                    </ul>
                `,
              confirmButtonText: 'Aceptar',
              confirmButtonColor: '#ef393e'
            });

            return;
          }

          // Los campos están completos: es una dirección nueva.
          nuevaEntrega.value = '1';

        } else {

          // Se seleccionó un domicilio previamente registrado.
          nuevaEntrega.value = '0';
        }

      } else {

        // Recoger en oficina: no necesita domicilio.
        idEntrega.value = '0';
        nuevaEntrega.value = '0';
      }



      // ==========================================
      // VALIDAR DOMICILIO FISCAL
      // ==========================================

      if (requiereFactura) {

        if (Number(idFiscal.value) === 0) {

          const tipoPersona = document.getElementById('fiscal_tipo_persona').value;
          const camposFiscalObligatorios = [{
              id: 'fiscal_rfc',
              nombre: 'RFC'
            },
            {
              id: 'fiscal_calle',
              nombre: 'Calle'
            },
            {
              id: 'fiscal_numero',
              nombre: 'Número'
            },
            {
              id: 'fiscal_colonia',
              nombre: 'Colonia'
            },
            {
              id: 'fiscal_municipio',
              nombre: 'Municipio'
            },
            {
              id: 'fiscal_estado',
              nombre: 'Estado'
            },
            {
              id: 'fiscal_codigo_postal',
              nombre: 'Código Postal'
            },
            {
              id: 'fiscal_pais',
              nombre: 'País'
            },
            {
              id: 'fiscal_uso_cfdi',
              nombre: 'Uso de CFDI'
            }
          ];

          if (tipoPersona === '1') {
            camposFiscalObligatorios.push({
              id: 'fiscal_nombres',
              nombre: 'Nombre'
            }, {
              id: 'fiscal_paterno',
              nombre: 'Apellido paterno'
            });
          } else {
            camposFiscalObligatorios.push({
              id: 'fiscal_razon_social',
              nombre: 'Razón social'
            });
          }

          const pendientes = [];

          camposFiscalObligatorios.forEach(campo => {
            const elemento = document.getElementById(campo.id);
            const valor = elemento?.value?.trim() || '';

            if (!valor || valor === '0') {
              pendientes.push(campo.nombre);
            }
          });

          if (pendientes.length > 0) {
            event.preventDefault();

            Swal.fire({
              icon: 'warning',
              title: 'Datos fiscales incompletos',
              html: `
                    <p>Por favor completa los siguientes campos:</p>
                    <ul style="text-align:left;">
                        ${pendientes.map(campo => `<li>${campo}</li>`).join('')}
                    </ul>
                `,
              confirmButtonText: 'Aceptar',
              confirmButtonColor: '#ef393e'
            });

            return;
          }

          // Se capturó una nueva dirección fiscal.
          nuevaFiscal.value = '1';

        } else {

          // Se seleccionó una dirección fiscal registrada.
          nuevaFiscal.value = '0';
        }

      } else {

        // No requiere factura.
        idFiscal.value = '0';
        nuevaFiscal.value = '0';
      }


      const borrador = obtenerBorrador();

      document.getElementById('id_tipo_envio').value =
        requiereEnvio ? '1' : '2';

      document.getElementById('id_tipo_pago').value =
        borrador.metodo_pago === 'PAYPAL' ? '1' : '2';

      document.getElementById('requiere_factura_hidden').value =
        requiereFactura ? '1' : '0';

    });
  })();
</script>