/* =============================================
   MeteoSV — app.js (Core y UI)
   ============================================= */

// Coordenadas San Salvador, El Salvador
const LAT = 13.6929;
const LON = -89.2182;

const weatherMap = {
  0: ["Soleado","soleado"], 1: ["Despejado","soleado"],
  2: ["Parcial","parcial"], 3: ["Nublado","nublado"],
  45: ["Niebla","nublado"], 48: ["Niebla Intensa","nublado"],
  51: ["Llovizna","lluvia"], 53: ["Llovizna Mod.","lluvia"], 55: ["Llovizna Fuerte","lluvia"],
  61: ["Lluvia","lluvia"], 63: ["Lluvia Mod.","lluvia"], 65: ["Lluvia Fuerte","lluvia"],
  80: ["Chubascos","lluvia"], 81: ["Chubascos Mod.","lluvia"], 82: ["Chubascos Fuertes","lluvia"],
  95: ["Tormenta","tormenta"], 96: ["Tormenta c/granizo","tormenta"], 99: ["Tormenta Severa","tormenta"]
};

// Estado global (Disponible para los otros archivos)
let datosGlobal = [];
let chartTemp    = null;
let chartClima   = null;
let chartHumedad = null;
let chartViento  = null;
let currentChartType = 'line';

// ---- INIT ----
$(document).ready(function() {
  actualizarFechaNav();
  cargarDatos();
});

function actualizarFechaNav() {
  const now = new Date();
  const opts = { weekday:'long', year:'numeric', month:'long', day:'numeric' };
  $('#navFecha').text(now.toLocaleDateString('es-SV', opts));
}

// ---- CARGA DE DATOS ----
async function cargarDatos() {
  mostrarOverlay(true);

  try {
    const url = `https://api.open-meteo.com/v1/forecast?latitude=${LAT}&longitude=${LON}` +
      `&hourly=temperature_2m,relativehumidity_2m,windspeed_10m,weathercode` +
      `&forecast_days=2&timezone=America%2FEl_Salvador`;

    const res  = await fetch(url);
    const data = await res.json();

    // Tomar las primeras 24h
    const hours  = data.hourly.time.slice(0, 24);
    const temps  = data.hourly.temperature_2m.slice(0, 24);
    const hums   = data.hourly.relativehumidity_2m.slice(0, 24);
    const winds  = data.hourly.windspeed_10m.slice(0, 24);
    const codes  = data.hourly.weathercode.slice(0, 24);

    datosGlobal = hours.map((h, i) => ({
      hora:    formatHora(h),
      temp:    temps[i],
      humedad: hums[i],
      viento:  winds[i],
      codigo:  codes[i],
      clima:   (weatherMap[codes[i]] || ["Desconocido","default"])[0],
      claseW:  (weatherMap[codes[i]] || ["Desconocido","default"])[1]
    }));

    actualizarKPIs(temps);
    renderTabla();
    renderChartTemp(currentChartType);
    renderChartClima();
    renderChartHumedad();
    renderChartViento();

    setStatus(true, "Datos actualizados");
    mostrarToast("Datos meteorológicos cargados correctamente", "success");

  } catch (err) {
    setStatus(false, "Error de conexión");
    mostrarToast("Error al cargar los datos: " + err.message, "error");
    console.error(err);
  } finally {
    mostrarOverlay(false);
  }
}

// ---- KPIs ----
function actualizarKPIs(temps) {
  const now   = new Date().getHours();
  const actual = temps[now] ?? temps[0];
  const max    = Math.max(...temps);
  const min    = Math.min(...temps);
  const avg    = (temps.reduce((a,b)=>a+b,0)/temps.length).toFixed(1);

  $('#kpiActual').text(actual + " °C");
  $('#kpiMax').text(max + " °C");
  $('#kpiMin').text(min + " °C");
  $('#kpiAvg').text(avg + " °C");
}

// ---- TABLA ----
function renderTabla() {
  let html = '';
  datosGlobal.forEach(d => {
    html += `<tr>
      <td>${d.hora}</td>
      <td><strong>${d.temp} °C</strong></td>
      <td>${d.humedad} %</td>
      <td>${d.viento} km/h</td>
      <td><span class="weather-badge w-${d.claseW}">${d.clima}</span></td>
    </tr>`;
  });
  $('#tablaBody').html(html);
}

// ---- CHARTS ----
function renderChartTemp(type) {
  const labels = datosGlobal.map(d => d.hora);
  const temps  = datosGlobal.map(d => d.temp);
  const ctx    = document.getElementById('chartTemp');

  if (chartTemp) chartTemp.destroy();

  const isLine = type === 'line';

  chartTemp = new Chart(ctx, {
    type: type,
    data: {
      labels,
      datasets: [{
        label: 'Temperatura (°C)',
        data: temps,
        borderColor: '#38bdf8',
        backgroundColor: isLine
          ? createGradient(ctx.getContext('2d'), '#38bdf8')
          : 'rgba(56,189,248,0.25)',
        borderWidth: isLine ? 2.5 : 1,
        pointBackgroundColor: '#38bdf8',
        pointRadius: isLine ? 3 : 0,
        tension: 0.4,
        fill: isLine
      }]
    },
    options: chartOptions('°C')
  });
}

function changeChart(type, btn) {
  currentChartType = type;
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  renderChartTemp(type);
}

function renderChartClima() {
  const counts = {};
  datosGlobal.forEach(d => {
    counts[d.clima] = (counts[d.clima] || 0) + 1;
  });

  const labels = Object.keys(counts);
  const values = Object.values(counts);
  const palette = ['#38bdf8','#818cf8','#34d399','#fbbf24','#f87171','#a78bfa','#6ee7b7'];

  if (chartClima) chartClima.destroy();
  chartClima = new Chart(document.getElementById('chartClima'), {
    type: 'doughnut',
    data: {
      labels,
      datasets: [{
        data: values,
        backgroundColor: palette.slice(0, labels.length),
        borderColor: '#161c2d',
        borderWidth: 2,
        hoverOffset: 6
      }]
    },
    options: {
      responsive: true,
      cutout: '70%',
      plugins: {
        legend: {
          position: 'bottom',
          labels: { color: '#94a3b8', font: { size: 11, family: 'DM Sans' }, padding: 8, boxWidth: 12 }
        }
      }
    }
  });
}

function renderChartHumedad() {
  const labels  = datosGlobal.map(d => d.hora);
  const valores = datosGlobal.map(d => d.humedad);
  if (chartHumedad) chartHumedad.destroy();
  chartHumedad = new Chart(document.getElementById('chartHumedad'), {
    type: 'line',
    data: {
      labels,
      datasets: [{
        label: 'Humedad (%)',
        data: valores,
        borderColor: '#818cf8',
        backgroundColor: createGradient(document.getElementById('chartHumedad').getContext('2d'), '#818cf8'),
        borderWidth: 2,
        pointRadius: 2,
        tension: 0.4,
        fill: true
      }]
    },
    options: chartOptions('%')
  });
}

function renderChartViento() {
  const labels  = datosGlobal.map(d => d.hora);
  const valores = datosGlobal.map(d => d.viento);
  if (chartViento) chartViento.destroy();
  chartViento = new Chart(document.getElementById('chartViento'), {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        label: 'Viento (km/h)',
        data: valores,
        backgroundColor: 'rgba(52,211,153,0.25)',
        borderColor: '#34d399',
        borderWidth: 1,
        borderRadius: 3
      }]
    },
    options: chartOptions('km/h')
  });
}

// ---- HELPERS CHARTS ----
function createGradient(ctx, color) {
  const grad = ctx.createLinearGradient(0, 0, 0, 300);
  grad.addColorStop(0, color + '55');
  grad.addColorStop(1, color + '05');
  return grad;
}

function chartOptions(unit) {
  return {
    responsive: true,
    interaction: { mode: 'index', intersect: false },
    plugins: {
      legend: { labels: { color: '#94a3b8', font: { size: 11, family: 'DM Sans' } } },
      tooltip: {
        backgroundColor: '#1e2640', borderColor: 'rgba(255,255,255,0.07)',
        borderWidth: 1, titleColor: '#e2e8f0', bodyColor: '#94a3b8',
        callbacks: { label: ctx => ` ${ctx.parsed.y} ${unit}` }
      }
    },
    scales: {
      x: { ticks: { color: '#64748b', maxTicksLimit: 12, font: { size: 10 }, maxRotation: 0 }, grid: { color: 'rgba(255,255,255,0.04)' } },
      y: { ticks: { color: '#64748b', font: { size: 10 } }, grid: { color: 'rgba(255,255,255,0.04)' } }
    }
  };
}

function formatHora(isoStr) {
  const d = new Date(isoStr);
  const h = String(d.getHours()).padStart(2,'0');
  const m = String(d.getMinutes()).padStart(2,'0');
  return `${h}:${m}`;
}

// ---- UI HELPERS GLOBALES ----
function mostrarOverlay(show) {
  if (show) {
    $('#loadingOverlay').removeClass('hidden');
  } else {
    setTimeout(() => $('#loadingOverlay').addClass('hidden'), 600);
  }
}

function setStatus(ok, msg) {
  if (ok) {
    $('#statusDot').css({ background:'#34d399', boxShadow:'0 0 8px #34d399' });
  } else {
    $('#statusDot').css({ background:'#f87171', boxShadow:'0 0 8px #f87171' });
  }
  $('#statusText').text(msg);
}

let toastTimer;
function mostrarToast(msg, tipo) {
  clearTimeout(toastTimer);
  const toast = $('#toast');
  toast.text(msg).removeClass('error success').addClass(tipo).addClass('show');
  toastTimer = setTimeout(() => toast.removeClass('show'), 3500);
}