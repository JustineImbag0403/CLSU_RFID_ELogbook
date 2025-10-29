<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard | CLSU Facility Monitoring</title>

    <link rel="icon" href="{{ asset('images/clsu-title.png') }}" type="image/png">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    {{-- ADDED: New styles for "No Data" message --}}
    <style>
        .chart-no-data {
            display: none; /* Hidden by default */
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 1.1rem;
            font-weight: 500;
            color: #888;
            background-color: rgba(240, 240, 240, 0.5);
            padding: 1rem 1.5rem;
            border-radius: 8px;
            text-align: center;
        }
    </style>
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
            {{-- ... Sidebar content (no changes) ... --}}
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
            
            <div class="header-bar" style="justify-content: normal;">
                <button class="sidebar-toggle-btn" id="sidebarToggleBtn"><i class="fas fa-bars"></i></button>
                <div class="header-title mx-auto">CLSU Facility Monitoring System</div>
                <div class="header-actions d-flex align-items-center">
                    <label for="dateFilter" class="form-label me-2 mb-0 small fw-bold">Date:</label>
                    <input type="date" id="dateFilter" class="form-control form-control-sm w-auto">
                </div>
            </div>

            {{-- ... Stat Card Row (no changes) ... --}}
            <div class="row">
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="stat-card-icon bg-primary">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div class="ms-3">
                                    <h5 class="card-title">Registered Users</h5>
                                    <p class="card-text display-5" id="totalUsers">0</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="stat-card-icon bg-success">
                                    <i class="fas fa-user-clock"></i>
                                </div>
                                <div class="ms-3">
                                    <h5 class="card-title" id="activeUsersTitle">Active Users (Now)</h5>
                                    <p class="card-text display-5" id="activeNow">0</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="stat-card-icon bg-info">
                                    <i class="fas fa-clipboard-list"></i>
                                </div>
                                <div class="ms-3">
                                    <h5 class="card-title" id="logsTodayTitle">Logs (Today)</h5>
                                    <p class="card-text display-5" id="logsToday">0</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="stat-card-icon bg-warning">
                                    <i class="fas fa-star"></i>
                                </div>
                                <div class="ms-3">
                                    <h5 class="card-title" id="peakFacilityTitle">Peak Facility (Today)</h5>
                                    <p class="card-text h4" id="peakFacility" style="font-weight: 600;">-</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Pie and Bar Chart Row --}}
            <div class="row mt-3">
                <div class="col-lg-5 mb-3">
                    <div class="card h-100">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Facility Usage</h5>
                        </div>
                        {{-- ADDED: "No Data" message --}}
                        <div class="card-body chart-container" style="height: 350px; position: relative;">
                             <div class="chart-no-data" id="pieChartNoData">No data for this date.</div>
                             <canvas id="facilityPieChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-7 mb-3">
                    <div class="card h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Top Usage Purposes</h5>
                            <div class="d-flex align-items-center">
                                <label for="facilityFilter" class="form-label me-2 mb-0 small fw-bold">Facility:</label>
                                <select id="facilityFilter" class="form-select form-select-sm" style="width: auto;">
                                    <option value="all" selected>All Facilities</option>
                                </select>
                            </div>
                        </div>
                        {{-- ADDED: "No Data" message --}}
                        <div class="card-body chart-container" style="height: 350px; position: relative;">
                             <div class="chart-no-data" id="barChartNoData">No data for this filter.</div>
                             <canvas id="purposeBarChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Line Chart Row --}}
            <div class="row mt-3">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Hourly Entry Count</h5>
                        </div>
                        {{-- ADDED: "No Data" message --}}
                        <div class="card-body chart-container" style="position: relative;">
                            <div class="chart-no-data" id="lineChartNoData">No data for this date.</div>
                            <canvas id="entryChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            {{-- ... Recent Logs Table (no changes) ... --}}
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
        // --- Global Variables ---
        const sidebar = document.getElementById('sidebar');
        const sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
        const body = document.body;
        const datePicker = document.getElementById('dateFilter');
        const facilityFilter = document.getElementById('facilityFilter');

        const POLLING_INTERVAL = 5000;
        let pollingTimer = null; 
        const todayString = new Date().toISOString().split('T')[0];

        let chartDatasetVisibility = {};
        let chartManuallyFiltered = false;
        let lastDisplayedLogs = [];
        const MAX_RECORDS = 5;

        // --- Sidebar Logic (no changes) ---
        sidebarToggleBtn.addEventListener('click', () => {
            if (window.innerWidth > 991) { sidebar.classList.toggle('collapsed'); } 
            else { sidebar.classList.toggle('show'); body.classList.toggle('sidebar-open'); }
            setTimeout(() => {
                if (chart) chart.resize();
                if (facilityPieChart) facilityPieChart.resize();
                if (purposeBarChart) purposeBarChart.resize();
            }, 500);
        });
        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 991 && sidebar.classList.contains('show') &&
                !sidebar.contains(event.target) && !sidebarToggleBtn.contains(event.target)) {
                sidebar.classList.remove('show');
                body.classList.remove('sidebar-open');
            }
        });

        // --- Loader Functions (no changes) ---
        function showLoader() { document.getElementById('loading-overlay').classList.add('visible'); }
        function hideLoader() { document.getElementById('loading-overlay').classList.remove('visible'); }
        const sidebarLinks = document.querySelectorAll('.sidebar-menu-item');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', (event) => showLoader());
        });
        
        // --- Data Fetching Functions (no changes) ---
        async function fetchStaticData() {
            try {
                const statsResponse = await fetch(`/api/dashboard-stats?date=${todayString}`);
                const statsData = await statsResponse.json();
                document.getElementById('totalUsers').textContent = statsData.totalUsers;
            } catch (error) {
                console.error('Error fetching static data:', error);
            }
        }

        async function fetchAllDashboardData(selectedDate, silent = false) {
            if (!silent) showLoader();
            
            const dateQuery = `?date=${selectedDate}`;
            const isToday = selectedDate === todayString;

            try {
                const [statsRes, facilityRes, hourlyRes] = await Promise.all([
                    fetch(`/api/dashboard-stats${dateQuery}`),
                    fetch(`/api/facility-distribution${dateQuery}`),
                    fetch(`/api/hourly-entries${dateQuery}`)
                ]);

                const statsData = await statsRes.json();
                document.getElementById('activeNow').textContent = statsData.activeNow;
                document.getElementById('logsToday').textContent = statsData.logsToday;
                document.getElementById('peakFacility').textContent = statsData.peakFacility || '-';
                
                document.getElementById('activeUsersTitle').textContent = isToday ? 'Active Users (Now)' : 'Active Users';
                document.getElementById('logsTodayTitle').textContent = `Logs on ${selectedDate}`;
                document.getElementById('peakFacilityTitle').textContent = `Peak Facility on ${selectedDate}`;

                updatePieChart(await facilityRes.json(), silent);
                const hourlyData = await hourlyRes.json();
                updateLineChart(hourlyData, silent);

                updateFacilityFilter(hourlyData);
                await fetchPurposeChartData(silent);

                if (!silent || lastDisplayedLogs.length === 0) { 
                    const logsResponse = await fetch('/api/recent-logs');
                    const logsData = await logsResponse.json();
                    const recentLogs = logsData.slice(0, MAX_RECORDS);
                    const currentLogsString = JSON.stringify(recentLogs);
                    const lastLogsString = JSON.stringify(lastDisplayedLogs);

                    if (currentLogsString !== lastLogsString) {
                        updateRecentLogsTable(recentLogs);
                        lastDisplayedLogs = [...recentLogs];
                    }
                }
            } catch (error) {
                console.error('Error fetching dashboard data:', error);
            } finally {
                if (!silent) hideLoader();
            }
        }

        async function fetchPurposeChartData(silent = false) {
            if (!silent) showLoader();
            const selectedDate = datePicker.value;
            const selectedFacility = facilityFilter.value;
            const dateQuery = `?date=${selectedDate}`;
            const facilityQuery = `&facility_name=${selectedFacility}`;
            
            try {
                const purposeRes = await fetch(`/api/purpose-distribution${dateQuery}${facilityQuery}`);
                updateBarChart(await purposeRes.json(), silent);
            } catch (error) {
                console.error('Error fetching purpose chart data:', error);
            } finally {
                if (!silent) hideLoader();
            }
        }

        // --- Polling Functions (no changes) ---
        function startPolling() {
            stopPolling(); 
            pollingTimer = setInterval(() => fetchAllDashboardData(todayString, true), POLLING_INTERVAL);
        }
        function stopPolling() {
            if (pollingTimer) { clearInterval(pollingTimer); pollingTimer = null; }
        }

        // --- Table & Filter Update Functions (no changes) ---
        function updateFacilityFilter(lineChartData) {
            const facilityNames = lineChartData.map(d => d.name);
            const currentSelectedValue = facilityFilter.value;
            facilityFilter.innerHTML = '<option value="all" selected>All Facilities</option>'; 
            facilityNames.sort().forEach(name => {
                const option = document.createElement('option');
                option.value = name;
                option.textContent = name;
                facilityFilter.appendChild(option);
            });
            if (facilityNames.includes(currentSelectedValue)) {
                facilityFilter.value = currentSelectedValue;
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

        // --- Chart Initializations & Style Definitions ---

        Chart.register(ChartDataLabels);

        // CHANGED: Set global styles for a professional look
        Chart.defaults.font.family = "'Poppins', sans-serif";
        Chart.defaults.color = '#555'; // Darker text for axes
        Chart.defaults.plugins.tooltip.enabled = true;
        Chart.defaults.plugins.tooltip.backgroundColor = '#000';
        Chart.defaults.plugins.tooltip.titleColor = '#fff';
        Chart.defaults.plugins.tooltip.bodyColor = '#fff';
        Chart.defaults.plugins.tooltip.padding = 10;
        Chart.defaults.plugins.tooltip.cornerRadius = 6;
        Chart.defaults.plugins.tooltip.displayColors = false;

        // ADDED: Professional Color Palette (based on your CSS)
        const clsuColors = {
            green: '#2e8b57',
            gold: '#ffc107',
            blue: '#007bff',
            red: '#dc3545',
            teal: '#17a2b8',
            purple: '#6f42c1'
        };

        const pieColors = [
            clsuColors.green,
            clsuColors.blue,
            clsuColors.gold,
            clsuColors.red,
            clsuColors.teal,
            clsuColors.purple
        ];

        const lineColors = [
            clsuColors.blue,
            clsuColors.green,
            clsuColors.gold,
            clsuColors.red,
            clsuColors.teal,
            clsuColors.purple
        ];
        
        const hours = ["06 am", "07 am", "08 am", "09 am", "10 am", "11 am", "12 nn", "01 pm", "02 pm", "03 pm", "04 pm", "05 pm", "06 pm", "07 pm", "08 pm", "09 pm", "10 pm", "11 pm", "12 mn"];
        
        // --- Line Chart (Hourly Entry) ---
        const ctx = document.getElementById('entryChart').getContext('2d');
        let chart = new Chart(ctx, {  
            type: 'line', 
            data: { labels: hours, datasets: [] },
            options: { 
                responsive: true, 
                maintainAspectRatio: false,
                plugins: { 
                    tooltip: {
                        callbacks: {
                            title: (context) => `Hour: ${context[0].label}`,
                            label: (context) => `${context.dataset.label}: ${context.formattedValue} entries`
                        }
                    },
                    legend: { position: 'top' }
                },
                scales: { 
                    y: { 
                        beginAtZero: true, 
                        title: { display: true, text: "Number of Entries" }, 
                        grid: { color: '#eef0f2' } // Lighter grid lines
                    },
                    x: { 
                        title: { display: true, text: "Hour" }, 
                        grid: { display: false } 
                    }
                },
                interaction: { intersect: false, mode: 'index' }
            }
        });

        // --- Pie Chart (Facility Usage) ---
        const pieCtx = document.getElementById('facilityPieChart').getContext('2d');
        let facilityPieChart = new Chart(pieCtx, {
            type: 'doughnut', 
            data: { 
                labels: [], 
                datasets: [{ 
                    data: [], 
                    backgroundColor: pieColors, // Use new colors
                    borderColor: '#fff',
                    borderWidth: 2,
                    hoverOffset: 10 // ADDED: "Pop out" effect on hover
                }] 
            },
            options: { 
                responsive: true, 
                maintainAspectRatio: false, 
                cutout: '60%',
                plugins: { 
                    legend: { position: 'right' },
                    tooltip: {
                        callbacks: {
                            title: (context) => context[0].label,
                            label: (context) => `Entries: ${context.formattedValue}`
                        }
                    },
                    datalabels: {
                        formatter: (value, ctx) => {
                            if (value === 0) { return ''; }
                            let sum = 0; 
                            let dataArr = ctx.chart.data.datasets[0].data;
                            dataArr.map(data => { sum += data; });
                            let percentage = (value * 100 / sum).toFixed(1) + '%';
                            return percentage;
                        },
                        color: '#fff', 
                        font: { weight: 'bold', size: 12 },
                        textStrokeColor: '#000', // Make text readable
                        textStrokeWidth: 2
                    }
                } 
            }
        });

        // --- Bar Chart (Top Purposes) ---
        const barCtx = document.getElementById('purposeBarChart').getContext('2d');
        let purposeBarChart = new Chart(barCtx, { 
            type: 'bar', 
            data: { 
                labels: [], 
                datasets: [{ 
                    label: 'Usage Count', 
                    data: [], 
                    backgroundColor: clsuColors.green, // Use new color
                    hoverBackgroundColor: clsuColors.gold, // ADDED: Hover color
                    borderColor: 'rgba(0,0,0,0.1)',
                    borderWidth: 1, 
                    borderRadius: 6, // Rounded bars
                    borderSkipped: false, 
                }] 
            },
            options: { 
                indexAxis: 'y', 
                responsive: true, 
                maintainAspectRatio: false,
                plugins: { 
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            title: (context) => context[0].label,
                            label: (context) => `Usages: ${context.formattedValue}`
                        }
                    },
                    datalabels: { display: false }
                },
                scales: { 
                    x: { 
                        beginAtZero: true, 
                        title: { display: true, text: 'Count' }, 
                        grid: { display: false } // Cleaner look
                    }, 
                    y: { 
                        grid: { display: false } // Cleaner look
                    } 
                }
            }
        });
        
        // --- Chart Update Functions ---

        /**
         * MODIFIED: To handle "No Data" state
         */
        function updatePieChart(data, silent = false) {
            const noDataEl = document.getElementById('pieChartNoData');
            const canvasEl = document.getElementById('facilityPieChart');
            
            if (data.length === 0) {
                noDataEl.style.display = 'block';
                canvasEl.style.display = 'none';
            } else {
                noDataEl.style.display = 'none';
                canvasEl.style.display = 'block';
            }

            facilityPieChart.data.labels = data.map(d => d.name);
            facilityPieChart.data.datasets[0].data = data.map(d => d.count);
            facilityPieChart.update(silent ? 'none' : undefined);
        }

        /**
         * MODIFIED: To handle "No Data" state
         */
        function updateBarChart(data, silent = false) {
            const noDataEl = document.getElementById('barChartNoData');
            const canvasEl = document.getElementById('purposeBarChart');

            if (data.length === 0) {
                noDataEl.style.display = 'block';
                canvasEl.style.display = 'none';
            } else {
                noDataEl.style.display = 'none';
                canvasEl.style.display = 'block';
            }

            data.sort((a, b) => b.count - a.count);
            purposeBarChart.data.labels = data.map(d => d.purpose);
            purposeBarChart.data.datasets[0].data = data.map(d => d.count);
            purposeBarChart.update(silent ? 'none' : undefined);
        }
        
        /**
         * MODIFIED: To create gradient fills and handle "No Data" state
         */
        function updateLineChart(data, silent = false) {
            const noDataEl = document.getElementById('lineChartNoData');
            const canvasEl = document.getElementById('entryChart');

            if (data.length === 0) {
                noDataEl.style.display = 'block';
                canvasEl.style.display = 'none';
            } else {
                noDataEl.style.display = 'none';
                canvasEl.style.display = 'block';
            }
            
            const newDatasets = data.map((facility, index) => {
                const color = lineColors[index % lineColors.length];
                
                // Create a gradient
                const gradient = ctx.createLinearGradient(0, 0, 0, 300); // 300 is chart height
                
                // Add color stops (from semi-transparent to fully transparent)
                let tempColor = color.replace(')', ', 0.3)').replace('rgb', 'rgba'); // e.g., rgba(0, 123, 255, 0.3)
                gradient.addColorStop(0, tempColor);
                tempColor = color.replace(')', ', 0)').replace('rgb', 'rgba'); // e.g., rgba(0, 123, 255, 0)
                gradient.addColorStop(1, tempColor);
                
                const dataset = {
                    label: facility.name, 
                    data: facility.counts,
                    borderColor: color, // Use new color
                    backgroundColor: gradient, // Use gradient
                    fill: true, // Fill the area
                    tension: 0.4, // Smooth curve
                    pointBackgroundColor: color,
                    pointBorderColor: '#fff',
                    pointHoverRadius: 6,
                    pointHoverBorderWidth: 2
                };

                if (chartManuallyFiltered && chartDatasetVisibility.hasOwnProperty(facility.name)) {
                    dataset.hidden = !chartDatasetVisibility[facility.name];
                } else {
                    chartDatasetVisibility[facility.name] = true;
                }
                return dataset;
            });

            chart.data.datasets = newDatasets;
            chart.data.datasets.forEach(dataset => {
                dataset.datalabels = { display: false };
            });
            chart.update(silent ? 'none' : undefined);
        }

        // --- Event Listeners ---
        
        datePicker.addEventListener('change', (e) => {
            const newDate = e.target.value;
            chartManuallyFiltered = false; 
            chartDatasetVisibility = {};
            stopPolling(); 
            fetchAllDashboardData(newDate, false); 
            if (newDate === todayString) {
                startPolling(); 
            }
        });

        facilityFilter.addEventListener('change', (e) => {
            fetchPurposeChartData(false); // false = show loader
        });

        document.addEventListener('DOMContentLoaded', () => {
            showLoader();
            datePicker.value = todayString; 
            fetchStaticData(); 
            fetchAllDashboardData(todayString, true) 
                .then(() => {
                    startPolling(); 
                    hideLoader();
                });
        });
    </script>
</body>

</html>
