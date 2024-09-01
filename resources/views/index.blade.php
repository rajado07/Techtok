@extends('layouts.vertical', ['page_title' => 'Starter Page', 'mode' => $mode ?? '', 'demo' => $demo ?? ''])

@section('css')
@endsection

@section('content')
    <!-- Start Content-->
    <div class="container-fluid">

        <!-- start page title -->
        <div class="row">
            <div class="col-12">
                <div class="page-title-box">
                    <h4 class="page-title">Dashboard</h4>
                </div>
            </div>
        </div>
        <!-- end page title -->

        {{-- <div class="row">
            <div class="col-xxl-3 col-sm-6">
                <div class="card widget-flat">
                    <div class="card-body">
                        <div class="float-end">
                            <i class="ri-bit-coin-line widget-icon text-bg-danger rounded-circle fs-24"></i>
                        </div>
                        <h5 class="text-muted fw-normal mt-0" title="Revenue">Homepage Views</h5>
                        <h3 class="my-3">34,5565</h3>
                    </div>
                </div>
            </div> <!-- end col-->

            <div class="col-xxl-3 col-sm-6">
                <div class="card widget-flat">
                    <div class="card-body">
                        <div class="float-end">
                            <i class="ri-arrow-up-circle-fill widget-icon fs-24"></i>
                        </div>
                        <h5 class="text-muted fw-normal mt-0" title="Growth">Targeted Views</h5>
                        <h3 class="my-3">1,468</h3>
                    </div>
                </div>
            </div> <!-- end col-->

            <div class="col-xxl-3 col-sm-6">
                <div class="card widget-flat">
                    <div class="card-body">
                        <div class="float-end">
                            <i class="ri-bit-coin-line widget-icon text-bg-danger rounded-circle fs-24"></i>
                        </div>
                        <h5 class="text-muted fw-normal mt-0" title="Revenue">Tap Likes</h5>
                        <h3 class="my-3">100,345</h3>
                    </div>
                </div>
            </div> <!-- end col-->

            <div class="col-xxl-3 col-sm-6">
                <div class="card widget-flat">
                    <div class="card-body">
                        <div class="float-end">
                            <i class="ri-arrow-up-circle-fill widget-icon fs-24"></i>
                        </div>
                        <h5 class="text-muted fw-normal mt-0" title="Growth">Total Comments</h5>
                        <h3 class="my-3">50</h3>
                    </div>
                </div>
            </div> <!-- end col-->
        </div>
        <!-- end row--> --}}

        <div class="row d-flex align-items-stretch">
            <div class="col-xl-8">
                <div class="card h-100">
                    <div class="card-body">
                        <h4 class="header-title mb-3">Upload Historical Data</h4>
                        <div id="upload" class="apex-charts"></div>
                    </div>
                </div>
            </div>
        
            <div class="col-xl-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h4 class="header-title mb-5">Device Allocation</h4>
                        <div id="device-allocation" class="apex-charts"></div>
                    </div>
                </div>
            </div>

            {{-- <div class="col-xl-6 mt-3">
                <!-- Messages-->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="header-title">Livestream Comments</h4>
                        <div class="dropdown">
                            <a href="#" class="dropdown-toggle arrow-none card-drop" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="ri-more-2-fill"></i>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end">
                                <!-- item-->
                                <a href="javascript:void(0);" class="dropdown-item">Settings</a>
                                <!-- item-->
                                <a href="javascript:void(0);" class="dropdown-item">Action</a>
                            </div>
                        </div>
                    </div>

                    <div class="card-body pt-0">
                        <div class="inbox-widget">
                            <div class="inbox-item">
                                <div class="inbox-item-img"><img src="/images/users/avatar-2.jpg" class="rounded-circle" alt=""></div>
                                <p class="inbox-item-author">Tomaslau</p>
                                <p class="inbox-item-text">I've finished it! See you so...</p>
                                <p class="inbox-item-date">
                                    <a href="#" class="btn btn-sm btn-link text-info fs-13"> Reply </a>
                                </p>
                            </div>
                            <div class="inbox-item">
                                <div class="inbox-item-img"><img src="/images/users/avatar-3.jpg" class="rounded-circle" alt=""></div>
                                <p class="inbox-item-author">Stillnotdavid</p>
                                <p class="inbox-item-text">This theme is awesome!</p>
                                <p class="inbox-item-date">
                                    <a href="#" class="btn btn-sm btn-link text-info fs-13"> Reply </a>
                                </p>
                            </div>
                            <div class="inbox-item">
                                <div class="inbox-item-img"><img src="/images/users/avatar-4.jpg" class="rounded-circle" alt=""></div>
                                <p class="inbox-item-author">Kurafire</p>
                                <p class="inbox-item-text">Nice to meet you</p>
                                <p class="inbox-item-date">
                                    <a href="#" class="btn btn-sm btn-link text-info fs-13"> Reply </a>
                                </p>
                            </div>

                            <div class="inbox-item">
                                <div class="inbox-item-img"><img src="/images/users/avatar-5.jpg" class="rounded-circle" alt=""></div>
                                <p class="inbox-item-author">Shahedk</p>
                                <p class="inbox-item-text">Hey! there I'm available...</p>
                                <p class="inbox-item-date">
                                    <a href="#" class="btn btn-sm btn-link text-info fs-13"> Reply </a>
                                </p>
                            </div>
                            <div class="inbox-item pb-0">
                                <div class="inbox-item-img"><img src="/images/users/avatar-6.jpg" class="rounded-circle" alt=""></div>
                                <p class="inbox-item-author">Adhamdannaway</p>
                                <p class="inbox-item-text">This theme is awesome!</p>
                                <p class="inbox-item-date">
                                    <a href="#" class="btn btn-sm btn-link text-info fs-13"> Reply </a>
                                </p>
                            </div>
                        </div> 
                    </div> 
                </div> 
            </div>  <!-- end col--> --}}

        </div>
         <!-- end row-->

        

    </div> <!-- container -->
@endsection

@section('script')
    @vite(['resources/js/pages/dashboard/index.js'])
@endsection
