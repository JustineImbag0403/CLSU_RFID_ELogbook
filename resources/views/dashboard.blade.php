<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard | CLSU Facility Monitoring</title>
    
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
    <div id="loading-overlay">
        <div class="clsu-loader-container">
            <img src="{{ asset('images/clsu.png') }}" alt="CLSU Logo" class="clsu-loader-logo">
            <div class="loader-dots">
                <div class="loader-dot"></div>
                <div class="loader-dot"></div>
                <div class="loader-dot"></div>
            </div>
        </div>
    </div>

    <div class="dashboard-layout">
        <nav class="sidebar" id="sidebar">
            <div class="logo-placeholder">
                <img src="{{ asset('images/clsu.png') }}" alt="CLSU Logo" class="logo-img">
            </div>
            <div class="position-sticky">
                <a href="{{ route('dashboard') }}" class="sidebar-menu-item active" data-tooltip="Dashboard">
                    <i class="fas fa-tachometer-alt me-2"></i>
                    <span class="sidebar-text">Dashboard</span>
                </a>
                <a href="{{ route('logs') }}" class="sidebar-menu-item" data-tooltip="Analytics">
                    <i class="fas fa-list me-2"></i>
                    <span class="sidebar-text">Logs and Reports</span>
                </a>
                <a href="{{ route('registered-users') }}" class="sidebar-menu-item" data-tooltip="Analytics">
                    <i class="fas fa-users me-2"></i>
                    <span class="sidebar-text">Registered Users</span>
                </a>
                <a href="{{ route('login') }}" class="logout sidebar-menu-item" data-tooltip="Logout">
                    <i class="fas fa-sign-out-alt me-2"></i>
                    <span class="sidebar-text">Logout</span>
                </a>
            </div>
        </nav>

        <main class="main-content">
            <div class="header-bar">
                <button class="sidebar-toggle-btn" id="sidebarToggleBtn"><i class="fas fa-bars"></i></button>
                <div class="header-title">CLSU Facility Monitoring System</div>
                <div class="header-actions d-flex align-items-center">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 col-12">
                    <div class="card stat-card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="stat-card-icon bg-primary">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div class="ms-3">
                                    <h5 class="card-title">Registered Facility Users</h5>
                                    <p class="card-text display-5" id="activeUsers">0</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-12">
                    <div class="card stat-card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="stat-card-icon bg-warning">
                                    <i class="fas fa-clipboard-list"></i>
                                </div>
                                <div class="ms-3">
                                    <h5 class="card-title">Overall Logs</h5>
                                    <p class="card-text display-5" id="totalLogs">0</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mt-3">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Hourly Entry Count</h5>
                            <div class="d-flex align-items-center">
                                <label for="dateFilter" class="form-label me-2 mb-0 small">Date:</label>
                                <input type="date" id="dateFilter" class="form-control form-control-sm w-auto">
                            </div>
                        </div>
                        <div class="card-body chart-container">
                             <canvas id="entryChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                         <div class="card-header">
                            <h5 class="card-title mb-0">Recent Log Records</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>UID</th>
                                            <th>Name</th>
                                            <th>Course</th>
                                            <th>Department/Institution</th>
                                            <th>Time In</th>
                                            <th>Time Out</th>
                                            <th>Date</th>
                                            <th>Purpose</th>
                                            <th>Facility</th>
                                        </tr>
                                    </thead>
                                    <tbody id="logTableBody">
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const sidebar = document.getElementById('sidebar');
        const sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
        const body = document.body;

        sidebarToggleBtn.addEventListener('click', () => {
            if (window.innerWidth > 991) {
                sidebar.classList.toggle('collapsed');
            } else {
                sidebar.classList.toggle('show');
                body.classList.toggle('sidebar-open');
            }
            
            setTimeout(() => {
                if (chart) {
                    chart.resize();
                }
            }, 500);
        });

        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 991 && sidebar.classList.contains('show') &&
                !sidebar.contains(event.target) && !sidebarToggleBtn.contains(event.target)) {
                sidebar.classList.remove('show');
                body.classList.remove('sidebar-open');
            }
        });

        let chartDatasetVisibility = {};
        let chartManuallyFiltered = false;

        let lastDisplayedLogs = [];
        const MAX_RECORDS = 5;

        // Show/Hide Loader Functions
        function showLoader() {
            const overlay = document.getElementById('loading-overlay');
            overlay.classList.add('visible');
        }

        function hideLoader() {
            const overlay = document.getElementById('loading-overlay');
            overlay.classList.remove('visible');
        }

        const sidebarLinks = document.querySelectorAll('.sidebar-menu-item');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', (event) => {
                showLoader();
            });
        });
        
        async function fetchDashboardData(preserveChartVisibility = false) {
            try {
                const statsResponse = await fetch('/api/dashboard-stats');
                const statsData = await statsResponse.json();
                document.getElementById('activeUsers').textContent = statsData.totalUsers;
                document.getElementById('totalLogs').textContent = statsData.totalLogs;

                const logsResponse = await fetch('/api/recent-logs');
                const logsData = await logsResponse.json();

                const recentLogs = logsData.slice(0, MAX_RECORDS);

                const currentLogsString = JSON.stringify(recentLogs);
                const lastLogsString = JSON.stringify(lastDisplayedLogs);

                if (currentLogsString !== lastLogsString) {
                    updateRecentLogsTable(recentLogs);
                    lastDisplayedLogs = [...recentLogs];
                }

                if (!chartManuallyFiltered || preserveChartVisibility) {
                    const selectedDate = datePicker.value;
                    await updateChartByDate(selectedDate, preserveChartVisibility, true);
                }

            } catch (error) {
                console.error('Error fetching dashboard data:', error);
            }
        }

        function updateRecentLogsTable(logs) {
            const logBody = document.getElementById('logTableBody');
            logBody.innerHTML = '';

            logs.forEach((log, index) => {
                const row = document.createElement('tr');
                if (index === 0) row.classList.add('new-log-entry');
                row.innerHTML = `
                    <td>${index + 1}</td>
                    <td>${log.user_id || '-'}</td>
                    <td>${log.name}</td>
                    <td>${log.course || '-'}</td>
                    <td>${log.dept_institution || '-'}</td>
                    <td>${log.time_in || '-'}</td>
                    <td>${log.time_out || '-'}</td>
                    <td>${log.date}</td>
                    <td>${log.purpose || '-'}</td>
                    <td>${log.facility_name}</td>
                `;
                logBody.appendChild(row);
            });

            if (logs.length === 0) {
                logBody.innerHTML = `<tr><td colspan="10" class="text-center text-muted">No recent logs available</td></tr>`;
            }
        }
        
        /**
         * AUTO-TIMEOUT FUNCTIONALITY
         * This script checks the time every minute. At 11:59 PM, it triggers the server 
         * to automatically time out any users who forgot to log out.
         * NOTE: A server-side cron job is the most reliable method for a production environment.
         */
        function setupAutoTimeout() {
            let timeoutTriggeredForToday = false;

            setInterval(async () => {
                const now = new Date();
                // Trigger at 11:59 PM
                const isNightlyTimeoutTime = now.getHours() === 23 && now.getMinutes() >= 59;

                if (isNightlyTimeoutTime && !timeoutTriggeredForToday) {
                    console.log("Auto-timeout time reached. Triggering server process...");
                    timeoutTriggeredForToday = true; 

                    try {
                        const response = await fetch('/api/auto-timeout-entries', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            }
                        });

                        const result = await response.json();

                        if (response.ok) {
                            console.log('Auto-timeout successful:', result.message);
                            Swal.fire({
                                title: 'Nightly Auto-Timeout Complete',
                                text: result.message,
                                icon: 'success',
                                timer: 7000,
                                showConfirmButton: false,
                            });
                            // Refresh dashboard to show updated logs
                            fetchDashboardData(true);
                        } else {
                            throw new Error(result.error || 'Failed to trigger auto-timeout.');
                        }
                    } catch (error) {
                        console.error('Error during auto-timeout:', error);
                         Swal.fire({
                            title: 'Auto-Timeout Failed',
                            text: 'Could not automatically time out old entries.',
                            icon: 'error'
                        });
                    }
                }

                // Reset the flag after midnight
                if (now.getHours() === 0 && now.getMinutes() === 0) {
                    timeoutTriggeredForToday = false;
                }

            }, 60000); // Check every 60 seconds
        }

        const hours = ["06 am", "07 am", "08 am", "09 am", "10 am", "11 am", "12 nn", "01 pm", "02 pm", "03 pm", "04 pm", "05 pm", "06 pm", "07 pm", "08 pm", "09 pm", "10 pm", "11 pm", "12 mn"];
        const facilityColors = ['rgba(75,192,192,1)', 'rgba(255,99,132,1)', 'rgba(54,162,235,1)', 'rgba(255, 206, 86, 1)', 'rgba(153, 102, 255, 1)', 'rgba(255, 159, 64, 1)'];
        const ctx = document.getElementById('entryChart').getContext('2d');
        let chart = new Chart(ctx, {
            type: 'line',
            data: { labels: hours, datasets: [] },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        onClick: function(e, legendItem, legend) {
                            chartManuallyFiltered = true;
                            const index = legendItem.datasetIndex;
                            const ci = legend.chart;
                            if (ci.isDatasetVisible(index)) {
                                ci.hide(index);
                                legendItem.hidden = true;
                                chartDatasetVisibility[legendItem.text] = false;
                            } else {
                                ci.show(index);
                                legendItem.hidden = false;
                                chartDatasetVisibility[legendItem.text] = true;
                            }
                        }
                    }
                },
                scales: {
                    y: { beginAtZero: true, title: { display: true, text: "Number of Entries" }, grid: { color: '#eef0f2' } },
                    x: { title: { display: true, text: "Hour" }, grid: { display: false } }
                }
            }
        });

        async function updateChartByDate(selectedDate, preserveVisibility = false, silentUpdate = false) {
            if (!silentUpdate) showLoader();
            try {
                const response = await fetch(`/api/hourly-entries?date=${selectedDate}`);
                const data = await response.json();
                const newDatasets = data.map((facility, index) => {
                    const dataset = {
                        label: facility.name,
                        data: facility.counts,
                        borderColor: facilityColors[index % facilityColors.length],
                        backgroundColor: facilityColors[index % facilityColors.length].replace('1)', '0.2)'),
                        fill: false,
                        tension: 0.4
                    };
                    if (preserveVisibility && chartDatasetVisibility.hasOwnProperty(facility.name)) {
                        dataset.hidden = !chartDatasetVisibility[facility.name];
                    } else if (!preserveVisibility) {
                        chartDatasetVisibility[facility.name] = true;
                    }
                    return dataset;
                });

                chart.data.datasets = newDatasets;
                chart.update(silentUpdate ? 'none' : undefined);
            } catch (error) {
                console.error('Error fetching chart data:', error);
                chart.data.datasets = [];
                chart.update('none');
            } finally {
                if (!silentUpdate) hideLoader();
            }
        }

        const datePicker = document.getElementById('dateFilter');
        const today = new Date();
        datePicker.value = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');
        datePicker.addEventListener('change', (e) => {
            chartManuallyFiltered = false;
            chartDatasetVisibility = {};
            updateChartByDate(e.target.value, false, false);
        });

        const POLLING_INTERVAL = 5000;
        document.addEventListener('DOMContentLoaded', () => {
            showLoader();
            setupAutoTimeout(); // Initialize the auto-timeout checker
            fetchDashboardData(true).then(() => {
                hideLoader();
            });
        });
        setInterval(() => fetchDashboardData(true), POLLING_INTERVAL);
    </script>
</body>

</html>