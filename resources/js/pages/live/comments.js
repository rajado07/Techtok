import "datatables.net-bs5";
import "jquery.repeater"
import DataTable from "datatables.net";
import initialize from "../helper/initialize";
import dataTableHelper from "../helper/dataTableHelper";

$.fn.dataTable = DataTable;

const csrfToken = $('meta[name="csrf-token"]').attr('content');

$(document).ready(() => {
    // Data Table
    let dataTableInstance;
    function initializeOrUpdateDataTable() {
        if (!dataTableInstance) {
            dataTableInstance = $('#basic-datatable').DataTable({
                ajax: {
                    url: '/live/comments/read',
                    type: 'GET',
                    dataSrc: '',
                },
                stateSave: true,
                pageLength: 25,
                deferLoading: true,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
                columns: [
                    { title: '<input type="checkbox" id="checkAll"/>', defaultContent: '<input type="checkbox" class="rowCheckbox"/>' },
                    { title: "ID", data: "id" },
                    { title: "Brand", data: "brand" },
                    { title: "Channel", data: "channel" },
                    { title: "Group", data: "group" },
                    { title: "Category", data: "category" },
                    { title: "Profile", data: "profile" },
                    { title: "Type", data: "type" },
                    { title: "Link", data: "link" },
                    { title: "Comment", data: "comment" },
                    { title: "Share", data: "share" },
                    { title: "Delay", data: "delay" },
                    { title: "Status", data: "status" },
                    { title: "Live Status", data: "live_status" },
                    { title: "Action", defaultContent: '' }
                ],
                columnDefs: [
                    {
                        targets: 0,
                        searchable: false,
                        orderable: false,
                        width: "15px",
                        className: 'dt-body-center',
                        render: function (data, type, row) {
                            return '<input name="checklist[]" type="checkbox" class="rowCheckbox" value="' + row.id + '"/>';
                        }
                    },
                    {
                        targets: 8,
                        render: function (data, type, row) {
                            return type === 'display' ? dataTableHelper.shortenText(data) : data;
                        }
                    },
                    {
                        targets: [12,13],
                        render: function (data, type, row) {
                            const statusBadge = dataTableHelper.translateStatus(data);
                            const message = row.message;

                            if (message && message.trim() !== '') {
                                return `<div data-tipsy="${message}">${statusBadge}</div>`;
                            } else {
                                return statusBadge;
                            }
                        }
                    },
                    {
                        targets: 14,
                        orderable: false,
                        searchable: false,
                        render: function (data, type, row) {
                            return `
                    <div class="dropdown">
                        <a class="text-reset fs-16 px-1" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="ri-settings-4-line"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-animated">
                            <li><a class="dropdown-item action-start" data-id="${row.id}" href="#"><i class="ri-play-circle-line"></i> Start</a></li>
                            <li><a class="dropdown-item action-stop" data-id="${row.id}" href="#"><i class="ri-stop-circle-line"></i> Stop</a></li>
                            <li><a class="dropdown-item action-edit" data-id="${row.id}" data-bs-toggle="modal" data-bs-target="#editModal" href="#" onclick="getBrands('editModal'), getChannels('editModal'),getCommentCategoriesByFilter('editModal'),getGroupsByFilter('editModal')"><i class="ri-settings-3-line"></i> Edit</a></li>
                            <li><a class="dropdown-item action-delete" data-id="${row.id}" href="#"><i class="ri-delete-bin-2-line"></i> Delete</a></li>
                        </ul>
                    </div>
                `;
                        }
                    }
                ],
                language: {
                    loadingRecords: ` <div class="spinner-border avatar-sm text-secondary m-2" role="status"></div>`,
                    paginate: {
                        previous: "<i class='ri-arrow-left-s-line'></i>",
                        next: "<i class='ri-arrow-right-s-line'></i>"
                    }
                },
                drawCallback: function () {
                    $('#basic-datatable_paginate').addClass('pagination-rounded');
                    initialize.toolTip();
                },

            });
        } else {
            dataTableInstance.ajax.reload();
        }
    }

    function periodicallyUpdateAllDataTable() {
        setInterval(() => {
            fetch('/live/comments/read')
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(newData => {
                    let isChanged = false;
                    const newDataIds = newData.map(item => item.id);

                    // Fade out rows that no longer exist in the new data
                    dataTableInstance.rows().every(function () {
                        const oldRowId = this.data().id;
                        if (!newDataIds.includes(oldRowId)) {
                            $(this.node()).fadeOut(500, () => {
                                this.remove();
                                dataTableInstance.draw(false);
                            });
                            isChanged = true;
                        }
                    });

                    // Update or add rows with blink effect
                    newData.forEach(newRow => {
                        const currentRow = dataTableInstance.row((idx, data) => data.id === newRow.id);
                        if (currentRow.length) {
                            if (JSON.stringify(currentRow.data()) !== JSON.stringify(newRow)) {
                                currentRow.data(newRow).invalidate(); // Prepare data for redraw
                                const node = $(currentRow.node());
                                // Start blink animation
                                node.fadeTo(100, 0.5).fadeTo(100, 1.0).fadeTo(100, 0.5).fadeTo(100, 1.0);
                                isChanged = true;
                            }
                        } else {
                            // Fade in new rows
                            const node = $(dataTableInstance.row.add(newRow).draw(false).node());
                            node.hide().fadeIn(1000);
                            isChanged = true;
                        }
                    });

                    // Redraw the table once if there are changes
                    if (isChanged) {
                        dataTableInstance.draw(false);
                    }
                })
                .catch(error => {
                    console.error('Error updating data table:', error);
                });
        }, 3000);
    }

    let selectedData = [];
    function getSelectedData() {
        $(document).on('change', '.rowCheckbox, #checkAll', function () {
            selectedData = [];
            if ($('#checkAll').is(':checked')) {
                $('.rowCheckbox').each(function () {
                    $(this).prop('checked', true);
                    selectedData.push($(this).val());
                });
            } else {
                $('.rowCheckbox:checked').each(function () {
                    selectedData.push($(this).val());
                });
            }
        });
    }

    // Click Action
    function deleteAction() {
        $(document).on('click', '.action-delete', function () {
            const id = $(this).data('id');
            deleteRow(id);
        });
    }

    function editAction() {
        $(document).on('click', '.action-edit', function () {
            const rowId = $(this).data('id');
            $('#editRowId').val(rowId);
            editRow(rowId);
        });
    }

    function startAction() {
        $(document).on('click', '.action-start', function () {
            const rowId = $(this).data('id');
            updateStatus([rowId], 'start', 2);
        });
    }

    function StopAction() {
        $(document).on('click', '.action-stop', function () {
            const rowId = $(this).data('id');
            updateStatus([rowId], 'stop', 5);
        });
    }

    function runSelected() {
        $(document).on('click', '#runSelected', function () {
            updateStatus(selectedData, 'start', 2);
        });
    }

    function stopSelected() {
        $(document).on('click', '#stopSelected', function () {
            updateStatus(selectedData, 'start', 5);
        });
    }

    function forceStopSelected() {
        $(document).on('click', '#forceStopSelected', function () {
            updateStatus(selectedData, 'start', 6);
        });
    }

    // Action
    async function deleteRow(id) {
        try {
            const response = await fetch(`comments/destroy/${id}`, {
                method: "DELETE",
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
            });

            const data = await response.json();
            if (response.ok) {
                initialize.toast(data);
                dataTableInstance?.row($(`a.action-delete[data-id="${id}"]`).closest('tr')).remove().draw();
            } else {
                initialize.toast(data);
            }
        } catch (error) {
            initialize.toast(error);
        }
    }

    function editRow(id) {
        fetch(`/live/comments/edit/${id}`)
            .then(response => response.json())
            .then(data => {
                $('#editRowId').val(data.id || '');
                $('#editProfileType').val(data.profile || '').trigger('change');
                $('#editType').val(data.type || '').trigger('change');
                $('#selectChannel').val(data.channel_id || '').trigger('change');
                $('#editLink').val(data.link || '');

                $('#editComment').val(data.comment || '');
                $('#editShare').val(data.share || '');
                $('#editDelay').val(data.delay || '');
                
                $('#selectBrand').val(data.brand_id || '').trigger('change');
                $('#selectCategories').val(data.comment_category_id || '').trigger('change');
                $('#selectGroup').val(data.device_group_id || '').trigger('change');  
            })
            .catch(error => console.error('Failed to fetch data:', error));
    }

    function updateStatus(ids, type, status) {
        fetch(`/live/comments/update/status`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                ids: ids,
                type: type,
                status: status
            })
        })
            .then(response => response.json())
            .then(data => {
                initialize.toast(data);
            })
            .catch(error => console.error('Failed to fetch data:', error));
    }


    window.submitAddForm = function () {
        const form = document.getElementById('add');
        const formData = new FormData(form);

        fetch('/live/comments/store', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-Token': csrfToken,
            },
        })
            .then(response => response.json())
            .then(data => {
                $('#addNewFormSubmit').html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true">').prop('disabled', true);
                // Reload dataTable dan tunggu hingga selesai
                dataTableInstance.ajax.reload(() => {
                    $('#addNewFormSubmit').html('Save changes').prop('disabled', false);
                    initialize.toast(data);
                    $('#addModal').modal('hide');
                    form.reset();
                });
            })
            .catch(error => {
                console.error('Error:', error);
                initialize.toast(data);
            });
    }

    window.submitEditForm = function () {
        const form = document.getElementById('edit');
        const formData = new FormData(form);

        fetch('/live/comments/update', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-Token': csrfToken,
            },
        })
            .then(response => response.json())
            .then(data => {
                $('#editFormSubmit').html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true">').prop('disabled', true);
                // Reload dataTable dan tunggu hingga selesai
                dataTableInstance.ajax.reload(() => {
                    $('#editFormSubmit').html('Save changes').prop('disabled', false);
                    initialize.toast(data);
                    $('#editModal').modal('hide');
                    form.reset();
                });
            })
            .catch(error => {
                console.error('Error:', error);
                initialize.toast(data);
            });
    }

    window.getGroupsByFilter = function (modalId, brandId = null) {
        let queryParams = ['type=engagement'];

        if (brandId) {
            queryParams.push(`brandId=${encodeURIComponent(brandId)}`);
        }
        let queryString = queryParams.join('&');
        let url = `/devices/group/filter${queryString ? '?' + queryString : ''}`;

        fetch(url)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                const modal = document.querySelector(`#${modalId} .modal-body`);
                const select = modal.querySelector('#selectGroup');
                select.innerHTML = '';

                data.forEach(group => {
                    const option = document.createElement('option');
                    option.value = group.id;
                    option.textContent = group.name;
                    select.appendChild(option);
                });
                $(select).select2({
                    dropdownParent: $(modal),
                    closeOnSelect: true
                });
            })
            .catch(error => console.error('Error:', error));
    }

    window.getCommentCategoriesByFilter = function (modalId, brandId = null) {
        let queryParams = ['type=engagement'];
        if (brandId) {
            queryParams.push(`brandId=${encodeURIComponent(brandId)}`);
        }

        let queryString = queryParams.join('&');
        let url = `/comments/comment-categories/filter${queryString ? '?' + queryString : ''}`;

        fetch(url)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                const modal = document.querySelector(`#${modalId} .modal-body`);
                const select = modal.querySelector('#selectCategories');
                select.innerHTML = '';

                data.forEach(category => {
                    const option = document.createElement('option');
                    option.value = category.id;
                    option.textContent = category.name;
                    select.appendChild(option);
                });
                $(select).select2({
                    dropdownParent: $(modal),
                    closeOnSelect: true
                });
            })
            .catch(error => console.error('Error:', error));
    }

    window.getChannels = function (modalId) {
        const url = `/channels/channel/read`;
        fetch(url)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                const modal = document.querySelector(`#${modalId} .modal-body`);
                const select = modal.querySelector('#selectChannel');
                select.innerHTML = ``;

                data.forEach(channel => {
                    const option = document.createElement('option');
                    option.value = channel.id;
                    option.textContent = channel.name;
                    select.appendChild(option);
                });
                $(select).select2({
                    dropdownParent: $(modal),
                    closeOnSelect: true
                });
            })
            .catch(error => console.error('Error:', error));
    }

    window.getBrands = function (modalId) {
        fetch('/brands/brand/read')
            .then(response => response.json())
            .then(data => {
                const modal = document.querySelector(`#${modalId} .modal-body`);
                const select = modal.querySelector('#selectBrand');
                select.innerHTML = `<option disabled selected>Select Brand</option>`;
                data.forEach(brand => {
                    const option = document.createElement('option');
                    option.value = brand.id;
                    option.textContent = brand.name;
                    select.appendChild(option);
                });
                $(select).select2({
                    dropdownParent: $(modal),
                    closeOnSelect: true,
                });
            })
            .catch(error => console.error('Error:', error));
    }



    function init() {
        dataTableHelper.checkAll();
        dataTableHelper.shiftSelection();
        dataTableHelper.toggleSettings();

        initializeOrUpdateDataTable();
        periodicallyUpdateAllDataTable()
        getSelectedData();

        deleteAction();
        editAction();
        startAction();
        StopAction();
        runSelected();
        stopSelected();
        forceStopSelected();
    }
    init();

});

