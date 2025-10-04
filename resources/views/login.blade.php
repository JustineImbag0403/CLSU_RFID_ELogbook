@extends('layout')

@section('title', 'Login Page | CLIRDEC Facility Monitoring')
{{-- No changes here --}}
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/auth.css') }}">
@section('content')

    <div class="container d-flex justify-content-center align-items-center" style="min-height: 100vh;">
        <div class="col-md-5 col-sm-10">
            <div class="login-card">
                <div class="text-center mb-4">
                    {{-- Use asset() helper for images --}}
                    <img src="{{ asset('images/clsu.png') }}" alt="CLSU Logo" width="80" class="mb-2">
                    <h5 style="color: #fff;">CLIRDEC Facility Monitoring System</h5>
                </div>

                {{-- Use Blade's conditional statements for session messages --}}
                @if (session('success'))
                    <div class="alert alert-success text-center mb-3">
                        {{ session('success') }}
                    </div>
                @endif

                {{-- Display validation errors from the $errors bag --}}
                @if ($errors->any())
                    <div class="alert alert-danger text-center mb-3">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('login.post') }}" method="post" autocomplete="off"> {{-- Assuming 'admin.login.post' from your routes --}}
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required
                               autocomplete="email" placeholder="Enter your email" value="{{ old('email') }}"> {{-- Use old() for repopulating --}}
                        @error('email')<div class="text-danger">{{ $message }}</div>@enderror {{-- Display specific email error --}}
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="password-container">
                            {{-- IMPORTANT: Change name="pass" to name="password" --}}
                            <input type="password" class="form-control" id="password" name="password"
                                 required autocomplete="current-password" placeholder="Enter your password">
                            <span class="password-toggle" id="togglePassword">
                                {{-- Your existing Bootstrap Icons class --}}
                                <i class="bi bi-eye"></i>
                            </span>
                        </div>
                        @error('password')<div class="text-danger">{{ $message }}</div>@enderror {{-- Display specific password error --}}
                    </div>

                    <div class="forgot-link mb-3">
                        {{-- Use route() helper for "Forgot Password?" --}}
                        <a href="{{ ('forgot-password') }}">Forgot Password?</a> {{-- Assuming 'admin.password.request' --}}
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-login">
                            <i class="fas fa-sign-in-alt me-2"></i> Login
                        </button>
                    </div>

                    <div class="register-link">
                        Don't have an account? <a href="{{ route('signup') }}">Register here</a> {{-- Use route() helper for "Register here" --}}
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Script for Password Toggle Functionality (ONLY this part is added) --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const eyeIcon = togglePassword.querySelector('i'); // Selects the <i> element inside the toggle span

            togglePassword.addEventListener('click', function() {
                // Toggle the type attribute
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);

                // Toggle the Bootstrap Icons classes
                if (type === 'password') {
                    eyeIcon.classList.remove('bi-eye-slash'); // Remove slashed eye
                    eyeIcon.classList.add('bi-eye');          // Add regular eye
                } else {
                    eyeIcon.classList.remove('bi-eye');       // Remove regular eye
                    eyeIcon.classList.add('bi-eye-slash');    // Add slashed eye
                }
            });
        });
    </script>
@endsection