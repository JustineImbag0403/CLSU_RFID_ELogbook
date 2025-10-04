@extends('layout')
@section('title', 'Forgot Password | CLSU Facility Monitoring')

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/auth.css') }}">
@section('content')
<main>
    {{-- Apply the 'forgot-password-card' class here --}}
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
        <h1>Forgot Password</h1>
        <p>If you have forgotten your password, please enter your email address below. We will send you a link to reset your password.</p>
        <form method="post" action="{{ route('forgot.password.post') }}">
            @csrf
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email" class="form-control" required>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Send Password Reset Link</button>
            </div>
        </form>
    </div>
</main>
@endsection