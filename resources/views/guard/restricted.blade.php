<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Access Restricted - Hospital Management System</title>
    <link rel="stylesheet" href="{{ asset('assets/css/fontawesome.css') }}" />
    <script src="{{ asset('assets/js/all.min.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            font-family: 'Source Sans Pro', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }
        .restricted-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 600px;
            width: 100%;
            padding: 40px;
            text-align: center;
        }
        .icon-container {
            width: 120px;
            height: 120px;
            margin: 0 auto 30px;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 60px;
            color: white;
        }
        h1 {
            color: #2d3748;
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 20px;
        }
        .message {
            color: #4a5568;
            font-size: 18px;
            line-height: 1.6;
            margin-bottom: 30px;
        }
        .user-info {
            background: #f7fafc;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            border-left: 4px solid #667eea;
        }
        .user-info p {
            margin: 5px 0;
            color: #2d3748;
        }
        .logout-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            text-decoration: none;
            display: inline-block;
        }
        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
    </style>
</head>
<body>
    <div class="restricted-container">
        <div class="icon-container">
            <i class="fas fa-shield-alt"></i>
        </div>
        
        <h1>🔒 Access Restricted</h1>
        
        <div class="message">
            <p><strong>You are not authorized to use the system.</strong></p>
            <p>Your account is registered for identity and attendance purposes only.</p>
            <p>You cannot access any hospital operations, dashboards, or perform any actions.</p>
        </div>
        
        <div class="user-info">
            <p><strong>Logged in as:</strong> {{ $user->name ?? 'N/A' }}</p>
            <p><strong>Role:</strong> {{ ucfirst($user->role ?? 'N/A') }}</p>
            <p><strong>Email:</strong> {{ $user->email ?? 'N/A' }}</p>
        </div>
        
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="logout-btn">
                <i class="fas fa-sign-out-alt mr-2"></i>Log Out
            </button>
        </form>
    </div>
</body>
</html>
















