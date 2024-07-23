@extends('layouts.vertical', ['page_title' => 'Starter Page', 'mode' => $mode ?? '', 'demo' => $demo ?? ''])

@section('css')
@vite([
        'node_modules/datatables.net-bs5/css/dataTables.bootstrap5.min.css',
        'node_modules/datatables.net-responsive-bs5/css/responsive.bootstrap5.min.css',
        'node_modules/datatables.net-fixedcolumns-bs5/css/fixedColumns.bootstrap5.min.css',
        'node_modules/datatables.net-fixedheader-bs5/css/fixedHeader.bootstrap5.min.css',
        'node_modules/datatables.net-buttons-bs5/css/buttons.bootstrap5.min.css',
        'node_modules/datatables.net-select-bs5/css/select.bootstrap5.min.css',
        'node_modules/select2/dist/css/select2.min.css',
        'node_modules/flatpickr/dist/flatpickr.min.css',
    ])
@endsection

@section('content')
    <!-- Start Content-->
    <div class="container-fluid">

        <!-- start page title -->
        <div class="row">
            <div class="col-12">
                <div class="page-title-box">
                    <div class="page-title-right">
                        <ol class="breadcrumb m-0">
                            <li class="breadcrumb-item"><a href="javascript: void(0);">Device</a></li>
                            <li class="breadcrumb-item active">Groups</a></li>
                        </ol>
                    </div>
                    <h4 class="page-title">Device Groups</h4>
                </div>
            </div>
        </div>
        <!-- end page title -->

        <!-- Start Form Modal Edit -->
        <div id="editModal" class="modal fade">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content modal-lg">
                    <div class="modal-header">
                        <h4 class="modal-title" id="standard-modalLabel">Edit</h4>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="edit">
                            <input type="hidden" id="editRowId" name="id">
                            <div class="mb-3">
                                <select id="selectBrand" name="brand_id" class="form-control select2" data-toggle="select2">
                                </select>
                            </div>
                            <div class="mb-3">
                                <select id="editType" name="type" class="form-control select2" data-toggle="select2">
                                    <option value="upload">Upload</option>
                                    <option value="order">Order</option>
                                    <option value="live">Live</option>
                                    <option value="engagement">Engagement</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <select id="editDevice" name="device_ids[]" class="form-control select2" data-toggle="select2" multiple></select>
                            </div>
                            <div class="mb-3">
                                <input type="text"  class="datetime-datepicker form-control" name="schedule" placeholder="Date and Time">
                            </div>
                            <div class="mb-3">
                                <input id="editName" class="form-control" name="name"  placeholder="Enter Name" required >
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-dark" onclick="submitEditForm()" id="editFormSubmit">Save changes</button>
                    </div>
                </div>
            </div>
        </div>                
        <!-- End Form Modal Edit -->

        <!-- Start Form Modal Add -->
        <div id="addModal" class="modal fade">
            <div class="modal-dialog  modal-dialog-centered">
                <div class="modal-content modal-lg">
                    <div class="modal-header">
                        <h4 class="modal-title" id="standard-modalLabel">Add New</h4>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="add">
                            <div class="mb-3">
                                <select id="selectBrand" name="brand_id" class="form-control select2" data-toggle="select2">
                                    <option disabled selected>Select Brand</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <select id="selectType" name="type" class="form-control select2" data-toggle="select2" onchange="getDeviceAvailableToAssignByType($(this).val())">
                                    <option disabled selected>Select Type</option>
                                    <option value="upload">Upload</option>
                                    <option value="order">Order</option>
                                    <option value="live">Live</option>
                                    <option value="engagement">Engagement</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <select id="selectDevice" name="device_ids[]" class="form-control select2" data-toggle="select2" multiple></select>
                            </div>
                            <div class="mb-3">
                                <input type="text" name="schedule" class="datetime-datepicker form-control" name="schedule" placeholder="Date and Time">
                            </div>
                            <div class="mb-3">
                                <input type="text" class="form-control" name="name"  placeholder="Enter Name" required >
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-dark" onclick="submitAddForm()" id="addNewFormSubmit">Save changes</button>
                    </div>
                </div>
            </div>
        </div>                
        <!-- End Form Modal Add -->

        <!-- Start Form Modal Import -->
        <div id="importModal" class="modal fade">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content modal-lg">
                    <div class="modal-header">
                        <h4 class="modal-title" id="standard-modalLabel">Import</h4>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="import" method="post" enctype="multipart/form-data">
                        <div class="modal-body">
                            <input type="hidden" id="type" name="type" value="upload">
                            <div class="mb-3">
                                <input type="file" name="file" id="example-fileinput" class="form-control">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                            <button type="button" class="btn btn-primary" onclick="submitImportForm()" id="importFormSubmit">Import</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>                
        <!-- End Form Modal Import -->

        <!-- Start Data Table-->
        <div class="row">
            <div class="col">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex flex-wrap gap-2 justify-content-between">
                            <div class="d-flex flex-wrap">
                                <!-- Grup Tombol Kiri -->
                                <button type="button" class="btn btn-outline-seconday"><i class="ri-file-excel-2-line me-1"></i> Export</button>
                                <button type="button" class="btn btn-outline-scondary"><i class="bi bi-file-pdf"></i> PDF</button>
                                <button type="button" class="btn btn-outline-scondary"><i class="ri-file-copy-line me-1"></i> Copy</button>
                            </div>
                            <div class="d-flex flex-wrap">
                                <!-- Grup Tombol Kanan -->
                                <button type="button" id="settings" class="btn btn-outline-seconday" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="display: none;"><i class="ri-settings-5-line"></i> Settings</button>
                                <div class="dropdown-menu">
                                    <a class="dropdown-item" href="#">Run Selected</a>
                                    <a class="dropdown-item" href="#">Stop Selected</a>
                                    <a class="dropdown-item" href="#">Delete Selected Task</a>
                                    <a class="dropdown-item" href="#">Force Stop Selected Task</a>
                                </div>
                                <button type="button" id="addNew" onclick="getBrands('addModal') ; getDeviceAvailableToAssignByType()" class="btn btn-outline-scondary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="ri-play-list-add-line me-1"></i> Add New</button>
                            </div>
                        </div>                        
                    </div>
                    <div class="card-body">
                        <table id="basic-datatable" class="table table-hover table-responsive-sm nowrap w-100">
                            <thead>
                            </thead>
                            <tbody>
                                
                            </tbody>
                        </table>
                    </div>
                </div> 
            </div>
        <!-- End Data Table-->

    </div> <!-- container -->
@endsection


@section('script')
    @vite(['resources/js/pages/devices/groups.js'])
@endsection

