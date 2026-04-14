<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Quiz')</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f4f7f6;
            color: #232a31;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 16px;
            line-height: 1.5;
        }

        a {
            color: #0b6b5d;
        }

        .topbar {
            align-items: center;
            background: #0b6b5d;
            color: #fff;
            display: flex;
            gap: 16px;
            justify-content: space-between;
            padding: 16px 24px;
        }

        .topbar a {
            color: #fff;
            font-weight: 700;
            text-decoration: none;
        }

        .topbar form {
            margin: 0;
        }

        .topbar .topbar-button,
        .topbar button {
            background: #fff;
            border: 1px solid #fff;
            border-radius: 6px;
            color: #0b6b5d;
            cursor: pointer;
            font: inherit;
            font-weight: 400;
            padding: 8px 12px;
        }

        .container {
            margin: 0 auto;
            max-width: 980px;
            padding: 24px;
        }

        .page-header {
            align-items: center;
            display: flex;
            gap: 16px;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .page-header h1 {
            margin: 0;
        }

        .grid {
            display: grid;
            gap: 16px;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        }

        .role-grid {
            display: grid;
            gap: 20px;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        }

        .role-section {
            background: #fff;
            border: 1px solid #d8dee4;
            border-radius: 6px;
            border-top: 5px solid #0b6b5d;
            padding: 24px;
        }

        .role-section-user {
            border-top-color: #8a4b0f;
        }

        .role-section h2 {
            margin: 0;
        }

        .eyebrow {
            color: #5d6975;
            font-size: 13px;
            font-weight: 700;
            margin: 0 0 4px;
            text-transform: uppercase;
        }

        .section-list {
            margin: 0;
            padding-left: 20px;
        }

        .section-list li + li {
            margin-top: 6px;
        }

        .panel,
        .question {
            background: #fff;
            border: 1px solid #d8dee4;
            border-radius: 6px;
            padding: 20px;
        }

        .stack {
            display: grid;
            gap: 16px;
        }

        .button {
            background: #0b6b5d;
            border: 1px solid #0b6b5d;
            border-radius: 6px;
            color: #fff;
            cursor: pointer;
            display: inline-block;
            font: inherit;
            padding: 10px 14px;
            text-decoration: none;
        }

        .button.secondary {
            background: #fff;
            color: #0b6b5d;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .help {
            color: #5d6975;
            font-size: 14px;
        }

        .errors {
            background: #fff1f0;
            border: 1px solid #f3a5a0;
            border-radius: 6px;
            color: #842029;
            margin-bottom: 16px;
            padding: 12px;
        }

        .option {
            align-items: flex-start;
            border: 1px solid #d8dee4;
            border-radius: 6px;
            display: flex;
            gap: 10px;
            padding: 12px;
        }

        .option input {
            margin-top: 5px;
        }

        input[type="email"],
        input[type="number"],
        input[type="password"],
        input[type="text"] {
            border: 1px solid #b8c0c7;
            border-radius: 6px;
            font: inherit;
            padding: 10px 12px;
            width: 100%;
        }

        .question-media {
            display: block;
            margin-top: 12px;
            max-height: 220px;
            max-width: 100%;
        }

        .option img {
            display: block;
            margin-top: 8px;
            max-height: 120px;
            max-width: 180px;
        }

        .score {
            font-size: 36px;
            font-weight: 700;
            margin: 0;
        }

        @media (max-width: 720px) {
            .page-header,
            .actions {
                align-items: stretch;
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <a href="{{ route('landing') }}">Quiz</a>
        @yield('topbar-actions')
    </header>

    <main class="container">
        @if ($errors->any())
            <div class="errors">
                <strong>Please answer the required questions:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    @yield('scripts')
</body>
</html>
