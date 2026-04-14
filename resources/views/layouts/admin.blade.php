<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Quiz Admin')</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f5f7f8;
            color: #222;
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

        .topbar button {
            background: #fff;
            border: 1px solid #fff;
            border-radius: 6px;
            color: #0b6b5d;
            cursor: pointer;
            font: inherit;
            padding: 8px 12px;
        }

        .container {
            margin: 0 auto;
            max-width: 1120px;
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

        .panel {
            background: #fff;
            border: 1px solid #d8dee4;
            border-radius: 6px;
            padding: 20px;
        }

        .stack {
            display: grid;
            gap: 16px;
        }

        .field {
            display: grid;
            gap: 6px;
        }

        label {
            font-weight: 700;
        }

        input,
        select,
        textarea {
            border: 1px solid #b8c0c7;
            border-radius: 6px;
            font: inherit;
            padding: 10px 12px;
            width: 100%;
        }

        textarea {
            min-height: 140px;
            resize: vertical;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        th,
        td {
            border-bottom: 1px solid #d8dee4;
            padding: 12px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #eef3f2;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .button {
            background: #0b6b5d;
            border: 1px solid #0b6b5d;
            border-radius: 6px;
            color: #fff;
            cursor: pointer;
            display: inline-block;
            font: inherit;
            padding: 9px 14px;
            text-decoration: none;
        }

        .button.secondary {
            background: #fff;
            color: #0b6b5d;
        }

        .button.danger {
            background: #b42318;
            border-color: #b42318;
        }

        .button:disabled {
            background: #9aa4ad;
            border-color: #9aa4ad;
            cursor: not-allowed;
        }

        .notice {
            background: #e9f7ef;
            border: 1px solid #8bd2a4;
            border-radius: 6px;
            color: #14532d;
            margin-bottom: 16px;
            padding: 12px;
        }

        .errors {
            background: #fff1f0;
            border: 1px solid #f3a5a0;
            border-radius: 6px;
            color: #842029;
            margin-bottom: 16px;
            padding: 12px;
        }

        .help {
            color: #5d6975;
            font-size: 14px;
        }

        .preview,
        .option-row {
            border: 1px solid #d8dee4;
            border-radius: 6px;
            padding: 14px;
        }

        .option-row {
            background: #f8fafb;
        }

        .option-grid {
            display: grid;
            gap: 12px;
            grid-template-columns: 1.5fr 1fr 100px;
        }

        .option-header {
            align-items: center;
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
        }

        .inline-choice {
            align-items: center;
            display: flex;
            gap: 8px;
            margin-top: 12px;
        }

        .inline-choice input {
            width: auto;
        }

        .thumb {
            display: block;
            max-height: 90px;
            max-width: 160px;
        }

        [hidden] {
            display: none !important;
        }

        @media (max-width: 720px) {
            .page-header,
            .actions {
                align-items: stretch;
                flex-direction: column;
            }

            .option-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <a href="{{ route('admin.quizzes.index') }}">Quiz Admin</a>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit">Logout</button>
        </form>
    </header>

    <main class="container">
        @if (session('success'))
            <div class="notice">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="errors">
                <strong>Please fix the following:</strong>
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
