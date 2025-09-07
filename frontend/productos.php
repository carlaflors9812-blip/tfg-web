<?php include("header.php"); ?>

<section class="content-header">
  <div class="container-fluid">
    <div class="row mb-2">
      <div class="col-sm-6">
        <h1>Productos</h1>
      </div>
      <div class="col-sm-6">
        <div class="form-group float-right">
          <select id="yearFilter" class="form-control" style="width:150px;">
            <option value="2022">2022</option>
            <option value="2023">2023</option>
            <option value="2024">2024</option>
            <option value="2025" selected>2025</option>
          </select>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="content">

  <!-- KPIs -->
  <div class="row">
    <div class="col-lg-3 col-6">
      <div class="small-box bg-info">
        <div class="inner">
          <h3 id="productosAno">—</h3>
          <p>Productos vendidos (año)</p>
        </div>
        <div class="icon"><i class="fas fa-boxes"></i></div>
      </div>
    </div>

    <div class="col-lg-3 col-6">
      <div class="small-box bg-success">
        <div class="inner">
          <h3 id="productosMes">—</h3>
          <p>Productos vendidos (mes)</p>
        </div>
        <div class="icon"><i class="fas fa-box"></i></div>
      </div>
    </div>

    <div class="col-lg-3 col-6">
      <div class="small-box bg-warning">
        <div class="inner">
          <h3 id="brutoAno">—</h3>
          <p>Bruto (año)</p>
        </div>
        <div class="icon"><i class="fas fa-euro-sign"></i></div>
      </div>
    </div>

    <div class="col-lg-3 col-6">
      <div class="small-box bg-danger">
        <div class="inner">
          <h3 id="brutoMes">—</h3>
          <p>Bruto (mes)</p>
        </div>
        <div class="icon"><i class="fas fa-euro-sign"></i></div>
      </div>
    </div>
  </div>

  <!-- Top 10 productos vendidos -->
  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title mb-3">Top 10 productos vendidos</h5>
          <div class="table-responsive">
            <table class="table table-striped table-sm">
              <thead>
                <tr>
                  <th>Producto</th>
                  <th class="text-right">Cantidad</th>
                </tr>
              </thead>
              <tbody id="topProductos"></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Top 10 productos más devueltos -->
  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title mb-3">Top 10 productos más devueltos</h5>
          <div class="table-responsive">
            <table class="table table-striped table-sm">
              <thead>
                <tr>
                  <th>Producto</th>
                  <th class="text-right">Devoluciones</th>
                </tr>
              </thead>
              <tbody id="topProductosDevueltos"></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Fila 1: Ventas categoría + Evolución promos -->
  <div class="row">
    <div class="col-md-6">
      <div class="card">
        <div class="card-body" style="height:300px;">
          <h5 class="card-title">Ventas por categoría</h5>
          <canvas id="ventasCategoriaChart"></canvas>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card">
        <div class="card-body" style="height:300px;">
          <h5 class="card-title">Evolución Promos (mes)</h5>
          <canvas id="evolucionPromosChart"></canvas>
        </div>
      </div>
    </div>
  </div>

  <!-- Fila 2: Con vs Sin Promoción + Rentabilidad promos -->
  <div class="row">
    <div class="col-md-6">
      <div class="card">
        <div class="card-body" style="height:300px;">
          <h5 class="card-title">Con vs Sin Promoción</h5>
          <canvas id="promocionVsNoChart"></canvas>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card">
        <div class="card-body" style="height:300px;">
          <h5 class="card-title">Rentabilidad Promos</h5>
          <canvas id="rentabilidadPromosChart"></canvas>
        </div>
      </div>
    </div>
  </div>

  <!-- Tabla de productos -->
  <div class="card">
    <div class="card-body">
      <h5 class="card-title">Listado de productos</h5>
      <div class="table-responsive">
        <table id="productosTable" class="table table-bordered table-striped table-sm">
          <thead>
            <tr>
              <th style="width:80px;">ID</th>
              <th style="min-width:180px;">Nombre</th>
              <th style="min-width:120px;">Marca</th>
              <th style="width:120px;">Categoría</th>
              <th style="width:100px;">Sección</th>
              <th style="width:100px;">Temporada</th>
              <th style="width:130px;">Posición en Tienda</th>
            </tr>
          </thead>
        </table>
      </div>
    </div>
  </div>
</section>

<!-- Librerías -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
#productosTable th, #productosTable td {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  font-size: 0.9rem;
}
</style>

<script>
const API_URL = "http://127.0.0.1:5000";
const meses = ["Enero","Febrero","Marzo","Abril","Mayo","Junio","Julio","Agosto","Septiembre","Octubre","Noviembre","Diciembre"];

let charts = [];

// formateo de números
const fmtInt   = (n) => Number.isFinite(Number(n)) ? Number(n) : 0;
const fmtMoney = (n) => Number.isFinite(Number(n)) ? Number(n).toFixed(2) + " €" : "0,00 €";

function loadData(year) {
  charts.forEach(c => { try { c.destroy(); } catch(e){} });
  charts = [];

  const MONTH = new Date().getMonth() + 1;

  // === KPIs ===
  fetch(`${API_URL}/kpi/ventas_resumen_anual/${year}`)
    .then(r => r.json())
    .then(d => {
      document.getElementById("productosAno").textContent = fmtInt(d.cantidad);
      document.getElementById("brutoAno").textContent = fmtMoney(d.importe);
    });

  fetch(`${API_URL}/kpi/ventas_resumen_mensual/${year}/${MONTH}`)
    .then(r => r.json())
    .then(d => {
      document.getElementById("productosMes").textContent = fmtInt(d.cantidad);
      document.getElementById("brutoMes").textContent = fmtMoney(d.importe);
    });

  // === Top 10 productos vendidos ===
  document.getElementById("topProductos").innerHTML = "";
  fetch(`${API_URL}/kpi/top_productos/${year}`)
    .then(r => r.json())
    .then(lista => {
      const tbody = document.getElementById("topProductos");
      lista.forEach(p => {
        const tr = document.createElement("tr");
        tr.innerHTML = `<td>${p.producto}</td><td class="text-right">${p.cantidad}</td>`;
        tbody.appendChild(tr);
      });
    });

  // === Top 10 productos más devueltos ===
  document.getElementById("topProductosDevueltos").innerHTML = "";
  fetch(`${API_URL}/kpi/productos_mas_devueltos/${year}`)
    .then(r => r.json())
    .then(lista => {
      const tbody = document.getElementById("topProductosDevueltos");
      lista.forEach(p => {
        const tr = document.createElement("tr");
        tr.innerHTML = `<td>${p.producto}</td><td class="text-right">${p.devoluciones}</td>`;
        tbody.appendChild(tr);
      });
    });

  // === Ventas por Categoría ===
  fetch(`${API_URL}/kpi/ventas_por_categoria/${year}`)
    .then(r => r.json())
    .then(arr => {
      const labels = arr.map(x => x.categoria || "—");
      const values = arr.map(x => x.ventas || 0);
      const c = new Chart(document.getElementById("ventasCategoriaChart"), {
        type: 'bar',
        data: { labels, datasets: [{ label: "Ventas", data: values, backgroundColor: "rgba(255,206,86,0.7)" }] },
        options: { responsive: true, maintainAspectRatio:false, scales: { y: { beginAtZero: true } } }
      });
      charts.push(c);
    });

  // === Evolución promos por mes ===
  fetch(`${API_URL}/kpi/evolucion_promos/${year}`)
    .then(r => r.json())
    .then(arr => {
      const labels = arr.map(x => meses[(x.mes - 1)]);
      const values = arr.map(x => Number(x.ventas_promos)||0);
      const c = new Chart(document.getElementById("evolucionPromosChart"), {
        type: "line",
        data: { labels, datasets: [{ label:"Ventas con promoción", data: values, fill:false, borderColor:"#FF9F40" }] },
        options: { responsive:true, maintainAspectRatio:false }
      });
      charts.push(c);
    });

  // === Con vs sin promoción ===
  fetch(`${API_URL}/kpi/promocion_vs_no/${year}`)
    .then(r => r.json())
    .then(d => {
      const c = new Chart(document.getElementById("promocionVsNoChart"), {
        type: "doughnut",
        data: {
          labels: ["Con Promoción", "Sin Promoción"],
          datasets: [{
            data: [Number(d.promocion)||0, Number(d.sin_promocion)||0],
            backgroundColor: ["#36A2EB", "#FF6384"]
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: "55%",
          plugins: { legend: { position: "bottom" } }
        }
      });
      charts.push(c);
    });

  // === Rentabilidad promociones ===
  fetch(`${API_URL}/kpi/rentabilidad_promos/${year}`)
    .then(r => r.json())
    .then(d => {
      const datos = [
        Number(d.ingresos_promos)||0,
        Number(d.costes_promos)||0,
        Number(d.rentabilidad_promos)||0
      ];
      const c = new Chart(document.getElementById("rentabilidadPromosChart"), {
  type: "bar",
  data: {
    labels: ["Ingresos", "Costes", "Rentabilidad"],
    datasets: [{
      label: "", // <- evitamos el "undefined"
      data: datos,
      backgroundColor: ["#36A2EB", "#FF6384", "#4BC0C0"]
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: { display: false } // <- quitamos leyenda directamente
    },
    scales: { y: { beginAtZero: true } }
  }
});
      charts.push(c);
    });

  // === Tabla de productos ===
  if ($.fn.DataTable.isDataTable('#productosTable')) {
    $('#productosTable').DataTable().destroy();
  }
  fetchAllProducts(year).then(productos => {
    $('#productosTable').DataTable({
      data: productos,
      columns: [
        { data: "ProductID" },
        { data: "Nombre" },
        { data: "Marca" },
        { data: "CategoriaProducto" },
        { data: "Seccion" },
        { data: "Temporada" },
        { data: "PosicionEnTienda" }
      ],
      paging: true,
      pageLength: 10,
      lengthMenu: [10, 25, 50, 100],
      searching: true,
      ordering: true,
      processing: true,
      language: { url: "https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json" }
    });
  });
}

async function fetchAllProducts(year) {
  const all = [];
  let page = 1;
  const maxPages = 10000;
  while (page <= maxPages) {
    const res = await fetch(`${API_URL}/products?page=${page}&year=${year}`);
    const arr = await res.json();
    if (!Array.isArray(arr) || arr.length === 0) break;
    all.push(...arr);
    if (arr.length < 10) break;
    page += 1;
  }
  return all;
}

document.addEventListener("DOMContentLoaded", () => {
  const yearSelect = document.getElementById("yearFilter");
  loadData(yearSelect.value);
  yearSelect.addEventListener("change", () => loadData(yearSelect.value));
});
</script>

<?php include("footer.php"); ?>
