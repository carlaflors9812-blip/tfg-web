<?php include 'header.php'; ?>

<div class="container-fluid mt-4">

  <!-- Selector de año arriba -->
  <div class="row mb-3">
    <div class="col-12 d-flex justify-content-end">
      <select id="yearSelect" class="form-control" style="width: 150px;"></select>
    </div>
  </div>

  <h1 class="mb-4">Clientes</h1>

  <!-- ====== KPI tiles ====== -->
  <div class="row">
    <div class="col-lg-3 col-6">
      <div class="small-box bg-info">
        <div class="inner">
          <h3 id="kpi-clientes-unicos">-</h3>
          <p>Clientes Únicos</p>
        </div>
        <div class="icon"><i class="ion ion-person-stalker"></i></div>
      </div>
    </div>

    <div class="col-lg-3 col-6">
      <div class="small-box bg-success">
        <div class="inner">
          <h3 id="kpi-clientes-nuevos">-</h3>
          <p>Clientes Nuevos</p>
        </div>
        <div class="icon"><i class="ion ion-person-add"></i></div>
      </div>
    </div>

    <div class="col-lg-3 col-6">
      <div class="small-box bg-warning">
        <div class="inner">
          <h3 id="kpi-clientes-recurrentes">-</h3>
          <p>Clientes Recurrentes</p>
        </div>
        <div class="icon"><i class="ion ion-refresh"></i></div>
      </div>
    </div>

    <!-- Ticket Medio por Cliente -->
    <div class="col-lg-3 col-6">
      <div class="small-box bg-primary">
        <div class="inner">
          <h3 id="kpi-ticket-medio-cliente">-</h3>
          <p>Ticket Medio por Cliente</p>
        </div>
        <div class="icon"><i class="ion ion-cash"></i></div>
      </div>
    </div>
  </div>

  <!-- ====== Gráficos ====== -->
  <div class="row">
    <!-- Nuevos vs Recurrentes -->
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Nuevos vs Recurrentes</h3></div>
        <div class="card-body" style="height:400px">
          <canvas id="clientesChart"></canvas>
        </div>
      </div>
    </div>

    <!-- Clientes por Provincia -->
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Clientes por Provincia</h3></div>
        <div class="card-body" style="height:400px">
          <canvas id="clientesPorProvincia"></canvas>
        </div>
      </div>
    </div>

    <!-- Clientes por Sección -->
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Clientes por Sección</h3></div>
        <div class="card-body" style="height:320px">
          <canvas id="clientesPorSeccion"></canvas>
        </div>
      </div>
    </div>

    <!-- Clientes por Comunidad -->
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Clientes por Comunidad</h3></div>
        <div class="card-body" style="height:320px">
          <canvas id="clientesPorComunidad"></canvas>
        </div>
      </div>
    </div>
  </div>

  <!-- ====== Tabla de Clientes ====== -->
  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Listado de Clientes</h3></div>
        <div class="card-body">
          <table id="clientesTable" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>ID Cliente</th>
                <th>Provincia</th>
                <th>Ciudad</th>
                <th>Código Postal</th>
              </tr>
            </thead>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Chart.js y DataTables -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css"/>

<script>
const API_URL = "http://127.0.0.1:5000";
const COLORS = {
  nuevos: "#28a745",
  recurrentes: "#ffc107",
  barras1: "#17a2b8",
  barras2: "#6c757d"
};

// ===== Helpers =====
async function fetchData(endpoint){
  const url = `${API_URL}${endpoint}`;
  const r = await fetch(url);
  if(!r.ok){ throw new Error(`${r.status} ${endpoint}`); }
  return r.json();
}
async function fetchYearOrAll(base, year){
  try { return await fetchData(`${base}/${year}`); }
  catch(e){
    const msg = String(e.message||'');
    if(msg.startsWith('404')||msg.startsWith('405')) return await fetchData(base);
    throw e;
  }
}

const charts = {};
function destroyChart(id){ if(charts[id]){ charts[id].destroy(); charts[id]=null; } }

// ===== KPIs =====
async function loadKPIs(year){
  let nuevos = 0, recurrentes = 0;
  try{
    const nr = await fetchData(`/kpi/clientes_nuevos_vs_recurrentes/${year}`);
    nuevos = Number(nr.clientes_nuevos)||0;
    recurrentes = Number(nr.clientes_recurrentes)||0;
  }catch(e){ console.error("KPI NR:", e); }
  const unicos = nuevos + recurrentes;

  let ticketMedioGlobal = 0;
  try{
    const data = await fetchData(`/kpi/ticket_medio_por_cliente/${year}`);
    if(Array.isArray(data) && data.length){
      ticketMedioGlobal = data.reduce((s,d)=> s + (Number(d.ticket_medio)||0), 0) / data.length;
    }
  }catch(e){ console.error("KPI Ticket Medio:", e); }

  document.getElementById("kpi-clientes-unicos").innerText = unicos;
  document.getElementById("kpi-clientes-nuevos").innerText = nuevos;
  document.getElementById("kpi-clientes-recurrentes").innerText = recurrentes;
  document.getElementById("kpi-ticket-medio-cliente").innerText = ticketMedioGlobal ? ticketMedioGlobal.toFixed(2) : "-";
}

// ===== Gráficos =====
async function loadCharts(year){
  destroyChart("clientesChart");
  try{
    const nr = await fetchData(`/kpi/clientes_nuevos_vs_recurrentes/${year}`);
    charts.clientesChart = new Chart(document.getElementById("clientesChart"), {
      type: "doughnut",
      data: {
        labels: ["Nuevos", "Recurrentes"],
        datasets: [{ data: [Number(nr.clientes_nuevos)||0, Number(nr.clientes_recurrentes)||0],
                     backgroundColor: [COLORS.nuevos, COLORS.recurrentes] }]
      },
      options: { responsive:true, maintainAspectRatio:false, cutout:"60%" }
    });
  }catch(e){ console.error("Chart NR:", e); }

  destroyChart("clientesPorProvincia");
  try{
    const prov = await fetchData(`/kpi/clientes_por_provincia`);
    charts.clientesPorProvincia = new Chart(document.getElementById("clientesPorProvincia"), {
      type: "bar",
      data: { labels: prov.map(d=>d.provincia),
              datasets: [{ label:"Clientes", data: prov.map(d=>Number(d.clientes)||0), backgroundColor: COLORS.barras1 }] },
      options: { responsive:true, maintainAspectRatio:false }
    });
  }catch(e){ console.error("Chart Provincia:", e); }

  destroyChart("clientesPorSeccion");
  try{
    const sec = await fetchData(`/kpi/clientes_por_seccion`);
    charts.clientesPorSeccion = new Chart(document.getElementById("clientesPorSeccion"), {
      type: "bar",
      data: { labels: sec.map(d=>d.seccion),
              datasets: [{ label:"Clientes", data: sec.map(d=>Number(d.clientes)||0), backgroundColor: COLORS.recurrentes }] },
      options: { responsive:true, maintainAspectRatio:false }
    });
  }catch(e){ console.error("Chart Sección:", e); }

  destroyChart("clientesPorComunidad");
  try{
    const com = await fetchYearOrAll(`/kpi/clientes_por_comunidad`, year);
    charts.clientesPorComunidad = new Chart(document.getElementById("clientesPorComunidad"), {
      type: "bar",
      data: { labels: com.map(d=>d.comunidad),
              datasets: [{ label:"Clientes", data: com.map(d=>Number(d.clientes)||0), backgroundColor: COLORS.barras2 }] },
      options: { responsive:true, maintainAspectRatio:false }
    });
  }catch(e){ console.error("Chart Comunidad:", e); }
}

// ===== Tabla de Clientes (server-side adaptada a tu backend) =====
$(document).ready(function() {
  $('#clientesTable').DataTable({
    processing: true,
    serverSide: true,
    ajax: {
      url: API_URL + "/clientes_resumen",
      type: "GET",
      data: function (d) {
        // Adaptar parámetros de DataTables a los que espera tu backend
        return {
          page: (d.start / d.length) + 1,   // DataTables usa start/length
          per_page: d.length,
          search: d.search.value
        };
      },
      dataSrc: 'data'
    },
    columns: [
      { data: 'customer_id' },
      { data: 'provincia' },
      { data: 'ciudad' },
      { data: 'cp' }
    ],
    language: {
      url: "//cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json"
    }
  });
});

// ===== Selector de año =====
async function initYearSelector(){
  try{
    const inter = await fetchData("/kpi/ventas_interanuales");
    const years = inter.map(d=>parseInt(d.año||d.anio||d.year,10)).filter(Number.isFinite).sort((a,b)=>a-b);
    const select = document.getElementById("yearSelect");
    select.innerHTML = years.map(y=>`<option value="${y}">${y}</option>`).join("");
    const defYear = years.length ? years[years.length-1] : new Date().getFullYear();
    select.value = defYear;

    await loadKPIs(defYear);
    await loadCharts(defYear);

    select.addEventListener("change", async (e)=>{
      const y = parseInt(e.target.value, 10);
      await loadKPIs(y);
      await loadCharts(y);
    });
  }catch(e){ console.error("initYearSelector:", e); }
}

(async function init(){
  await initYearSelector();
})();
</script>

<?php include 'footer.php'; ?>
