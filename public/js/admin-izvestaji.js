/* The markings around the pillars and the patterns make the chart readable without distinguishing colors. */
if (typeof Chart !== 'undefined') {
  document.querySelectorAll('.admin_report_chart').forEach((wrapper) => {
    const scroll = wrapper.parentElement;
    const details = scroll.nextElementSibling;
    const rows = Array.from(details.querySelectorAll('tbody tr'), (row) => ({
      label: row.cells[0].textContent.trim(),
      value: Number(row.dataset.value),
      formatted: row.cells[1].textContent.trim()
    }));
    const canvas = wrapper.querySelector('canvas');
    const context = canvas.getContext('2d');
    if (!context) return;

    const tile = document.createElement('canvas');
    tile.width = 8;
    tile.height = 8;
    const texture = tile.getContext('2d');
    texture.fillStyle = '#e9dbcf';
    texture.fillRect(0, 0, 8, 8);
    texture.strokeStyle = '#745744';
    texture.beginPath();
    texture.moveTo(-2, 2);
    texture.lineTo(2, -2);
    texture.moveTo(0, 8);
    texture.lineTo(8, 0);
    texture.moveTo(6, 10);
    texture.lineTo(10, 6);
    texture.stroke();

    const font = '13px Montserrat, Arial, sans-serif';
    context.font = font;
    const labelWidth = Math.ceil(Math.max(...rows.map((row) => context.measureText(row.label).width)));
    const valueWidth = Math.ceil(Math.max(...rows.map((row) => context.measureText(row.formatted).width)));
    wrapper.style.minWidth = Math.max(390, labelWidth + valueWidth + 160) + 'px';
    wrapper.style.height = rows.length * 38 + 44 + 'px';
    wrapper.hidden = false;

    const arrows = {
      id: 'reportArrows',
      afterDatasetsDraw(chart) {
        const { ctx, chartArea } = chart;
        ctx.save();
        ctx.font = font;
        ctx.textBaseline = 'middle';
        ctx.fillStyle = '#39281f';
        ctx.strokeStyle = '#39281f';
        chart.getDatasetMeta(0).data.forEach((bar, index) => {
          const { label, formatted } = rows[index];
          const target = Math.min(bar.base + 7, bar.x);
          const labelRight = chartArea.left - 28;
          ctx.textAlign = 'right';
          ctx.fillText(label, labelRight, bar.y);
          ctx.beginPath();
          ctx.moveTo(labelRight + 6, bar.y);
          ctx.lineTo(target, bar.y);
          ctx.lineTo(target - 5, bar.y - 4);
          ctx.moveTo(target, bar.y);
          ctx.lineTo(target - 5, bar.y + 4);
          ctx.stroke();
          ctx.textAlign = 'left';
          ctx.fillText(formatted, bar.x + 8, bar.y);
        });
        ctx.restore();
      }
    };

    new Chart(canvas, {
      type: 'bar',
      data: {
        labels: rows.map((row) => row.label),
        datasets: [{
          data: rows.map((row) => row.value),
          backgroundColor: context.createPattern(tile, 'repeat'),
          borderColor: '#745744',
          borderWidth: 1,
          maxBarThickness: 22
        }]
      },
      options: {
        indexAxis: 'y',
        maintainAspectRatio: false,
        animation: false,
        layout: { padding: { left: labelWidth + 36, right: valueWidth + 16, top: 6 } },
        scales: {
          x: { beginAtZero: true, ticks: { maxTicksLimit: 5, color: '#39281f' } },
          y: { ticks: { display: false, autoSkip: false }, grid: { display: false } }
        },
        plugins: { legend: { display: false }, tooltip: { enabled: false } }
      },
      plugins: [arrows]
    });
    details.open = false;
  });
}
