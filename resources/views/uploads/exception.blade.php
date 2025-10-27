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
                        <li class="breadcrumb-item"><a href="javascript: void(0);">Upload</a></li>
                        <li class="breadcrumb-item active">Error</a></li>
                    </ol>
                </div>
                <h4 class="page-title">Upload Error</h4>
            </div>
        </div>
    </div>
    <!-- end page title -->

    <!-- Start Form Modal Edit -->
    <div id="editModal" class="modal fade">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content modal-lg">
                <div class="modal-header">
                    <h4 class="modal-title" id="standard-modalLabel">Edit</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="edit">
                        <input type="hidden" id="editRowId" name="id">
                        <div class="mb-3">
                            <select id="selectAccount" name="account_id" class="form-control select2"
                                data-toggle="select2" required></select>
                        </div>
                        <div class="mb-3">
                            <input class="form-control" name="link" id="editLink" placeholder="Link" required>
                        </div>
                        <div class="mb-3">
                            <textarea class="form-control" name="description" id="editDescription"
                                placeholder="Description" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <textarea class="form-control" name="products" id="editProducts" placeholder="Products"
                                rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <input type="text" class="form-control" name="sound" id="editSound"
                                placeholder="Sound Link">
                        </div>
                        <div class="mb-3">
                            <input type="text" class="form-control" name="volume" id="editVolume"
                                placeholder="Sound Volume">
                        </div>
                        <div class="mb-3">
                            <input type="text" class="datetime-datepicker form-control" name="schedule"
                                id="editDatetime" placeholder="Date and Time">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="submitEditForm()" id="editFormSubmit">Save
                        changes</button>
                </div>
            </div>
        </div>
    </div>
    <!-- End Form Modal Edit -->

    <!-- Start Modal Exception -->
    <div id="exceptionModal" class="modal fade">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h4 class="modal-title" id="exception-modalLabel">
                        <i class="ri-error-warning-line me-2"></i> Exception Details
                    </h4>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    {{-- Loading Spinner --}}
                    <div id="loadingSpinner" class="text-center mb-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                    {{-- Image section --}}
                    <div id="imageSection" class="text-center mb-4" style="display: none;">
                        <img id="exceptionImage" src="" alt="Exception Screenshot" class="img-fluid rounded shadow-sm"
                            style="max-width: 100%; max-height: 400px;">
                    </div>
                    {{-- Message section --}}
                    <div id="messageSection" class="mb-3" style="display: none;">
                        <h5 class="fw-bold"><i class="ri-information-line me-2"></i> Message:</h5>
                        <p id="exceptionDetails" class="form-control-plaintext border p-3 rounded bg-light"></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                        <i class="ri-close-line me-2"></i> Close
                    </button>
                </div>
            </div>
        </div>
    </div>
    <!-- End Modal Exception -->

    <!-- Start Data Table-->
    <div class="row">
        <div class="col">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex flex-wrap gap-2 justify-content-between">
                        <div class="d-flex flex-wrap">
                            <!-- Grup Tombol Kiri -->
                            <button type="button" class="btn btn-outline-seconday"><i
                                    class="ri-file-excel-2-line me-1"></i> Export</button>
                            <button type="button" class="btn btn-outline-scondary"><i class="bi bi-file-pdf"></i>
                                PDF</button>
                            <button type="button" class="btn btn-outline-scondary"><i
                                    class="ri-file-copy-line me-1"></i> Copy</button>
                        </div>
                        <div class="d-flex flex-wrap">
                            <!-- Grup Tombol Kanan -->
                            <button type="button" id="settings" class="btn btn-outline-seconday"
                                data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                                style="display: none;"><i class="ri-settings-5-line"></i> Settings</button>
                            <div class="dropdown-menu">
                                <a class="dropdown-item" href="#" id="runSelected">Run Selected Task</a>
                                {{-- <a class="dropdown-item" href="#" id="deleteSelected">Delete Selected Task</a> --}}
                                <a class="dropdown-item" href="#" id="archivedSelected">Archived Selected Task</a>
                                {{-- <a class="dropdown-item" href="#" id="editSelected">Edit Selected Task</a> --}}
                            </div>
                            <button type="button" id="addNew" onclick="runAll()" class="btn btn-outline-scondary"><i
                                    class="ri-loop-right-line me-1"></i>Run All</button>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="basic-datatable" class="table table-hover table-responsive-sm nowrap w-100">
                            <thead>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- End Data Table-->

    </div> <!-- container -->
    @endsection


    @section('script')
    @vite(['resources/js/pages/uploads/exception.js'])
    @endsection