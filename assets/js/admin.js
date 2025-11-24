(function($) {
    'use strict';

    /**
     * Renders a chart inside a given canvas element.
     * @param {string} canvasId The ID of the canvas element.
     * @param {string} chartType The type of chart (e.g., 'doughnut', 'pie').
     * @param {Array} labels The labels for the chart data.
     * @param {Array} data The values for the chart data.
     * @param {string} legendLabel The label for the dataset.
     */
    function renderChart(canvasId, chartType, labels, data, legendLabel) {
        var ctx = document.getElementById(canvasId);
        if (!ctx) {
            console.error('Canvas element not found:', canvasId);
            return;
        }

        var container = ctx.closest('.chart-container');
        var noDataMessage = container ? container.querySelector('.no-chart-data') : null;

        // Check if there is data to display
        if (labels && labels.length > 0) {
            if (noDataMessage) noDataMessage.style.display = 'none';
            ctx.style.display = 'block';

            new Chart(ctx, {
                type: chartType,
                data: {
                    labels: labels,
                    datasets: [{
                        label: legendLabel,
                        data: data,
                        backgroundColor: [
                            'rgba(54, 162, 235, 0.8)', 'rgba(255, 99, 132, 0.8)',
                            'rgba(255, 206, 86, 0.8)', 'rgba(75, 192, 192, 0.8)',
                            'rgba(153, 102, 255, 0.8)', 'rgba(255, 159, 64, 0.8)',
                            'rgba(99, 255, 132, 0.8)', 'rgba(255, 132, 99, 0.8)'
                        ],
                        borderColor: '#fff',
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                    }
                }
            });
        } else {
            // If no data, hide canvas and show message
            if (noDataMessage) noDataMessage.style.display = 'block';
            ctx.style.display = 'none';
        }
    }

    // Wait for the entire window to load to ensure Chart.js is ready
    $(window).on('load', function() {
        // Check if Chart.js library and our data object are available
        if (typeof Chart !== 'undefined' && typeof gsvChartData !== 'undefined') {
            renderChart('categoryChart', 'doughnut', gsvChartData.categoryLabels, gsvChartData.categoryValues, 'Số lượng');
            renderChart('locationChart', 'pie', gsvChartData.locationLabels, gsvChartData.locationValues, 'Số lượng');
        } else {
            console.error('Chart.js or gsvChartData is not available.');
            // Display no-data messages as a fallback
            $('#categoryChart').next('.no-chart-data').show();
            $('#locationChart').next('.no-chart-data').show();
        }
    });

})(jQuery);

