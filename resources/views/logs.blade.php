<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitor Logs | CLSU Facility Monitoring</title>
    <link rel="stylesheet" href="{{ asset('css/logs.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <script src="https://cdn.sheetjs.com/xlsx-latest/package/dist/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-zoom@2.0.1/dist/chartjs-plugin-zoom.min.js"></script>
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
                <img src="{{ asset('images/clsu.png') }}"  alt="CLSU Logo" class="logo-img">
            </div>
            <div class="position-sticky">
                <a href="{{ url('dashboard') }}" class="sidebar-menu-item"><i class="fas fa-tachometer-alt me-2"></i><span class="sidebar-text">Dashboard</span></a>
                <a href="{{ route('logs') }}" class="sidebar-menu-item active"><i class="fas fa-list me-2"></i><span class="sidebar-text">Logs and Reports</span></a>
                <a href="{{ url('registered-users') }}" class="sidebar-menu-item active" data-tooltip="Registered Users"><i class="fas fa-users me-2"></i><span class="sidebar-text">Registered Users</span></a>
                <a href="{{ route('login') }}" class="logout sidebar-menu-item" id="logoutBtn" data-tooltip="Logout">
                    <i class="fas fa-sign-out-alt me-2"></i>
                    <span class="sidebar-text">Logout</span>
                </a>
            </div>
        </nav>

        <main class="main-content">
            <div class="header-bar">
                <button class="sidebar-toggle-btn" id="sidebarToggleBtn"><i class="fas fa-bars"></i></button>
                <div class="header-title">CLSU Facility Monitoring System</div>
                <div class="header-actions">
                    <div class="search-bar" id="searchBar">
                        <input type="text" class="form-control" id="searchInput" placeholder="Search logs...">
                    </div>
                    <button class="btn btn-outline-secondary" id="searchButton"><i class="fas fa-search"></i></button>
                </div>
            </div>

            <div class="card mb-4 p-3">
                <h5 class="mb-3">Filter Options</h5>
                <div class="row g-3">
                    <div class="col-md-3">
                        <label for="facilityFilter" class="form-label">Facility</label>
                        <select id="facilityFilter" class="form-select">
                            <option value="">All Facilities</option>
                            <option value="ITLEC 204">ITLEC 204</option>
                            <option value="NETLAB 211">NETLAB 211</option>
                            <option value="MISO Office">MISO Office</option>
                            <option value="Cy-Phy and MACC Research Lab">Cy-Phy and MACC Research Lab</option>
                            <option value="Reading Center">Reading Center</option>
                            <option value="Conference Room">Conference Room</option>
                            <option value="Office">Office</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="courseFilter" class="form-label">Program</label>
                        <select id="courseFilter" class="form-select">
                            <option value="">All Programs</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="departmentFilter" class="form-label">Department/Institution</label>
                        <input type="text" id="departmentFilter" class="form-control" list="departmentOptions" placeholder="Select or type department/institution">
                        <datalist id="departmentOptions">
                        </datalist>
                    </div>
                    <div class="col-md-3">
                        <label for="purposeFilter" class="form-label">Purpose</label>
                        <input type="text" id="purposeFilter" class="form-control" placeholder="Enter purpose">
                    </div>
                    <div class="col-md-3">
                        <label for="timeInFilter" class="form-label">Time In</label>
                        <input type="time" id="timeInFilter" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label for="timeOutFilter" class="form-label">Time Out</label>
                        <input type="time" id="timeOutFilter" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label for="startDate" class="form-label">Start Date</label>
                        <input type="date" id="startDate" class="form-control" />
                    </div>
                    <div class="col-md-3">
                        <label for="endDate" class="form-label">End Date</label>
                        <input type="date" id="endDate" class="form-control" />
                    </div>
                    <div class="col-md-12 d-flex justify-content-end mt-2">
                        <button id="applyFiltersBtn" class="btn btn-primary">
                            <i class="fas fa-filter me-1"></i>Apply Filters
                        </button>
                    </div>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card p-4">
                        <h6>Facility User Count</h6>
                        <canvas id="facilityChart" height="200"></canvas>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card p-4">
                        <h6>Program User Counts</h6>
                        <canvas id="courseChart" height="200"></canvas>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card p-4">
                        <h6>Peak Utilization (Hours / Days / Months)</h6>
                        <div class="mb-3">
                            <select id="peakViewSelect" class="form-select w-auto">
                                <option value="hours">Hourly</option>
                                <option value="days">Daily</option>
                                <option value="months">Monthly</option>

                            </select>
                        </div>
                        <canvas id="peakChart" height="200"></canvas>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-striped table-bordered" id="logsTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>UID</th>
                            <th>Name</th>
                            <th>Program</th>
                            <th>Department/Institution</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                            <th>Date</th>
                            <th>Purpose</th>
                            <th>Facility</th>
                        </tr>
                    </thead>
                    <tbody id="logTableBody"></tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <button id="prevPageBtn" class="btn btn-secondary" disabled>Previous</button>
                <span id="paginationInfo"></span>
                <button id="nextPageBtn" class="btn btn-secondary" disabled>Next</button>
            </div>

            <div class="mb-3">
                <label for="downloadFormat" class="form-label">Download As:</label>
                <select id="downloadFormat" class="form-select w-auto d-inline-block me-2">
                    <option value="excel">Excel (.xlsx)</option>
                    <option value="csv">CSV (.csv)</option>
                    <option value="pdf">PDF (.pdf)</option>
                </select>
                <button id="downloadBtn" class="btn btn-success">
                    <i class="fas fa-download me-1"></i>Download
                </button>
            </div>
        </main>
    </div>

    @include('logs_script')
</body>

</html>
