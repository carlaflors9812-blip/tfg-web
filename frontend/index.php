<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include __DIR__ . '/header.php';
?>

<div class="container-fluid mt-4">

  <!-- Selector de año -->
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="mb-0">Panel General</h1>
    <select id="yearSelect" class="form-control" style="width: 150px;"></select>
  </div>

  <!-- ====== KPIs globales ====== -->
  <div class="row">
    <div class="col">
      <div class="small-box bg-info">
        <div class="inner">
          <h3 id="kpi-total-ventas">-</h3>
          <p>Total Ventas</p>
        </div>
        <div class="icon"><i class="ion ion-bag"></i></div>
      </div>
    </div>
    <div class="col">
      <div class="small-box bg-success">
        <div class="inner">
          <h3 id="kpi-ventas-netas">-</h3>
          <p>Ventas Netas</p>
        </div>
        <div class="icon"><i class="ion ion-stats-bars"></i></div>
      </div>
    </div>
    <div class="col">
      <div class="small-box bg-danger">
        <div class="inner">
          <h3 id="kpi-total-devoluciones">-</h3>
          <p>Total Devoluciones</p>
        </div>
        <div class="icon"><i class="ion ion-refresh"></i></div>
      </div>
    </div>
    <div class="col">
      <div class="small-box bg-warning">
        <div class="inner">
          <h3 id="kpi-ratio-devoluciones">-</h3>
          <p>Ratio Devoluciones</p>
        </div>
        <div class="icon"><i class="ion ion-pie-graph"></i></div>
      </div>
    </div>
    <div class="col">
      <div class="small-box bg-secondary">
        <div class="inner">
          <h3 id="kpi-margen-bruto">-</h3>
          <p>Margen Bruto</p>
        </div>
        <div class="icon"><i class="ion ion-cash"></i></div>
      </div>
    </div>
  </div>

  <!-- ====== Gráficas globales ====== -->
  <h2 class="mt-5">Visión General</h2>
  <div class="row">
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Ventas Interanuales</h3></div>
        <div class="card-body"><canvas id="ventasInteranuales"></canvas></div>
      </div>
    </div>
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Devoluciones por Sección</h3></div>
        <div class="card-body"><canvas id="devolucionesPorSeccion"></canvas></div>
      </div>
    </div>
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Ventas vs Devoluciones por Provincia</h3></div>
        <div class="card-body"><canvas id="ventasVsDevolucionesProvincia"></canvas></div>
      </div>
    </div>
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Rotación de Inventario por Categoría</h3></div>
        <div class="card-body"><canvas id="rotacionInventarioCategoria"></canvas></div>
      </div>
    </div>
  </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
const API_URL = "http://localhost:5000";
const COLORS = { ventas:"#17a2b8", devoluciones:"#dc3545", promo:"#28a745", clientes:"#ffc107" };
const fmt = (n)=> new Intl.NumberFormat("es-ES",{maximumFractionDigits:2}).format(n ?? 0);

async function fetchData(endpoint){
  const r = await fetch(`${API_URL}${endpoint}`);
  if(!r.ok) throw new Error(`${r.status} ${endpoint}`);
  return r.json();
}

const charts = {};
function destroyChart(id){ if(charts[id]){ charts[id].destroy(); charts[id]=null; } }

// ===== KPIs globales =====
async function loadGlobalKPIs(year){
  const ventasMes = await fetchData(`/kpi/ventas_por_mes/${year}`);
  const totalVentas = ventasMes.reduce((s,v)=>s+(v.ventas??0),0);

  const devolMes = await fetchData(`/kpi/devoluciones_por_mes/${year}`);
  const totalDevol = devolMes.reduce((s,v)=>s+(v.devoluciones??0),0);

  const margen = await fetchData(`/kpi/margen_bruto/${year}`);
  const ratio = totalVentas ? (totalDevol/totalVentas*100) : 0;

  // Asignación a las tarjetas
  document.getElementById("kpi-total-ventas").innerText = fmt(totalVentas);
  document.getElementById("kpi-ventas-netas").innerText = fmt(totalVentas - totalDevol);
  document.getElementById("kpi-total-devoluciones").innerText = fmt(totalDevol);
  document.getElementById("kpi-ratio-devoluciones").innerText = fmt(ratio)+" %";
  document.getElementById("kpi-margen-bruto").innerText = fmt(margen.margen_bruto);
}

// ===== Gráficas =====
async function loadCharts(year){
  // Ventas Interanuales (global, no depende del año seleccionado)
  destroyChart("ventasInteranuales");
  const vAnio = await fetchData("/kpi/ventas_interanuales");
  charts.ventasInteranuales = new Chart(document.getElementById("ventasInteranuales"), {
    type:"line",
    data:{ labels:vAnio.map(d=>d.año), datasets:[{label:"Ventas", data:vAnio.map(d=>d.ventas), borderColor:COLORS.ventas, fill:false}] }
  });

  // Devoluciones por Sección (con año)
  destroyChart("devolucionesPorSeccion");
  const dSec = await fetchData(`/kpi/devoluciones_por_seccion/${year}`);
  charts.devolucionesPorSeccion = new Chart(document.getElementById("devolucionesPorSeccion"), {
    type:"bar",
    data:{ labels:dSec.map(d=>d.seccion), datasets:[{label:"Devoluciones", data:dSec.map(d=>d.devoluciones), backgroundColor:COLORS.devoluciones}] }
  });

  // Ventas vs Devoluciones por Provincia (con año)
  destroyChart("ventasVsDevolucionesProvincia");
  const vProv = await fetchData(`/kpi/ventas_vs_devoluciones_provincia/${year}`);
  charts.ventasVsDevolucionesProvincia = new Chart(document.getElementById("ventasVsDevolucionesProvincia"), {
    type:"bar",
    data:{ labels:vProv.map(d=>d.provincia),
      datasets:[{label:"Ventas", data:vProv.map(d=>d.ventas), backgroundColor:COLORS.ventas},
                {label:"Devoluciones", data:vProv.map(d=>d.devoluciones), backgroundColor:COLORS.devoluciones}] }
  });

  // Rotación de Inventario por Categoría (con año)
  destroyChart("rotacionInventarioCategoria");
  const rot = await fetchData(`/kpi/rotacion_inventario_categoria/${year}`);
  charts.rotacionInventarioCategoria = new Chart(document.getElementById("rotacionInventarioCategoria"), {
    type:"bar",
    data:{ labels:rot.map(d=>d.categoria), datasets:[{label:"Rotación", data:rot.map(d=>d.rotacion), backgroundColor:COLORS.promo}] }
  });
}

// ===== Selector de año =====
async function initYearSelector(){
  const inter = await fetchData("/kpi/ventas_interanuales");
  const years = inter.map(d=>parseInt(d.año,10)).filter(Number.isFinite).sort((a,b)=>a-b);
  const select=document.getElementById("yearSelect");
  select.innerHTML = years.map(y=>`<option value="${y}">${y}</option>`).join("");
  const defYear = years.length ? years[years.length-1] : new Date().getFullYear();
  select.value=defYear;
  await loadGlobalKPIs(defYear);
  await loadCharts(defYear);
  select.addEventListener("change", e=>{
    const y=parseInt(e.target.value,10);
    loadGlobalKPIs(y);
    loadCharts(y);
  });
}

(async function init(){
  await initYearSelector();
})();
</script>

<?php include __DIR__ . '/footer.php'; ?>
