@extends('layouts.app')

@section('title')
    404
@endsection

@section('content')
    <div class="account-pages my-5">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center mb-5">
                    <h1 class="display-2 fw-medium">4<i class="bx bx-buoy bx-spin text-primary display-3"></i>4</h1>
                    <h4 class="text-uppercase">The page you are looking for cannot be found</h4>
                </div>
            </div>
            <div class="row justify-content-center">
                <div class="col-12 col-md-8 col-xl-6">
                    <div>
                        <img src="{{ asset('assets/images/error-img.png') }}" alt="404 Image" class="img-fluid">
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
