<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk ke Portal SEPAK</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: system-ui, -apple-system, sans-serif;
        }

        body {
            background: #0f172a;
            display: flex;
            min-height: 100vh;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .box {
            background: #ffffff;
            border-radius: 12px;
            width: 100%;
            max-width: 800px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            overflow: hidden;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.35);
        }

        .left-banner {
            background: #2563eb;
            color: #ffffff;
            padding: 40px 30px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .right-form {
            padding: 40px 30px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .btn-sso {
            width: 100%;
            padding: 10px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            border-radius: 6px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            margin-bottom: 14px;
            color: #334155;
            transition: background 0.15s ease;
        }

        .btn-sso:hover {
            background: #f8fafc;
        }

        .btn-submit {
            width: 100%;
            padding: 10px;
            background: #2563eb;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            margin-top: 6px;
            transition: background 0.15s ease;
        }

        .btn-submit:hover {
            background: #1d4ed8;
        }

        .form-group {
            margin-bottom: 14px;
        }

        .form-label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 5px;
            color: #334155;
        }

        .form-input {
            width: 100%;
            padding: 9px 11px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 13px;
            color: #0f172a;
            outline: none;
            transition: border-color 0.15s ease;
        }

        .form-input:focus {
            border-color: #2563eb;
        }

        .show-password-wrap {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 7px;
            font-size: 12px;
            color: #475569;
            cursor: pointer;
            user-select: none;
        }

        .show-password-wrap input[type="checkbox"] {
            width: 14px;
            height: 14px;
            accent-color: #2563eb;
            cursor: pointer;
        }

        .divider {
            text-align: center;
            font-size: 11px;
            color: #94a3b8;
            margin: 10px 0 14px;
        }

        .error-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            font-size: 12px;
            padding: 8px 10px;
            border-radius: 6px;
            margin-bottom: 14px;
        }

        @media (max-width: 650px) {
            .box {
                grid-template-columns: 1fr;
            }

            .left-banner {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="box">
        <div class="left-banner">
            <div>
                <h2 style="font-size: 20px; font-weight: bold; margin-bottom: 10px;">SEPAK</h2>
                <p style="font-size: 13px; opacity: 0.9; line-height: 1.5;">Kelola &amp; Pinjam Inventaris Kantor Lebih Cepat dan Terdata</p>
            </div>
            <div style="font-size: 11px; opacity: 0.8;">Integrated with Single Sign-On (SSO)</div>
        </div>

        <div class="right-form">
            <h3 style="font-size: 18px; margin-bottom: 4px; color: #1e293b;">Masuk ke Portal</h3>
            <p style="font-size: 12px; color: #64748b; margin-bottom: 18px;">Gunakan Email atau SSO</p>

            <button type="button" class="btn-sso" onclick="alert('SSO belum diaktifkan di mode lokal.')">Masuk dengan Email korporat</button>
            <div class="divider">Atau masuk manual</div>

            @if ($errors->any())
                <div class="error-box">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="email">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        class="form-input"
                        value="{{ old('email') }}"
                        placeholder="nama@perusahaan.com"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        class="form-input"
                        placeholder="Masukkan password"
                        required
                    >
                    <label class="show-password-wrap" for="togglePassword">
                        <input id="togglePassword" type="checkbox">
                        <span>Tampilkan password</span>
                    </label>
                </div>

                <button type="submit" class="btn-submit">Masuk</button>
            </form>
        </div>
    </div>

    <script>
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');

        togglePassword.addEventListener('change', function () {
            passwordInput.type = this.checked ? 'text' : 'password';
        });
    </script>
</body>
</html>