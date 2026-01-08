<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'functions.php';

if (!isAuthenticated()) {
    redirectTo('entrance.php');
}

$page_title = "Başarı Analiz Raporu ve Kıyaslama";
$container_class = "container-lg";

$all_weeks_success_data = getAllWeeksSuccessData();
$monthly_success_data   = getMonthlySuccessData();

$all_weeks_success_data = $all_weeks_success_data ?? ['labels' => [], 'data' => []];
$monthly_success_data   = $monthly_success_data ?? ['labels' => [], 'data' => []];

require 'header.php';
?>

<!-- Chart.js -->
<div class="container <?php echo $container_class; ?>">

    <h2 class="report-heading">Haftalık Başarı Kıyaslama Grafiği</h2>
    <p class="chart-description">
        Görev tamamlama yüzdelerinizin haftadan haftaya değişimini gösterir.
    </p>

    <div class="chart-container-large">
        <canvas id="weeklySuccessChart"></canvas>
    </div>

    <h2 class="report-heading monthly-margin">Aylık Başarı Kıyaslama Grafiği</h2>
    <p class="chart-description">
        Görev tamamlama ortalamanızın aylık bazda kıyaslamasını gösterir.
    </p>

    <div class="chart-container-large">
        <canvas id="monthlySuccessChart"></canvas>
    </div>

</div>

<script>
document.addEventListener("DOMContentLoaded", function () {

    var weeklyData  = <?php echo json_encode($all_weeks_success_data, JSON_UNESCAPED_UNICODE); ?>;
    var monthlyData = <?php echo json_encode($monthly_success_data, JSON_UNESCAPED_UNICODE); ?>;

    var weeklyCanvas  = document.getElementById('weeklySuccessChart');
    var monthlyCanvas = document.getElementById('monthlySuccessChart');

    /* ===============================
       HAFTALIK GRAFİK
    =============================== */
    if (weeklyCanvas && weeklyData.labels.length > 0) {
        new Chart(weeklyCanvas, {
            type: 'bar',
            data: {
                labels: weeklyData.labels,
                datasets: [
                    {
                        label: 'Başarı Oranı (%)',
                        data: weeklyData.data,
                        borderWidth: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100
                    }
                }
            }
        });
    }

    /* ===============================
       AYLIK GRAFİK
    =============================== */
    if (monthlyCanvas && monthlyData.labels.length > 0) {
        new Chart(monthlyCanvas, {
            type: 'line',
            data: {
                labels: monthlyData.labels,
                datasets: [
                    {
                        label: 'Aylık Başarı Ortalaması (%)',
                        data: monthlyData.data,
                        borderWidth: 2,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100
                    }
                }
            }
        });
    }

});
</script>