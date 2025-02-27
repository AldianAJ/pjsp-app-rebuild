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
            margin: auto;
            box-shadow: 0px 2px 8px rgba(0, 0, 0, 0.5);
            border-radius: 20px;
            width: 100%;
        }

        .btn-submit {
            background-color: #DDB808;
            color: white;
            border: none;
            font-weight: 600;
            font-size: 14px;
            border-radius: 10px;
            height: 2.5rem;
        }

        .btn-submit:hover {
            background-color: #DDB808;
        }


        img {
            width: 100%;
            max-width: 300px;
            height: auto;
        }

        .form-control {
            border-radius: 10px;
            border: 2px solid #ddd;
            font-weight: 600;
            font-size: 14px;
        }

        .form-control:focus {
            box-shadow: 0 0 15px rgba(255, 230, 0, 0.900);
            border-color: transparent;
        }


        .is-invalid {
            border-color: #DDB808;
        }

        .invalid-feedback {
            display: block;
            color: #DDB808;
            font-size: 0.875rem;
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
                <div class="col-lg-4 col-md-6 col-sm-4 col-10">
                    <div class="card overflow-hidden">
                        <div class="card-body">
                            <div class="row">
                                <div class="d-flex align-items-center justify-content-center">
                                    <img src="{{ asset('assets/images/logo-smart.png') }}" alt="Logo">
                                </div>
                                <div class="d-flex align-items-center justify-content-center mb-4">
                                    <p class="fw-bolder text-dark font-size-16 mb-0 ms-2">Stok Material & Sparepart</p>
                                </div>
                            </div>
                            <h5 class="fw-bolder text-center mb-3">PT. Putera Jaya Sakti Perkasa</h5>
                            <div class="p-1">
                                <form class="form-horizontal" action="{{ route('auth.login') }}" method="POST">
                                    @csrf
                                    <div class="form-floating mb-3">
                                        <input type="text" class="form-control @error('username') is-invalid @enderror"
                                            id="username" name="username" placeholder="Username"
                                            value="{{ old('username') }}">
                                        <label for="username">Username</label>
                                        @error('username')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                        @enderror
                                    </div>

                                    <div class="form-floating mb-3">
                                        <input type="password"
                                            class="form-control @error('password') is-invalid @enderror" id="password"
                                            name="password" placeholder="Password">
                                        <label for="password">Password</label>
                                        @error('password')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                        @enderror
                                    </div>
                                    <div class="d-grid">
                                        <button class="btn-submit waves-effect waves-light fw-bolder" type="submit">
                                            Login
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    {{-- <div class="mt-4 text-center fw-bold">
                        <div>
                            <p>Design & Apps by IT PJSP .
                                <script>
                                    document.write(new Date().getFullYear())
                                </script>
                            </p>
                        </div>
                    </div> --}}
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
