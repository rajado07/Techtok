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
                        <li class="breadcrumb-item active">List</a></li>
                    </ol>
                </div>
                <h4 class="page-title">Device List</h4>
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
                            <input class="form-control" id="editNo_hp" name="no_hp" placeholder="Enter No.HP" required>
                        </div>
                        <div class="mb-3">
                            <input type="text" class="form-control" id="editName" name="name" placeholder="Enter Name"
                                required>
                        </div>
                        <div class="mb-3">
                            <select id="editType" name="type" class="form-control select2" data-toggle="select2"
                                required>
                                <option value="upload">Upload</option>
                                <option value="order">Order</option>
                                <option value="live">Live</option>
                                <option value="engagement">Engagement</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <input type="text" class="form-control" id="editSerial_number" name="serial_number"
                                placeholder="Serial Number">
                        </div>
                        <div class="mb-3">
                            <input type="text" class="form-control" id="editSystem_port" name="system_port"
                                placeholder="System Port">
                        </div>
                        <div class="mb-3">
                            <input type="text" class="form-control" id="editServer_port" name="server_port"
                                placeholder="Server Port">
                        </div>
                        <div class="mb-3">
                            <input type="text" class="form-control" id="editTotal_profile" name="total_profile"
                                placeholder=" Total Pofile">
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
                            <input class="form-control" name="no_hp" placeholder="Enter No.HP" required>
                        </div>
                        <div class="mb-3">
                            <input type="text" class="form-control" name="name" placeholder="Enter Name" required>
                        </div>
                        <div class="mb-3">
                            <select id="type" name="type" class="form-control select2" data-toggle="select2" required>
                                <option value="upload">Upload</option>
                                <option value="order">Order</option>
                                <option value="live">Live</option>
                                <option value="engagement">Engagement</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <input type="text" class="form-control" name="serial_number" placeholder="Serial Number"
                                required>
                        </div>
                        <div class="mb-3">
                            <input type="text" class="form-control" name="system_port" placeholder="System Port"
                                required>
                        </div>
                        <div class="mb-3">
                            <input type="text" class="form-control" name="server_port" placeholder="Server Port"
                                required>
                        </div>
                        <div class="mb-3">
                            <input type="text" class="form-control" name="total_profile" placeholder=" Total Pofile">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="submitAddForm()" id="addNewFormSubmit">Save
                        changes</button>
                </div>
            </div>
        </div>
    </div>
    <!-- End Form Modal Add -->

    <!-- Start Form Modal Update Device Group -->
    <div id="updateDeviceGroupModal" class="modal fade">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-lg">
                <div class="modal-header">
                    <h4 class="modal-title" id="standard-modalLabel">Update Device Group</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="updateDeviceGroup" method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-0">
                            <select id="selectGroup" name="device_group_id" class="form-control select2"
                                data-toggle="select2"></select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary" onclick="submitUpdateDeviceGroupForm()"
                            id="updateDeviceGroupFormSubmit">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- End Form Modal Update Device Group -->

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
                        <button type="button" class="btn btn-primary" onclick="submitImportForm()"
                            id="importFormSubmit">Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- End Form Modal Import -->

    <!-- Start row Status Upload-->
    <div class="row">

        <div class="col-xxl-2 col-sm-6">
            <div class="card widget-flat">
                <div class="card-body">
                    <div class="float-end mt-1">
                        <i class="ri-check-line widget-icon text-bg-secondary rounded-circle fs-24"></i>
                    </div>
                    <h5 class="text-muted fw-normal mt-0" title="ready">Ready</h5>
                    <h4 class="my-0 counter" id="ready">0</h4>
                </div>
            </div>
        </div>

        <div class="col-xxl-2 col-sm-6">
            <div class="card widget-flat">
                <div class="card-body">
                    <div class="float-end mt-1">
                        <i class="ri-loader-4-line widget-icon text-bg-success rounded-circle fs-24"></i>
                    </div>
                    <h5 class="text-muted fw-normal mt-0" title="Running">Running</h5>
                    <h4 class="my-0 counter" id="running">0</h4>
                </div>
            </div>
        </div>

        <div class="col-xxl-2 col-sm-6">
            <div class="card widget-flat">
                <div class="card-body">
                    <div class="float-end mt-1">
                        <i class="ri-spam-2-line widget-icon text-bg-warning rounded-circle fs-24"></i>
                    </div>
                    <h5 class="text-muted fw-normal mt-0" title="Exception">Exception</h5>
                    <h4 class="my-0 counter" id="exception">0</h4>
                </div>
            </div>
        </div>

        <div class="col-xxl-2 col-sm-6">
            <div class="card widget-flat">
                <div class="card-body">
                    <div class="float-end mt-1">
                        <i class="ri-hourglass-line widget-icon text-bg-info rounded-circle fs-24"></i>
                    </div>
                    <h5 class="text-muted fw-normal mt-0" title="Wait For Reboot">Wait For Reboot</h5>
                    <h4 class="my-0 counter" id="wait-for-reboot">0</h4>
                </div>
            </div>
        </div>

        <div class="col-xxl-2 col-sm-6">
            <div class="card widget-flat">
                <div class="card-body">
                    <div class="float-end mt-1">
                        <i class="ri-shut-down-line widget-icon text-bg-info rounded-circle fs-24"></i>
                    </div>
                    <h5 class="text-muted fw-normal mt-0" title="Reboot">Reboot</h5>
                    <h4 class="my-0 counter" id="reboot">0</h4>
                </div>
            </div>
        </div>

        <div class="col-xxl-2 col-sm-6">
            <div class="card widget-flat">
                <div class="card-body">
                    <div class="float-end mt-1">
                        <i class="ri-thunderstorms-line widget-icon text-bg-light rounded-circle fs-24"></i>
                    </div>
                    <h5 class="text-muted fw-normal mt-0" title="Maintenance">Maintenance</h5>
                    <h4 class="my-0 counter" id="maintenance">0</h4>
                </div>
            </div>
        </div>
    </div>
    <!-- end row Status Upload-->

    <!-- Start Data Table-->
    <div class="row">
        <div class="col">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex flex-wrap gap-2 justify-content-between">
                        <div class="d-flex flex-wrap">
                            <!-- Grup Tombol Kiri -->
                            <button type="button" id="exportExcel" onclick="exportPDF()" class="btn btn-outline">
                                <i class="ri-file-excel-2-line me-1"></i> Export
                            </button>
                            <button type="button" id="exportPDF" onclick="exportDataTableToPDF()"
                                class="btn btn-outline">
                                <i class="bi bi-file-pdf"></i> PDF
                            </button>
                            <button type="button" id="copyClipboard" onclick="copyClipboard()" class="btn btn-outline">
                                <i class="ri-file-copy-line me-1"></i> Copy
                            </button>
                        </div>
                        <div class="d-flex flex-wrap">
                            <!-- Grup Tombol Kanan -->
                            <button type="button" id="settings" class="btn btn-outline" data-bs-toggle="dropdown"
                                aria-haspopup="true" aria-expanded="false" style="display: none;">
                                <i class="ri-settings-5-line"></i> Settings
                            </button>
                            <div class="dropdown-menu">
                                <a class="dropdown-item" id="editGroup" onclick="getGroups('updateDeviceGroupModal')" data-bs-toggle="modal" data-bs-target="#updateDeviceGroupModal">Edit Group</a>
                                <a class="dropdown-item" id="setDeviceToReboot">Set Device To Reboot</a>
                                <a class="dropdown-item" id="setDeviceToReady">Set Device To Ready</a>
                                <a class="dropdown-item" id="setDeviceToMaintenance">Set Device To Maintenance</a>
                            </div>
                            <button type="button" id="import" class="btn btn-outline" data-bs-toggle="modal"
                                data-bs-target="#importModal">
                                <i class="bi bi-upload"></i> Import
                            </button>
                            <button type="button" id="addNew" class="btn btn-outline" data-bs-toggle="modal"
                                data-bs-target="#addModal">
                                <i class="ri-play-list-add-line me-1"></i> Add New
                            </button>
                        </div>
                    </div>
                    <!-- Tempatkan Tulisan dan Badge di Sini -->
                    <div id="selectedColumns" class="mt-3" style="display: none;">
                        <span class="text-muted">Selected Device: </span>
                        <span id="badgeContainer"></span>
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
    @vite(['resources/js/pages/devices/manage.js'])
    @endsection