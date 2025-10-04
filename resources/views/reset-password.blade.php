@extends('layout')
@section('title', 'Reset Password | clsu Facility Monitoring') 
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/auth.css') }}"> {{-- Assuming your styling is in this file --}}

@section('content')
<main>
    <div class="forgot-password-card">
        <div class="text-center mb-4">
            {{-- Use asset() helper for images --}}
            <img src="{{ asset('images/clsu.png') }}" alt="CLSU Logo" width="80" class="mb-2">
            <h5 style="color: #fff;">CLSU Facility Monitoring System</h5>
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

        {{-- Adjusted Heading and Paragraph for Password Reset --}}
        <h1>Reset Your Password</h1>
        <p>Please enter your new password below. Make sure it's strong and something you'll remember!</p>

        <form method="post" action="{{ route('reset.password.post') }}">
            @csrf
            {{-- This hidden input sends the password reset token --}}
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email" class="form-control" required value="{{ old('email', $email ?? '') }}">
                {{-- Added value="{{ old('email', $email ?? '') }}" to pre-fill email if available --}}
            </div>

            <div class="form-group">
                <label for="password">New Password</label>
                <input type="password" name="password" id="password" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="cpassword">Confirm New Password</label>
                <input type="password" name="password_confirmation" id="cpassword" class="form-control" required>
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary">Reset Password</button> {{-- Changed button text --}}
            </div>
        </form>
    </div>
</main>
@endsection