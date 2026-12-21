// LEAFORA Admin (Member 5) - small helpers shared by all admin pages.
(function () {
  'use strict';

  // 1. Mobile: open/close the sidebar
  var btn = document.getElementById('adminMenuBtn');
  var side = document.getElementById('adminSidebar');
  if (btn && side) {
    btn.addEventListener('click', function () { side.classList.toggle('open'); });
  }

  // 2. Ask before destructive actions: <form data-confirm="Delete this?">
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!window.confirm(form.getAttribute('data-confirm'))) { ev.preventDefault(); }
    });
  });

  // 3. Print / Save as PDF button
  document.querySelectorAll('[data-print]').forEach(function (b) {
    b.addEventListener('click', function () { window.print(); });
  });

  // 4. Charts. Each <canvas data-chart='{"type":"bar","labels":[...],"values":[...],"label":"Sales (RM)"}'>
  //    gets its data from PHP (live database). One series per chart, brand green, no dual axes.
  if (typeof Chart === 'undefined') { return; }
  Chart.defaults.font.family = 'Poppins, system-ui, sans-serif';
  Chart.defaults.color = '#5f6f66';

  var GREEN = '#2F6B4A';
  document.querySelectorAll('canvas[data-chart]').forEach(function (cv) {
    var cfg;
    try { cfg = JSON.parse(cv.getAttribute('data-chart')); } catch (e) { return; }
    var money = cfg.money === true;
    var horizontal = cfg.horizontal === true;
    var isLine = cfg.type === 'line';
    var fmt = function (v) { return money ? 'RM ' + Number(v).toFixed(2) : String(v); };

    // A picture copy of the chart is used when printing / saving as PDF (canvases print badly).
    var printImg = document.createElement('img');
    printImg.className = 'chart-print';
    printImg.alt = cv.getAttribute('aria-label') || '';
    cv.parentNode.appendChild(printImg);

    new Chart(cv, {
      type: isLine ? 'line' : 'bar',
      data: {
        labels: cfg.labels,
        datasets: [{
          label: cfg.label,
          data: cfg.values,
          backgroundColor: isLine ? 'rgba(47,107,74,.10)' : GREEN,
          borderColor: GREEN,
          borderWidth: isLine ? 2 : 0,
          borderRadius: isLine ? 0 : 4,
          borderSkipped: 'start',
          maxBarThickness: 34,
          fill: isLine,
          cubicInterpolationMode: 'monotone',
          pointRadius: cfg.labels.length > 40 ? 0 : 3,
          pointHoverRadius: 5
        }]
      },
      options: {
        indexAxis: horizontal ? 'y' : 'x',
        responsive: true,
        maintainAspectRatio: false,
        animation: { onComplete: function (ev) { printImg.src = ev.chart.toBase64Image('image/png', 1); } },
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { display: false },              // one series: the panel title names it
          tooltip: { callbacks: { label: function (c) { return ' ' + cfg.label + ': ' + fmt(horizontal ? c.parsed.x : c.parsed.y); } } }
        },
        scales: {
          x: { grid: { display: horizontal, color: '#eef1ee' }, beginAtZero: true,
               ticks: horizontal ? { maxRotation: 0, callback: function (v) { return money ? 'RM ' + v : v; } } : { maxRotation: 0, autoSkip: true } },
          y: { grid: { display: !horizontal, color: '#eef1ee' }, beginAtZero: true,
               ticks: horizontal ? {} : { callback: function (v) { return fmt(v); }, precision: money ? undefined : 0 } }
        }
      }
    });
  });

  // Make sure every print picture is up to date right before printing.
  window.addEventListener('beforeprint', function () {
    Object.values(Chart.instances).forEach(function (c) {
      var img = c.canvas.parentNode.querySelector('.chart-print');
      c.stop();
      c.update('none');                 // finish drawing at once (no animation)
      if (img) { img.src = c.toBase64Image('image/png', 1); }
    });
  });
})();
