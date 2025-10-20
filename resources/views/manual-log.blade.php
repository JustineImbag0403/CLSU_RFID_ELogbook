<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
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
                @csrf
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
                    <label class="form-label">Purpose</label>
                    <input type="text" class="form-control" id="in_purpose" name="purpose" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Select Facility</label>
                    <select class="form-control" id="in_facility" name="facility" required>
                        <option value="" disabled selected>Select a facility</option>
                        <option>ITLEC 204</option>
                        <option>NETLAB 211</option>
                        <option>MIS Office</option>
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
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        const courseOptions = {
            "College of Agriculture": ["Bachelor of Science in Agribusiness (BSAb)","Bachelor of Science in Agriculture (BSA)"],
            "College of Arts & Social Sciences": ["Bachelor of Arts in Filipino (BAFil)","Bachelor of Arts in International Studies (BAIS)","Bachelor of Arts in Literature (BaLit)","Bachelor of Arts in Social Sciences (BASS)","Bachelor of Science in Development Communication (BSDC)","Bachelor of Science in Psychology (BSPsych)"],
            "College of Business Administration & Accountancy": ["Bachelor of Science in Accountancy (BSAc)","Bachelor of Science in Business Administration (BSBA)","Bachelor of Science in Entrepreneurship (BSEntrep)","Bachelor of Science in Management Accounting (BSMA)"],
            "College of Education": ["Bachelor of Culture and Arts Education (BCAEd)","Bachelor of Early Childhood Education (BECed)","Bachelor of Elementary Education (BEEd)","Bachelor of Physical Education (BPEd)","Bachelor of Secondary Education (BSEd)","Bachelor of Technology and Livelihood Education (BTLEd)"],
            "College of Engineering": ["Bachelor of Science in Agricultural and Biosystems Engineering (BASABE)","Bachelor of Science in Civil Engineering (BSCE)","Bachelor of Science in Information Technology (BSIT)"],
            "College of Home Science & Industry": ["Bachelor of Science in Textile and Fashion Technology (BSTFT)","Bachelor of Science in Food Technology (BSFT)","Bachelor of Science in Hospitality Management (BSHM)","Bachelor of Science in Tourism Management (BSTM)"],
            "College of Science": ["Bachelor of Science in Biology (BSBio)","Bachelor of Science in Chemistry (BSChem)","Bachelor of Science in Environmental Science (BSES)","Bachelor of Science in Mathematics (BSMath)","Bachelor of Science in Statistics (BSStat)","Bachelor of Science in Meteorology (BSMet)"],
            "College of Fisheries": ["Bachelor of Science in Fisheries (BSF)"],
            "College of Veterinary Science & Medicine": ["Doctor of Veterinary Medicine (DVM)"],
        };

        function selectUserType(type) {
            document.getElementById("user_type").value = type;
            document.getElementById("timeInSection").style.display = "block";
            document.getElementById("timeInTitle").innerText = `Time-In | ${type.charAt(0).toUpperCase() + type.slice(1)}`;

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

        document.getElementById("in_department").addEventListener("change", function() {
            const selectedDept = this.value;
            const courseField = document.getElementById("in_course");
            courseField.innerHTML = '<option value="" disabled selected>Select course</option>';

            if (selectedDept && courseOptions[selectedDept]) {
                courseOptions[selectedDept].forEach(course => {
                    const opt = document.createElement("option");
                    opt.value = course;
                    opt.textContent = course;
                    courseField.appendChild(opt);
                });
            }
        });

        document.getElementById("timeInForm").addEventListener("submit", async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData.entries());

            Swal.fire({
                title: "Confirm Time-In",
                html: `Time in <strong>${data.name}</strong> for facility <strong>${data.facility}</strong>?`,
                icon: "question",
                showCancelButton: true,
                confirmButtonText: "Yes",
                cancelButtonText: "Cancel"
            }).then(async (result) => {
                if (result.isConfirmed) {
                    try {
                        const response = await fetch('{{ route('manual.time_in') }}', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                            body: JSON.stringify(data)
                        });
                        const resultData = await response.json();
                        if (response.ok) {
                            Swal.fire("Success", resultData.message, "success");
                            this.reset();
                            document.getElementById("timeInSection").style.display = "none";
                            document.getElementById("searchName").value = '';
                            updateTimeoutList();
                        } else {
                            Swal.fire("Error", resultData.error || "An unknown error occurred.", "error");
                        }
                    } catch (error) {
                        Swal.fire("Network Error", "Could not connect to the server.", "error");
                    }
                }
            });
        });

        let searchTimeout;
        document.getElementById("searchName").addEventListener("input", function() {
            clearTimeout(searchTimeout);
            const searchValue = this.value.toLowerCase();
            searchTimeout = setTimeout(() => {
                updateTimeoutList(searchValue);
            }, 300);
        });

        async function updateTimeoutList(search = "") {
            const list = document.getElementById("timeoutList");
            list.innerHTML = ""; 

            if (!search.trim()) {
                list.innerHTML = `<li class="list-group-item text-center text-muted">Start typing a name to search...</li>`;
                return;
            }

            try {
                const response = await fetch(`{{ route('manual.timed_in_users') }}?search=${encodeURIComponent(search)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const timedInEntries = await response.json();

                if (!response.ok) throw new Error('Failed to load users.');
                
                if (timedInEntries.length === 0) {
                    list.innerHTML = `<li class="list-group-item text-center text-muted">No active entries found for "${search}".</li>`;
                } else {
                    timedInEntries.forEach((entry) => {
                        const timeInDate = new Date(entry.time_in);
                        const formattedTimeIn = timeInDate.toLocaleString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true });
                        let affiliation = entry.dept_institution || 'N/A';
                        if (entry.user_type === 'student' && entry.course) {
                            affiliation += ` - ${entry.course}`;
                        }

                        const li = document.createElement("li");
                        li.className = "list-group-item d-flex justify-content-between align-items-center";
                        li.innerHTML = `
                            <div>
                                <strong>${entry.name}</strong><br>
                                <small>${affiliation} | ${entry.purpose}</small><br>
                                <small>Facility: ${entry.facility_name} | In: ${formattedTimeIn}</small>
                            </div>
                            <button class="btn btn-danger btn-sm" onclick="logTimeOut(${entry.id}, '${entry.name.replace(/'/g, "\\'")}')">Time-Out</button>`;
                        list.appendChild(li);
                    });
                }
            } catch (error) {
                list.innerHTML = `<li class="list-group-item text-center text-danger">Error loading users.</li>`;
            }
        }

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
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                            body: JSON.stringify({ _token: csrfToken })
                        });

                        const data = await response.json();
                        if (response.ok) {
                            Swal.fire("Timed Out", `${name} logged out successfully!`, "info");
                            updateTimeoutList(document.getElementById("searchName").value.toLowerCase());
                        } else {
                            Swal.fire("Error", data.error || "An unknown error occurred.", "error");
                        }
                    } catch (error) {
                        Swal.fire("Network Error", "Could not connect to the server for time-out.", "error");
                    }
                }
            });
        }

        window.onload = function() {
            document.getElementById("timeoutList").innerHTML = `<li class="list-group-item text-center text-muted">Start typing a name to search for active entries.</li>`;
        };
    </script>
</body>

</html>