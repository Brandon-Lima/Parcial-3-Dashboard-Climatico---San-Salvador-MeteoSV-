/* =============================================
   MeteoSV — exportar_pdf.js (Exportaciones)
   ============================================= */

// ---- EXPORTAR PDF ----
function exportarPDF() {
  if (!datosGlobal || !datosGlobal.length) {
    mostrarToast("No hay datos para exportar", "error");
    return;
  }

  // Capturar el gráfico como imagen base64
  const canvas = document.getElementById('chartTemp');
  const imagen = canvas.toDataURL('image/png');

  mostrarToast("Generando PDF...", "");

  const payload = { datos: datosGlobal, imagen: imagen };

  fetch('generar_pdf.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  })
    .then(res => {
      if (!res.ok) throw new Error('Error en el servidor PDF');
      return res.blob();
    })
    .then(blob => {
      const url = URL.createObjectURL(blob);
      window.open(url, '_blank');
      mostrarToast("PDF generado correctamente", "success");
    })
    .catch(err => {
      mostrarToast("Error al generar PDF: " + err.message, "error");
      console.error(err);
    });
}


// ---- EXPORTAR EXCEL ----
function exportarExcel() {
  if (!datosGlobal || !datosGlobal.length) {
    mostrarToast("No hay datos para exportar", "error");
    return;
  }

  mostrarToast("Generando Excel...", "");

  fetch('exportar_excel.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ datos: datosGlobal })
  })
    .then(res => {
      if (!res.ok) throw new Error('Error en el servidor Excel');
      return res.blob();
    })
    .then(blob => {
      // AQUÍ ESTÁ LA PARTE QUE FALTABA: Calcular la fecha local
      const hoy = new Date();
      const fechaLocal = hoy.getFullYear() + '-' +
        String(hoy.getMonth() + 1).padStart(2, '0') + '-' +
        String(hoy.getDate()).padStart(2, '0');

      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;

      // Ahora sí funcionará porque fechaLocal ya existe
      a.download = `reporte_clima_${fechaLocal}.xlsx`;

      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);
      mostrarToast("Excel descargado correctamente", "success");
    })
    .catch(err => {
      mostrarToast("Error al generar Excel: " + err.message, "error");
      console.error(err);
    });
}