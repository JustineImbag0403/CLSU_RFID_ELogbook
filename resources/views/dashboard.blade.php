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

    {{-- Styles for "No Data" message --}}
    <style>
        .chart-no-data {
            display: none; position: absolute; top: 50%; left: 50%;
            transform: translate(-50%, -50%); font-size: 1.1rem; font-weight: 500; color: #888;
            background-color: rgba(248, 249, 250, 0.8); padding: 1rem 1.5rem; border-radius: 8px; text-align: center; z-index: 10;
        }
        /* Optional: Add a subtle flash for new log entries */
        @keyframes flash {
            0% { background-color: #fff3cd; } 50% { background-color: transparent; } 100% { background-color: transparent; }
        }
        .new-log-entry {
            animation: flash 3s ease-in-out;
        }
    </style>
</head>

<body>
    <div id="loading-overlay">
        <div class="clsu-loader-container">
            <img src="{{ asset('images/clsu.png') }}" alt="CLSU Logo" class="clsu-loader-logo">
            <div class="loader-dots">
                <div class="loader-dot"></div> <div class="loader-dot"></div> <div class="loader-dot"></div>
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
                    <i class="fas fa-tachometer-alt fa-fw me-2"></i> <span class="sidebar-text">Dashboard</span>
                </a>
                <a href="{{ route('logs') }}" class="sidebar-menu-item" data-tooltip="Logs and Reports">
                    <i class="fas fa-list fa-fw me-2"></i> <span class="sidebar-text">Logs and Reports</span>
                </a>
                <a href="{{ route('registered-users') }}" class="sidebar-menu-item" data-tooltip="Registered Users">
                    <i class="fas fa-users fa-fw me-2"></i> <span class="sidebar-text">Registered Users</span>
                </a>
                <a href="{{ route('login') }}" class="logout sidebar-menu-item" data-tooltip="Logout">
                    <i class="fas fa-sign-out-alt fa-fw me-2"></i> <span class="sidebar-text">Logout</span>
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

            {{-- INTEGRATED 4-COLUMN STAT ROW --}}
            <div class="row">
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="stat-card-icon bg-primary"> <i class="fas fa-users"></i> </div>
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
                                <div class="stat-card-icon bg-success"> <i class="fas fa-user-clock"></i> </div>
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
                                <div class="stat-card-icon bg-info"> <i class="fas fa-clipboard-list"></i> </div>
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
                                <div class="stat-card-icon bg-warning"> <i class="fas fa-star"></i> </div>
                                <div class="ms-3">
                                    <h5 class="card-title" id="peakFacilityTitle">Peak Facility (Today)</h5>
                                    <p class="card-text h4" id="peakFacility" style="font-weight: 600;">-</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            {{-- END OF STAT ROW --}}

            {{-- INTEGRATED PIE AND BAR CHART ROW --}}
            <div class="row mt-3">
                <div class="col-lg-5 mb-3">
                    <div class="card h-100">
                        <div class="card-header"> <h5 class="card-title mb-0">Facility Usage</h5> </div>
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
                                    {{-- Populated by JS --}}
                                </select>
                            </div>
                        </div>
                        <div class="card-body chart-container" style="height: 350px; position: relative;">
                            <div class="chart-no-data" id="barChartNoData">No data for this filter.</div>
                            <canvas id="purposeBarChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            {{-- END OF PIE AND BAR ROW --}}

            {{-- HOURLY ENTRY CHART ROW --}}
            <div class="row mt-3">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Hourly Entry Count</h5>
                        </div>
                        <div class="card-body chart-container" style="position: relative;">
                            <div class="chart-no-data" id="lineChartNoData">No data for this date.</div>
                            <canvas id="entryChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            {{-- END HOURLY CHART ROW --}}

            {{-- RECENT LOGS TABLE ROW --}}
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Recent Log Records</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-striped mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th><th>UID</th><th>Name</th><th>Program</th>
                                            <th>Department/Institution</th><th>Time In</th><th>Time Out</th>
                                            <th>Date</th><th>Purpose</th><th>Facility</th>
                                        </tr>
                                    </thead>
                                    <tbody id="logTableBody">
                                        {{-- Populated by JS --}}
                                        <tr><td colspan="10" class="text-center text-muted py-3">Loading recent logs...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            {{-- END RECENT LOGS ROW --}}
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
        const today = new Date();
        const todayString = today.toISOString().split('T')[0];

        let chartDatasetVisibility = {};
        let chartManuallyFiltered = false;
        let lastDisplayedLogs = [];
        const MAX_RECORDS = 10; // Increased to 10 for a more useful 'Recent' list

        // --- Sidebar Logic (Kept as is) ---
        sidebarToggleBtn.addEventListener('click', () => {
            if (window.innerWidth > 991) { sidebar.classList.toggle('collapsed'); }
            else { sidebar.classList.toggle('show'); body.classList.toggle('sidebar-open'); }
            setTimeout(() => {
                if (chart) chart.resize();
                if (facilityPieChart) facilityPieChart.resize();
                if (purposeBarChart) purposeBarChart.resize();
            }, 350);
        });
        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 991 && sidebar.classList.contains('show') &&
                !sidebar.contains(event.target) && !sidebarToggleBtn.contains(event.target)) {
                sidebar.classList.remove('show'); body.classList.remove('sidebar-open');
            }
        });
        // --- Loader Functions (Kept as is) ---
        function showLoader() { document.getElementById('loading-overlay')?.classList.add('visible'); }
        function hideLoader() { document.getElementById('loading-overlay')?.classList.remove('visible'); }
        document.querySelectorAll('.sidebar-menu-item').forEach(link => {
            link.addEventListener('click', (event) => {
                if (!link.classList.contains('active') && !link.href.endsWith('#')) {
                    event.preventDefault(); showLoader();
                    setTimeout(() => { window.location.href = link.href; }, 150);
                } else if (link.href && link.href.includes('/login')) {
                    event.preventDefault(); showLoader();
                    setTimeout(() => { window.location.href = link.href; }, 150);
                }
            });
        });

        // --- Data Fetching Functions (MAJOR CHANGES HERE) ---

        // Fetches Total Users (Static)
        async function fetchStaticData() {
            try {
                const statsResponse = await fetch(`/api/dashboard-stats?date=${todayString}`);
                const statsData = await statsResponse.json();
                document.getElementById('totalUsers').textContent = statsData.totalUsers;
            } catch (error) { console.error('Error fetching static data (Total Users):', error); }
        }

        // Fetches all dynamic data (Stats, Pie, Line)
        async function fetchAllDashboardData(selectedDate, silent = false) {
            if (!silent) showLoader();
            const dateQuery = `?date=${selectedDate}`;
            const isToday = selectedDate === todayString;

            try {
                const [statsRes, facilityRes, hourlyRes, logsRes] = await Promise.all([
                    fetch(`/api/dashboard-stats${dateQuery}`),
                    fetch(`/api/facility-distribution${dateQuery}`),
                    fetch(`/api/hourly-entries${dateQuery}`),
                    // Fetch recent logs only if it's the current day for live updates
                    isToday ? fetch('/api/recent-logs') : Promise.resolve({ ok: true, json: () => Promise.resolve([]) })
                ]);

                // --- Process Stats Cards ---
                const statsData = await statsRes.json();
                document.getElementById('activeNow').textContent = statsData.activeNow;
                document.getElementById('logsToday').textContent = statsData.logsToday;
                document.getElementById('peakFacility').textContent = statsData.peakFacility || '-';

                document.getElementById('activeUsersTitle').textContent = isToday ? 'Active Users (Now)' : 'Active Users';
                document.getElementById('logsTodayTitle').textContent = `Logs on ${selectedDate}`;
                document.getElementById('peakFacilityTitle').textContent = `Peak Facility on ${selectedDate}`;

                // --- Process Charts ---
                const hourlyData = await hourlyRes.json();
                updatePieChart(await facilityRes.json(), silent); // Updates Pie Chart
                updateLineChart(hourlyData, silent);              // Updates Line Chart

                // --- Populate Facility Filter and Trigger Bar Chart Update ---
                updateFacilityFilter(hourlyData); // This populates the dropdown
                await fetchPurposeChartData(silent); // Immediately call to update the bar chart

                // --- Fetch Recent Logs (CRITICAL FIX) ---
                if (isToday) { // Only update the recent logs table if the selected date is today
                    const logsData = await logsRes.json();
                    updateRecentLogsTable(logsData);
                } else if (!silent) {
                    // Clear the table and show a message if a historical date is selected
                    document.getElementById('logTableBody').innerHTML = `<tr><td colspan="10" class="text-center text-muted py-3">Recent logs are only displayed for the current date.</td></tr>`;
                }

            } catch (error) {
                console.error('Error fetching dashboard data:', error);
                // Fail-safe: Hide charts on error to prevent broken display
                updatePieChart([], silent);
                updateLineChart([], silent);
                updateBarChart([], silent);
            }
            finally { if (!silent) hideLoader(); }
        }

        // Fetches Bar Chart data separately (used for facility filter changes)
        async function fetchPurposeChartData(silent = false) {
            const selectedDate = datePicker.value;
            // Get the value from the updated/populated filter
            const selectedFacility = facilityFilter.value === 'all' ? '' : facilityFilter.value;
            const dateQuery = `?date=${selectedDate}`;
            const facilityQuery = `&facility_name=${encodeURIComponent(selectedFacility)}`;

            try {
                const purposeRes = await fetch(`/api/purpose-distribution${dateQuery}${facilityQuery}`);
                if (!purposeRes.ok) throw new Error('Failed to fetch purpose data');
                updateBarChart(await purposeRes.json(), silent);
            } catch (error) { console.error('Error fetching purpose chart data:', error); }
            // Note: We don't hide the main loader here, as this function might be called immediately after fetchAllDashboardData
        }

        // --- Polling Functions (Kept as is) ---
        function startPolling() {
            stopPolling();
            pollingTimer = setInterval(() => fetchAllDashboardData(todayString, true), POLLING_INTERVAL);
        }
        function stopPolling() {
            if (pollingTimer) { clearInterval(pollingTimer); pollingTimer = null; }
        }

        // --- Table & Filter Update Functions (CRITICAL FIXES HERE) ---

        // FIX: Ensures the Facility filter is updated *before* the Bar Chart is fetched.
        function updateFacilityFilter(lineChartData) {
            // Check if the current facility filter is selected and preserve it
            const currentSelectedValue = facilityFilter.value;
            const facilityNames = lineChartData.map(d => d.name).filter(name => name && name !== 'Unknown');
            const uniqueFacilityNames = [...new Set(facilityNames)].sort();

            facilityFilter.innerHTML = '<option value="all" selected>All Facilities</option>'; // Reset dropdown

            uniqueFacilityNames.forEach(name => {
                const option = document.createElement('option');
                option.value = name;
                option.textContent = name;
                facilityFilter.appendChild(option);
            });

            // Re-select the previous value if it's still an active facility on this date, otherwise default to "all"
            if (uniqueFacilityNames.includes(currentSelectedValue)) {
                facilityFilter.value = currentSelectedValue;
            } else {
                facilityFilter.value = "all";
            }
        }

        // FIX: Enhanced Log Table Update (uses MAX_RECORDS and better empty state)
        function updateRecentLogsTable(logs) {
            const logBody = document.getElementById('logTableBody');
            if (!logBody) return;

            const limitedLogs = Array.isArray(logs) ? logs.slice(0, MAX_RECORDS) : []; // Ensure it's an array and limit

            if (limitedLogs.length === 0) {
                logBody.innerHTML = `<tr><td colspan="10" class="text-center text-muted py-3">No recent logs available for the current date.</td></tr>`;
                lastDisplayedLogs = [];
                return;
            }

            logBody.innerHTML = ''; // Clear previous logs

            limitedLogs.forEach((log, index) => {
                const row = document.createElement('tr');
                // Check if the current log is different from the last known first log
                if (index === 0 && JSON.stringify(log) !== JSON.stringify(lastDisplayedLogs[0])) {
                    row.classList.add('new-log-entry');
                }
                // Ensure all fields are present, using '-' as a fallback
                row.innerHTML = `
                    <td>${index + 1}</td>
                    <td>${log.user_id || '-'}</td>
                    <td>${log.name || '-'}</td>
                    <td>${log.course || '-'}</td>
                    <td>${log.dept_institution || '-'}</td>
                    <td>${log.time_in || '-'}</td>
                    <td>${log.time_out || '-'}</td>
                    <td>${log.date || '-'}</td>
                    <td>${log.purpose || '-'}</td>
                    <td>${log.facility_name || '-'}</td>
                `;
                logBody.appendChild(row);
            });
            lastDisplayedLogs = [...limitedLogs]; // Update the cache
        }


        // --- Chart Initializations & Style Definitions (Kept as is) ---
        Chart.register(ChartDataLabels);
        Chart.defaults.font.family = "'Poppins', sans-serif"; Chart.defaults.color = '#555';
        Chart.defaults.plugins.tooltip.enabled = true; Chart.defaults.plugins.tooltip.backgroundColor = '#000';
        Chart.defaults.plugins.tooltip.titleColor = '#fff'; Chart.defaults.plugins.tooltip.bodyColor = '#fff';
        Chart.defaults.plugins.tooltip.padding = 10; Chart.defaults.plugins.tooltip.cornerRadius = 6;
        Chart.defaults.plugins.tooltip.displayColors = false;

        const clsuColors = { green: '#2e8b57', gold: '#ffc107', blue: '#0d6efd', red: '#dc3545', teal: '#0dcaf0', purple: '#6f42c1' };
        const pieColors = [clsuColors.green, clsuColors.blue, clsuColors.gold, clsuColors.red, clsuColors.teal, clsuColors.purple];
        const lineColors = [clsuColors.blue, clsuColors.green, clsuColors.gold, clsuColors.red, clsuColors.teal, clsuColors.purple];
        const hours = ["06 am", "07 am", "08 am", "09 am", "10 am", "11 am", "12 nn", "01 pm", "02 pm", "03 pm", "04 pm", "05 pm", "06 pm", "07 pm", "08 pm", "09 pm", "10 pm", "11 pm", "12 mn"];

        // Line Chart
        const ctx = document.getElementById('entryChart').getContext('2d');
        let chart = new Chart(ctx, {
            type: 'line', data: { labels: hours, datasets: [] }, options: {
                responsive: true, maintainAspectRatio: false, plugins: {
                    tooltip: { callbacks: { title: (c) => `Hour: ${c[0].label}`, label: (c) => `${c.dataset.label}: ${c.formattedValue} entries` } },
                    legend: { position: 'top', onClick: (e, legendItem, legend) => { chartManuallyFiltered = true; const index = legendItem.datasetIndex; const ci = legend.chart; if (ci.isDatasetVisible(index)) { ci.hide(index); legendItem.hidden = true; chartDatasetVisibility[legendItem.text] = false; } else { ci.show(index); legendItem.hidden = false; chartDatasetVisibility[legendItem.text] = true; }} }
                }, scales: { y: { beginAtZero: true, title: { display: true, text: "Entries" }, grid: { color: '#eef0f2' } }, x: { title: { display: true, text: "Hour" }, grid: { display: false } } }, interaction: { intersect: false, mode: 'index' } }
        });

        // Pie Chart
        const pieCtx = document.getElementById('facilityPieChart').getContext('2d');
        let facilityPieChart = new Chart(pieCtx, {
            type: 'doughnut', data: { labels: [], datasets: [{ data: [], backgroundColor: pieColors, borderColor: '#fff', borderWidth: 2, hoverOffset: 10 }] }, options: {
                responsive: true, maintainAspectRatio: false, cutout: '60%', plugins: {
                    legend: { position: 'right' }, tooltip: { callbacks: { title: (c) => c[0].label, label: (c) => `Entries: ${c.formattedValue}` } },
                    datalabels: { formatter: (v, c) => { if (v === 0) return ''; let s = c.chart.data.datasets[0].data.reduce((a, b) => a + b, 0); return (v * 100 / s).toFixed(1) + '%'; }, color: '#fff', font: { weight: 'bold', size: 12 }, textStrokeColor: '#000', textStrokeWidth: 2 }
                } }
        });

        // Bar Chart
        const barCtx = document.getElementById('purposeBarChart').getContext('2d');
        let purposeBarChart = new Chart(barCtx, {
            type: 'bar', data: { labels: [], datasets: [{ label: 'Usage Count', data: [], backgroundColor: clsuColors.green, hoverBackgroundColor: clsuColors.gold, borderColor: 'rgba(0,0,0,0.1)', borderWidth: 1, borderRadius: 6, borderSkipped: false, }] }, options: {
                indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: {
                    legend: { display: false }, tooltip: { callbacks: { title: (c) => c[0].label, label: (c) => `Usages: ${c.formattedValue}` } }, datalabels: { display: false }
                }, scales: { x: { beginAtZero: true, title: { display: true, text: 'Count' }, grid: { display: false } }, y: { grid: { display: false } } } }
        });


        // --- Chart Update Functions (Minor fixes for data consistency) ---
        function updatePieChart(data, silent = false) {
            const noDataEl = document.getElementById('pieChartNoData'); const canvasEl = document.getElementById('facilityPieChart');
            const filteredData = Array.isArray(data) ? data.filter(d => d.count > 0) : []; // Filter out zero counts
            if(!noDataEl || !canvasEl) return;

            if (filteredData.length === 0) { noDataEl.style.display = 'block'; canvasEl.style.display = 'none'; }
            else { noDataEl.style.display = 'none'; canvasEl.style.display = 'block'; }

            facilityPieChart.data.labels = filteredData.map(d => d.name || 'Unknown');
            facilityPieChart.data.datasets[0].data = filteredData.map(d => d.count || 0);
            facilityPieChart.update(silent ? 'none' : undefined);
        }

        function updateBarChart(data, silent = false) {
            const noDataEl = document.getElementById('barChartNoData'); const canvasEl = document.getElementById('purposeBarChart');
            const filteredData = Array.isArray(data) ? data.filter(d => d.count > 0) : [];
            if(!noDataEl || !canvasEl) return;

            if (filteredData.length === 0) { noDataEl.style.display = 'block'; canvasEl.style.display = 'none'; }
            else { noDataEl.style.display = 'none'; canvasEl.style.display = 'block'; }

            filteredData.sort((a, b) => (b.count || 0) - (a.count || 0)); // Keep sorting
            purposeBarChart.data.labels = filteredData.map(d => d.purpose || 'Unknown');
            purposeBarChart.data.datasets[0].data = filteredData.map(d => d.count || 0);
            purposeBarChart.update(silent ? 'none' : undefined);
        }

        function updateLineChart(data, silent = false) {
            const noDataEl = document.getElementById('lineChartNoData'); const canvasEl = document.getElementById('entryChart');
            const filteredData = Array.isArray(data) ? data.filter(d => d.counts.some(c => c > 0)) : [];
            if(!noDataEl || !canvasEl) return;

            if (filteredData.length === 0) { noDataEl.style.display = 'block'; canvasEl.style.display = 'none'; }
            else { noDataEl.style.display = 'none'; canvasEl.style.display = 'block'; }

            const newDatasets = filteredData.map((facility, index) => {
                const color = lineColors[index % lineColors.length];
                const gradient = ctx.createLinearGradient(0, 0, 0, 300);
                let tempColor = color.replace(')', ', 0.3)').replace(/rgb/i, 'rgba'); gradient.addColorStop(0, tempColor);
                tempColor = color.replace(')', ', 0)').replace(/rgb/i, 'rgba'); gradient.addColorStop(1, tempColor);
                const dataset = {
                    label: facility.name || 'Unknown', data: facility.counts || [], borderColor: color, backgroundColor: gradient, fill: true, tension: 0.4,
                    pointBackgroundColor: color, pointBorderColor: '#fff', pointHoverRadius: 6, pointHoverBorderWidth: 2
                };
                if (chartManuallyFiltered && chartDatasetVisibility.hasOwnProperty(dataset.label)) {
                    dataset.hidden = !chartDatasetVisibility[dataset.label];
                } else {
                    chartDatasetVisibility[dataset.label] = !dataset.hidden;
                }
                return dataset;
            });
            chart.data.datasets = newDatasets;
            chart.data.datasets.forEach(dataset => { dataset.datalabels = { display: false }; });
            chart.update(silent ? 'none' : undefined);
        }

        // --- Event Listeners ---
        datePicker.addEventListener('change', (e) => {
            const newDate = e.target.value; chartManuallyFiltered = false; chartDatasetVisibility = {};
            stopPolling(); fetchAllDashboardData(newDate, false);
            if (newDate === todayString) { startPolling(); }
        });

        facilityFilter.addEventListener('change', () => {
            fetchPurposeChartData(false); // Fetch only purpose chart on facility change, show loader
        });

        // Initial Load
        document.addEventListener('DOMContentLoaded', () => {
            showLoader(); datePicker.value = todayString;
            fetchStaticData();
            fetchAllDashboardData(todayString, false) // Changed silent to false to ensure loader hides properly on first run
                .then(() => { startPolling(); })
                .catch(() => {})
                .finally(() => hideLoader());
        });
    </script>
</body>
</html>
