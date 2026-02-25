<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}"> {{-- IMPORTANT for AJAX --}}
    <title>Manual Logging | CLSU Facility Monitoring</title>
    <link rel="icon" href="{{ asset('portal.ico') }}" type="image/x-icon">
    <link rel="stylesheet" href="{{ asset('css/manual-log.css') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
    <div class="container">
        <div class="text-center mb-4">
            <img src="{{ asset('images/clsu.png') }}" alt="CLSU Logo" width="70">
            <h5>CLSU Facility Monitoring System</h5>
            <h3>Manual Logging</h3>

            <div id="autoTimeoutStatus" class="alert mt-2" style="display: none;">
                <i class="fas fa-clock me-2"></i>
                <span id="timeToAutoTimeout"></span>
            </div>
        </div>

        <div class="glass-card text-center">
            <h4 class="mb-3">Select User Type</h4>
            <div class="d-grid gap-2">
                <button class="btn btn-outline-light btn-user" onclick="selectUserType('student')">
                    <i class="fas fa-user-graduate me-2"></i>Student
                </button>
                <button class="btn btn-outline-light btn-user" onclick="selectUserType('faculty')">
                    <i class="fas fa-chalkboard-teacher me-2"></i>Faculty
                </button>
                <button class="btn btn-outline-light btn-user" onclick="selectUserType('visitor')">
                    <i class="fas fa-user me-2"></i>Visitor
                </button>
            </div>
        </div>

        <div class="glass-card" id="timeInSection" style="display: none;">
            <h4 class="mb-3" id="timeInTitle">Time-In</h4>
            <form id="timeInForm">
                @csrf {{-- Laravel CSRF token for security --}}
                <input type="hidden" id="user_type" name="user_type">

                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" class="form-control" id="in_name" name="name" required>
                </div>

                <div id="studentFacultyFields" style="display: none;">
                    <div class="mb-3">
                        <label class="form-label">College</label>
                        <select class="form-control" id="in_department" name="department">
                            <option value="" disabled selected>Select college</option>
                            <option value="College of Agriculture">College of Agriculture (CAG)</option>
                            <option value="College of Arts & Social Sciences">College of Arts & Social Sciences (CASS)</option>
                            <option value="College of Business Administration & Accountancy">College of Business Administration & Accountancy (CBAA)</option>
                            <option value="College of Education">College of Education (CED)</option>
                            <option value="College of Engineering">College of Engineering (CEN)</option>
                            <option value="College of Home Science & Industry">College of Home Science & Industry (CHSI)</option>
                            <option value="College of Science">College of Science (CoS)</option>
                            <option value="College of Fisheries">College of Fisheries (CoF)</option>
                            <option value="College of Veterinary Science & Medicine">College of Veterinary Science & Medicine (CVSM)</option>
                        </select>
                    </div>

                    <div class="mb-3" id="in_course_wrapper">
                        <label class="form-label">Program</label>
                        <select class="form-control" id="in_course" name="course"></select>
                    </div>
                </div>

                <div class="mb-3" id="visitorInstitutionField" style="display: none;">
                    <label class="form-label">Institution</label>
                    <input type="text" class="form-control" id="in_institution" name="institution">
                </div>

                <div class="mb-3">
                    <label class="form-label">Purpose of Visit</label>
                    <select class="form-control" id="purpose_select" onchange="toggleCustomPurpose()" required>
                        <option value="" disabled selected>Select purpose</option>
                        </select>
                </div>

                <div class="mb-3" id="custom_purpose_wrapper" style="display: none;">
                    <label class="form-label">Please specify purpose</label>
                    <input type="text" class="form-control" id="custom_purpose" placeholder="Enter your purpose">
                </div>

                <input type="hidden" id="in_purpose" name="purpose">

                <div class="mb-3">
                    <label class="form-label">Select Facility</label>
                    <select class="form-control" id="in_facility" name="facility" required>
                        <option value="" disabled selected>Select a facility</option>
                        <option>ITLEC 204</option>
                        <option>NETLAB 211</option>
                        <option>ISI</option>
                        <option>Cy-Phy and MACC Research Lab</option>
                        <option>Reading Center</option>
                        <option>Conference Room</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-success w-100">Time-In</button>
            </form>
        </div>

        <div class="glass-card">
            <h4 class="mb-3">Time-Out</h4>
            <input type="text" class="form-control mb-3" id="searchName" placeholder="Search by name...">
            <ul class="list-group" id="timeoutList"></ul>
        </div>
    </div>

    <script>
        // Store CSRF token for AJAX requests
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        // Auto-timeout variables
        let autoTimeoutInterval; // For updating the countdown every second
        let autoTimeoutCheckInterval; // For checking if it's 11:59 PM every minute

        // Course options data
        const courseOptions = {
            "College of Agriculture": [
                "Bachelor of Science in Agribusiness (BSAb)",
                "Bachelor of Science in Agriculture (BSA)"
            ],
            "College of Arts & Social Sciences": [
                "Bachelor of Arts in Filipino (BAFil)",
                "Bachelor of Arts in International Studies (BAIS)",
                "Bachelor of Arts in Literature (BaLit)",
                "Bachelor of Arts in Social Sciences (BASS)",
                "Bachelor of Science in Development Communication (BSDC)",
                "Bachelor of Science in Psychology (BSPsych)"
            ],
            "College of Business Administration & Accountancy": [
                "Bachelor of Science in Accountancy (BSAc)",
                "Bachelor of Science in Business Administration (BSBA)",
                "Bachelor of Science in Entrepreneurship (BSEntrep)",
                "Bachelor of Science in Management Accounting (BSMA)"
            ],
            "College of Education": [
                "Bachelor of Culture and Arts Education (BCAEd)",
                "Bachelor of Early Childhood Education (BECed)",
                "Bachelor of Elementary Education (BEEd)",
                "Bachelor of Physical Education (BPEd)",
                "Bachelor of Secondary Education (BSEd)",
                "Bachelor of Technology and Livelihood Education (BTLEd)"
            ],
            "College of Engineering": [
                "Bachelor of Science in Agricultural and Biosystems Engineering (BASABE)",
                "Bachelor of Science in Civil Engineering (BSCE)",
                "Bachelor of Science in Information Technology (BSIT)"
            ],
            "College of Home Science & Industry": [
                "Bachelor of Science in Textile and Fashion Technology (BSTFT)",
                "Bachelor of Science in Food Technology (BSFT)",
                "Bachelor of Science in Hospitality Management (BSHM)",
                "Bachelor of Science in Tourism Management (BSTM)"
            ],
            "College of Science": [
                "Bachelor of Science in Biology (BSBio)",
                "Bachelor of Science in Chemistry (BSChem)",
                "Bachelor of Science in Environmental Science (BSES)",
                "Bachelor of Science in Mathematics (BSMath)",
                "Bachelor of Science in Statistics (BSStat)",
                "Bachelor of Science in Meteorology (BSMet)"
            ],
            "College of Fisheries": [
                "Bachelor of Science in Fisheries (BSF)"
            ],
            "College of Veterinary Science & Medicine": [
                "Doctor of Veterinary Medicine (DVM)"
            ],
        };

        const purposeOptions = {
            "student": ["Lecture Class", "Laboratory Class", "Term Exam", "Capstone Defense", "Capstone Consultation", "Others"],
            "faculty": ["Lecture Class", "Laboratory Class", "Work", "Meeting", "Seminar", "Others"],
            "visitor": ["Benchmarking", "Seminar", "Meeting", "Others"]
        };
        // ==================== AUTO-TIMEOUT FUNCTIONS (Client-Side Only) ====================
        // IMPORTANT: These functions ONLY work if the browser tab is open and active.
        // For true reliability, especially if the page is closed, a server-side cron job is necessary.

        function initializeAutoTimeout() {
            // Update countdown every second to show remaining time
            autoTimeoutInterval = setInterval(updateAutoTimeoutCountdown, 1000);

            // Check if it's 11:59 PM every minute
            // This is the core of the client-side auto-timeout trigger
            autoTimeoutCheckInterval = setInterval(checkForAutoTimeout, 60000); // Check every minute (60,000 ms)

            // Initial update and check on page load
            updateAutoTimeoutCountdown();
            checkForAutoTimeout(); // Run immediately on load to catch if time is already 11:59 PM
        }

        function updateAutoTimeoutCountdown() {
            const now = new Date();
            // Set target to 11:59 PM (23:59:00) of the current day
            let todayEndOfDay = new Date(now.getFullYear(), now.getMonth(), now.getDate(), 23, 59, 0);

            // If current time is already past 11:59 PM, set target to 11:59 PM tomorrow
            let targetTime = todayEndOfDay;
            if (now.getTime() > todayEndOfDay.getTime()) {
                targetTime = new Date(todayEndOfDay); // Create a new Date object
                targetTime.setDate(todayEndOfDay.getDate() + 1); // Move to tomorrow's 11:59 PM
            }

            const timeRemaining = targetTime.getTime() - now.getTime(); // Time difference in milliseconds

            const hoursRemaining = Math.floor(timeRemaining / (1000 * 60 * 60));
            const minutesRemaining = Math.floor((timeRemaining % (1000 * 60 * 60)) / (1000 * 60));
            const secondsRemaining = Math.floor((timeRemaining % (1000 * 60)) / 1000);

            const statusElement = document.getElementById('autoTimeoutStatus');
            const timeElement = document.getElementById('timeToAutoTimeout');

            if (timeRemaining > 0) {
                statusElement.style.display = 'none'; // Show the status bar

                if (hoursRemaining < 1 && minutesRemaining < 5) { // Less than 5 minutes
                    statusElement.className = 'alert alert-danger mt-2'; // Critical warning
                    timeElement.innerHTML = `<i class="fas fa-exclamation-triangle me-2"></i><strong>Auto-timeout in: ${minutesRemaining}m ${secondsRemaining}s</strong> (All users will be automatically logged out)`;
                } else if (hoursRemaining < 1) { // Less than 1 hour
                    statusElement.className = 'alert alert-warning mt-2';
                    timeElement.innerHTML = `<i class="fas fa-clock me-2"></i><strong>Auto-timeout in: ${minutesRemaining}m ${secondsRemaining}s</strong> (All users will be automatically logged out)`;
                } else if (hoursRemaining < 2) { // Less than 2 hours
                    statusElement.className = 'alert alert-info mt-2';
                    timeElement.innerHTML = `<i class="fas fa-clock me-2"></i>Auto-timeout in: ${hoursRemaining}h ${minutesRemaining}m (All users will be automatically logged out at 11:59 PM)`;
                } else { // More than 2 hours
                    statusElement.className = 'alert alert-light mt-2';
                    timeElement.innerHTML = `<i class="fas fa-clock me-2"></i>Auto-timeout scheduled for 11:59 PM (${hoursRemaining}h ${minutesRemaining}m remaining)`;
                }
            } else {
                // If the target time has passed (e.g., after 11:59 PM of the current day)
                statusElement.style.display = 'none'; // Hide if past timeout
                // A refresh of the timed-out list might be good here as well
                updateTimeoutList(document.getElementById("searchName").value.toLowerCase());
            }
        }

        let autoTimeoutPerformedToday = false; // Flag to prevent multiple client-side triggers per day

        async function checkForAutoTimeout() {
            const now = new Date();
            // Target auto-timeout time: 11:59 PM (23:59)
            const targetHour = 23;
            const targetMinute = 59;

            // Check if current time is 11:59 PM or later, but not past midnight
            const isTimeoutTime = (now.getHours() === targetHour && now.getMinutes() >= targetMinute) ||
                (now.getHours() > targetHour);

            // Only proceed if it's the target time and we haven't already performed it today
            if (isTimeoutTime && !autoTimeoutPerformedToday) {
                console.log('Client-side: Initiating auto-timeout due to time match.');
                await performAutoTimeout();
                autoTimeoutPerformedToday = true; // Set flag to true after performing
            } else if (!isTimeoutTime && autoTimeoutPerformedToday) {
                // Reset the flag for the next day after the timeout time has passed
                autoTimeoutPerformedToday = false;
            }
        }

        async function performAutoTimeout() {
            try {
                // First, fetch all currently active users from the backend
                const response = await fetch(`{{ route('manual.timed_in_users') }}?search=`, {
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                if (!response.ok) {
                    console.error('Failed to fetch active users for client-side auto-timeout');
                    return;
                }

                const activeUsers = await response.json();

                if (activeUsers.length === 0) {
                    console.log('No active users to auto-timeout on client-side.');
                    return;
                }

                // Show a brief notification that auto-timeout is starting
                Swal.fire({
                    title: 'Automatic Timeout Initiated',
                    html: `<div class="text-start">
                        <p><strong>System is automatically logging out all users at 11:59 PM.</strong></p>
                        <p>Users being logged out: <strong>${activeUsers.length}</strong></p>
                        <ul style="max-height: 200px; overflow-y: auto; list-style-type: disc; padding-left: 20px;">
                            ${activeUsers.map(user => `<li>${user.name} (${user.facility_name})</li>`).join('')}
                        </ul>
                    </div>`,
                    icon: 'info',
                    timer: 10000, // Show for 10 seconds
                    timerProgressBar: true,
                    showConfirmButton: false,
                    allowOutsideClick: false
                });

                // Process each active user for timeout
                const timeoutPromises = activeUsers.map(user =>
                    fetch(`{{ url('/manual-log/time-out') }}/${user.id}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            _token: csrfToken,
                            auto_timeout: true // Indicate this is an auto-timeout
                        })
                    })
                );

                // Wait for all timeout requests to complete
                const results = await Promise.allSettled(timeoutPromises);
                const successful = results.filter(result => result.status === 'fulfilled').length;
                const failed = results.length - successful;

                // Update the visible timeout list after operations
                updateTimeoutList(document.getElementById("searchName").value.toLowerCase());

                // Show final completion notification after a slight delay for the initial Swal to finish
                setTimeout(() => {
                    Swal.fire({
                        title: 'Auto-Timeout Complete',
                        html: `<div class="text-start">
                            <p><strong>Daily automatic timeout completed.</strong></p>
                            <p>✅ Successfully logged out: <strong>${successful}</strong> users</p>
                            ${failed > 0 ? `<p>❌ Failed to log out: <strong>${failed}</strong> users</p>` : ''}
                            <p><small>All active users have been automatically logged out for the day (if this page was open and active).</small></p>
                        </div>`,
                        icon: successful === results.length ? 'success' : 'warning',
                        confirmButtonText: 'OK'
                    });
                }, 10500); // Show this 10.5 seconds after the initial info Swal starts

            } catch (error) {
                console.error('Error during client-side auto-timeout:', error);
                Swal.fire({
                    title: 'Auto-Timeout Error',
                    text: 'An error occurred during client-side automatic timeout. Please check active users manually.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            }
        }

        // ==================== USER TYPE SELECTION ====================

        function selectUserType(type) {
            document.getElementById("user_type").value = type;
            document.getElementById("timeInSection").style.display = "block";
            document.getElementById("timeInTitle").innerText = `Time-In | ${type.charAt(0).toUpperCase() + type.slice(1)}`;

            // --- PURPOSE RESET & POPULATION ---
            const purposeSelect = document.getElementById("purpose_select");
            purposeSelect.innerHTML = '<option value="" disabled selected>Select purpose</option>';
            purposeOptions[type].forEach(opt => {
                const el = document.createElement("option");
                el.value = opt;
                el.textContent = opt;
                purposeSelect.appendChild(el);
            });
            document.getElementById("custom_purpose_wrapper").style.display = "none";
            document.getElementById("custom_purpose").value = "";
            // ----------------------------------

            const studentFacultyFields = document.getElementById("studentFacultyFields");
            const visitorInstitutionField = document.getElementById("visitorInstitutionField");
            const courseFieldWrapper = document.getElementById("in_course_wrapper");

            studentFacultyFields.style.display = "none";
            visitorInstitutionField.style.display = "none";
            courseFieldWrapper.style.display = "none";

            document.getElementById("in_department").value = "";
            document.getElementById("in_course").innerHTML = '<option value="" disabled selected>Select program</option>';
            document.getElementById("in_institution").value = "";

            if (type === "student" || type === "faculty") {
                studentFacultyFields.style.display = "block";
                courseFieldWrapper.style.display = "block";
            } else {
                visitorInstitutionField.style.display = "block";
            }
        }

        function toggleCustomPurpose() {
            const select = document.getElementById("purpose_select");
            const wrapper = document.getElementById("custom_purpose_wrapper");
            wrapper.style.display = (select.value === "Others") ? "block" : "none";
        }
        // ==================== DEPARTMENT AND COURSE HANDLING ====================

        document.getElementById("in_department").addEventListener("change", function() {
            const selectedDept = this.value;
            const courseField = document.getElementById("in_course");
            courseField.innerHTML = '<option value="" disabled selected>Select course</option>'; // Clear existing options

            if (selectedDept && courseOptions[selectedDept]) {
                courseOptions[selectedDept].forEach(course => {
                    const opt = document.createElement("option");
                    opt.value = course;
                    opt.textContent = course;
                    courseField.appendChild(opt);
                });
            }
        });

        // ==================== TIME-IN FORM SUBMISSION ====================

        document.getElementById("timeInForm").addEventListener("submit", async function(e) {
            e.preventDefault();

            const facility = document.getElementById("in_facility").value;
            const pSelect = document.getElementById("purpose_select").value;
            const pCustom = document.getElementById("custom_purpose").value.trim();
            const purpose = (pSelect === "Others") ? pCustom : pSelect;

            document.getElementById("in_purpose").value = purpose;
            const type = document.getElementById("user_type").value;
            const name = document.getElementById("in_name").value.trim();

            let department = "";
            let course = "";
            let institution = "";
            let courseDeptInstitutionDisplay = "";

            if (type === "visitor") {
                institution = document.getElementById("in_institution").value.trim();
                if (!institution || !name || !purpose || !facility) {
                    return Swal.fire("Incomplete", "Please fill all fields.", "warning");
                }
                courseDeptInstitutionDisplay = institution;
            } else { // student or faculty
                department = document.getElementById("in_department").value;
                if (type === "student") {
                    course = document.getElementById("in_course").value;
                    if (!department || !name || !purpose || !facility || !course) {
                        return Swal.fire("Incomplete", "Please fill all fields, including course.", "warning");
                    }
                    courseDeptInstitutionDisplay = `${department} - ${course}`;
                } else { // faculty
                    course = document.getElementById("in_course").value; // Added to capture course value for faculty
                    if (!department || !name || !purpose || !facility) {
                        return Swal.fire("Incomplete", "Please fill all fields.", "warning");
                    }
                    courseDeptInstitutionDisplay = department;
                }
            }

            Swal.fire({
                title: "Are you sure?",
                html: `Time in <strong>${name}</strong><br><small>${courseDeptInstitutionDisplay || 'N/A'} | ${purpose}</small><br><small>Facility: ${facility}</small>`,
                icon: "question",
                showCancelButton: true,
                confirmButtonText: "Yes",
                cancelButtonText: "Cancel"
            }).then(async (result) => {
                if (result.isConfirmed) {
                    const formData = {
                        user_type: type,
                        name: name,
                        purpose: purpose,
                        facility: facility,
                        department: department,
                        course: course,
                        institution: institution,
                    };

                    try {
                        const response = await fetch('{{ route('manual.time_in') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify(formData)
                        });

                        const data = await response.json();

                        if (response.ok) {
                            Swal.fire("Success", data.message, "success");
                            this.reset();
                            document.getElementById("timeInSection").style.display = "none";
                            document.getElementById("in_department").value = "";
                            document.getElementById("in_course").innerHTML = '<option value="" disabled selected>Select course</option>';
                            document.getElementById("searchName").value = ''; // Clear search field
                            updateTimeoutList(); // Refresh the list without any search query
                        } else {
                            Swal.fire("Error", data.error || "An unknown error occurred.", "error");
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        Swal.fire("Network Error", "Could not connect to the server.", "error");
                    }
                }
            });
        });

        // ==================== SEARCH FUNCTIONALITY ====================

        let searchTimeout; // Variable to hold the timeout ID for debouncing

        document.getElementById("searchName").addEventListener("input", function() {
            clearTimeout(searchTimeout); // Clear any previous timeout
            const searchValue = this.value.toLowerCase();
            searchTimeout = setTimeout(() => {
                updateTimeoutList(searchValue);
            }, 300); // Debounce by 300 milliseconds to avoid excessive requests
        });

        // ==================== UPDATE TIMEOUT LIST ====================

        async function updateTimeoutList(search = "") {
            const list = document.getElementById("timeoutList");
            list.innerHTML = ""; // Always clear the list first

            if (!search.trim()) {
                list.innerHTML = `<li class="list-group-item text-center text-muted">Start typing a name to search for active entries.</li>`;
                return;
            }

            try {
                const response = await fetch(`{{ route('manual.timed_in_users') }}?search=${encodeURIComponent(search)}`, {
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                const timedInEntries = await response.json();

                if (response.ok) {
                    if (timedInEntries.length === 0) {
                        list.innerHTML = `<li class="list-group-item text-center text-muted">No active entries found for "${search}".</li>`;
                    } else {
                        timedInEntries.forEach((entry) => {
                            const timeInDate = new Date(entry.time_in);
                            const formattedTimeIn = timeInDate.toLocaleString('en-US', {
                                year: 'numeric',
                                month: 'short',
                                day: 'numeric',
                                hour: '2-digit',
                                minute: '2-digit',
                                second: '2-digit',
                                hour12: true
                            });

                            let affiliationDisplay = '';
                            if (entry.user_type === 'student' && entry.dept_institution && entry.course) {
                                affiliationDisplay = `${entry.dept_institution} - ${entry.course}`;
                            } else if (entry.user_type === 'faculty' && entry.dept_institution) {
                                affiliationDisplay = entry.dept_institution;
                            } else if (entry.user_type === 'visitor' && entry.dept_institution) {
                                affiliationDisplay = entry.dept_institution;
                            } else {
                                affiliationDisplay = 'N/A'; // Fallback if no specific info
                            }

                            const li = document.createElement("li");
                            li.className = "list-group-item d-flex justify-content-between align-items-center";
                            li.innerHTML = `
                                <div>
                                    <strong>${entry.name}</strong><br>
                                    <small>${affiliationDisplay} | ${entry.purpose}</small><br>
                                    <small>Facility: ${entry.facility_name}</small><br>
                                    <small>Time-In: ${formattedTimeIn}</small>
                                </div>
                                <button class="btn btn-danger btn-sm" onclick="logTimeOut(${entry.id}, '${entry.name.replace(/'/g, "\\'")}')">Time-Out</button>`; // Escape single quotes in name
                            list.appendChild(li);
                        });
                    }
                } else {
                    Swal.fire("Error", "Failed to load timed-in users.", "error");
                }
            } catch (error) {
                console.error('Error fetching timed-in users:', error);
                Swal.fire("Network Error", "Could not load timed-in users from the server.", "error");
            }
        }

        // ==================== MANUAL TIME-OUT ====================

        async function logTimeOut(id, name) {
            Swal.fire({
                title: "Confirm Time-Out",
                text: `Do you want to time out ${name}?`,
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Yes",
                cancelButtonText: "Cancel"
            }).then(async result => {
                if (result.isConfirmed) {
                    try {
                        const response = await fetch(`{{ url('/manual-log/time-out') }}/${id}`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify({
                                _token: csrfToken
                            }) // Send CSRF token
                        });

                        const data = await response.json();

                        if (response.ok) {
                            Swal.fire("Timed Out", `${name} logged out successfully!`, "info");
                            // Refresh the list using the current search term (if any)
                            updateTimeoutList(document.getElementById("searchName").value.toLowerCase());
                        } else {
                            Swal.fire("Error", data.error || "An unknown error occurred.", "error");
                        }
                    } catch (error) {
                        console.error('Error during time-out:', error);
                        Swal.fire("Network Error", "Could not connect to the server for time-out.", "error");
                    }
                }
            });
        }

        // ==================== INITIALIZATION ====================

        window.onload = function() {
            // Initialize the time-out list with the "start typing" message
            document.getElementById("timeoutList").innerHTML = `<li class="list-group-item text-center text-muted">Start typing a name to search for active entries.</li>`;

            // Initialize client-side auto-timeout system (countdown and check)
            initializeAutoTimeout();
        };
    </script>
</body>

</html>
