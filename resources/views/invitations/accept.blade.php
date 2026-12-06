<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accept Workspace Invitation</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light d-flex align-items-center min-vh-100 py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-2">Join {{ $invitation->workspace?->name ?? 'Workspace' }}</h5>
                        @if(!$invitation->isPending())
                            <div class="alert alert-danger mb-3">This invitation link is invalid or has expired.</div>
                            <a href="{{ route('login') }}" class="btn btn-primary w-100">Go to Login</a>
                        @else
                            <p class="text-muted small mb-3">
                                You were invited as <strong>{{ ucfirst($invitation->role) }}</strong> for email <strong>{{ $invitation->email }}</strong>.
                            </p>
                            @if(session('error'))
                                <div class="alert alert-danger small">{{ session('error') }}</div>
                            @endif
                            @if($errors->any())
                                <div class="alert alert-danger small">
                                    <ul class="mb-0 ps-3">
                                        @foreach($errors->all() as $err)
                                            <li>{{ $err }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            <form method="POST" action="{{ route('invitations.accept', $invitation->token) }}">
                                @csrf
                                @if(!$existingUser)
                                    <div class="mb-3">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Password</label>
                                        <input type="password" name="password" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Confirm Password</label>
                                        <input type="password" name="password_confirmation" class="form-control" required>
                                    </div>
                                @else
                                    <p class="small mb-3">An account already exists for <strong>{{ $existingUser->email }}</strong>. Click below to accept membership.</p>
                                @endif
                                <button type="submit" class="btn btn-primary w-100">Accept Invitation &amp; Join</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
