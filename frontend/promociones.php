<?php include("header.php"); ?>

<section class="content-header">
  <div class="container-fluid">
    <div class="row mb-2">
      <div class="col-sm-6">
        <h1>Promociones</h1>
      </div>
    </div>
  </div>
</section>

<section class="content">
  <!-- Tabla de promociones -->
  <div class="card card-secondary">
    <div class="card-header"><h3 class="card-title">Listado de Promociones</h3></div>
    <div class="card-body">
      <table id="promocionesTable" class="table table-bordered table-striped" style="width:100%;">
        <thead>
          <tr>
            <th>Código</th>
            <th>Tipo</th>
            <th>Valor</th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
</section>

<!-- Librerías -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css"/>

<style>
/* Boton junto al buscador */
.dt-toolbar {
  display:inline-flex; align-items:center; gap:.5rem; margin-left:.75rem;
}
.icon-btn {
  border:1px solid #ced4da; background:#fff; width:34px; height:34px; border-radius:4px;
  display:inline-flex; align-items:center; justify-content:center;
}
.icon-btn:hover { background:#f1f3f5; }
#promocionesTable tbody tr.selected { background-color:#e9f2ff !important; }
</style>

<script>
const API_URL = "http://127.0.0.1:5000";
let tabla;

$(document).ready(function () {
  tabla = $('#promocionesTable').DataTable({
    // MODO CLIENTE para permitir row.add() (inline add)
    processing: true,
    serverSide: false,
    ajax: {
      url: `${API_URL}/promotions?page=1&per_page=10000`,
      dataSrc: '' // el endpoint devuelve un array plano
    },
    columns: [
      { data: "CodigoPromocion" },
      { data: "TipoPromocion" },
      { data: "ValorPromocion",
        render: (d) => (d === null || d === undefined) ? '' : d
      }
    ],
    language: { url: "https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json" },
    initComplete: function () {
      const $filter = $('#promocionesTable_filter');
      const toolbarHtml = `
        <span class="dt-toolbar">
          <button id="btnAdd" class="btn btn-primary btn-sm">Añadir promoción</button>
          <button id="btnEdit"  class="icon-btn" title="Editar fila seleccionada"><i class="fas fa-pencil-alt"></i></button>
          <button id="btnDelete" class="icon-btn" title="Eliminar fila seleccionada"><i class="fas fa-trash"></i></button>
        </span>`;
      $filter.append(toolbarHtml);
    }
  });

  // Selección de fila
  $('#promocionesTable tbody').on('click', 'tr', function(e){
    // evita conflictos si haces click sobre inputs cuando estás editando
    if ($(e.target).is('input,button,i')) return;
    if ($(this).hasClass('editing')) return; // si está en edición, no cambiar selección
    $(this).toggleClass('selected').siblings().removeClass('selected');
  });

  // Añadir fila editable
  $(document).on('click', '#btnAdd', function () {
    if ($('tr.editing').length) {
      alert('Ya hay una fila en edición. Guarda o cancela primero.');
      return;
    }
    const node = tabla.row.add({
      CodigoPromocion: '',
      TipoPromocion: '',
      ValorPromocion: ''
    }).draw(false).node();

    toEditable($(node), { isNew: true });
  });

  // Editar fila seleccionada
  $(document).on('click', '#btnEdit', function () {
    const $row = $('#promocionesTable tbody tr.selected');
    if (!$row.length) { alert('Selecciona una fila para editar.'); return; }
    if ($('tr.editing').length) {
      alert('Ya hay una fila en edición. Guarda o cancela primero.');
      return;
    }
    toEditable($row, { isNew: false });
  });

  // Eliminar fila seleccionada (DELETE)
  $(document).on('click', '#btnDelete', function () {
    const $row = $('#promocionesTable tbody tr.selected');
    if (!$row.length) { alert('Selecciona una fila para eliminar.'); return; }
    const data = tabla.row($row).data();
    if (!confirm(`¿Eliminar promoción ${data.CodigoPromocion}?`)) return;

    $.ajax({
      url: `${API_URL}/promotions/${encodeURIComponent(data.CodigoPromocion)}`,
      type: 'DELETE',
      success: function(){
        tabla.ajax.reload(null, false);
      },
      error: function(xhr){
        alert('No se pudo eliminar la promoción.');
        console.error(xhr.responseText || xhr.statusText);
      }
    });
  });

  // Guardar fila (POST o PUT)
  $('#promocionesTable tbody').on('click', '.row-save', function(){
    const $row = $(this).closest('tr');
    const isNew = $row.data('isNew') === true;
    const originalCodigo = $row.data('originalCodigo') || '';

    const payload = {
      CodigoPromocion: $row.find('td:eq(0) input').val().trim(),
      TipoPromocion:   $row.find('td:eq(1) input').val().trim(),
      ValorPromocion:  parseFloat($row.find('td:eq(2) input').val())
    };

    if (!payload.CodigoPromocion) { alert('Código es obligatorio.'); return; }
    if (!payload.TipoPromocion)   { alert('Tipo es obligatorio.');   return; }
    if (Number.isNaN(payload.ValorPromocion)) { alert('Valor no válido.'); return; }

    if (isNew) {
      // CREATE
      $.ajax({
        url: `${API_URL}/promotions`,
        type: 'POST',
        data: JSON.stringify(payload),
        contentType: 'application/json; charset=utf-8',
        success: function(){
          tabla.ajax.reload(null, false);
        },
        error: function(xhr){
          alert('No se pudo crear la promoción.');
          console.error(xhr.responseText || xhr.statusText);
        }
      });
    } else {
      // UPDATE (usamos el código original en la URL)
      const idForPut = originalCodigo || payload.CodigoPromocion;
      $.ajax({
        url: `${API_URL}/promotions/${encodeURIComponent(idForPut)}`,
        type: 'PUT',
        data: JSON.stringify(payload),
        contentType: 'application/json; charset=utf-8',
        success: function(){
          tabla.ajax.reload(null, false);
        },
        error: function(xhr){
          alert('No se pudo actualizar la promoción.');
          console.error(xhr.responseText || xhr.statusText);
        }
      });
    }
  });

  // Cancelar edición
  $('#promocionesTable tbody').on('click', '.row-cancel', function(){
    const $row = $(this).closest('tr');
    const isNew = $row.data('isNew') === true;
    if (isNew) {
      // eliminar la fila "nueva" del front
      tabla.row($row).remove().draw(false);
    } else {
      // restaurar valores previos
      const prev = $row.data('prevData');
      tabla.row($row).data(prev).draw(false);
    }
  });

  // Convierte una fila a modo editable inline
  function toEditable($row, { isNew }) {
    const data = tabla.row($row).data() || { CodigoPromocion:'', TipoPromocion:'', ValorPromocion:'' };
    const prevCopy = {...data};

    $row.addClass('editing').data('isNew', !!isNew).data('prevData', prevCopy).data('originalCodigo', data.CodigoPromocion);

    // Celdas con inputs
    $row.find('td').eq(0).html(`<input type="text" class="form-control form-control-sm" value="${escapeHtml(data.CodigoPromocion||'')}" placeholder="Código">`);
    $row.find('td').eq(1).html(`<input type="text" class="form-control form-control-sm" value="${escapeHtml(data.TipoPromocion||'')}" placeholder="Tipo">`);
    $row.find('td').eq(2).html(`
      <div class="d-flex align-items-center" style="gap:.5rem;">
        <input type="number" class="form-control form-control-sm" value="${data.ValorPromocion ?? ''}" placeholder="Valor" step="0.01" style="max-width:140px;">
        <button class="btn btn-success btn-sm row-save" title="Guardar"><i class="fas fa-check"></i></button>
        <button class="btn btn-secondary btn-sm row-cancel" title="Cancelar"><i class="fas fa-times"></i></button>
      </div>
    `);
  }

  // helpers
  function escapeHtml(str) {
    return String(str).replace(/[&<>"'`=\/]/g, function (s) {
      return ({
        '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;','/':'&#x2F;','`':'&#x60;','=':'&#x3D;'
      })[s];
    });
  }
});
</script>

<?php include("footer.php"); ?>
