@extends('layout')

@section('title', 'Sign Up Page | CLIRDEC Facility Monitoring')
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/auth.css') }}">
@section('content')

    <div class="container d-flex justify-content-center align-items-center" style="min-height: 100vh;">
        <div class="col-md-5 col-sm-10">
            <div class="register-card">
                <div class="text-center mb-4">
                    {{-- Use asset() helper for images --}}
                    <img src="{{ asset('images/clsu.png') }}" alt="CLSU Logo" width="80" class="mb-2">
                    <h5 style="color: #fff;">CLIRDEC Facility Monitoring System</h5>
                </div>

                {{-- Display session messages (from controller's with('success')/with('error')) --}}
                @if (session('error'))
                    <div class="alert alert-danger text-center mb-3">
                        {{session('error')}}
                    </div>
                @endif

                @if (session('success'))
                    <div class="alert alert-success text-center mb-3">
                        {{session('success')}}
                    </div>
                @endif

                {{-- Display validation errors --}}
                @if ($errors->any())
                    <div class="alert alert-danger text-center mb-3">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{$error}}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('signup.post') }}" method="post" autocomplete="off">
                    @csrf

                    {{-- Name Field --}}
                    <div class="mb-3">
                        <label for="name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="name" name="name" required placeholder="Enter your full name" value="{{ old('name') }}">
                        {{-- Add error message specific to 'name' --}}
                        @error('name')<div class="text-danger">{{ $message }}</div>@enderror
                    </div>

                    {{-- Email Field --}}
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required placeholder="Enter your email address" value="{{ old('email') }}">
                        {{-- Add error message specific to 'email' --}}
                        @error('email')<div class="text-danger">{{ $message }}</div>@enderror
                    </div>

                    {{-- Password Field --}}
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password"
                            pattern="^(?=.*[!@#$%^&*])[a-zA-Z0-9!@#$%^&*]{8,}$"
                            title="Password must be at least 8 characters long and contain at least one special character"
                            required placeholder="Enter your password">
                        <small class="text-white">Password must be at least 8 characters with one special character</small>
                        {{-- Add error message specific to 'password' --}}
                        @error('password')<div class="text-danger">{{ $message }}</div>@enderror
                    </div>

                    {{-- CONFIRM PASSWORD FIELD (REMOVE THIS BLOCK IF YOU DON'T WANT IT) --}}
                    {{-- If you keep this, uncomment 'confirmed' rule in controller --}}
                    {{--
                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation"
                            required placeholder="Confirm your password">
                        @error('password_confirmation')<div class="text-danger">{{ $message }}</div>@enderror
                    </div>
                    --}}

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-register">
                            <i class="fas fa-user-plus me-2"></i> Register
                        </button>
                    </div>

                    <div class="login-link">
                        Already have an account? <a href="{{ route('login') }}">Login here</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection