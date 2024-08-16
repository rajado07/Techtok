import "datatables.net-bs5";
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
          url: 'device/read',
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
          { title: "No.HP", data: "no_hp" },
          { title: "Type", data: "type" },
          { title: "Group", data: "group" },
          { title: "Serial Number", data: "serial_number" },
          { title: "Sytem Port", data: "system_port" },
          { title: "Server Port", data: "server_port" },
          { title: "Status", data: "status" },
          { title: "Total Profile", data: "total_profile" },
          { title: "Appium", data: "appium_server_status" },
          { title: "USB Status", data: "usb_connection_status" },
          { title: "Last Reboot", data: "last_reboot" },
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
            targets: 8, // Target kolom status
            render: function (data, type, row) {
              const statusBadge = dataTableHelper.translateStatusDevice(data);
              const message = row.message;

              if (message && message.trim() !== '') {
                return `<div class="status-badge" data-tipsy="${message}">${statusBadge}</div>`;
              } else {
                return statusBadge;
              }
            }
          },
          {
            targets: 4,
            render: function (data, type, row) {
              return type === 'display' ? dataTableHelper.shortenText(data) : data;
            }
          },
          {
            targets: 10, // Target kolom appium server status
            render: function (data, type, row) {
              const statusBadge = dataTableHelper.translateStatusAppiumServer(data);
              const appiumMessage = row.appium_server_message;

              if (appiumMessage && appiumMessage.trim() !== '') {
                return `<div class="appium-status-badge" data-tipsy="${appiumMessage}">${statusBadge}</div>`;
              } else {
                return statusBadge;
              }
            }
          },
          {
            targets: 11,
            render: function (data, type, row) {
              return type === 'display' ? dataTableHelper.translateUsbStatus(data) : data;
            }
          },
          {
            targets: 12,
            render: function (data, type, row) {
              return type === 'display' ? dataTableHelper.translateTimestampWithBadge(data) : data;
            }
          },
          {
            targets: 13,
            orderable: false,
            searchable: false,
            render: function (data, type, row) {
              return `
              <div class="dropdown">
                  <a class="text-reset fs-16 px-1" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="ri-settings-4-line"></i>
                  </a>
                  <ul class="dropdown-menu dropdown-menu-animated">
                    <li><a class="dropdown-item action-reboot" data-id="${row.id}" href="#"><i class="ri-restart-line"></i> Reboot</a></li>
                    <li><a class="dropdown-item action-edit" data-id="${row.id}" data-bs-toggle="modal" data-bs-target="#editModal" href="#"><i class="ri-settings-3-line"></i> Edit</a></li>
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
          initialize.toolTip(); // Panggil fungsi toolTip untuk menginisialisasi tooltips
        },
      });
    } else {
      dataTableInstance.ajax.reload();
    }
  }

  function periodicallyUpdateAllDataTable() {
    setInterval(() => {
      fetch('device/read')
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

  function getDeviceStatus() {
    fetch('device/status')
      .then(response => response.json())
      .then(newData => {
        // Gunakan animateCounter dengan jQuery untuk memperbarui nilai elemen
        initialize.animateCounter($('#ready'), newData[1] || 0);
        initialize.animateCounter($('#running'), newData[2] || 0);
        initialize.animateCounter($('#exception'), newData[3] || 0);
        initialize.animateCounter($('#wait-for-reboot'), newData[4] || 0);
        initialize.animateCounter($('#reboot'), newData[5] || 0);
        initialize.animateCounter($('#maintenance'), newData[6] || 0);
      })
      .catch(error => console.error('Error updating status:', error));
  }

  function periodicallyUpdateStatusCount() {
    getDeviceStatus(); // Memperbarui status segera
    setInterval(getDeviceStatus, 1000); // Kemudian memperbarui status setiap 3 detik
  }

  let selectedData = [];  // Menyimpan ID
  let selectedDevice = []; // Menyimpan no_hp

  function getSelectedData() {
    $(document).on('change', '.rowCheckbox, #checkAll', function () {
      const isCheckAll = $(this).attr('id') === 'checkAll';

      if (isCheckAll && $('#checkAll').is(':checked')) {
        // Jika "Check All" dicentang
        dataTableInstance.rows({ search: 'applied' }).every(function () {
          const rowData = this.data();
          if (!selectedData.includes(rowData.id)) {
            selectedData.push(rowData.id); // Simpan ID
            selectedDevice.push(rowData.no_hp); // Simpan no_hp
          }
        });
      } else if (isCheckAll && !$('#checkAll').is(':checked')) {
        // Jika "Check All" tidak dicentang
        dataTableInstance.rows({ search: 'applied' }).every(function () {
          const rowData = this.data();
          const index = selectedData.indexOf(rowData.id);
          if (index !== -1) {
            selectedData.splice(index, 1); // Hapus ID
            selectedDevice.splice(index, 1); // Hapus no_hp
          }
        });
      } else {
        const rowId = $(this).val();
        const rowData = dataTableInstance.row($(this).closest('tr')).data();
        const index = selectedData.indexOf(rowId);

        if ($(this).is(':checked')) {
          if (index === -1) {
            selectedData.push(rowId); // Simpan ID
            selectedDevice.push(rowData.no_hp); // Simpan no_hp
          }
        } else {
          if (index !== -1) {
            selectedData.splice(index, 1); // Hapus ID
            selectedDevice.splice(index, 1); // Hapus no_hp
          }
        }
      }

      updateSelectedColumns();
    });

    // Memulihkan status checkbox setelah setiap redraw
    $('#basic-datatable').on('draw.dt', function () {
      dataTableInstance.rows().every(function () {
        const rowData = this.data();
        if (selectedData.includes(rowData.id)) {
          $(this.node()).find('.rowCheckbox').prop('checked', true);
        }
      });
      updateSelectedColumns();
    });
  }

  function updateSelectedColumns() {
    let selectedColumnsText = '';
    if (selectedDevice.length > 0) {
      selectedColumnsText = selectedDevice.map((no_hp, index) =>
        `<span class="badge bg-secondary rounded-pill">
                ${no_hp} 
                <span class="badge-close" data-index="${index}" style="cursor:pointer;">&times;</span>
            </span>`
      ).join(' ');
      $('#selectedColumns').show(); // Tampilkan elemen jika ada data yang dipilih
      $('#settings').show(); // Tampilkan tombol settings
    } else {
      $('#selectedColumns').hide(); // Sembunyikan elemen jika tidak ada data yang dipilih
      $('#settings').hide(); // Sembunyikan tombol settings
    }

    // Update the badges
    $('#badgeContainer').html(selectedColumnsText);

    // Panggil fungsi untuk menambahkan event listener ke badge-close
    addBadgeCloseListener();
  }

  // Fungsi untuk menambahkan event listener ke badge-close
  function addBadgeCloseListener() {
    $('.badge-close').off('click').on('click', function () {
      const index = $(this).data('index');
      const idToRemove = selectedData[index];

      // Hapus item dari selectedData dan selectedDevice
      selectedData.splice(index, 1);
      selectedDevice.splice(index, 1);

      // Uncheck checkbox yang sesuai
      dataTableInstance.rows().every(function () {
        const rowData = this.data();
        if (rowData.id == idToRemove) {
          $(this.node()).find('.rowCheckbox').prop('checked', false);
        }
      });

      updateSelectedColumns();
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
      // Store the row ID in the hidden input field
      $('#editRowId').val(rowId);
      editRow(rowId);
    });
  }

  function rebootAction() {
    $(document).on('click', '.action-reboot', function () {
      const rowId = $(this).data('id');
      updateDeviceStatus('device', rowId, '4');
    });
  }

  function setDeviceToReboot() {
    $(document).on('click', '#setDeviceToReboot', function () {
      updateStatus(selectedData, 'wait for reboot', 4);
    });
  }

  function setDeviceToReady() {
    $(document).on('click', '#setDeviceToReady', function () {
      updateStatus(selectedData, 'ready', 1);
    });
  }

  function setDeviceToMaintenance() {
    $(document).on('click', '#setDeviceToMaintenance', function () {
      updateStatus(selectedData, 'maintenance', 6);
    });
  }


  // Action
  async function updateStatus(ids, type, status) {
    if (!Array.isArray(ids)) {
      ids = [ids];
    }
    try {
      const response = await fetch('/devices/device/update-status', {
        method: "POST",
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': csrfToken,
        },
        body: JSON.stringify({
          ids: ids,
          type: type,
          status: status,
        }),
      });

      const data = await response.json();
      initialize.toast(data); // Panggil fungsi toast dengan data response
      // Reset selection
      selectedData = [];
      selectedDevice = [];
      $('#selectedColumns').hide(); // Sembunyikan elemen yang menampilkan badge
      $('.rowCheckbox').prop('checked', false); // Uncheck all checkboxes
      $('#checkAll').prop('checked', false); // Uncheck "Check All" checkbox
      $('#settings').hide(); // Sembunyikan tombol editGroup

    } catch (error) {
      initialize.toast({
        message: 'Failed: ' + error.message,
        type: 'error'
      }); // Tampilkan error jika terjadi kesalahan
    }
  }

  async function deleteRow(id) {
    try {
      const response = await fetch(`device/destroy/${id}`, {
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
    fetch(`device/edit/${id}`)
      .then(response => response.json())
      .then(data => {
        $('#editNo_hp').val(data.no_hp || '');
        $('#editName').val(data.name || '');
        $('#editType').val(data.type || '').trigger('change');
        $('#editSerial_number').val(data.serial_number || '');
        $('#editSystem_port').val(data.system_port || '');
        $('#editServer_port').val(data.server_port || '');
        $('#editTotal_profile').val(data.total_profile || '');
      })
      .catch(error => console.error('Failed to fetch data:', error));
  }

  window.submitAddForm = function () {
    const form = document.getElementById('add');
    const formData = new FormData(form);

    fetch('device/store', {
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

    fetch('device/update', {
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

  window.submitImportForm = function () {
    const form = document.getElementById('import');
    const formData = new FormData(form);

    fetch('/import/data', {
      method: 'POST',
      body: formData,
      headers: {
        'X-CSRF-Token': csrfToken,
      },
    })
      .then(response => response.json())
      .then(data => {
        $('#importFormSubmit').html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true">').prop('disabled', true);
        // Reload dataTable dan tunggu hingga selesai
        dataTableInstance.ajax.reload(() => {
          $('#importFormSubmit').html('Save changes').prop('disabled', false);
          initialize.toast(data);
          $('#importModal').modal('hide');
          form.reset();
        });
      })
      .catch(error => {
        console.error('Error:', error);
        initialize.toast(data);
      });
  }

  window.submitUpdateDeviceGroupForm = function () {
    const form = document.getElementById('updateDeviceGroup');
    const formData = new FormData(form);

    // Tambahkan selectedData ke formData
    selectedData.forEach(id => {
      formData.append('ids[]', id);
    });

    fetch('/devices/device/update-device-group', {
      method: 'POST',
      body: formData,
      headers: {
        'X-CSRF-Token': csrfToken,
      },
    })
      .then(response => response.json())
      .then(data => {
        $('#updateDeviceGroupFormSubmit').html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true">').prop('disabled', true);
        // Reload dataTable dan tunggu hingga selesai
        dataTableInstance.ajax.reload(() => {
          $('#updateDeviceGroupFormSubmit').html('Save changes').prop('disabled', false);
          initialize.toast(data);
          $('#updateDeviceGroupModal').modal('hide');
          form.reset();

          // Reset selection
          selectedData = [];
          selectedDevice = [];
          $('#selectedColumns').hide(); // Sembunyikan elemen yang menampilkan badge
          $('.rowCheckbox').prop('checked', false); // Uncheck all checkboxes
          $('#checkAll').prop('checked', false); // Uncheck "Check All" checkbox
          $('#settings').hide(); // Sembunyikan tombol editGroup
        });
      })
      .catch(error => {
        console.error('Error:', error);
        initialize.toast(data);
      });
  }

  function init() {
    // Initialise External Helper
    initialize.dateTimePicker();
    initialize.toolTip();
    dataTableHelper.checkAll();
    dataTableHelper.shiftSelection();
    dataTableHelper.toggleSettings();

    // Data Table
    initializeOrUpdateDataTable();
    periodicallyUpdateAllDataTable()
    getSelectedData();

    periodicallyUpdateStatusCount();

    // Action
    deleteAction();
    editAction();
    rebootAction();
    setDeviceToReboot();
    setDeviceToReady();
    setDeviceToMaintenance();

  }
  init();

});


