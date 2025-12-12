<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <title>SMART - Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta content="SMART - Admin" name="description" />
    <meta content="Themesbrand" name="author" />
    <link rel="shortcut icon" href="{{ asset('assets/images/pjsp-logo.png') }}">
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" id="bootstrap-style" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/app.min.css') }}" id="app-style" rel="stylesheet" type="text/css" />
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <style>
        body,
        html {
            height: 100%;
            overflow: hidden;
            font-family: 'Poppins', sans-serif;
        }

        .login-container {
            display: flex;
            height: 100vh;
            width: 100%;
        }

        .login-branding {
            flex: 1;
            background: url("{{ asset('assets/images/gudang.jpg') }}") no-repeat center center;
            background-size: cover;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-align: center;
        }

        .login-branding::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(221, 184, 8, 0.7), rgba(0, 0, 0, 0.8));
        }

        .branding-content {
            position: relative;
            padding: 2rem;
        }

        .branding-content h1 {
            font-weight: 700;
            font-size: 2.5rem;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 8px rgba(0, 0, 0, 0.5);
        }

        .branding-content p {
            font-size: 1.1rem;
            max-width: 400px;
            margin: auto;
        }
        .login-form-area {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #ffffff;
            padding: 3rem;
        }

        .login-form-wrapper {
            width: 100%;
            max-width: 400px;
        }
        .form-control {
            border-radius: 8px;
            border: 1px solid #e0e0e0;
            padding: 1rem;
            font-size: 0.95rem;
            background-color: #f7f7f7;
        }

        .form-control:focus {
            background-color: #fff;
            border-color: #DDB808;
            box-shadow: 0 0 0 3px rgba(221, 184, 8, 0.2);
        }

        .form-floating>label {
            color: #6c757d;
        }

        .is-invalid {
            border-color: #dc3545 !important;
        }

        .invalid-feedback {
            display: block;
            color: #dc3545;
            font-weight: 500;
        }
        .btn-submit {
            background-color: #DDB808;
            color: #fff;
            border: none;
            font-weight: 600;
            font-size: 1rem;
            border-radius: 8px;
            padding: 0.85rem;
            transition: background-color 0.3s ease;
        }

        .btn-submit:hover {
            background-color: #c5a307;
        }

        @media (max-width: 768px) {
            .login-branding {
                display: none;
            }

            .login-form-area {
                flex-basis: 100%;
            }
        }
    </style>
</head>

<body>
    <div class="login-container">
        <div class="login-branding">
            <div class="branding-content">
                <img src="{{ asset('assets/images/logo-smart.png') }}" alt="Logo"
                    style="max-width: 250px; height: auto; margin-bottom: 2rem; filter: brightness(0) invert(1);">
                <h1>Selamat Datang di SMART</h1>
                <p>Sistem Monitoring Stok Material & Sparepart PT. Putera Jaya Sakti
                    Perkasa.</p>
            </div>
        </div>

        <div class="login-form-area">
            <div class="login-form-wrapper">
                <div class="mb-5 text-center">
                    <h2 class="fw-bolder text-dark">Login Akun</h2>
                    <p class="text-muted">Silakan masukkan username dan password Anda.</p>
                </div>

                <form action="{{ route('auth.login') }}" method="POST">
                    @csrf
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control @error('username') is-invalid @enderror"
                            id="username" name="username" placeholder="Username" value="{{ old('username') }}">
                        <label for="username">Username</label>
                        @error('username')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-floating mb-4">
                        <input type="password" class="form-control @error('password') is-invalid @enderror"
                            id="password" name="password" placeholder="Password">
                        <label for="password">Password</label>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-grid mt-4">
                        <button class="btn btn-submit waves-effect waves-light" type="submit">
                            Login
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/libs/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/libs/metismenu/metisMenu.min.js') }}"></script>
    <script src="{{ asset('assets/libs/simplebar/simplebar.min.js') }}"></script>
    <script src="{{ asset('assets/libs/node-waves/waves.min.js') }}"></script>
    <script src="{{ asset('assets/js/app.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>

</html>
