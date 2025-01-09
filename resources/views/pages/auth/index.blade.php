<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <title>SMART - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta content="Premium Multipurpose Admin & Dashboard Template" name="description" />
    <meta content="Themesbrand" name="author" />
    <link rel="shortcut icon" href="{{ asset('assets/images/pjsp-logo.png') }}">
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" id="bootstrap-style" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/app.min.css') }}" id="app-style" rel="stylesheet" type="text/css" />
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        body {
            overflow: hidden;
        }

        .nama-pjsp {
            margin-bottom: 1.5rem;
        }

        .video-background {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: -1;
        }

        .account-pages {
            padding-top: 1rem;
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
        }

        .card {
            margin-top: 2rem;
            box-shadow: 0px 2px 8px rgba(0, 0, 0, 0.5);
            border-radius: 20px;
        }

        .btn-submit {
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
        }

        img {
            width: 100%;
            max-width: 300px;
            height: auto;
        }

        @media (max-width: 575.98px) {
            .card-body {
                padding: 1rem;
            }
        }

        @media (min-width: 576px) and (max-width: 991.98px) {
            .card-body {
                padding: 2rem;
            }

            .fw-bold.fs-4.ms-2 {
                font-size: 1.5rem;
            }
        }

        @media (min-width: 992px) {
            .card-body {
                padding: 2.5rem;
            }
        }

        .form-control {
            border-radius: 10px;
            border: 3px solid #ddd;
            font-weight: 600;
            font-size: 14px;
        }

        .form-control:focus {
            border-color: #f1b44c;
            box-shadow: rgba(253, 174, 75, 0.5);
        }

        .is-invalid {
            border-color: #dc3545;
        }

        .invalid-feedback {
            display: block;
            color: #dc3545;
            font-size: 0.875rem;
        }

        .input-wrapper {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .input-wrapper label {
            position: absolute;
            left: 10px;
            top: 10px;
            background: #fff;
            padding: 0px 5px;
            transition: transform 0.3s ease, color 0.3s ease;
            pointer-events: none;
        }

        .input-wrapper input {
            border-radius: 10px;
            border: 3px solid #ddd;
            font-weight: 600;
            font-size: 14px;
            padding: 10px 10px 10px 5px;
        }

        .input-wrapper input:focus+label,
        .input-wrapper input:not(:placeholder-shown)+label {
            transform: translateY(-20px);
            color: #f1b44c;
        }
    </style>
</head>

<body>
    <video autoplay muted loop class="video-background">
        <source src="{{ asset('assets/images/drone-pjsp.mp4') }}" type="video/mp4">
    </video>

    <div class="account-pages">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-4 col-md-8 col-md-8 col-8">
                    <div class="card overflow-hidden">
                        <div class="card-body">
                            <div class="row">
                                <div class="d-flex align-items-center justify-content-center">
                                    <img src="{{ asset('assets/images/logo-smart.png') }}" alt="Logo">
                                </div>
                                <div class="d-flex align-items-center justify-content-center mb-4">
                                    <p class="mb-0 text-dark fw-bolder font-size-16 ms-2">Stok Material & Sparepart</p>
                                </div>
                            </div>
                            <h5 class="fw-bolder text-center nama-pjsp">PT. Putera Jaya Sakti Perkasa</h5>
                            <div class="p-1">
                                <form class="form-horizontal" action="{{ route('auth.login') }}" method="POST">
                                    @csrf
                                    <div class="input-wrapper">
                                        <input type="text" class="form-control @error('username') is-invalid @enderror"
                                            id="username" name="username" placeholder=" " value="{{ old('username') }}">
                                        <label for="username">Username</label>
                                        @error('username')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                        @enderror
                                    </div>

                                    <div class="input-wrapper">
                                        <input type="password"
                                            class="form-control @error('password') is-invalid @enderror" id="password"
                                            name="password" placeholder=" ">
                                        <label for="password">Password</label>
                                        @error('password')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                        @enderror
                                    </div>

                                    <div class="d-grid">
                                        <button class="btn btn-warning waves-effect waves-light fw-bold btn-submit"
                                            type="submit">Login</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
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

    <script>
        @if ($errors->has('login'))
            Swal.fire({
                icon: 'error',
                title: 'Login Gagal',
                text: '{{ $errors->first('login') }}',
                confirmButtonText: 'OK'
            });
        @endif
    </script>
</body>

</html>