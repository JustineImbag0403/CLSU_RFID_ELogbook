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
                <div class="header-title">Registered Users</div>
                <div class="header-actions d-flex align-items-center">
                    <input type="text" class="form-control search-bar" id="searchInput" placeholder="Search...">
                    <button class="btn btn-light" id="searchButton"><i class="fas fa-search"></i></button>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">User Management</h5>
                    <button type="button" class="register-btn" data-bs-toggle="modal" data-bs-target="#registerModal">
                        <i class="fas fa-plus-circle"></i> Register User
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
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
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <span id="pageInfo" class="text-muted small"></span>
                    <nav aria-label="Page navigation">
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item" id="previousPage">
                                <a class="page-link" href="#">&laquo; Previous</a>
                            </li>
                            <li class="page-item" id="nextPage">
                                <a class="page-link" href="#">Next &raquo;</a>
                            </li>
                        </ul>
                    </nav>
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
                        <div class="form-group mb-3">
                            <label for="uid" class="form-label">UID</label>
                            <input type="text" class="form-control" id="uid" name="uid" placeholder="Enter user's UID" required>
                        </div>
                        <div class="form-group mb-3">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="name" name="name" placeholder="e.g., Juan Dela Cruz" required>
                        </div>
                        <div class="form-group mb-3">
                            <label for="userType" class="form-label">User Type</label>
                            <select class="form-select" id="userType" name="user_type" required>
                                <option value="student" selected>Student</option>
                                <option value="faculty">Faculty</option>
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label for="department" class="form-label">Department/Institution</label>
                            <select class="form-select" id="department" name="dept_institution" required>
                                <option value="">Select Department/Institution</option>
                            </select>
                        </div>
                        <div class="form-group mb-3" id="programGroup">
                            <label for="program" class="form-label">Program</label>
                            <select class="form-select" id="program" name="course" required>
                                <option value="">Select Program</option>
                            </select>
                        </div>
                        <button type="submit" class="register-btn w-100 mt-3"><i class="fas fa-check-circle"></i> Register</button>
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
                         <div class="form-group mb-3">
                            <label for="editUid" class="form-label">UID</label>
                            <input type="text" class="form-control" id="editUid" name="uid" required>
                        </div>
                        <div class="form-group mb-3">
                            <label for="editName" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="editName" name="name" required>
                        </div>
                        <div class="form-group mb-3">
                            <label for="editUserType" class="form-label">User Type</label>
                            <select class="form-select" id="editUserType" name="user_type" required>
                                <option value="student">Student</option>
                                <option value="faculty">Faculty</option>
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label for="editDept" class="form-label">Department/Institution</label>
                            <select class="form-select" id="editDept" name="dept_institution" required>
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label for="editCourse" class="form-label">Program/Course</label>
                            <select class="form-select" id="editCourse" name="course" required>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="cancel-btn" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="save-btn"><i class="fas fa-save"></i> Save Changes</button>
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

        searchButton.addEventListener('click', () => {
            const searchBar = document.getElementById('searchInput'); // Use the input itself
            searchBar.classList.toggle('show');
            if (searchBar.classList.contains('show')) {
                searchBar.focus();
            } else {
                searchBar.value = '';
                searchQuery = '';
                currentPage = 1; 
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
        userTableBody.innerHTML = `<tr><td colspan="6" class="text-center text-muted">No registered users found matching your search.</td></tr>`;
        return;
    }
    users.forEach(user => {
        const row = document.createElement('tr');
        const escapedName = user.name.replace(/'/g, "\\'"); 
        
        row.innerHTML = `
        <td>${user.uid}</td>
        <td>${user.name}</td>
        <td>${user.user_type}</td>
        <td>${user.dept_institution || ''}</td>
        <td>${user.course || ''}</td>
        <td>
            <div class="d-flex gap-2">
                <button class="btn btn-sm update-btn" data-bs-toggle="modal" data-bs-target="#editModal" 
                    data-uid="${user.uid}"
                    data-name="${user.name}"
                    data-user_type="${user.user_type}"
                    data-dept_institution="${user.dept_institution || ''}"
                    data-course="${user.course || ''}">
                    <i class="fas fa-edit"></i> Update
                </button>
                <button class="btn btn-sm delete-btn-custom" onclick="deleteUser('${user.uid}', '${escapedName}')">
                    <i class="fas fa-trash icon-red"></i> Delete
                </button>
            </div>
        </td>`;
        userTableBody.appendChild(row);
    });
}

        async function deleteUser(uid, userName) {
    const result = await Swal.fire({
        title: 'Delete User?',
        text: `Are you sure you want to delete ${userName}?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, delete it!'
    });

    if (result.isConfirmed) {
        showLoader();
        try {
            const res = await fetch(`/api/registered-users/${uid}`, {
                method: "DELETE",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute("content"),
                    "Accept": "application/json"
                }
            });

            if (!res.ok) {
                const errorData = await res.json();
                throw new Error(errorData.error || "Failed to delete user.");
            }

            await Swal.fire("Deleted!", `${userName} has been successfully deleted.`, "success");
            fetchUsers(currentPage, searchQuery); // Refresh the table

        } catch (err) {
            Swal.fire("Error", err.message, "error");
        } finally {
            hideLoader();
        }
    }
}

        function updatePaginationControls(lastPage) {
            previousPageBtn.classList.toggle('disabled', currentPage === 1);
            nextPageBtn.classList.toggle('disabled', currentPage >= lastPage);

            const startRecord = (currentPage - 1) * perPage + 1;
            const endRecord = Math.min(currentPage * perPage, totalRecords);
            
            if(totalRecords === 0) {
                 pageInfo.textContent = "No records found";
            } else {
                 pageInfo.textContent = `Showing ${startRecord}-${endRecord} of ${totalRecords} records`;
            }
        }

        // --- Department and Program Data ---
        const programs = {
            "College of Agriculture": ["Bachelor of Science in Agribusiness (BSAb)", "Bachelor of Science in Agriculture (BSA)"],
            "College of Arts & Social Sciences": ["Bachelor of Arts in Filipino (BAFil)", "Bachelor of Arts in International Studies (BAIS)", "Bachelor of Arts in Literature (BaLit)", "Bachelor of Arts in Social Sciences (BASS)", "Bachelor of Science in Development Communication (BSDC)", "Bachelor of Science in Psychology (BSPsych)"],
            "College of Business Administration & Accountancy": ["Bachelor of Science in Accountancy (BSAc)", "Bachelor of Science in Business Administration (BSBA)", "Bachelor of Science in Entrepreneurship (BSEntrep)", "Bachelor of Science in Management Accounting (BSMA)"],
            "College of Education": ["Bachelor of Culture and Arts Education (BCAEd)", "Bachelor of Early Childhood Education (BECed)", "Bachelor of Elementary Education (BEEd)", "Bachelor of Physical Education (BPEd)", "Bachelor of Secondary Education (BSEd)", "Bachelor of Technology and Livelihood Education (BTLEd)"],
            "College of Engineering": ["Bachelor of Science in Agricultural and Biosystems Engineering (BASABE)", "Bachelor of Science in Civil Engineering (BSCE)", "Bachelor of Science in Information Technology (BSIT)"],
            "College of Home Science & Industry": ["Bachelor of Science in Textile and Fashion Technology (BSTFT)", "Bachelor of Science in Food Technology (BSFT)", "Bachelor of Science in Hospitality Management (BSHM)", "Bachelor of Science in Tourism Management (BSTM)"],
            "College of Science": ["Bachelor of Science in Biology (BSBio)", "Bachelor of Science in Chemistry (BSChem)", "Bachelor of Science in Environmental Science (BSES)", "Bachelor of Science in Mathematics (BSMath)", "Bachelor of Science in Statistics (BSStat)", "Bachelor of Science in Meteorology (BSMet)"],
            "College of Fisheries": ["Bachelor of Science in Fisheries (BSF)"],
            "College of Veterinary Science & Medicine": ["Doctor of Veterinary Medicine (DVM)"]
        };

        const institutions = Object.keys(programs).sort();

        function populateDropdowns(deptSelect, courseSelect, selectedDept = null, selectedCourse = null) {
            deptSelect.innerHTML = '<option value="">Select Department/Institution</option>';
            courseSelect.innerHTML = '<option value="">Select Program/Course</option>';

            institutions.forEach(institution => {
                const option = new Option(institution, institution);
                deptSelect.add(option);
            });

            if (selectedDept) {
                deptSelect.value = selectedDept;
                updateCourseDropdown(deptSelect, courseSelect, selectedCourse);
            }
            
            deptSelect.onchange = () => updateCourseDropdown(deptSelect, courseSelect);
        }

        function updateCourseDropdown(deptSelect, courseSelect, selectedCourse = null) {
            const selectedInstitution = deptSelect.value;
            const programList = programs[selectedInstitution] || [];
            
            courseSelect.innerHTML = '<option value="">Select Program/Course</option>';
            programList.forEach(program => {
                const option = new Option(program, program);
                courseSelect.add(option);
            });

            if (selectedCourse) {
                courseSelect.value = selectedCourse;
            }
        }

        document.getElementById('registerModal').addEventListener('show.bs.modal', () => {
            populateDropdowns(document.getElementById('department'), document.getElementById('program'));
        });

        document.getElementById('editModal').addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const dept = button.dataset.dept_institution || "";
            const course = button.dataset.course || "";

            document.getElementById("editUid").value = button.dataset.uid;
            document.getElementById("editName").value = button.dataset.name;
            document.getElementById("editUserType").value = button.dataset.user_type;
            
            populateDropdowns(document.getElementById('editDept'), document.getElementById('editCourse'), dept, course);
        });

        const editForm = document.getElementById("editForm");
        editForm.addEventListener("submit", async function(e) {
            e.preventDefault();
            const result = await Swal.fire({
                title: 'Are you sure?',
                text: "Do you want to save these changes?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, save it!'
            });

            if (result.isConfirmed) {
                showLoader();
                const uid = document.getElementById("editUid").value;
                const payload = {
                    uid: uid,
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

                    if (!res.ok) {
                        const errorData = await res.json();
                        throw new Error(errorData.message || "Failed to update user.");
                    }

                    await Swal.fire("Updated!", "User has been updated.", "success");
                    bootstrap.Modal.getInstance(document.getElementById('editModal')).hide();
                    fetchUsers(currentPage, searchQuery);

                } catch (err) {
                    Swal.fire("Error", err.message, "error");
                } finally {
                    hideLoader();
                }
            }
        });

        const registerForm = document.getElementById("registerForm");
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

                if (!res.ok) {
                    const data = await res.json();
                    throw new Error(data.message || "Failed to register user.");
                }

                await Swal.fire("Registered!", "New user has been successfully registered.", "success");
                bootstrap.Modal.getInstance(document.getElementById('registerModal')).hide();
                registerForm.reset();
                fetchUsers(1, ""); // Refresh to the first page
            } catch (err) {
                Swal.fire("Error", err.message, "error");
            } finally {
                hideLoader();
            }
        });

        searchInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                searchQuery = searchInput.value.trim();
                currentPage = 1;
                fetchUsers(currentPage, searchQuery);
            }
        });

        previousPageBtn.addEventListener('click', (e) => {
            e.preventDefault();
            if (!previousPageBtn.classList.contains('disabled')) fetchUsers(currentPage - 1, searchQuery);
        });

        nextPageBtn.addEventListener('click', (e) => {
            e.preventDefault();
            if (!nextPageBtn.classList.contains('disabled')) fetchUsers(currentPage + 1, searchQuery);
        });

        // Initial load
        document.addEventListener('DOMContentLoaded', () => {
            fetchUsers(currentPage, searchQuery);
        });
    </script>
</body>

</html>
