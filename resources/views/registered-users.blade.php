<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Registered Users | CLSU Facility Monitoring</title>

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="stylesheet" href="{{ asset('css/registered-users.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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
</div>
    <div class="dashboard-layout">
        <nav class="sidebar" id="sidebar">
            <div class="logo-placeholder">
                <img src="{{ asset('images/clsu.png') }}" alt="CLSU Logo" class="logo-img">
            </div>
            <div class="position-sticky">
                <a href="{{ route('dashboard') }}" class="sidebar-menu-item" data-tooltip="Dashboard">
                    <i class="fas fa-tachometer-alt me-2"></i>
                    <span class="sidebar-text">Dashboard</span>
                </a>
                <a href="{{ route('logs') }}" class="sidebar-menu-item" data-tooltip="Logs and Reports">
                    <i class="fas fa-list me-2"></i>
                    <span class="sidebar-text">Logs and Reports</span>
                </a>
                <a href="{{ route('registered-users') }}" class="sidebar-menu-item active" data-tooltip="Registered Users">
                    <i class="fas fa-users me-2"></i>
                    <span class="sidebar-text">Registered Users</span>
                </a>
                <a href="{{ route('login') }}" class="logout sidebar-menu-item" data-tooltip="Logout">
                    <i class="fas fa-sign-out-alt me-2"></i>
                    <span class="sidebar-text">Logout</span>
                </a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                    @csrf
                </form>
            </div>
        </nav>

        <main class="main-content">
            <div class="header-bar">
                <button class="sidebar-toggle-btn" id="sidebarToggleBtn"><i class="fas fa-bars"></i></button>
                <div class="header-title">CLSU Facility Monitoring System</div>
                <div class="header-actions d-flex align-items-center">
                    <div class="search-bar" id="searchBar">
                        <input type="text" class="form-control" id="searchInput" placeholder="Search users...">
                    </div>
                    <button class="btn btn-outline-secondary" id="searchButton"><i class="fas fa-search"></i></button>
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="card-title mb-0">Registered Users</h5>
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#registerModal">
                                    <i class="fas fa-plus-circle me-1"></i> Register User
                                </button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            <th>UID</th>
                                            <th>Name</th>
                                            <th>Type</th>
                                            <th>Department/Institution</th>
                                            <th>Program</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="userTableBody"></tbody>
                                </table>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <span id="pageInfo"></span>
                                <nav aria-label="Page navigation">
                                    <ul class="pagination mb-0">
                                        <li class="page-item" id="previousPage">
                                            <a class="page-link" href="#" aria-label="Previous">
                                                <span aria-hidden="true">&laquo;</span>
                                            </a>
                                        </li>
                                        <li class="page-item" id="nextPage">
                                            <a class="page-link" href="#" aria-label="Next">
                                                <span aria-hidden="true">&raquo;</span>
                                            </a>
                                        </li>
                                    </ul>
                                </nav>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <div class="modal fade" id="registerModal" tabindex="-1" aria-labelledby="registerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="registerModalLabel">Register New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="registerForm">
                        <div class="mb-3">
                            <label for="userType" class="form-label">User Type</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user-tag"></i></span>
                                <select class="form-select" id="userType" name="user_type" required>
                                    <option value="student" selected>Student</option>
                                    <option value="faculty">Faculty</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="uid" class="form-label">UID</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                                <input type="text" class="form-control" id="uid" name="uid" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="name" class="form-label">Name</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                <input type="text" class="form-control" id="name" name="name" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="department" class="form-label">Department/Institution</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-building"></i></span>
                                <select class="form-select" id="department" name="dept_institution" required>
                                    <option value="">Select Department/Institution</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3" id="programGroup">
                            <label for="program" class="form-label">Program</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-graduation-cap"></i></span>
                                <select class="form-select" id="program" name="course" required>
                                    <option value="">Select Program</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 mt-3">Register</button>
                    </form>
                </div>
            </div>
        </div>
    </div>


    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="editForm">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editModalLabel">Edit Registered User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="editUid" class="form-label">UID</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                                <input type="text" class="form-control" id="editUid" name="uid" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="editName" class="form-label">Name</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                <input type="text" class="form-control" id="editName" name="name" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="editUserType" class="form-label">User Type</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user-tag"></i></span>
                                <select class="form-select" id="editUserType" name="user_type" required>
                                    <option value="student">Student</option>
                                    <option value="faculty">Faculty</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="editDept" class="form-label">Department/Institution</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-building"></i></span>
                                <select class="form-select" id="editDept" name="dept_institution" required>
                                    <option value="" selected disabled>Select Department/Institution</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="editCourse" class="form-label">Program/Course</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-graduation-cap"></i></span>
                                <select class="form-select" id="editCourse" name="course" required>
                                    <option value="" selected disabled>Select Program/Course</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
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
        });

        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 991 && sidebar.classList.contains('show') &&
                !sidebar.contains(event.target) && !sidebarToggleBtn.contains(event.target)) {
                sidebar.classList.remove('show');
                body.classList.remove('sidebar-open');
            }
        });

        // --- SEARCH FUNCTIONALITY ---
        const searchInput = document.getElementById('searchInput');
        const searchButton = document.getElementById('searchButton');
        let searchQuery = "";

        let currentPage = 1;
        const perPage = 10;
        let totalRecords = 0;

        document.getElementById('searchButton').addEventListener('click', () => {
            const searchBar = document.getElementById('searchBar');
            searchBar.classList.toggle('show');
            if (searchBar.classList.contains('show')) {
                document.getElementById('searchInput').focus();
            } else {
                document.getElementById('searchInput').value = '';
                currentPage = 1; // Reset page if search bar is closed and search cleared
                fetchUsers(currentPage, searchQuery);
            }
        });

        const userTableBody = document.getElementById('userTableBody');
        const pageInfo = document.getElementById('pageInfo');
        const previousPageBtn = document.getElementById('previousPage');
        const nextPageBtn = document.getElementById('nextPage');

        // Show/Hide Loader Functions
        function showLoader() {
            const overlay = document.getElementById('loading-overlay');
            if (overlay) {
                overlay.classList.add('visible');
            }
        }

        function hideLoader() {
            const overlay = document.getElementById('loading-overlay');
            if (overlay) {
                overlay.classList.remove('visible');
            }
        }

        async function fetchUsers(page, search = "") {
            showLoader();
            try {
                const response = await fetch(`/api/registered-users?page=${page}&per_page=${perPage}&search=${encodeURIComponent(search)}`);
                if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);

                const data = await response.json();
                totalRecords = data.total;
                currentPage = data.current_page;

                updateUserTable(data.data);
                updatePaginationControls(data.last_page);
            } catch (error) {
                console.error('Error fetching registered users:', error);
                userTableBody.innerHTML = `<tr><td colspan="6" class="text-center text-danger">Failed to load user data.</td></tr>`;
            } finally {
                hideLoader();
            }
        }

        function updateUserTable(users) {
            userTableBody.innerHTML = '';
            if (users.length === 0) {
                userTableBody.innerHTML = `<tr><td colspan="6" class="text-center text-muted">No registered users found.</td></tr>`;
                return;
            }
            users.forEach(user => {
                const row = document.createElement('tr');
                row.innerHTML = `
                <td>${user.uid}</td>
                <td>${user.name}</td>
                <td>${user.user_type}</td>
                <td>${user.dept_institution || ''}</td>
                <td>${user.course || ''}</td>
                <td>
                    <button class="btn btn-sm btn-info edit-btn" data-bs-toggle="modal" data-bs-target="#editModal" 
                        data-uid="${user.uid}"
                        data-name="${user.name}"
                        data-user_type="${user.user_type}"
                        data-dept_institution="${user.dept_institution || ''}"
                        data-course="${user.course || ''}">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-danger delete-btn" data-uid="${user.uid}">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>`;
                userTableBody.appendChild(row);
            });

            // Re-bind event listeners after table refresh
            attachActionEvents();
        }

        function updatePaginationControls(lastPage) {
            previousPageBtn.classList.toggle('disabled', currentPage === 1);
            nextPageBtn.classList.toggle('disabled', currentPage === lastPage);

            const startRecord = (currentPage - 1) * perPage + 1;
            const endRecord = Math.min(currentPage * perPage, totalRecords);
            pageInfo.textContent = `Showing ${startRecord}-${endRecord} of ${totalRecords} records`;
        }

        // --- Department and Program Data ---
        const programs = {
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
            ]
        };

        const institutions = [
            'College of Agriculture',
            'College of Arts & Social Sciences',
            'College of Business Administration & Accountancy',
            'College of Education',
            'College of Engineering',
            'College of Home Science & Industry',
            'College of Science',
            'College of Fisheries',
            'College of Veterinary Science & Medicine'
        ];

        // Function to populate the dropdowns
        function populateDropdowns(deptSelect, courseSelect, selectedDept = null, selectedCourse = null) {
            // Clear existing options
            deptSelect.innerHTML = '<option value="" selected disabled>Select Department/Institution</option>';
            courseSelect.innerHTML = '<option value="" selected disabled>Select Program/Course</option>';

            // Populate Department dropdown
            institutions.forEach(institution => {
                const option = document.createElement('option');
                option.value = institution;
                option.textContent = institution;
                deptSelect.appendChild(option);
            });

            // Set the selected department if provided
            if (selectedDept) {
                deptSelect.value = selectedDept;
                // Populate the program dropdown based on the selected department
                const programList = programs[selectedDept] || [];
                programList.forEach(program => {
                    const option = document.createElement('option');
                    option.value = program;
                    option.textContent = program;
                    courseSelect.appendChild(option);
                });

                // Set the selected course if provided
                if (selectedCourse) {
                    courseSelect.value = selectedCourse;
                }
            }

            // Add event listener for dynamic program population
            deptSelect.addEventListener('change', () => {
                const selectedInstitution = deptSelect.value;
                const programList = programs[selectedInstitution] || [];

                // Clear and populate the course dropdown
                courseSelect.innerHTML = '<option value="" selected disabled>Select Program/Course</option>';
                programList.forEach(program => {
                    const option = document.createElement('option');
                    option.value = program;
                    option.textContent = program;
                    courseSelect.appendChild(option);
                });
            });
        }

        // Event listeners for modal show events
        document.getElementById('registerModal').addEventListener('show.bs.modal', () => {
            const regDeptSelect = document.getElementById('department');
            const regCourseSelect = document.getElementById('program');
            populateDropdowns(regDeptSelect, regCourseSelect);
        });

        document.getElementById('editModal').addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const dept = button.getAttribute("data-dept_institution") || "";
            const course = button.getAttribute("data-course") || "";

            const editDeptSelect = document.getElementById('editDept');
            const editCourseSelect = document.getElementById('editCourse');

            populateDropdowns(editDeptSelect, editCourseSelect, dept, course);

            // Fill other fields
            document.getElementById("editUid").value = button.getAttribute("data-uid");
            document.getElementById("editName").value = button.getAttribute("data-name");
            document.getElementById("editUserType").value = button.getAttribute("data-user_type");
        });

        // --- Attach edit + delete actions ---
        function attachActionEvents() {
            // DELETE
            document.querySelectorAll('.delete-btn').forEach(btn => {
                btn.addEventListener('click', async (e) => {
                    const uid = btn.dataset.uid;
                    Swal.fire({
                        title: "Are you sure?",
                        text: "This user will be permanently deleted.",
                        icon: "warning",
                        showCancelButton: true,
                        confirmButtonColor: "#d33",
                        cancelButtonColor: "#3085d6",
                        confirmButtonText: "Yes, delete it!"
                    }).then(async (result) => {
                        if (result.isConfirmed) {
                            showLoader();
                            try {
                                const res = await fetch(`/api/registered-users/${uid}`, {
                                    method: "DELETE",
                                    headers: {
                                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute("content"),
                                        "Accept": "application/json"
                                    }
                                });
                                if (!res.ok) throw new Error("Delete failed");
                                Swal.fire("Deleted!", "User has been deleted.", "success");
                                fetchUsers(currentPage, searchQuery);
                            } catch (err) {
                                Swal.fire("Error", "Failed to delete user.", "error");
                                hideLoader();
                            }
                        }
                    });
                });
            });
            // Save edits
            // Save edits
const editForm = document.getElementById("editForm");
if (editForm) {
    editForm.addEventListener("submit", async function(e) {
        e.preventDefault();

        // Show SweetAlert confirmation before proceeding
        Swal.fire({
            title: 'Are you sure?',
            text: "Do you want to save these changes?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, save it!'
        }).then(async (result) => {
            if (result.isConfirmed) {
                showLoader();
                const uid = document.getElementById("editUid").value;
                const payload = {
                    uid: document.getElementById("editUid").value,
                    name: document.getElementById("editName").value,
                    user_type: document.getElementById("editUserType").value,
                    dept_institution: document.getElementById("editDept").value,
                    course: document.getElementById("editCourse").value
                };

                try {
                    const res = await fetch(`/api/registered-users/${uid}`, {
                        method: "PUT",
                        headers: {
                            "Content-Type": "application/json",
                            "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute("content"),
                            "Accept": "application/json"
                        },
                        body: JSON.stringify(payload)
                    });

                    // Check the HTTP status first
                    if (!res.ok) {
                        const errorData = await res.json();
                        const errorMsg = errorData.message || "Failed to update user. Please check your inputs.";
                        Swal.fire("Error", errorMsg, "error");
                        return;
                    }

                    // If the response is successful, show success message and refresh
                    Swal.fire("Updated!", "User has been updated.", "success");
                    bootstrap.Modal.getInstance(editModal).hide();
                    fetchUsers(currentPage, searchQuery);

                } catch (err) {
                    // This catches network errors, etc.
                    console.error("Update error:", err);
                    Swal.fire("Error", "An unexpected error occurred. Please try again.", "error");
                } finally {
                    hideLoader();
                }
            }
        });
    });
}
        }

        // --- REGISTER NEW USER ---
        const registerForm = document.getElementById("registerForm");
        const registerModal = document.getElementById("registerModal");

        if (registerForm) {
            registerForm.addEventListener("submit", async function(e) {
                e.preventDefault();
                showLoader();
                const payload = {
                    uid: document.getElementById("uid").value,
                    name: document.getElementById("name").value,
                    user_type: document.getElementById("userType").value,
                    dept_institution: document.getElementById("department").value,
                    course: document.getElementById("program").value
                };

                try {
                    const res = await fetch(`/api/registered-users`, {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json",
                            "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute("content"),
                            "Accept": "application/json"
                        },
                        body: JSON.stringify(payload)
                    });

                    const data = await res.json();

                    if (!res.ok) {
                        const errorMsg = data.message || "Failed to register user.";
                        Swal.fire("Error", errorMsg, "error");
                        return;
                    }

                    Swal.fire("Registered!", "New user has been successfully registered.", "success");
                    bootstrap.Modal.getInstance(registerModal).hide();
                    registerForm.reset();
                    fetchUsers(currentPage, searchQuery); // Refresh the table
                } catch (err) {
                    console.error("Registration error:", err);
                    Swal.fire("Error", "An unexpected error occurred. Please try again.", "error");
                } finally {
                    hideLoader();
                }
            });
        }

        // Search button click
        searchButton.addEventListener('click', (e) => {
            e.preventDefault();
            searchQuery = searchInput.value.trim();
            currentPage = 1;
            fetchUsers(currentPage, searchQuery);
        });

        // Enter key in search input
        searchInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                searchQuery = searchInput.value.trim();
                currentPage = 1;
                fetchUsers(currentPage, searchQuery);
            }
        });

        // Pagination events (keep search applied)
        previousPageBtn.addEventListener('click', (e) => {
            e.preventDefault();
            if (currentPage > 1) fetchUsers(currentPage - 1, searchQuery);
        });

        nextPageBtn.addEventListener('click', (e) => {
            e.preventDefault();
            if (currentPage < Math.ceil(totalRecords / perPage)) fetchUsers(currentPage + 1, searchQuery);
        });

        // Initial load
        fetchUsers(currentPage, searchQuery);
    </script>
</body>

</html>
