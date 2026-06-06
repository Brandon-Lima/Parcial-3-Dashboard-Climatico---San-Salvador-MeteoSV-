/* =============================================
   MeteoSV — asistencia_ia.js (OpenRouter AI)
   ============================================= */

const OPENROUTER_KEY = APIKEY;

async function analizarIA() {
  // datosGlobal viene de app.js
  if (!datosGlobal || !datosGlobal.length) {
    mostrarToast("Primero carga los datos", "error");
    return;
  }

  const btn = $('#btnIA');
  btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Analizando...');

  const boxIA = $('#iaResult');
  boxIA.html('<div class="ia-typing">Generando análisis</div>');

  const resumen = datosGlobal.map(d =>
    `- ${d.hora}: ${d.temp}°C, Humedad ${d.humedad}%, Viento ${d.viento} km/h, ${d.clima}`
  ).join('\n');

  const temps  = datosGlobal.map(d=>d.temp);
  const max    = Math.max(...temps);
  const min    = Math.min(...temps);
  const avg    = (temps.reduce((a,b)=>a+b,0)/temps.length).toFixed(1);

  const prompt = `
Eres un meteorólogo profesional que analiza datos climáticos de San Salvador, El Salvador.

REGLAS:
- Responde únicamente sobre clima y meteorología.
- Usa español neutro y formal.
- Sé claro, conciso y preciso.
- Respuesta entre 6 y 10 líneas.
- No uses emojis.
- No uses lenguaje informal.
- Estructura: tendencia general, momento más crítico, recomendación para el día.

DATOS DE HOY (primeras 24 horas):
Máxima: ${max}°C | Mínima: ${min}°C | Promedio: ${avg}°C

Datos por hora:
${resumen}

Genera:
1. Tendencia general del clima del día.
2. Hora y condición más crítica o destacada.
3. Recomendación práctica para los habitantes de San Salvador.
  `.trim();

  try {
    const res = await fetch("https://openrouter.ai/api/v1/chat/completions", {
      method: "POST",
      headers: {
        "Authorization": `Bearer ${OPENROUTER_KEY}`,
        "Content-Type": "application/json"
      },
      body: JSON.stringify({
        model: "openrouter/free",
        messages: [{ role: "user", content: prompt }]
      })
    });

    const data = await res.json();

    if (data.error) throw new Error(data.error.message);
    if (!data.choices?.length) throw new Error("Sin respuesta del modelo.");

    const texto = data.choices[0].message.content;
    boxIA.text(texto);
    mostrarToast("Análisis de IA completado", "success");

  } catch (err) {
    boxIA.html(`<span style="color:#f87171"><i class="fas fa-exclamation-triangle mr-1"></i>Error IA: ${err.message}</span>`);
    mostrarToast("Error al conectar con la IA", "error");
  } finally {
    btn.prop('disabled', false).html('<i class="fas fa-brain mr-1"></i>Analizar');
  }
}