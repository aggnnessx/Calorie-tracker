(function () {
    var data = window.statsChart;
    var canvas = document.getElementById('calorie-chart');
    if (!data || !canvas || typeof Chart === 'undefined') {
        return;
    }

    var eaten = {
        label: 'Eaten',
        data: data.calories,
        borderColor: '#f97316',
        backgroundColor: 'rgba(249, 115, 22, 0.16)',
        pointBackgroundColor: '#ea580c',
        fill: true,
        tension: 0.25,
        borderWidth: 3
    };
    var sets = [eaten];
    if (data.target !== null) {
        sets.push({
            label: 'Target',
            data: data.labels.map(function () { return data.target; }),
            borderColor: '#1f140f',
            backgroundColor: 'transparent',
            borderDash: [6, 4],
            pointRadius: 0,
            fill: false,
            borderWidth: 2
        });
    }

    new Chart(canvas, {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: sets
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: { color: '#1f140f', font: { family: 'DM Sans, sans-serif' } }
                }
            },
            scales: {
                x: {
                    ticks: { color: '#1f140f' },
                    grid: { color: 'rgba(31, 20, 15, 0.08)' }
                },
                y: {
                    beginAtZero: true,
                    ticks: { color: '#1f140f' },
                    grid: { color: 'rgba(31, 20, 15, 0.08)' },
                    title: { display: true, text: 'kcal', color: '#1f140f' }
                }
            }
        }
    });
}());
