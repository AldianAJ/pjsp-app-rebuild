<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <title>SMART - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta content="Premium Multipurpose Admin & Dashboard Template" name="description" />
    <meta content="Themesbrand" name="author" />
    <link rel="shortcut icon" href="{{ asset('assets/images/logo-rsr.png') }}">
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" id="bootstrap-style" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/app.min.css') }}" id="app-style" rel="stylesheet" type="text/css" />
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        body {
            overflow: hidden;
            /* Menyembunyikan scrollbar jika video lebih besar dari viewport */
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
            /* Added for centering */
            align-items: center;
            /* Added for centering */
            justify-content: center;
            /* Added for centering */
            height: 100vh;
        }

        .card {
            margin-top: 2rem;
            box-shadow: 0px 2px 8px rgba(0, 0, 0, 0.5);
        }

        img {
            width: 100%;
            max-width: 300px;
            height: auto;
        }

        /* CSS Media Queries */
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
    </style>
</head>

<body>
    <video autoplay muted loop class="video-background">
        <source src="{{ asset('assets/images/mojokerto2.mp4') }}" type="video/mp4">
    </video>

    <div class="account-pages">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-4 col-md-4 col-sm-4 col-10">
                    <div class="card overflow-hidden">
                        <div class="card-body">
                            <div class="row">
                                <div class="d-flex align-items-center justify-content-center">
                                    <img src="{{ asset('assets/images/logo-smart.png') }}" alt="Logo">
                                </div>
                                <div class="d-flex align-items-center justify-content-center mb-4">
                                    <p class="mb-0 text-dark fw-bolder fs-4 ms-2">Stok Material & Sparepart</p>
                                </div>
                            </div>
                            <h5 class="fw-bolder text-center">PT. Rajawali Sumber Rejeki</h5>
                            <div class="p-1">
                                <form class="form-horizontal" action="{{ route('auth.login') }}" method="POST">
                                    @csrf
                                    <div class="mb-2 mt-2">
                                        <input type="text" class="form-control" id="username" name="username"
                                            placeholder="Masukkan username anda">
                                    </div>
                                    <div class="mb-3">
                                        <div class="input-group auth-pass-inputgroup">
                                            <input type="password" class="form-control"
                                                placeholder="Masukkan password anda" aria-label="Password"
                                                aria-describedby="password-addon" name="password">
                                        </div>
                                    </div>
                                    <div class="d-grid">
                                        <button class="btn btn-danger waves-effect waves-light fw-bold"
                                            type="submit">Login</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    {{-- <div class="mt-4 text-center fw-bold">
                        <div>
                            <p>Design & Apps by IT RSR .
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
