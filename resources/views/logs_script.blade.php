<script>
    // Receive logs from PHP (Laravel Blade syntax) - Initial data to prevent empty state before first API fetch
    // This will be overwritten by the first fetchLatestLogs() call.
    let allLogs = @json($logs);
    // Show/Hide Loader Functions
    function showLoader() {
        const overlay = document.getElementById('loading-overlay');
        overlay.classList.add('visible');
    }

    function hideLoader() {
        const overlay = document.getElementById('loading-overlay');
        overlay.classList.remove('visible');
    }
    // Global variables
    let filteredLogsCache = [...allLogs];
    let currentPage = 1;
    const rowsPerPage = 10;
    const POLLING_INTERVAL_LOGS = 5000; // Poll every 5 seconds (adjust as needed)

    // Chart instances
    let facilityChart, courseChart, peakChart;

    // ## NEW: CLSU Color Palette for Charts ##
    const clsuColors = {
        darkGreen: 'rgba(0, 90, 0, 0.7)',
        mediumGreen: 'rgba(46, 139, 87, 0.7)',
        gold: 'rgba(255, 193, 7, 0.7)',
        blue: 'rgba(0, 123, 255, 0.7)',
        red: 'rgba(220, 53, 69, 0.7)',
        cyan: 'rgba(23, 162, 184, 0.7)',
        orange: 'rgba(253, 126, 20, 0.7)',
        gray: 'rgba(108, 117, 125, 0.7)',
    };
    const chartColorPalette = Object.values(clsuColors);

    // Course and Department/Institution options from the provided manual_time_in_out.blade.php
    const courseOptions = {
        "College of Agriculture": ["Bachelor of Science in Agribusiness (BSAb)", " Bachelor of Science in Agriculture (BSA)"],
        "College of Arts & Social Sciences": ["Bachelor of Arts in Filipino (BAFil)", "Bachelor of Arts in International Studies (BAIS)", "Bachelor of Arts in Literature (BaLit)",
            "Bachelor of Arts in Social Sciences (BASS)", "Bachelor of Science in Development Communication (BSDC)", "Bachelor of Science in Psychology (BSPsych)"
        ],
        "College of Business Administration & Accountancy": ["Bachelor of Science in Accountancy (BSAc)", "Bachelor of Science in Business Administration (BSBA)", "Bachelor of Science in Entrepreneurship (BSEntrep)",
            "Bachelor of Science in Management Accounting (BSMA)"
        ],
        "College of Education": ["Bachelor of Culture and Arts Education (BCAEd)", "Bachelor of Early Childhood Education (BECed)", "Bachelor of Elementary Education (BEEd)", "Bachelor of Physical Education (BPEd)",
            "Bachelor of Secondary Education (BSEd)", "Bachelor of Technology and Livelihood Education (BTLEd)"
        ],
        "College of Engineering": ["Bachelor of Science in Agricultural and Biosystems Engineering (BASABE)", "Bachelor of Science in Civil Engineering (BSCE)", "Bachelor of Science in Information Technology (BSIT)"],
        "College of Home Science and Industry": ["Bachelor of Science in Textile and Fashion Technology (BSTFT)", "Bachelor of Science in Food Technology (BSFT)", "Bachelor of Science in Hospitality Management (BSHM)",
            "Bachelor of Science in Tourism Management (BSTM)"
        ],
        "College of Science": ["Bachelor of Science in Biology (BSBio)", "Bachelor of Science in Chemistry (BSChem)", "Bachelor of Science in Environmental Science (BSES)",
            "Bachelor of Science in Mathematics (BSMath)", "Bachelor of Science in Statistics (BSStat)", "Bachelor of Science in Meteorology (BSMet)"
        ],
        "College of Fisheries": ["Bachelor of Science in Fisheries (BSF)"],
        " College of Veterinary Science & Medicine": ["Doctor of Veterinary Medicine (DVM)"]
    };

    /**
     * Populates the Course filter dropdown based on the selected Department/Institution.
     */
    function populateCourseFilter() {
        const departmentInput = document.getElementById('departmentFilter');
        const courseFilter = document.getElementById('courseFilter');
        const selectedDept = departmentInput.value.trim(); // Use value from input

        // Store the currently selected course before clearing options
        const currentSelectedCourse = courseFilter.value;

        // Clear existing options
        courseFilter.innerHTML = '<option value="">All Courses</option>';

        // If the typed department matches one of the known departments, populate its courses
        if (selectedDept && courseOptions[selectedDept]) {
            courseOptions[selectedDept].forEach(course => {
                const option = document.createElement('option');
                option.value = course;
                option.textContent = course;
                courseFilter.appendChild(option);
            });
        } else {
            // If "All Departments" or a custom/unknown department is selected/typed,
            // add all courses from all departments to the list
            const allCourses = new Set();
            Object.values(courseOptions).forEach(courses => {
                courses.forEach(course => allCourses.add(course));
            });
            Array.from(allCourses).sort().forEach(course => {
                const option = document.createElement('option');
                option.value = course;
                option.textContent = course;
                courseFilter.appendChild(option);
            });
        }

        // Attempt to re-select the course that was previously selected
        if (currentSelectedCourse) {
            courseFilter.value = currentSelectedCourse;
        }
    }

    /**
     * Populates the Department/Institution datalist.
     */
    function populateDepartmentDatalist() {
        const departmentDatalist = document.getElementById('departmentOptions');
        // Clear existing options
        departmentDatalist.innerHTML = '';

        // Get unique department/institution names from courseOptions
        const departments = Object.keys(courseOptions).sort();
        departments.forEach(dept => {
            const option = document.createElement('option');
            option.value = dept;
            departmentDatalist.appendChild(option);
        });
    }

    /**
     * Filters the logs based on selected criteria from the UI.
     * Updates the filteredLogsCache and re-renders the table and charts.
     */
    function filterLogs() {
        showLoader(); // Show loader at the start of filtering

        // Use a slight delay to allow the loader to appear for a better user experience
        setTimeout(() => {
            const facility = document.getElementById('facilityFilter').value;
            const course = document.getElementById('courseFilter').value;
            const department = document.getElementById('departmentFilter').value.toLowerCase(); // Get value from input
            const purpose = document.getElementById('purposeFilter').value.toLowerCase();
            const timeIn = document.getElementById('timeInFilter').value;
            const timeOut = document.getElementById('timeOutFilter').value;
            const startDate = document.getElementById("startDate").value;
            const endDate = document.getElementById("endDate").value;
            const searchKeyword = document.getElementById('searchInput').value.toLowerCase();


            filteredLogsCache = allLogs.filter(log => {
                const logDate = log.date ? new Date(log.date + 'T00:00:00') : null; // Ensure date parsing without time zone issues

                const facilityMatch = (facility === '' || log.facility === facility);

                // Department/Institution match for both typed and selected values
                const departmentMatch = (department === '' || (log.department && log.department.toLowerCase().includes(department)) || (log.institution && log.institution.toLowerCase().includes(department)));

                const courseMatch = (course === '' || log.course === course);
                const purposeMatch = (purpose === '' || (log.purpose && log.purpose.toLowerCase().includes(purpose)));

                let timeInMatch = true;
                if (timeIn && log.time) {
                    try {
                        const logTimeIn = new Date(`2000-01-01 ${log.time}`);
                        const filterTimeIn = new Date(`2000-01-01 ${timeIn}`);
                        timeInMatch = logTimeIn.getTime() >= filterTimeIn.getTime();
                    } catch (e) {
                        console.warn("Error parsing log.time for timeInFilter:", log.time, e);
                        timeInMatch = false; // Exclude if time format is invalid
                    }
                }

                let timeOutMatch = true;
                if (timeOut && log.time_out) {
                    try {
                        const logTimeOut = new Date(`2000-01-01 ${log.time_out}`);
                        const filterTimeOut = new Date(`2000-01-01 ${timeOut}`);
                        timeOutMatch = logTimeOut.getTime() <= filterTimeOut.getTime();
                    } catch (e) {
                        console.warn("Error parsing log.time_out for timeOutFilter:", log.time_out, e);
                        timeOutMatch = false; // Exclude if time format is invalid
                    }
                }

                let dateMatch = true;
                if (logDate) {
                    const start = startDate ? new Date(startDate + 'T00:00:00') : null;
                    const end = endDate ? new Date(endDate + 'T00:00:00') : null;

                    if (start && end) {
                        dateMatch = logDate >= start && logDate <= end;
                    } else if (start) {
                        dateMatch = logDate >= start;
                    } else if (end) {
                        dateMatch = logDate <= end;
                    }
                }

                // General search input filter
                const generalSearchMatch = Object.values(log).some(value =>
                    String(value).toLowerCase().includes(searchKeyword)
                );


                return facilityMatch && courseMatch && departmentMatch && purposeMatch && timeInMatch && timeOutMatch && dateMatch && generalSearchMatch;
            });

            currentPage = 1; // Reset to first page on filter
            displayLogs();
            updatePaginationButtons();
            updatePaginationInfo();
            updateCharts(); // ## REVERTED: Call original updateCharts function ##

            hideLoader(); // Hide loader after all rendering is complete
        }, 300); // 300ms delay to ensure loader is visible
    }

    /**
     * Displays logs for the current page in the table.
     */
    function displayLogs() {
        const tbody = document.getElementById('logTableBody');
        tbody.innerHTML = '';

        const start = (currentPage - 1) * rowsPerPage;
        const end = start + rowsPerPage;
        const pageLogs = filteredLogsCache.slice(start, end);

        if (pageLogs.length === 0) {
            tbody.innerHTML = '<tr><td colspan="10" class="text-center">No records found.</td></tr>';
            return;
        }

        pageLogs.forEach((log, index) => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${start + index + 1}</td>
                <td>${log.uid || '-'}</td>
                <td>${log.username || '-'}</td>
                <td>${log.course || '-'}</td>
                <td>${log.department || log.institution || '-'}</td>
                <td>${log.time || '-'}</td>
                <td>${log.time_out || '-'}</td>
                <td>${log.date || '-'}</td>
                <td>${log.purpose || '-'}</td>
                <td>${log.facility || '-'}</td>
            `;
            tbody.appendChild(tr);
        });
    }

    /**
     * Updates the state of pagination buttons (enabled/disabled).
     */
    function updatePaginationButtons() {
        const totalPages = Math.ceil(filteredLogsCache.length / rowsPerPage);
        document.getElementById('prevPageBtn').disabled = currentPage <= 1;
        document.getElementById('nextPageBtn').disabled = currentPage >= totalPages || totalPages === 0;
    }

    /**
     * Updates the pagination information text (e.g., "Page 1 of 5 (50 records)").
     */
    function updatePaginationInfo() {
        const totalPages = Math.ceil(filteredLogsCache.length / rowsPerPage);
        const info = totalPages === 0 ?
            'No records to show' :
            `Page ${currentPage} of ${totalPages} (${filteredLogsCache.length} records)`;
        document.getElementById('paginationInfo').textContent = info;
    }

    /**
     * Navigates to the previous page.
     */
    function goToPrevPage() {
        if (currentPage > 1) {
            currentPage--;
            displayLogs();
            updatePaginationButtons();
            updatePaginationInfo();
        }
    }

    /**
     * Navigates to the next page.
     */
    function goToNextPage() {
        const totalPages = Math.ceil(filteredLogsCache.length / rowsPerPage);
        if (currentPage < totalPages) {
            currentPage++;
            displayLogs();
            updatePaginationButtons();
            updatePaginationInfo();
        }
    }

    // --- Data Analytics and Charting ---

    /**
     * Processes raw log data to extract counts and utilization summaries for charts.
     * @param {Array} logs - The array of log objects (e.g., filteredLogsCache).
     * @returns {Object} An object containing processed data for various charts.
     */
    function processChartData(logs) {
        const data = {
            facilityCounts: {},
            courseCounts: {},
            dayCounts: {},
            hourCounts: {},
            monthCounts: {},
            facilityUtilizationMinutes: {}, // For detailed utilization time
        };

        logs.forEach(log => {
            // User Counts (Facility, Course)
            const facility = log.facility || 'N/A';
            data.facilityCounts[facility] = (data.facilityCounts[facility] || 0) + 1;

            const course = log.course || 'N/A';
            data.courseCounts[course] = (data.courseCounts[course] || 0) + 1;

            // Date and Time based counts (Day, Hour, Month)
            if (log.date) {
                data.dayCounts[log.date] = (data.dayCounts[log.date] || 0) + 1; //YYYY-MM-DD

                const month = log.date.slice(0, 7); //YYYY-MM
                data.monthCounts[month] = (data.monthCounts[month] || 0) + 1;

                if (log.time) {
                    try {
                        const timeParts = log.time.split(' ');
                        let hours;
                        if (timeParts.length === 2) { // Format like "HH:MM AM/PM"
                            let [h, m] = timeParts[0].split(':').map(Number);
                            const meridian = timeParts[1];
                            if (meridian === 'PM' && h !== 12) hours = h + 12;
                            else if (meridian === 'AM' && h === 12) hours = 0; // 12 AM is 00 hours
                            else hours = h;
                        } else if (timeParts.length === 1 && timeParts[0].includes(':')) { // Assume 24-hour "HH:MM"
                            hours = parseInt(timeParts[0].split(':')[0], 10);
                        } else {
                            hours = null; // Unexpected format
                        }
                        if (hours !== null && !isNaN(hours)) {
                            data.hourCounts[hours] = (data.hourCounts[hours] || 0) + 1;
                        }
                    } catch (e) {
                        console.warn("Error parsing log.time for hourCounts:", log.time, e);
                    }
                }
            }

            // Facility Utilization Time Summary
            if (log.facility && log.date && log.time && log.time_out) {
                try {
                    const dateTimeIn = new Date(`${log.date} ${log.time}`);
                    const dateTimeOut = new Date(`${log.date} ${log.time_out}`);

                    if (!isNaN(dateTimeIn.getTime()) && !isNaN(dateTimeOut.getTime()) && dateTimeOut > dateTimeIn) {
                        const durationMs = dateTimeOut.getTime() - dateTimeIn.getTime();
                        const durationMinutes = durationMs / (1000 * 60);

                        if (!data.facilityUtilizationMinutes[facility]) {
                            data.facilityUtilizationMinutes[facility] = {};
                        }
                        data.facilityUtilizationMinutes[facility].totalMinutes = (data.facilityUtilizationMinutes[facility].totalMinutes || 0) + durationMinutes;
                        data.facilityUtilizationMinutes[facility].visits = (data.facilityUtilizationMinutes[facility].visits || 0) + 1;
                    }
                } catch (e) {
                    console.warn("Error calculating facility utilization for log:", log, e);
                }
            }
        });
        return data;
    }

    /**
     * Initializes or updates the Facility User Count chart.
     * @param {Object} counts - Object with facility counts.
     */
    function updateFacilityChart(counts) {
        if (facilityChart) facilityChart.destroy();

        const labels = Object.keys(counts);
        const data = Object.values(counts);
        const totalUsers = data.reduce((a, b) => a + b, 0);

        facilityChart = new Chart(document.getElementById('facilityChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Users',
                    data: data,
                    backgroundColor: clsuColors.darkGreen, // ## UPDATED: Use CLSU color ##
                    borderColor: clsuColors.darkGreen.replace('0.7', '1'),
                    borderWidth: 1
                }]
            },
            options: {
                // ## FIX KEPT ##
                responsive: true,
                maintainAspectRatio: false, // Allows chart to fill container
                // ## FIX KEPT ##
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: true,
                        text: 'Users per Facility'
                    },
                    // ## NEW: Add percentage to tooltip ##
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.dataset.label || '';
                                const value = context.parsed.y;
                                const percentage = totalUsers > 0 ? (value / totalUsers * 100).toFixed(1) : 0;
                                return `${label}: ${value} users (${percentage}%)`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Number of Users'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Facility'
                        }
                    }
                }
            }
        });
    }

    /**
     * Initializes or updates the Course User Counts chart.
     * @param {Object} counts - Object with course counts.
     */
    function updateCourseChart(counts) {
        if (courseChart) courseChart.destroy();

        // ## START: Top 10 + "Others" logic ##
        const sortedCounts = Object.entries(counts)
            .sort(([, a], [, b]) => b - a); // Sort by value descending

        let labels = [];
        let data = [];
        let othersValue = 0;
        const topN = 10; // Show top 10

        sortedCounts.forEach((entry, index) => {
            const [fullLabel, value] = entry; // Get the full label

            if (index < topN) {
                // ## START: Acronym Logic ##
                // Try to find an acronym like (BSIT) at the end of the string
                const match = fullLabel.match(/\(([^)]+)\)$/);
                // Use the acronym (match[1]) if found, otherwise use the full label
                const finalLabel = match ? match[1] : fullLabel;
                // ## END: Acronym Logic ##

                labels.push(finalLabel); // Push the processed (acronym) label
                data.push(value);
            } else {
                othersValue += value;
            }
        });

        // Add the "Others" category if there's any value
        if (othersValue > 0) {
            labels.push('Others');
            data.push(othersValue);
        }
        // ## END: Top 10 + "Others" logic ##

        const totalUsers = data.reduce((a, b) => a + b, 0);

        courseChart = new Chart(document.getElementById('courseChart').getContext('2d'), {
            type: 'pie',
            data: {
                labels: labels, // Use new processed labels (acronyms)
                datasets: [{
                    label: 'Users',
                    data: data, // Use new processed data
                    backgroundColor: chartColorPalette, // ## UPDATED: Use CLSU palette ##
                    borderColor: '#fff',
                    borderWidth: 2
                }]
            },
            options: {
                // ## FIX KEPT ##
                responsive: true,
                maintainAspectRatio: false, // Allows chart to fill container
                // ## FIX KEPT ##
                plugins: {
                    legend: {
                        position: 'right',
                        // ## NEW: Add percentage to legend labels ##
                        labels: {
                            generateLabels: function(chart) {
                                const data = chart.data;
                                if (data.labels.length && data.datasets.length) {
                                    return data.labels.map((label, i) => {
                                        const meta = chart.getDatasetMeta(0);
                                        const ds = data.datasets[0];
                                        const value = ds.data[i];
                                        const percentage = totalUsers > 0 ? (value / totalUsers * 100).toFixed(1) : 0;
                                        return {
                                            text: `${label} (${percentage}%)`, // e.g., "BSIT (40.5%)"
                                            fillStyle: ds.backgroundColor[i],
                                            strokeStyle: ds.borderColor[i],
                                            lineWidth: ds.borderWidth,
                                            hidden: isNaN(ds.data[i]) || meta.data[i].hidden,
                                            index: i
                                        };
                                    });
                                }
                                return [];
                            }
                        }
                    },
                    title: {
                        display: true,
                        text: 'Users per Program'
                    },
                    // ## NEW: Add percentage to tooltip ##
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed;
                                const percentage = totalUsers > 0 ? (value / totalUsers * 100).toFixed(1) : 0;
                                return `${label}: ${value} users (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
    }

    /**
     * Initializes or updates the Peak Utilization chart based on selected view (hours/days/months).
     * @param {Object} data - Processed chart data containing hourCounts, dayCounts, monthCounts.
     * @param {string} view - 'hours', 'days', or 'months'.
     */
    function updatePeakChart(data, view) {
        if (peakChart) peakChart.destroy();

        let labels = [];
        let chartData = [];
        let chartLabel = '';
        let chartBackgroundColor = '';
        let chartBorderColor = '';
        let chartType = 'line'; // Changed to line chart

        if (view === 'hours') {
            // Create full 24-hour range (0-23) and fill with data or 0
            labels = [];
            chartData = [];
            for (let hour = 0; hour < 24; hour++) {
                labels.push(`${hour.toString().padStart(2, '0')}:00`);
                chartData.push(data.hourCounts[hour] || 0);
            }
            chartLabel = 'Peak Hour Usage';
            chartBackgroundColor = clsuColors.blue.replace('0.7', '0.2'); // ## UPDATED: Use CLSU color ##
            chartBorderColor = clsuColors.blue.replace('0.7', '1');
        } else if (view === 'days') {
            // Sort days chronologically
            const sortedDays = Object.keys(data.dayCounts).sort();
            labels = sortedDays;
            chartData = sortedDays.map(day => data.dayCounts[day]);
            chartLabel = 'Peak Day Usage';
            chartBackgroundColor = clsuColors.mediumGreen.replace('0.7', '0.2'); // ## UPDATED: Use CLSU color ##
            chartBorderColor = clsuColors.mediumGreen.replace('0.7', '1');
        } else if (view === 'months') {
            // Sort months chronologically
            const sortedMonths = Object.keys(data.monthCounts).sort();
            labels = sortedMonths;
            chartData = sortedMonths.map(month => data.monthCounts[month]);
            chartLabel = 'Peak Month Usage';
            chartBackgroundColor = clsuColors.gold.replace('0.7', '0.2'); // ## UPDATED: Use CLSU color ##
            chartBorderColor = clsuColors.gold.replace('0.7', '1');
        }

        peakChart = new Chart(document.getElementById('peakChart').getContext('2d'), {
            type: chartType,
            data: {
                labels: labels,
                datasets: [{
                    label: chartLabel,
                    data: chartData,
                    backgroundColor: chartBackgroundColor,
                    borderColor: chartBorderColor,
                    borderWidth: 2,
                    fill: true, // Fill area under the line
                    tension: 0.4, // Smooth curve
                    pointBackgroundColor: chartBorderColor,
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointHoverBackgroundColor: chartBorderColor,
                    pointHoverBorderColor: '#fff',
                    pointHoverBorderWidth: 2
                }]
            },
            options: {
                // ## FIX KEPT ##
                responsive: true,
                maintainAspectRatio: false, // Allows chart to fill container
                // ## FIX KEPT ##
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    },
                    title: {
                        display: true,
                        text: chartLabel,
                        font: {
                            size: 16,
                            weight: 'bold'
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: chartBorderColor,
                        borderWidth: 1,
                        callbacks: {
                            label: function(context) {
                                // ## START ENHANCEMENT: Add percentage to tooltip ##
                                const totalUsers = context.dataset.data.reduce((a, b) => a + b, 0);
                                const value = context.parsed.y;
                                const percentage = totalUsers > 0 ? (value / totalUsers * 100).toFixed(1) : 0;
                                return `${context.dataset.label}: ${value} users (${percentage}%)`;
                                // ## END ENHANCEMENT ##
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Number of Users',
                            font: {
                                size: 12,
                                weight: 'bold'
                            }
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.1)'
                        },
                        ticks: {
                            precision: 0 // Show whole numbers only
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: (view === 'hours' ? 'Hour of Day' : view === 'days' ? 'Date' : 'Month'),
                            font: {
                                size: 12,
                                weight: 'bold'
                            }
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.1)'
                        },
                        ticks: {
                            maxRotation: view === 'days' ? 45 : 0, // Rotate labels for days view if needed
                            maxTicksLimit: view === 'hours' ? 24 : (view === 'days' ? 15 : 12) // Limit ticks for readability
                        }
                    }
                },
                elements: {
                    point: {
                        hoverRadius: 8
                    }
                },
                animation: {
                    duration: 750,
                    easing: 'easeInOutQuart'
                }
            }
        });
    }

    /**
     * Updates all charts based on the current filteredLogsCache.
     */
    function updateCharts() {
        const chartData = processChartData(filteredLogsCache);
        updateFacilityChart(chartData.facilityCounts);
        updateCourseChart(chartData.courseCounts);
        const peakView = document.getElementById('peakViewSelect').value;
        updatePeakChart(chartData, peakView);
    }

    // --- Polling for Live Data Updates ---

    async function fetchLatestLogs() {
        try {
            // Fetch all logs from the API endpoint
            // Using a relative path /api/all-logs is generally best if Laravel handles the base URL.
            const response = await fetch('/api/all-logs');
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const latestLogs = await response.json();

            // Check if data has actually changed to avoid unnecessary re-renders
            // This is a simple deep comparison of JSON stringified versions.
            // For very large datasets, a more sophisticated change detection (e.g., backend timestamp, hash) might be needed.
            if (JSON.stringify(allLogs) !== JSON.stringify(latestLogs)) {
                // Update allLogs with the latest data
                allLogs = latestLogs;

                // Re-apply current filters to the new data
                // This will refresh table, pagination, and charts with the latest data
                // while preserving the user's selected filters.
                filterLogs();
            }
        } catch (error) {
            console.error('Error fetching latest logs:', error);
            // Optionally, show a user-friendly message or log to a server
        } finally {
            hideLoader(); // Ensure loader is hidden after fetch, regardless of success or failure
        }
    }

    // Helper Function for Time Parsing in PDF
    function parseTimeStringPDF(timeStr, dateStr) {
        if (!timeStr || !dateStr) return null;
        try {
            const cleanTime = String(timeStr).trim();
            const timeParts = cleanTime.split(' ');
            let [hours, minutes] = timeParts[0].split(':').map(Number);
            const meridian = timeParts[1];
            if (meridian === 'PM' && hours !== 12) hours += 12;
            else if (meridian === 'AM' && hours === 12) hours = 0;
            const dt = new Date(`${dateStr}T${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:00`);
            return isNaN(dt.getTime()) ? null : dt;
        } catch (e) {
            return null;
        }
    }


    // Download filtered logs
    function downloadLogs() {
        const format = document.getElementById('downloadFormat').value;
        const startDate = document.getElementById("startDate").value;
        const endDate = document.getElementById("endDate").value;

        // Check if both start and end dates are provided
        if (!startDate || !endDate) {
            alert('Please provide both a Start Date and an End Date to download logs.');
            return; // Stop the function if dates are not provided
        }

        if (filteredLogsCache.length === 0) {
            alert('No data to download based on current filters and date range!');
            return;
        }

        showLoader(); // Show loader before starting the download process

        // Wrap the download logic in a setTimeout to allow the loader to render
        setTimeout(() => {
            try {
                if (format === 'excel') {
                    const wsData = [
                        ['#', 'UID', 'Name', 'Course', 'Department', 'Time In', 'Time Out', 'Date', 'Purpose', 'Facility'],
                        ...filteredLogsCache.map((log, i) => [
                            i + 1,
                            log.uid,
                            log.username,
                            log.course,
                            log.department,
                            log.time,
                            log.time_out,
                            log.date,
                            log.purpose,
                            log.facility
                        ])
                    ];
                    const ws = XLSX.utils.aoa_to_sheet(wsData);
                    const wb = XLSX.utils.book_new();
                    XLSX.utils.book_append_sheet(wb, ws, 'Logs');
                    XLSX.writeFile(wb, 'Facility_Utilization_Report.xlsx');
                } else if (format === 'pdf') {
                    if (!window.jspdf || !window.jspdf.jsPDF) {
                        alert("jsPDF is not loaded properly.");
                        return;
                    }

                    const {
                        jsPDF
                    } = window.jspdf;
                    const doc = new jsPDF('l', 'pt', 'legal'); // landscape, points, legal size

                    const margin = 40;
                    const pageWidth = doc.internal.pageSize.getWidth();
                    const pageHeight = doc.internal.pageSize.getHeight();
                    let y = margin;

                    // Header with logo and text (Using asset() helper for correct URL)
                    const logoWidth = 60;
                    const logoHeight = 60;
                    const spacing = 10;
                    const centerX = pageWidth / 2;
                    const startX = centerX - (logoWidth + spacing + 320) / 2; // Adjusted for text width

                    // CORRECTED: Ensure the asset path is correct from the public directory root
                    const logoUrl = "{{ asset('images/clsu.png') }}";

                    try {
                        doc.addImage(logoUrl, 'PNG', startX, y, logoWidth, logoHeight);
                    } catch (e) {
                        console.error("Failed to add CLSU Logo to PDF from URL:", e);
                    }

                    // Header Text
                    doc.setFont("helvetica", "normal");
                    doc.setFontSize(11);
                    doc.text("Republic of the Philippines", centerX, y + 10, {
                        align: "center"
                    });

                    doc.setFont("helvetica", "bold");
                    doc.setFontSize(14);
                    doc.text("CENTRAL LUZON STATE UNIVERSITY", centerX, y + 26, {
                        align: "center"
                    });

                    doc.setFont("helvetica", "normal");
                    doc.setFontSize(11);
                    doc.text("Science City of Muñoz, Nueva Ecija", centerX, y + 40, {
                        align: "center"
                    });

                    doc.setFont("helvetica", "bold");
                    doc.setFontSize(12);
                    doc.text("COLLEGE OF ENGINEERING", centerX, y + 66, {
                        align: "center"
                    });

                    doc.setFont("helvetica", "normal");
                    doc.setFontSize(11);
                    doc.text("Department of Information Technology", centerX, y + 80, {
                        align: "center"
                    });

                    doc.setFont("helvetica", "bold");
                    doc.setFontSize(13);
                    doc.text("FACILITY UTILIZATION REPORT", centerX, y + 110, {
                        align: "center"
                    });

                    y += 140;

                    // REPORT SUMMARY
                    doc.setFont("helvetica", "bold");
                    doc.setFontSize(12);
                    doc.text("REPORT SUMMARY", margin, y);

                    // Date Made: (Right Aligned, First in the Date Area)
                    const currentDate = new Date();
                    const options = {
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric',
                        timeZone: 'Asia/Manila'
                    };
                    const formattedCurrentDate = currentDate.toLocaleDateString('en-US', options);

                    doc.setFont("helvetica", "bold");
                    doc.setFontSize(11);
                    const labelDateMade = "Date Made:";
                    const dateMadeText = `${formattedCurrentDate}`;
                    const dateMadeFullText = `${labelDateMade} ${dateMadeText}`;
                    const dateMadeFullWidth = doc.getTextWidth(dateMadeFullText);
                    const xStartMade = pageWidth - margin - dateMadeFullWidth;

                    doc.text(labelDateMade, xStartMade, y + 18, {
                        align: 'left'
                    });
                    doc.setFont("helvetica", "normal");
                    doc.text(dateMadeText, xStartMade + doc.getTextWidth(labelDateMade) + 5, y + 18, {
                        align: 'left'
                    });

                    let currentYForDateRange = y + 18;
                    if (startDate && endDate) {
                        currentYForDateRange += 18;
                        const labelDateRange = "Date Range:";

                        const startFormattedDate = new Date(startDate).toLocaleDateString('en-US', {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric'
                        });
                        const endFormattedDate = new Date(endDate).toLocaleDateString('en-US', {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric'
                        });

                        const dateRangeText = ` ${startFormattedDate} - ${endFormattedDate}`;
                        const dateRangeFullText = `${labelDateRange}${dateRangeText}`;
                        const dateRangeFullWidth = doc.getTextWidth(dateRangeFullText);
                        const xStartRange = pageWidth - margin - dateRangeFullWidth;

                        doc.setFont("helvetica", "bold");
                        doc.setFontSize(11);
                        doc.text(labelDateRange, xStartRange, currentYForDateRange, {
                            align: 'left'
                        });
                        doc.setFont("helvetica", "normal");
                        doc.text(dateRangeText, xStartRange + doc.getTextWidth(labelDateRange) + 5, currentYForDateRange, {
                            align: 'left'
                        });
                    }

                    y = currentYForDateRange - 13;

                    doc.setFont("helvetica", "normal");
                    doc.setFontSize(11);
                    doc.text(`Total Records: ${filteredLogsCache.length}`, margin, y);

                    const facilityFilter = document.getElementById('facilityFilter').value;
                    const courseFilter = document.getElementById('courseFilter').value;
                    const departmentFilter = document.getElementById('departmentFilter').value;

                    if (facilityFilter || courseFilter || departmentFilter) {
                        y += 18;
                        doc.setFont("helvetica", "bold");
                        doc.text("Applied Filters:", margin, y);
                        doc.setFont("helvetica", "normal");

                        y += 15;
                        if (facilityFilter) {
                            doc.text(`Facility: ${facilityFilter}`, margin + 20, y);
                            y += 15;
                        }
                        if (courseFilter) {
                            doc.text(`Course: ${courseFilter}`, margin + 20, y);
                            y += 15;
                        }
                        if (departmentFilter) {
                            doc.text(`Department: ${departmentFilter}`, margin + 20, y);
                            y += 15;
                        }
                    }

                    y += 25;

                    if (y > pageHeight - 100) {
                        doc.addPage();
                        y = margin;
                    }

                    // User Counts by Facility
                    {
                        let currentY = y;
                        doc.setFont("helvetica", "bold");
                        doc.setFontSize(11);
                        doc.text("User Counts by Facility:", margin, currentY);
                        currentY += 15;

                        const facilityCounts = {};
                        filteredLogsCache.forEach(log => {
                            const fac = log.facility || "Unknown";
                            facilityCounts[fac] = (facilityCounts[fac] || 0) + 1;
                        });

                        doc.setFont("helvetica", "normal");
                        for (const [facility, count] of Object.entries(facilityCounts)) {
                            if (currentY > pageHeight - 100) {
                                doc.addPage();
                                currentY = margin;
                            }
                            doc.text(`${facility}: ${count} records`, margin + 15, currentY);
                            currentY += 15;
                        }
                        y = currentY + 10;
                    }

                    // MOST UTILIZED FACILITIES SECTION
                    {
                        if (y > pageHeight - 150) {
                            doc.addPage();
                            y = margin;
                        }
                        doc.setFont("helvetica", "bold");
                        doc.setFontSize(11);
                        doc.text("Most Utilized Facilities:", margin, y);
                        y += 18;

                        const totalUtilMap = {};
                        const uniqueFacs = [...new Set(filteredLogsCache.map(l => l.facility || 'Unknown'))];

                        uniqueFacs.forEach(fac => {
                            const facLogs = filteredLogsCache.filter(l => (l.facility || 'Unknown') === fac);
                            const dates = [...new Set(facLogs.map(l => l.date))];
                            let facTotalMinutes = 0;

                            dates.forEach(d => {
                                const dayLogs = facLogs.filter(l => l.date === d);
                                let earliestIn = null,
                                    latestOut = null;

                                dayLogs.forEach(l => {
                                    const tin = parseTimeStringPDF(l.time, l.date);
                                    const tout = parseTimeStringPDF(l.time_out, l.date);
                                    if (tin && (!earliestIn || tin < earliestIn)) earliestIn = tin;
                                    if (tout && (!latestOut || tout > latestOut)) latestOut = tout;
                                });

                                if (earliestIn && latestOut) {
                                    facTotalMinutes += Math.round((latestOut - earliestIn) / (1000 * 60));
                                }
                            });
                            totalUtilMap[fac] = facTotalMinutes;
                        });

                        // Sort descending by total minutes
                        const rankedFacs = Object.entries(totalUtilMap).sort((a, b) => b[1] - a[1]);

                        doc.setFont("helvetica", "normal");
                        doc.setFontSize(10);
                        rankedFacs.forEach(([facility, mins], index) => {
                            if (y > pageHeight - 50) {
                                doc.addPage();
                                y = margin;
                            }
                            const hrs = Math.floor(mins / 60);
                            const m = Math.round(mins % 60);
                            doc.text(`${index + 1}. ${facility}: ${hrs}h ${m}m total usage`, margin + 15, y);
                            y += 15;
                        });
                        y += 10;
                    }

                    // Detailed Daily Utilization Time Summary
                    {
                        if (y > pageHeight - 100) {
                            doc.addPage();
                            y = margin;
                        }

                        doc.setFont("helvetica", "bold");
                        doc.setFontSize(12);
                        doc.text("Daily Facility Utilization Summary (12 Hours: 7AM - 7PM)", margin, y);
                        y += 20;

                        const dailyAvailableMinutes = 12 * 60; // 720 minutes
                        const uniqueFacilities = [...new Set(filteredLogsCache.map(log => log.facility || 'Unknown'))];

                        uniqueFacilities.forEach(facility => {
                            if (y > pageHeight - 120) {
                                doc.addPage();
                                y = margin;
                            }

                            doc.setFont("helvetica", "bold");
                            doc.setFontSize(11);
                            doc.text(`Facility: ${facility}`, margin, y);
                            y += 15;

                            const facilityLogs = filteredLogsCache.filter(log => (log.facility || 'Unknown') === facility);
                            const facilityDates = [...new Set(facilityLogs.map(log => log.date).filter(date => date))].sort();

                            doc.setFontSize(8);
                            doc.text("Date", margin + 10, y);
                            doc.text("Utilized Time", margin + 80, y);
                            doc.text("Unutilized Time", margin + 180, y);
                            doc.text("Overtime", margin + 260, y);
                            doc.text("Limit", margin + 340, y);
                            doc.text("Utilization %", margin + 410, y);
                            y += 5;
                            doc.line(margin + 10, y, margin + 480, y);
                            y += 12;

                            doc.setFont("helvetica", "normal");
                            facilityDates.forEach(date => {
                                if (y > pageHeight - 30) {
                                    doc.addPage();
                                    y = margin;
                                }

                                const dayLogs = facilityLogs.filter(log => log.date === date);
                                let earliestIn = null,
                                    latestOut = null;

                                dayLogs.forEach(log => {
                                    const timeIn = parseTimeStringPDF(log.time, log.date);
                                    const timeOut = parseTimeStringPDF(log.time_out, log.date);
                                    if (timeIn && (!earliestIn || timeIn < earliestIn)) earliestIn = timeIn;
                                    if (timeOut && (!latestOut || timeOut > latestOut)) latestOut = timeOut;
                                });

                                if (earliestIn && latestOut) {
                                    // Define shift boundaries for the specific date
                                    const shiftStart = new Date(`${date}T07:00:00`);
                                    const shiftEnd = new Date(`${date}T19:00:00`);

                                    // Calculate Standard Utilized Time (within 7am-7pm)
                                    const effectiveIn = earliestIn < shiftStart ? shiftStart : earliestIn;
                                    const effectiveOut = latestOut > shiftEnd ? shiftEnd : latestOut;

                                    let utilizedMinutes = 0;
                                    if (effectiveOut > effectiveIn) {
                                        utilizedMinutes = Math.round((effectiveOut - effectiveIn) / (1000 * 60));
                                    }

                                    // Calculate Overtime (Time spent outside 7am-7pm)
                                    let overtimeMinutes = 0;
                                    if (earliestIn < shiftStart) {
                                        overtimeMinutes += Math.round((shiftStart - earliestIn) / (1000 * 60));
                                    }
                                    if (latestOut > shiftEnd) {
                                        overtimeMinutes += Math.round((latestOut - shiftEnd) / (1000 * 60));
                                    }

                                    let unutilizedMinutes = Math.max(0, dailyAvailableMinutes - utilizedMinutes);
                                    let utilizationPercent = ((utilizedMinutes / dailyAvailableMinutes) * 100).toFixed(1);

                                    const formatTime = (m) => {
                                        const hrs = Math.floor(m / 60);
                                        const mins = Math.round(m % 60);
                                        return `${hrs}h ${mins}m`;
                                    };

                                    doc.text(date, margin + 10, y);
                                    doc.text(formatTime(utilizedMinutes), margin + 80, y);
                                    doc.text(formatTime(unutilizedMinutes), margin + 180, y);

                                    if (overtimeMinutes > 0) doc.setFont("helvetica", "bold");
                                    doc.text(formatTime(overtimeMinutes), margin + 260, y);
                                    doc.setFont("helvetica", "normal");

                                    doc.text("12h 0m", margin + 340, y);
                                    doc.text(`${utilizationPercent}%`, margin + 410, y);
                                    y += 12;
                                }
                            });
                            y += 15;
                        });
                    }

                    // Main Logs Table
                    const headers = [
                        ['#', 'UID', 'Name', 'Course', 'Department', 'Time In', 'Time Out', 'Date', 'Purpose', 'Facility']
                    ];
                    const tableData = filteredLogsCache.map((log, i) => [
                        i + 1, log.uid || '-', log.username || '-', log.course || '-', log.department || '-',
                        log.time || '-', log.time_out || '-', log.date || '-', log.purpose || '-', log.facility || '-'
                    ]);

                    doc.autoTable({
                        head: headers,
                        body: tableData,
                        startY: y,
                        margin: {
                            top: margin,
                            left: margin,
                            right: margin,
                            bottom: margin
                        },
                        styles: {
                            fontSize: 9,
                            cellPadding: 4,
                            overflow: 'linebreak',
                            valign: 'middle'
                        },
                        headStyles: {
                            fillColor: [0, 90, 0],
                            textColor: 255,
                            fontStyle: 'bold'
                        },
                        alternateRowStyles: {
                            fillColor: [240, 240, 240]
                        },
                        didDrawPage: (data) => {
                            let str = "Page " + doc.internal.getNumberOfPages();
                            doc.setFontSize(9);
                            doc.text(str, pageWidth - margin, pageHeight - 10, {
                                align: 'right'
                            });
                        }
                    });

                    doc.save('Facility_Utilization_Report.pdf');
                } else if (format === 'csv') {
                    // CSV Logic stays the same
                    const header = ['#', 'UID', 'Name', 'Course', 'Department', 'Time In', 'Time Out', 'Date', 'Purpose', 'Facility'];
                    const rows = filteredLogsCache.map((log, i) => [
                        i + 1, log.uid, log.username, log.course, log.department, log.time, log.time_out, log.date, log.purpose, log.facility
                    ]);
                    let csvContent = header.join(',') + '\n';
                    rows.forEach(row => {
                        csvContent += row.map(e => {
                            const str = String(e || '');
                            return str.includes(',') || str.includes('\n') || str.includes('"') ? `"${str.replace(/"/g, '""')}"` : str;
                        }).join(',') + '\n';
                    });
                    const blob = new Blob([csvContent], {
                        type: 'text/csv;charset=utf-8;'
                    });
                    const link = document.createElement('a');
                    const url = URL.createObjectURL(blob);
                    link.setAttribute('href', url);
                    link.setAttribute('download', 'Facility_Utilization_Report.csv');
                    link.click();
                }
            } catch (error) {
                console.error("Download failed:", error);
                alert("An error occurred while generating the report. Please try again.");
            } finally {
                hideLoader();
            }
        }, 300);
    }

    // --- Event Listeners ---
    document.addEventListener('DOMContentLoaded', () => {
        populateDepartmentDatalist();
        populateCourseFilter();
        fetchLatestLogs().then(() => {
            setInterval(fetchLatestLogs, POLLING_INTERVAL_LOGS);
        });

        document.getElementById('searchInput').addEventListener('input', filterLogs);
        document.getElementById('applyFiltersBtn').addEventListener('click', filterLogs);
        document.getElementById('prevPageBtn').addEventListener('click', goToPrevPage);
        document.getElementById('nextPageBtn').addEventListener('click', goToNextPage);
        document.getElementById('peakViewSelect').addEventListener('change', updateCharts);
        document.getElementById('departmentFilter').addEventListener('input', populateCourseFilter);
        document.getElementById('downloadBtn').addEventListener('click', downloadLogs);

        document.getElementById('searchButton').addEventListener('click', () => {
            const searchBar = document.getElementById('searchInput');
            searchBar.classList.toggle('show');
            if (searchBar.classList.contains('show')) searchBar.focus();
            else {
                searchBar.value = '';
                filterLogs();
            }
        });

        document.getElementById('sidebarToggleBtn').addEventListener('click', () => {
            document.getElementById('sidebar').classList.toggle('collapsed');
        });
    });
</script>
