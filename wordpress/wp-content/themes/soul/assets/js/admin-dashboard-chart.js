/**
 * Dashboard revenue chart — toggle day (30d) / month (12m).
 */
(function () {
  function boot() {
    var el = document.getElementById('soul-dash-revenue-chart');
    var data = window.soulDashChart;
    if (!el || !window.Chart || !data) return;

    var chart = new Chart(el, {
      type: 'bar',
      data: {
        labels: data.day.labels,
        datasets: [
          {
            label: data.i18n.revenue,
            data: data.day.revenue,
            backgroundColor: 'rgba(142,75,51,.75)',
          },
          {
            label: data.i18n.paid,
            data: data.day.paid,
            backgroundColor: 'rgba(39,41,45,.35)',
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } },
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              callback: function (v) {
                return new Intl.NumberFormat('vi-VN').format(v) + '₫';
              },
            },
          },
        },
      },
    });

    function setMode(mode) {
      var series = mode === 'month' ? data.month : data.day;
      chart.data.labels = series.labels;
      chart.data.datasets[0].data = series.revenue;
      chart.data.datasets[1].data = series.paid;
      chart.update();
      document.querySelectorAll('[data-soul-chart-mode]').forEach(function (btn) {
        var on = btn.getAttribute('data-soul-chart-mode') === mode;
        btn.classList.toggle('is-active', on);
        btn.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
    }

    document.querySelectorAll('[data-soul-chart-mode]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        setMode(btn.getAttribute('data-soul-chart-mode') || 'day');
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
