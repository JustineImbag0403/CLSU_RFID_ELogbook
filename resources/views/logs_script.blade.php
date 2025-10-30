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

                    // By Facility User Counts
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

                    // Fixed Facility Utilization Time Summary - Accurate calculation based on facility usage periods
                    {
                        if (y > pageHeight - 100) {
                            doc.addPage();
                            y = margin;
                        }

                        doc.setFont("helvetica", "bold");
                        doc.setFontSize(12);
                        doc.text("Facility Utilization Time Summary (24 Hours Operation)", margin, y);
                        y += 20;

                        // Available hours: 24 hours = 1440 minutes
                        const dailyAvailableMinutes = 24 * 60; // 1440 minutes

                        // Get ALL unique facilities from FILTERED logs
                        const uniqueFacilities = [...new Set(filteredLogsCache.map(log => log.facility || 'Unknown'))];

                        // If no filtered logs exist, skip this section
                        if (filteredLogsCache.length === 0) {
                            doc.setFont("helvetica", "normal");
                            doc.setFontSize(10);
                            doc.text("No logs available in filtered results.", margin, y);
                            y += 20;
                        } else {
                            // Process each facility
                            uniqueFacilities.forEach(facility => {
                                if (y > pageHeight - 100) {
                                    doc.addPage();
                                    y = margin;
                                }

                                // Facility header
                                doc.setFont("helvetica", "bold");
                                doc.setFontSize(11);
                                doc.text(`Facility: ${facility}`, margin, y);
                                y += 15;

                                // Get all logs for this facility from filtered data
                                const facilityLogs = filteredLogsCache.filter(log => (log.facility || 'Unknown') === facility);

                                // Get all dates where this facility appears in filtered logs
                                const facilityDates = [...new Set(facilityLogs.map(log => log.date).filter(date => date))].sort();

                                if (facilityDates.length === 0) {
                                    // Facility exists in filtered data but has no valid dates
                                    doc.setFont("helvetica", "italic");
                                    doc.setFontSize(10);
                                    doc.text("No date information available for this facility in filtered results.", margin + 10, y);
                                    y += 25;
                                    return; // Skip to next facility
                                }

                                // Enhanced time parsing function
                                function parseTimeString(timeStr, dateStr) {
                                    if (!timeStr || !dateStr) return null;

                                    // Convert to strings and clean
                                    const cleanTime = String(timeStr).trim();
                                    const cleanDate = String(dateStr).trim();

                                    if (!cleanTime || !cleanDate || cleanTime === '' || cleanDate === '') return null;

                                    try {
                                        // Parse date components first
                                        let year, month, day;
                                        const dateParts = cleanDate.split(/[-\/\.]/);

                                        if (dateParts.length >= 3) {
                                            if (dateParts[0].length === 4) {
                                                // YYYY-MM-DD format
                                                year = parseInt(dateParts[0]);
                                                month = parseInt(dateParts[1]) - 1;
                                                day = parseInt(dateParts[2]);
                                            } else if (dateParts[2].length === 4) {
                                                // MM/DD/YYYY format
                                                month = parseInt(dateParts[0]) - 1;
                                                day = parseInt(dateParts[1]);
                                                year = parseInt(dateParts[2]);
                                            } else {
                                                // Handle 2-digit years
                                                month = parseInt(dateParts[0]) - 1;
                                                day = parseInt(dateParts[1]);
                                                year = parseInt(dateParts[2]);
                                                if (year < 50) year += 2000;
                                                else if (year < 100) year += 1900;
                                            }
                                        } else {
                                            return null;
                                        }

                                        // Parse time components with comprehensive regex
                                        let timeRegex = /^(\d{1,2})[:.]?(\d{2})(?:[:.](\d{2}))?(?:\s*(AM|PM|am|pm))?$/;
                                        let match = cleanTime.match(timeRegex);

                                        // Try parsing time without separators (like 730 for 7:30)
                                        if (!match && cleanTime.match(/^\d{3,4}$/)) {
                                            const timeNum = cleanTime.padStart(4, '0');
                                            const hours = timeNum.substring(0, 2);
                                            const minutes = timeNum.substring(2, 4);
                                            match = [cleanTime, hours, minutes, null, null];
                                        }

                                        if (match) {
                                            let hours = parseInt(match[1]);
                                            const minutes = parseInt(match[2]);
                                            const seconds = match[3] ? parseInt(match[3]) : 0;
                                            const ampm = match[4] ? match[4].toUpperCase() : null;

                                            // Handle 12-hour format conversion
                                            if (ampm) {
                                                if (ampm === 'PM' && hours !== 12) {
                                                    hours += 12;
                                                } else if (ampm === 'AM' && hours === 12) {
                                                    hours = 0;
                                                }
                                            }

                                            // Validate parsed components
                                            if (year >= 1900 && year <= 2100 &&
                                                month >= 0 && month <= 11 &&
                                                day >= 1 && day <= 31 &&
                                                hours >= 0 && hours <= 23 &&
                                                minutes >= 0 && minutes <= 59 &&
                                                seconds >= 0 && seconds <= 59) {

                                                const dateTime = new Date(year, month, day, hours, minutes, seconds);
                                                if (!isNaN(dateTime.getTime())) {
                                                    return dateTime;
                                                }
                                            }
                                        }

                                        return null;
                                    } catch (e) {
                                        return null;
                                    }
                                }

                                // Function to merge overlapping time intervals
                                function mergeTimeIntervals(intervals) {
                                    if (intervals.length === 0) return [];

                                    // Sort intervals by start time
                                    intervals.sort((a, b) => a.start - b.start);

                                    const merged = [intervals[0]];

                                    for (let i = 1; i < intervals.length; i++) {
                                        const current = intervals[i];
                                        const lastMerged = merged[merged.length - 1];

                                        // If current interval overlaps with the last merged interval
                                        if (current.start <= lastMerged.end) {
                                            // Merge by extending the end time
                                            lastMerged.end = Math.max(lastMerged.end, current.end);
                                        } else {
                                            // No overlap, add current interval
                                            merged.push(current);
                                        }
                                    }

                                    return merged;
                                }

                                // Calculate ACTUAL facility utilization by date
                                const facilityData = {};
                                let totalUtilizedMinutes = 0;
                                let totalDays = 0;
                                let hasValidTimeData = false;
                                let debugInfo = [];

                                // Initialize all dates for this facility
                                facilityDates.forEach(date => {
                                    facilityData[date] = 0; // minutes utilized
                                });

                                // Process each date separately
                                facilityDates.forEach(date => {
                                    const dayLogs = facilityLogs.filter(log => log.date === date);
                                    const timeIntervals = [];

                                    // Parse all valid time intervals for this date
                                    dayLogs.forEach((log, index) => {
                                        const hasTimeIn = log.time !== undefined && log.time !== null && String(log.time).trim() !== '';
                                        const hasTimeOut = log.time_out !== undefined && log.time_out !== null && String(log.time_out).trim() !== '';

                                        if (hasTimeIn && hasTimeOut) {
                                            const timeIn = parseTimeString(log.time, log.date);
                                            const timeOut = parseTimeString(log.time_out, log.date);

                                            if (timeIn && timeOut) {
                                                // Handle case where time_out is next day
                                                let adjustedTimeOut = timeOut;
                                                if (timeOut <= timeIn) {
                                                    adjustedTimeOut = new Date(timeOut.getTime() + (24 * 60 * 60 * 1000));
                                                }

                                                if (adjustedTimeOut > timeIn) {
                                                    timeIntervals.push({
                                                        start: timeIn.getTime(),
                                                        end: adjustedTimeOut.getTime(),
                                                        user: log.name || 'Unknown',
                                                        originalIn: log.time,
                                                        originalOut: log.time_out
                                                    });
                                                    hasValidTimeData = true;
                                                }
                                            }
                                        }
                                    });

                                    // Merge overlapping intervals to get actual facility usage time
                                    const mergedIntervals = mergeTimeIntervals(timeIntervals);

                                    // Calculate total utilization for this date
                                    let dailyUtilization = 0;
                                    mergedIntervals.forEach(interval => {
                                        const duration = interval.end - interval.start;
                                        dailyUtilization += Math.round(duration / (1000 * 60)); // Convert to minutes
                                    });

                                    facilityData[date] = dailyUtilization;

                                    // Debug info for specific facilities
                                    if (['ITLEC 204', 'NETLAB 211', 'READING CENTER'].includes(facility)) {
                                        debugInfo.push({
                                            date: date,
                                            totalLogs: dayLogs.length,
                                            validIntervals: timeIntervals.length,
                                            mergedIntervals: mergedIntervals.length,
                                            utilization: dailyUtilization,
                                            intervals: timeIntervals.map(i => ({
                                                user: i.user,
                                                in: i.originalIn,
                                                out: i.originalOut,
                                                start: new Date(i.start).toLocaleTimeString(),
                                                end: new Date(i.end).toLocaleTimeString()
                                            }))
                                        });
                                    }
                                });

                                // Debug output for specific facilities
                                if (['ITLEC 204', 'NETLAB 211', 'READING CENTER'].includes(facility)) {
                                    console.log(`\n=== DETAILED DEBUG FOR ${facility} ===`);
                                    console.log('All logs for facility:', facilityLogs);
                                    console.log('Processed data by date:', debugInfo);
                                    console.log('Final facility data:', facilityData);
                                    console.log('Has valid time data:', hasValidTimeData);
                                }

                                // Check if we have any logs with time data
                                const logsWithTimeFields = facilityLogs.filter(log => {
                                    const hasTimeIn = log.time !== undefined && log.time !== null && String(log.time).trim() !== '';
                                    const hasTimeOut = log.time_out !== undefined && log.time_out !== null && String(log.time_out).trim() !== '';
                                    return hasTimeIn && hasTimeOut;
                                });

                                if (logsWithTimeFields.length === 0) {
                                    // No time data available at all
                                    doc.setFont("helvetica", "italic");
                                    doc.setFontSize(10);
                                    doc.text("This facility appears in filtered results but has no time data.", margin + 10, y);
                                    y += 15;
                                    doc.text(`Total visits: ${facilityLogs.length} on ${facilityDates.length} day(s)`, margin + 10, y);
                                    y += 15;
                                    doc.text(`Dates: ${facilityDates.join(', ')}`, margin + 10, y);
                                    y += 25;
                                    return;
                                }

                                // Show utilization table
                                doc.setFont("helvetica", "bold");
                                doc.setFontSize(9);
                                doc.text("Date", margin + 10, y);
                                doc.text("Utilized Hours", margin + 90, y);
                                doc.text("Unutilized Hours", margin + 180, y);
                                doc.text("Available Hours", margin + 280, y);
                                doc.text("Utilization %", margin + 380, y);
                                y += 5;

                                // Draw header line
                                doc.line(margin + 10, y, margin + 450, y);
                                y += 10;

                                // Display daily data
                                doc.setFont("helvetica", "normal");
                                doc.setFontSize(8);

                                facilityDates.forEach(date => {
                                    if (y > pageHeight - 20) {
                                        doc.addPage();
                                        y = margin;
                                    }

                                    const utilizedMinutes = facilityData[date] || 0;
                                    const unutilizedMinutes = Math.max(0, dailyAvailableMinutes - utilizedMinutes);
                                    const utilizationPercent = ((utilizedMinutes / dailyAvailableMinutes) * 100).toFixed(1);

                                    totalUtilizedMinutes += utilizedMinutes;
                                    totalDays++;

                                    // Convert to hours and minutes
                                    const utilizedHours = Math.floor(utilizedMinutes / 60);
                                    const utilizedMins = Math.round(utilizedMinutes % 60);
                                    const unutilizedHours = Math.floor(unutilizedMinutes / 60);
                                    const unutilizedMins = Math.round(unutilizedMinutes % 60);

                                    // Display row
                                    doc.text(date, margin + 10, y);
                                    doc.text(`${utilizedHours}h ${utilizedMins}m`, margin + 90, y);
                                    doc.text(`${unutilizedHours}h ${unutilizedMins}m`, margin + 180, y);
                                    doc.text("24h 0m", margin + 280, y);
                                    doc.text(`${utilizationPercent}%`, margin + 380, y);
                                    y += 12;
                                });

                                // Total row
                                if (totalDays > 0) {
                                    y += 5;
                                    doc.line(margin + 10, y, margin + 450, y);
                                    y += 10;

                                    const totalUnutilizedMinutes = Math.max(0, (totalDays * dailyAvailableMinutes) - totalUtilizedMinutes);
                                    const totalAvailableMinutes = totalDays * dailyAvailableMinutes;
                                    const totalUtilizationPercent = ((totalUtilizedMinutes / totalAvailableMinutes) * 100).toFixed(1);

                                    const totalUtilizedHours = Math.floor(totalUtilizedMinutes / 60);
                                    const totalUtilizedMins = Math.round(totalUtilizedMinutes % 60);
                                    const totalUnutilizedHours = Math.floor(totalUnutilizedMinutes / 60);
                                    const totalUnutilizedMins = Math.round(totalUnutilizedMinutes % 60);
                                    const totalAvailableHours = Math.floor(totalAvailableMinutes / 60);
                                    const totalAvailableMins = Math.round(totalAvailableMinutes % 60);

                                    doc.setFont("helvetica", "bold");
                                    doc.text("TOTAL:", margin + 10, y);
                                    doc.text(`${totalUtilizedHours}h ${totalUtilizedMins}m`, margin + 90, y);
                                    doc.text(`${totalUnutilizedHours}h ${totalUnutilizedMins}m`, margin + 180, y);
                                    doc.text(`${totalAvailableHours}h ${totalAvailableMins}m`, margin + 280, y);
                                    doc.text(`${totalUtilizationPercent}%`, margin + 380, y);

                                    y += 25;
                                }

                                doc.setFont("helvetica", "normal");
                            });

                            y += 10;
                        }
                    }

                    // Draw table
                    const headers = [
                        ['#', 'UID', 'Name', 'Course', 'Department', 'Time In', 'Time Out', 'Date', 'Purpose', 'Facility']
                    ];
                    const data = filteredLogsCache.map((log, i) => [
                        i + 1,
                        log.uid || '-',
                        log.username || '-',
                        log.course || '-',
                        log.department || '-',
                        log.time || '-',
                        log.time_out || '-',
                        log.date || '-',
                        log.purpose || '-',
                        log.facility || '-'
                    ]);

                    doc.autoTable({
                        head: headers,
                        body: data,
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
                            fillColor: [0, 123, 255],
                            textColor: 255,
                            fontStyle: 'bold'
                        },
                        alternateRowStyles: {
                            fillColor: [240, 240, 240]
                        },
                        didDrawPage: function(data) {
                            // Footer
                            let str = "Page " + doc.internal.getNumberOfPages();
                            doc.setFontSize(9);
                            const xPos = doc.internal.pageSize.getWidth() - data.settings.margin.right;
                            doc.text(str, xPos, doc.internal.pageSize.getHeight() - 10, {
                                align: 'right'
                            });
                        }
                    });

                    doc.save('Facility_Utilization_Report.pdf');
                } else if (format === 'csv') {
                    // CSV download logic
                    const header = ['#', 'UID', 'Name', 'Course', 'Department', 'Time In', 'Time Out', 'Date', 'Purpose', 'Facility'];
                    const rows = filteredLogsCache.map((log, i) => [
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
                    ]);

                    let csvContent = header.join(',') + '\n';
                    rows.forEach(row => {
                        csvContent += row.map(e => {
                            // Enclose fields with commas or newlines in double quotes
                            const str = String(e || '');
                            return str.includes(',') || str.includes('\n') || str.includes('"') ?
                                `"${str.replace(/"/g, '""')}"` :
                                str;
                        }).join(',') + '\n';
                    });

                    const blob = new Blob([csvContent], {
                        type: 'text/csv;charset=utf-8;'
                    });
                    const link = document.createElement('a');
                    if (link.download !== undefined) { // feature detection
                        const url = URL.createObjectURL(blob);
                        link.setAttribute('href', url);
                        link.setAttribute('download', 'Facility_Utilization_Report.csv');
                        link.style.visibility = 'hidden';
                        document.body.appendChild(link);
                        link.click();
                        document.body.removeChild(link);
                    }
                }
            } catch (error) {
                console.error("Download failed:", error);
                alert("An error occurred while generating the report. Please try again.");
            } finally {
                hideLoader(); // Hide loader after download process
            }
        }, 300); // 300ms delay to ensure loader is visible
    } // End of downloadLogs function

    // --- Initial Load and Polling Setup ---
    document.addEventListener('DOMContentLoaded', () => {
        populateDepartmentDatalist();
        populateCourseFilter();

        // Perform the initial fetch and filter to populate the page immediately
        // and then start the polling interval.
        fetchLatestLogs().then(() => {
            // After initial data is fetched and filtered, start the polling.
            setInterval(fetchLatestLogs, POLLING_INTERVAL_LOGS);
        });

        // --- Event Listeners for UI interaction (placed here for DOM safety) ---
        document.getElementById('searchButton').addEventListener('click', () => {
            // ## FIX KEPT ##
            const searchBar = document.getElementById('searchInput'); //
            // ## FIX KEPT ##
            searchBar.classList.toggle('show');
            if (searchBar.classList.contains('show')) {
                document.getElementById('searchInput').focus();
            } else {
                document.getElementById('searchInput').value = '';
                currentPage = 1; // Reset page if search bar is closed and search cleared
                filterLogs();
            }
        });

        document.getElementById('sidebarToggleBtn').addEventListener('click', () => {
            const sidebar = document.getElementById('sidebar');
            const body = document.body;
            if (window.innerWidth > 991) {
                sidebar.classList.toggle('collapsed');
            } else {
                sidebar.classList.toggle('show');
                body.classList.toggle('sidebar-open');
            }
        });

        // Add a click listener to all sidebar links to show the loader
        const sidebarLinks = document.querySelectorAll('.sidebar-menu-item');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', (event) => {
                // Prevent the default navigation for a moment to show the loader
                event.preventDefault(); 
                showLoader();

                // Wait a moment before navigating to ensure the loader is visible
                setTimeout(() => {
                    window.location.href = link.href;
                }, 300); // Adjust this delay as needed
            });
        });

        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const toggleButton = document.getElementById('sidebarToggleBtn');
            const searchInput = document.getElementById('searchInput');
            const searchButton = document.getElementById('searchButton');
            const body = document.body;

            // Close mobile sidebar if clicked outside
            if (window.innerWidth <= 991 && sidebar.classList.contains('show') && !sidebar.contains(event.target) && !toggleButton.contains(event.target)) {
                sidebar.classList.remove('show');
                body.classList.remove('sidebar-open');
            }
        });

        // Other filter/pagination event listeners
        document.getElementById('searchInput').addEventListener('input', filterLogs);
        document.getElementById('applyFiltersBtn').addEventListener('click', filterLogs);
        document.getElementById('prevPageBtn').addEventListener('click', goToPrevPage);
        document.getElementById('nextPageBtn').addEventListener('click', goToNextPage);
        document.getElementById('peakViewSelect').addEventListener('change', updateCharts); // ## REVERTED ##
        document.getElementById('departmentFilter').addEventListener('input', populateCourseFilter);
        document.getElementById('courseFilter').addEventListener('change', filterLogs); // Added this as well, if course changes
        document.getElementById('facilityFilter').addEventListener('change', filterLogs); // Added this as well, if facility changes
        document.getElementById('purposeFilter').addEventListener('input', filterLogs); // Added this for immediate feedback
        document.getElementById('timeInFilter').addEventListener('change', filterLogs); // Added this for immediate feedback
        document.getElementById('timeOutFilter').addEventListener('change', filterLogs); // Added this for immediate feedback
        document.getElementById('startDate').addEventListener('change', filterLogs); // Added this for immediate feedback
        document.getElementById('endDate').addEventListener('change', filterLogs); // Added this for immediate feedback


        // Download button listener
        document.getElementById('downloadBtn').addEventListener('click', downloadLogs);
    });
</script>
