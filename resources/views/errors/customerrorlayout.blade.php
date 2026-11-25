<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" href="{{ url('public/assets/images/logo.png') }}">

    <title>@yield('title') | {{ config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="{{ url('public/assets/css/app.min.css') }}" rel="stylesheet" type="text/css" id="app-style" />
    <link href="{{ url('public/assets/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ url('public/assets/css/brand-theme.css') }}" rel="stylesheet" type="text/css" />

    <style>
        :root {
            --err-orange: #f7924a;
            --err-yellow: #fdc830;
            --err-gradient: linear-gradient(90deg, #f7924a 0%, #fdc830 100%);
            --err-ink: #1f2937;
            --err-muted: #9aa1ad;
        }

        body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
            font-family: 'Poppins', 'Segoe UI', sans-serif;
            background:
                radial-gradient(circle at 85% 15%, rgba(253, 200, 48, 0.25), transparent 40%),
                radial-gradient(circle at 10% 90%, rgba(247, 146, 74, 0.18), transparent 45%),
                #f1ede6;
        }

        .error-card {
            width: 100%;
            max-width: 460px;
            background: #fff;
            border-radius: 32px;
            box-shadow: 0 30px 80px rgba(80, 60, 20, 0.18);
            padding: 48px 40px;
            text-align: center;
        }

        .error-logo img {
            height: 56px;
            width: auto;
            margin-bottom: 28px;
        }

        .error-code {
            font-size: 84px;
            font-weight: 700;
            line-height: 1;
            background: var(--err-gradient);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .error-message {
            margin: 14px 0 32px;
            font-size: 1.05rem;
            font-weight: 500;
            color: var(--err-ink);
        }

        .error-back-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 54px;
            padding: 0 36px;
            border: none;
            border-radius: 999px;
            background: var(--err-gradient);
            color: #fff;
            font-size: 1rem;
            font-weight: 600;
            letter-spacing: 0.02em;
            text-decoration: none;
            box-shadow: 0 12px 26px rgba(247, 146, 74, 0.35);
            transition: transform 0.15s, box-shadow 0.15s, filter 0.15s;
        }

        .error-back-btn:hover {
            color: #fff;
            filter: brightness(1.04);
            box-shadow: 0 14px 30px rgba(247, 146, 74, 0.45);
        }

        .error-back-btn:active {
            transform: translateY(1px);
        }

        @media (max-width: 480px) {
            .error-card {
                padding: 36px 24px;
                border-radius: 24px;
            }

            .error-code {
                font-size: 60px;
            }
        }
    </style>
</head>

<body>
    <div class="error-card">
        <div class="error-logo">
            <img src="{{ url('public/assets/images/logo.png') }}" alt="{{ config('app.name') }}">
        </div>

        <div class="error-code">@yield('code')</div>
        <div class="error-message">@yield('message')</div>

        <a href="{{ admin_url('home') }}" class="error-back-btn">Back to Home</a>
    </div>
</body>

</html>
