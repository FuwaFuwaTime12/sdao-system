<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SDAOne &bull; NU Laguna</title>
    
    <!-- Google Fonts: Inter & Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <style>
        :root {
            --nu-blue: #232d65;
            --nu-blue-dark: #19214d;
            --nu-gold: #f5a623;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, var(--nu-blue) 0%, var(--nu-blue-dark) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            color: #1e293b;
        }

        .login-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.25);
            width: 100%;
            max-width: 440px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .login-header {
            background: #ffffff;
            padding: 36px 32px 24px;
            text-align: center;
            border-bottom: 1px solid #f1f5f9;
        }

        .login-header img {
            height: 64px;
            width: auto;
            margin-bottom: 16px;
        }

        .brand-title {
            font-family: 'Poppins', sans-serif;
            color: var(--nu-blue);
            font-size: 1.35rem;
            font-weight: 700;
            line-height: 1.2;
            margin-bottom: 4px;
        }

        .brand-subtitle {
            font-size: 0.85rem;
            color: #64748b;
            font-weight: 500;
        }

        .login-body {
            padding: 32px;
        }

        .form-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }

        .form-control,
        .form-select {
            border: 1px solid #cbd5e1;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.15s;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--nu-blue);
            box-shadow: 0 0 0 3px rgba(35, 45, 101, 0.12);
        }

        .btn-submit {
            background-color: var(--nu-blue);
            color: #ffffff;
            font-weight: 600;
            padding: 12px;
            border-radius: 8px;
            width: 100%;
            border: 1px solid var(--nu-blue);
            transition: all 0.2s;
            font-size: 0.95rem;
        }

        .btn-submit:hover {
            background-color: var(--nu-blue-dark);
            border-color: var(--nu-blue-dark);
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(35, 45, 101, 0.25);
            transform: translateY(-1px);
        }

        .btn-submit:active {
            background-color: #171c42 !important;
            border-color: #171c42 !important;
            color: #ffffff !important;
            transform: translateY(0);
            box-shadow: 0 1px 3px rgba(35, 45, 101, 0.2) !important;
        }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="login-header">
            <img src="{{ asset('images/NU_logo.png') }}" alt="NU Laguna Logo">
            <div class="brand-title">NU LAGUNA</div>
            <div class="brand-subtitle">SDAOne</div>
        </div>

        <div class="login-body">
            @if($errors->any())
                <div class="alert alert-danger py-2 px-3 small border-0 mb-4 rounded-3">
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mb-3">
                <label for="quickAccountSelect" class="form-label">Quick Account Login</label>
                <select id="quickAccountSelect" class="form-select">
                    <option value="">-- Select staff account to auto-login --</option>
                    <option value="admin@sdao.nu-laguna.edu.ph">SDAO Admin (admin@sdao.nu-laguna.edu.ph)</option>
                    <option value="maria@sdao.nu-laguna.edu.ph">Maria Santos (maria@sdao.nu-laguna.edu.ph)</option>
                    <option value="juan@sdao.nu-laguna.edu.ph">Juan Reyes (juan@sdao.nu-laguna.edu.ph)</option>
                </select>
            </div>

            <div class="d-flex align-items-center my-3">
                <hr class="flex-grow-1 m-0" style="border-color: #e2e8f0;">
                <span class="px-2 text-muted" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px;">or enter credentials</span>
                <hr class="flex-grow-1 m-0" style="border-color: #e2e8f0;">
            </div>

            <form method="POST" action="{{ route('login') }}" id="loginForm">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" id="loginEmail" class="form-control" placeholder="admin@sdao.nu-laguna.edu.ph" value="{{ old('email') }}" required autofocus>
                </div>

                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" id="loginPassword" class="form-control" placeholder="••••••••" required>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember_me">
                        <label class="form-check-label small text-muted" for="remember_me">
                            Keep me logged in
                        </label>
                    </div>
                </div>

                <button type="submit" id="loginSubmitBtn" class="btn btn-submit">
                    <i class="fas fa-sign-in-alt me-2"></i> Log In to SDAOne
                </button>
            </form>
        </div>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            const select = document.getElementById('quickAccountSelect');
            const emailInput = document.getElementById('loginEmail');
            const passwordInput = document.getElementById('loginPassword');
            const loginForm = document.getElementById('loginForm');
            const submitBtn = document.getElementById('loginSubmitBtn');

            if (!select || !emailInput || !passwordInput || !loginForm) return;

            select.addEventListener('change', function () {
                const email = this.value;
                if (!email) return;

                emailInput.value = email;
                passwordInput.value = 'password';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Signing in...';
                }
                loginForm.submit();
            });
        })();
    </script>
</body>
</html>
