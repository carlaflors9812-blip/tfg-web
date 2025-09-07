<?php include 'header.php'; ?>

<div class="container-fluid mt-4">

  <!-- Selector de año arriba -->
  <div class="row mb-3">
    <div class="col-12 d-flex justify-content-end">
      <select id="yearSelect" class="form-control" style="width: 150px;"></select>
    </div>
  </div>

  <h1 class="mb-4">Panel de Ventas y Devoluciones</h1>

  <!-- ====== 1) Tarjetas KPI (filtradas por año) ====== -->
  <div class="row">
    <div class="col-lg-3 col-6">
      <div class="small-box bg-info">
        <div class="inner">
          <h3 id="kpi-total-ventas">-</h3>
          <p>Total Ventas Año</p>
        </div>
        <div class="icon"><i class="ion ion-bag"></i></div>
      </div>
    </div>
    <div class="col-lg-3 col-6">
      <div class="small-box bg-success">
        <div class="inner">
          <h3 id="kpi-ventas-netas">-</h3>
          <p>Ventas Netas Año</p>
        </div>
        <div class="icon"><i class="ion ion-stats-bars"></i></div>
      </div>
    </div>
    <div class="col-lg-3 col-6">
      <div class="small-box bg-warning">
        <div class="inner">
          <h3 id="kpi-ticket-medio">-</h3>
          <p>Ticket Medio Año</p>
        </div>
        <div class="icon"><i class="ion ion-card"></i></div>
      </div>
    </div>
    <div class="col-lg-3 col-6">
      <div class="small-box bg-danger">
        <div class="inner">
          <h3 id="kpi-clientes-unicos">-</h3>
          <p>Clientes Únicos Año</p>
        </div>
        <div class="icon"><i class="ion ion-person"></i></div>
      </div>
    </div>
  </div>

  <!-- ====== 2) Ventas ====== -->
  <h2 class="mt-5">Ventas</h2>
  <div class="row">
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Ventas por Mes</h3></div>
        <div class="card-body" style="height:320px">
          <canvas id="ventasPorMes"></canvas>
        </div>
      </div>
    </div>
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Ventas Interanuales</h3></div>
        <div class="card-body" style="height:320px">
          <canvas id="ventasInteranuales"></canvas>
        </div>
      </div>
    </div>
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Ventas por Día de la Semana</h3></div>
        <div class="card-body" style="height:260px">
          <canvas id="ventasPorDiaSemana"></canvas>
        </div>
      </div>
    </div>
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Ventas por Franja Horaria</h3></div>
        <div class="card-body" style="height:260px">
          <canvas id="ventasPorFranja"></canvas>
        </div>
      </div>
    </div>

    <!-- NUEVOS: ventas por Marca / Categoría / Sección -->
    <div class="col-md-4 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Ventas por Marca</h3></div>
        <div class="card-body" style="height:300px">
          <canvas id="ventasPorMarca"></canvas>
        </div>
      </div>
    </div>
    <div class="col-md-4 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Ventas por Categoría</h3></div>
        <div class="card-body" style="height:300px">
          <canvas id="ventasPorCategoria"></canvas>
        </div>
      </div>
    </div>
    <div class="col-md-4 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Ventas por Sección</h3></div>
        <div class="card-body" style="height:300px">
          <canvas id="ventasPorSeccion"></canvas>
        </div>
      </div>
    </div>
    <!-- FIN NUEVOS -->

    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Ventas con vs sin Promoción</h3></div>
        <div class="card-body" style="height:320px">
          <canvas id="ventasPromoVsNo"></canvas>
        </div>
      </div>
    </div>
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Evolución de Ventas con Promoción</h3></div>
        <div class="card-body" style="height:320px">
          <canvas id="evolucionPromos"></canvas>
        </div>
      </div>
    </div>
  </div>

  <!-- ====== 3) Devoluciones ====== -->
  <h2 class="mt-5">Devoluciones</h2>
  <div class="row">
    <div class="col-lg-3 col-6">
      <div class="small-box bg-danger">
        <div class="inner">
          <h3 id="kpi-total-devoluciones">-</h3>
          <p>Total Devoluciones Año</p>
        </div>
        <div class="icon"><i class="ion ion-refresh"></i></div>
      </div>
    </div>
    <div class="col-lg-3 col-6">
      <div class="small-box bg-secondary">
        <div class="inner">
          <h3 id="kpi-ratio-devoluciones">-</h3>
          <p>Ratio Devoluciones Año</p>
        </div>
        <div class="icon"><i class="ion ion-pie-graph"></i></div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Devoluciones por Mes</h3></div>
        <div class="card-body" style="height:320px">
          <canvas id="devolucionesPorMes"></canvas>
        </div>
      </div>
    </div>
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Devoluciones por Sección</h3></div>
        <div class="card-body" style="height:320px">
          <canvas id="devolucionesPorSeccion"></canvas>
        </div>
      </div>
    </div>
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Ventas vs Devoluciones por Provincia</h3></div>
        <div class="card-body" style="height:320px">
          <canvas id="ventasVsDevolucionesProvincia"></canvas>
        </div>
      </div>
    </div>
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Ventas vs Devoluciones por Comunidad</h3></div>
        <div class="card-body" style="height:320px">
          <canvas id="ventasVsDevolucionesComunidad"></canvas>
        </div>
      </div>
    </div>
    <div class="col-md-12 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Top Productos Más Devueltos</h3></div>
        <div class="card-body" style="height:360px">
          <canvas id="productosMasDevueltos"></canvas>
        </div>
      </div>
    </div>
  </div>

  <!-- ====== 4) Inventario ====== -->
  <h2 class="mt-5">Inventario</h2>
  <div class="row">
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Rotación Inventario por Categoría</h3></div>
        <div class="card-body" style="height:320px">
          <canvas id="rotacionInventarioCategoria"></canvas>
        </div>
      </div>
    </div>
    <div class="col-lg-3 col-6">
      <div class="small-box bg-dark">
        <div class="inner">
          <h3 id="kpi-ruptura-stock">-</h3>
          <p>Ruptura de Stock</p>
        </div>
        <div class="icon"><i class="ion ion-alert"></i></div>
      </div>
    </div>
  </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
const API_URL = "http://127.0.0.1:5000";
const MONTHS_ES = ["Enero","Febrero","Marzo","Abril","Mayo","Junio","Julio","Agosto","Septiembre","Octubre","Noviembre","Diciembre"];
const COLORS = { ventas:"#17a2b8", devoluciones:"#dc3545", promo:"#28a745", clientes:"#ffc107" };
const fmt = (n)=> new Intl.NumberFormat("es-ES",{maximumFractionDigits:2}).format(n ?? 0);

async function fetchData(endpoint){
  const url = `${API_URL}${endpoint}`;
  const r = await fetch(url);
  if(!r.ok){ throw new Error(`${r.status} ${endpoint}`); }
  return r.json();
}

// helper: intenta con año y hace fallback sin año si 404
async function fetchYearOrAll(base, year){
  try { return await fetchData(`${base}/${year}`); }
  catch(e){
    // solo fallback si es 404 ó 405
    if(String(e.message).startsWith("404") || String(e.message).startsWith("405")){
      return await fetchData(base);
    }
    throw e;
  }
}

const charts = {};
function destroyChart(id){ if(charts[id]){ charts[id].destroy(); charts[id]=null; } }

// ===== KPIs =====
async function loadKPIs(year){
  const ventasMes = await fetchData(`/kpi/ventas_por_mes/${year}`);
  const totalVentas = ventasMes.reduce((s,v)=>s+(Number(v.ventas)||0),0);

  const devolMes = await fetchData(`/kpi/devoluciones_por_mes/${year}`);
  const totalDevol = devolMes.reduce((s,v)=>s+(Number(v.devoluciones)||0),0);

  // Ticket medio (promedio de tickets por cliente en el año)
  let ticketValue = 0;
  try{
    const tm = await fetchData(`/kpi/ticket_medio_por_cliente/${year}`);
    ticketValue = tm.length ? tm.reduce((s,t)=>s+(Number(t.ticket_medio)||0),0)/tm.length : 0;
  }catch{}

  // Clientes únicos (nuevos + recurrentes)
  let clientesUnicos = 0;
  try{
    const nr = await fetchData(`/kpi/clientes_nuevos_vs_recurrentes/${year}`);
    clientesUnicos = (Number(nr.clientes_nuevos)||0)+(Number(nr.clientes_recurrentes)||0);
  }catch{}

  document.getElementById("kpi-total-ventas").innerText = fmt(totalVentas);
  document.getElementById("kpi-ventas-netas").innerText = fmt(totalVentas - totalDevol);
  document.getElementById("kpi-ticket-medio").innerText = fmt(ticketValue);
  document.getElementById("kpi-clientes-unicos").innerText = fmt(clientesUnicos);
  document.getElementById("kpi-total-devoluciones").innerText = fmt(totalDevol);
  document.getElementById("kpi-ratio-devoluciones").innerText = (totalVentas?fmt(totalDevol/totalVentas*100):"0") + " %";

  // Ruptura stock (global)
  try{
    const rs = await fetchData(`/kpi/ruptura_stock`);
    const val = Number(rs["ruptura_stock_%"] ?? rs.ruptura_stock ?? 0);
    document.getElementById("kpi-ruptura-stock").innerText = fmt(val) + " %";
  }catch{ document.getElementById("kpi-ruptura-stock").innerText="-"; }
}

// ===== Gráficas =====
async function loadCharts(year){
  // Ventas por Mes
  destroyChart("ventasPorMes");
  const vMes = await fetchData(`/kpi/ventas_por_mes/${year}`);
  charts.ventasPorMes = new Chart(document.getElementById("ventasPorMes"), {
    type:"bar",
    data:{ labels:vMes.map(d=>MONTHS_ES[(d.mes||d.month)-1]), datasets:[{label:"Ventas", data:vMes.map(d=>Number(d.ventas)||0), backgroundColor:COLORS.ventas}] },
    options:{ responsive:true, maintainAspectRatio:false }
  });

  // Ventas Interanuales (global)
  destroyChart("ventasInteranuales");
  const vAnio = await fetchData("/kpi/ventas_interanuales");
  charts.ventasInteranuales = new Chart(document.getElementById("ventasInteranuales"), {
    type:"line",
    data:{ labels:vAnio.map(d=>d.año||d.anio||d.year), datasets:[{label:"Ventas", data:vAnio.map(d=>Number(d.ventas)||0), borderColor:COLORS.ventas, fill:false}] },
    options:{ responsive:true, maintainAspectRatio:false }
  });

  // Ventas por Día de la Semana
  destroyChart("ventasPorDiaSemana");
  const vDia = await fetchData(`/kpi/ventas_por_dia_semana/${year}`);
  charts.ventasPorDiaSemana = new Chart(document.getElementById("ventasPorDiaSemana"), {
    type:"bar",
    data:{ labels:vDia.map(d=>d.dia), datasets:[{label:"Ventas", data:vDia.map(d=>Number(d.ventas)||0), backgroundColor:COLORS.ventas}] },
    options:{ responsive:true, maintainAspectRatio:false }
  });

  // Ventas por Franja
  destroyChart("ventasPorFranja");
  const vFranja = await fetchData(`/kpi/ventas_por_franja/${year}`);
  charts.ventasPorFranja = new Chart(document.getElementById("ventasPorFranja"), {
    type:"pie",
    data:{ labels:vFranja.map(d=>d.franja), datasets:[{data:vFranja.map(d=>Number(d.ventas)||0), backgroundColor:[COLORS.ventas,COLORS.clientes,COLORS.promo]}] },
    options:{ responsive:true, maintainAspectRatio:false }
  });

  // NUEVOS: Ventas por Marca (con fallback sin año)
  destroyChart("ventasPorMarca");
  try{
    const vMarca = await fetchYearOrAll(`/kpi/ventas_por_marca`, year);
    charts.ventasPorMarca = new Chart(document.getElementById("ventasPorMarca"), {
      type:"bar",
      data:{ labels:vMarca.map(d=>d.marca), datasets:[{label:"Ventas", data:vMarca.map(d=>Number(d.ventas)||0), backgroundColor:COLORS.clientes}] },
      options:{ responsive:true, maintainAspectRatio:false }
    });
  }catch(e){ console.error("ventasPorMarca:", e); }

  // NUEVOS: Ventas por Categoría (con fallback sin año)
  destroyChart("ventasPorCategoria");
  try{
    const vCat = await fetchYearOrAll(`/kpi/ventas_por_categoria`, year);
    charts.ventasPorCategoria = new Chart(document.getElementById("ventasPorCategoria"), {
      type:"bar",
      data:{ labels:vCat.map(d=>d.categoria), datasets:[{label:"Ventas", data:vCat.map(d=>Number(d.ventas)||0), backgroundColor:COLORS.promo}] },
      options:{ responsive:true, maintainAspectRatio:false }
    });
  }catch(e){ console.error("ventasPorCategoria:", e); }

  // NUEVOS: Ventas por Sección (con fallback sin año)
  destroyChart("ventasPorSeccion");
  try{
    const vSec = await fetchYearOrAll(`/kpi/ventas_por_seccion`, year);
    charts.ventasPorSeccion = new Chart(document.getElementById("ventasPorSeccion"), {
      type:"bar",
      data:{ labels:vSec.map(d=>d.seccion), datasets:[{label:"Ventas", data:vSec.map(d=>Number(d.ventas)||0), backgroundColor:COLORS.ventas}] },
      options:{ responsive:true, maintainAspectRatio:false }
    });
  }catch(e){ console.error("ventasPorSeccion:", e); }

  // Ventas con vs sin Promoción (tu endpoint devuelve ARRAY por meses)
  destroyChart("ventasPromoVsNo");
  const vPromoArr = await fetchData(`/kpi/ventas_promo_vs_no/${year}`);
  const conPromoTot = vPromoArr.reduce((s,d)=> s + (Number(d.ventas_con_promo ?? d.con_promo) || 0), 0);
  const sinPromoTot = vPromoArr.reduce((s,d)=> s + (Number(d.ventas_sin_promo ?? d.sin_promo) || 0), 0);
  charts.ventasPromoVsNo = new Chart(document.getElementById("ventasPromoVsNo"), {
    type:"pie",
    data:{ labels:["Con promoción","Sin promoción"], datasets:[{data:[conPromoTot, sinPromoTot], backgroundColor:[COLORS.promo,COLORS.ventas]}] },
    options:{ responsive:true, maintainAspectRatio:false }
  });

  // Evolución de Ventas con Promoción
  destroyChart("evolucionPromos");
  let evo;
  try{
    const evoApi = await fetchData(`/kpi/evolucion_promos/${year}`);
    evo = Array.isArray(evoApi)
      ? evoApi.map(d=>({ mes:Number(d.mes||d.month||d.Mes)||0, valor:Number(d.ventas||d.ventas_promos||d.total||d.importe)||0 }))
      : Object.entries(evoApi).map(([m,v])=>({ mes:Number(m)||0, valor:Number(v)||0 }));
  }catch{
    evo = vPromoArr.map(d=>({ mes:Number(d.mes)||0, valor:Number(d.ventas_con_promo ?? d.con_promo)||0 }));
  }
  evo = evo.filter(x=>x.mes>=1 && x.mes<=12).sort((a,b)=>a.mes-b.mes);
  charts.evolucionPromos = new Chart(document.getElementById("evolucionPromos"), {
    type:"line",
    data:{ labels:evo.map(d=>MONTHS_ES[d.mes-1]), datasets:[{label:"Ventas con Promo", data:evo.map(d=>d.valor), borderColor:COLORS.promo, fill:false}] },
    options:{ responsive:true, maintainAspectRatio:false }
  });

  // Devoluciones por Mes
  destroyChart("devolucionesPorMes");
  const dMes = await fetchData(`/kpi/devoluciones_por_mes/${year}`);
  charts.devolucionesPorMes = new Chart(document.getElementById("devolucionesPorMes"), {
    type:"bar",
    data:{ labels:dMes.map(d=>d.mes), datasets:[{label:"Devoluciones", data:dMes.map(d=>Number(d.devoluciones)||0), backgroundColor:COLORS.devoluciones}] },
    options:{ responsive:true, maintainAspectRatio:false }
  });

  // Devoluciones por Sección
  destroyChart("devolucionesPorSeccion");
  const dSec = await fetchData(`/kpi/devoluciones_por_seccion/${year}`);
  charts.devolucionesPorSeccion = new Chart(document.getElementById("devolucionesPorSeccion"), {
    type:"bar",
    data:{ labels:dSec.map(d=>d.seccion ?? d.Seccion), datasets:[{label:"Devoluciones", data:dSec.map(d=>Number(d.devoluciones ?? d.Devoluciones)||0), backgroundColor:COLORS.devoluciones}] },
    options:{ responsive:true, maintainAspectRatio:false }
  });

  // Ventas vs Devoluciones por Provincia
  destroyChart("ventasVsDevolucionesProvincia");
  const vProv = await fetchData(`/kpi/ventas_vs_devoluciones_provincia/${year}`);
  charts.ventasVsDevolucionesProvincia = new Chart(document.getElementById("ventasVsDevolucionesProvincia"), {
    type:"bar",
    data:{ labels:vProv.map(d=>d.provincia), datasets:[{label:"Ventas", data:vProv.map(d=>Number(d.ventas)||0), backgroundColor:COLORS.ventas},{label:"Devoluciones", data:vProv.map(d=>Number(d.devoluciones)||0), backgroundColor:COLORS.devoluciones}] },
    options:{ responsive:true, maintainAspectRatio:false }
  });

  // Ventas vs Devoluciones por Comunidad
  destroyChart("ventasVsDevolucionesComunidad");
  const vCom = await fetchData(`/kpi/ventas_vs_devoluciones_comunidad/${year}`);
  charts.ventasVsDevolucionesComunidad = new Chart(document.getElementById("ventasVsDevolucionesComunidad"), {
    type:"bar",
    data:{ labels:vCom.map(d=>d.comunidad), datasets:[{label:"Ventas", data:vCom.map(d=>Number(d.ventas)||0), backgroundColor:COLORS.ventas},{label:"Devoluciones", data:vCom.map(d=>Number(d.devoluciones)||0), backgroundColor:COLORS.devoluciones}] },
    options:{ responsive:true, maintainAspectRatio:false }
  });

  // Top Productos Más Devueltos
  destroyChart("productosMasDevueltos");
  const pDev = await fetchData(`/kpi/productos_mas_devueltos/${year}`);
  charts.productosMasDevueltos = new Chart(document.getElementById("productosMasDevueltos"), {
    type:"bar",
    data:{ labels:pDev.map(d=>d.producto), datasets:[{label:"Devoluciones", data:pDev.map(d=>Number(d.devoluciones)||0), backgroundColor:COLORS.devoluciones}] },
    options:{ responsive:true, maintainAspectRatio:false }
  });

  // Rotación Inventario por Categoría
  destroyChart("rotacionInventarioCategoria");
  const rot = await fetchData(`/kpi/rotacion_inventario_categoria/${year}`);
  charts.rotacionInventarioCategoria = new Chart(document.getElementById("rotacionInventarioCategoria"), {
    type:"bar",
    data:{ labels:rot.map(d=>d.categoria), datasets:[{label:"Rotación", data:rot.map(d=>Number(d.rotacion)||0), backgroundColor:COLORS.clientes}] },
    options:{ responsive:true, maintainAspectRatio:false }
  });
}

// ===== Selector de año =====
async function initYearSelector(){
  const inter = await fetchData("/kpi/ventas_interanuales");
  const years = inter.map(d=>parseInt(d.año||d.anio||d.year,10)).filter(Number.isFinite).sort((a,b)=>a-b);
  const select=document.getElementById("yearSelect");
  select.innerHTML = years.map(y=>`<option value="${y}">${y}</option>`).join("");
  const defYear = years.length ? years[years.length-1] : new Date().getFullYear();
  select.value=defYear;
  await loadKPIs(defYear);
  await loadCharts(defYear);
  select.addEventListener("change", e=>{
    const y=parseInt(e.target.value,10);
    loadKPIs(y);
    loadCharts(y);
  });
}

(async function init(){
  await initYearSelector();
})();
</script>

<?php include 'footer.php'; ?>
