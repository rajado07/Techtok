import "datatables.net-bs5";
import DataTable from "datatables.net";
import initialize from "../helper/initialize";
import dataTableHelper from "../helper/dataTableHelper";
import * as XLSX from 'xlsx';


$.fn.dataTable = DataTable;

const csrfToken = $('meta[name="csrf-token"]').attr('content');

$(document).ready(() => {
  // Data Table
  let dataTableInstance;
  function initializeOrUpdateDataTable() {
    if (!dataTableInstance) {
      dataTableInstance = $('#basic-datatable').DataTable({
        ajax: {
          url: '/uploads/task/read',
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
          { title: "Username", data: "username" },
          { title: "Link", data: "link" },
          { title: "Description", data: "description" },
          { title: "Products", data: "products" },
          { title: "Sound", data: "sound" },
          { title: "Volume", data: "volume" },
          { title: "Schedule", data: "schedule" },
          { title: "Status", data: "status" },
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
            targets: [4, 5, 6, 7],
            render: function (data, type, row) {
              return type === 'display' ? dataTableHelper.shortenText(data) : data;
            }
          },
          {
            targets: 9,
            render: function (data, type, row) {
              return dataTableHelper.formatSchedule(data);
            }
          },
          {
            targets: 10, // Target kolom status
            render: function (data, type, row) {
              const statusBadge = dataTableHelper.translateStatusUpload(data, row.id);
              const message = row.message;

              if (message && message.trim() !== '') {
                return `<div data-tipsy="${message}">${statusBadge}</div>`;
              } else {
                return statusBadge;
              }
            }
          },
          {
            targets: 11,
            orderable: false,
            searchable: false,
            render: function (data, type, row) {
              return `
                  <div class="dropdown">
                      <a class="text-reset fs-16 px-1" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="ri-settings-4-line"></i>
                      </a>
                      <ul class="dropdown-menu dropdown-menu-animated">
                        <li><a class="dropdown-item action-edit" data-id="${row.id}"><i class="ri-settings-3-line"></i> Edit</a></li>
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
      fetch('/uploads/task/read')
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

  function getUploadStatus() {
    fetch('task/status')
      .then(response => response.json())
      .then(newData => {
        // Gunakan animateCounter dengan jQuery untuk memperbarui nilai elemen
        initialize.animateCounter($('#ready'), newData[1] || 0);
        initialize.animateCounter($('#wait_for_running'), newData[2] || 0);
        initialize.animateCounter($('#running'), newData[3] || 0);
        initialize.animateCounter($('#exception'), newData[4] || 0);
        initialize.animateCounter($('#completed'), newData[5] || 0);
        initialize.animateCounter($('#notFound'), newData[6] || 0);
      })
      .catch(error => console.error('Error updating status:', error));
  }

  function periodicallyUpdateStatusCount() {
    getUploadStatus(); // Memperbarui status segera
    setInterval(getUploadStatus, 1000); // Kemudian memperbarui status setiap 3 detik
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

      // Store the row ID in the hidden input field
      $('#editRowId').val(rowId);

      // Call getAccounts and then editRow after accounts are loaded
      window.getAccounts('editModal').then(() => {
        editRow(rowId);

        // After getAccounts and editRow are done, show the modal
        $('#editModal').modal('show');
      }).catch((error) => {
        console.error('Failed to get accounts:', error);
        // Optionally handle the error (e.g., show a notification)
      });
    });
  }

  function runSelected() {
    $(document).on('click', '#runSelected', function () {
      updateStatus(selectedData, 'start', 2);
    });
  }

  function archivedSelected() {
    $(document).on('click', '#archivedSelected', function () {
      updateStatus(selectedData, 'archived', 100);
    });
  }

  window.exportPDF = function () {
    initialize.toast('Export PDF di Click')
  }

  window.exportExcel = function () {
    initialize.toast('Export Excell di Click')
  }

  window.copyClipboard = function () {
    initialize.toast('Copy Clipboard di Click')
  }

  // Action
  async function deleteRow(id) {
    try {
      const response = await fetch(`task/destroy/${id}`, {
        method: "DELETE",
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': csrfToken,
        },
      });

      const data = await response.json();
      if (response.ok) {
        dataTableInstance.ajax.reload(() => {
          initialize.toast(data);
        });

      } else {
        initialize.toast(data);
      }
    } catch (error) {
      initialize.toast(error);
    }
  }

  function editRow(id) {
    fetch(`task/edit/${id}`)
      .then(response => response.json())
      .then(data => {
        $('#selectAccount').val(data.account_id || '').trigger('change');
        $('#editLink').val(data.link || '');
        $('#editDescription').val(data.description || '');
        $('#editProducts').val(data.products || '');
        $('#editSound').val(data.sound || '');
        $('#editVolume').val(data.volume || '');
        $('#editDatetime').val(data.schedule || '');
      })
      .catch(error => console.error('Failed to fetch data:', error));
  }

  function updateStatus(ids, type, status) {
    fetch(`/uploads/task/update/status`, {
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
        dataTableInstance.ajax.reload(() => {
          initialize.toast(data);
        });

      })
      .catch(error => console.error('Failed to fetch data:', error));
  }

  window.submitAddForm = function () {
    const form = document.getElementById('add');
    const selectedAccountId = document.getElementById('selectAccount').value;
    const formData = new FormData(form);

    formData.append('account', selectedAccountId);

    fetch('task/store', {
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

    fetch('task/update', {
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

  window.showExceptionModal = function (rowId) {
    const url = `/upload/exception-details`;

    // Prepare the request data
    const formData = new FormData();
    formData.append('id', rowId);

    // Fetch the data from the backend using POST method
    fetch(url, {
      method: 'POST',
      body: formData,
      headers: {
        'X-CSRF-Token': csrfToken,  // Assuming csrfToken is available globally
      },
    })
      .then(response => response.json())
      .then(data => {
        const exceptionImage = document.getElementById('exceptionImage');
        const exceptionDetails = document.getElementById('exceptionDetails');

        // Set the image source and exception details
        exceptionImage.src = data.imageUrl;
        exceptionDetails.textContent = data.exceptionMessage;

        // Add an error handler for the image in case it fails to load
        exceptionImage.onerror = function () {
          exceptionImage.src = 'https://via.placeholder.com/400x300?text=Image+Not+Found';
          exceptionImage.alt = 'Image not found';
        };

        // Show the modal
        var exceptionModal = new bootstrap.Modal(document.getElementById('exceptionModal'));
        exceptionModal.show();
      })
      .catch(error => {
        console.error('Error fetching exception details:', error);
        // Optionally, display an error message in the modal or a toast notification
        document.getElementById('exceptionDetails').textContent = 'Failed to load exception details. Please try again.';
      });
  };

  window.analyzeFile = function (input) {
    const file = input.files[0];
    const alertPlaceholder = document.getElementById('allert-placeholder');
    const importButton = document.getElementById('importFormSubmit');
    alertPlaceholder.innerHTML = ''; // Clear any existing errors or success messages
    importButton.disabled = true; // Ensure the import button is disabled initially

    if (file) {
      const reader = new FileReader();

      reader.onload = function (e) {
        const data = new Uint8Array(e.target.result);
        const workbook = XLSX.read(data, { type: 'array' });

        // Count the total number of worksheets
        const totalWorksheets = workbook.SheetNames.length;
        document.getElementById('total-worksheets').innerText = totalWorksheets;

        // Count the total number of rows across all worksheets
        let totalRows = 0;
        let warnings = [];

        workbook.SheetNames.forEach(function (sheetName) {
          const worksheet = workbook.Sheets[sheetName];
          const range = XLSX.utils.decode_range(worksheet['!ref']);

          // Calculate total rows, excluding the header (assumed to be the first row)
          const rowCount = range.e.r - range.s.r; // exclude header row by subtracting 1
          totalRows += rowCount; // add rows from this sheet to total

          for (let rowNum = range.s.r + 1; rowNum <= range.e.r; rowNum++) { // Start from row 1, skipping header row (rowNum = 1)
            const col1 = worksheet[XLSX.utils.encode_cell({ r: rowNum, c: 0 })]; // Column 1
            const col2 = worksheet[XLSX.utils.encode_cell({ r: rowNum, c: 1 })]; // Column 2

            // Check if Column 1 is a valid link (starts with https and contains drive.com, dropbox.com, or sharepoint.com)
            if (col1 && col1.v && !/^https:\/\/.*(drive\.com|dropbox\.com|sharepoint\.com)/i.test(col1.v)) {
              warnings.push(`Worksheet: ${sheetName}, Row: ${rowNum + 1}, Column 1 (Link Video) must be a valid link containing drive.com, dropbox.com, or sharepoint.com.`);
            }

            // Check if Column 2 is empty
            if (!col2 || !col2.v) {
              warnings.push(`Worksheet: ${sheetName}, Row: ${rowNum + 1}, Column 2 (Account) must not be empty.`);
            }
          }
        });

        document.getElementById('total-rows').innerText = totalRows;

        if (warnings.length > 0) {
          const errorHtml = `
                    <div class="alert alert-danger d-flex align-items-center" role="alert">
                        <i class="ri-error-warning-line ri-lg me-2"></i>
                        <div>
                            <strong>Errors found:</strong><br>
                            ${warnings.join('<br>')}
                        </div>
                    </div>`;
          alertPlaceholder.innerHTML = errorHtml;
          importButton.disabled = true; // Keep the import button disabled if there are errors
        } else {
          const successHtml = `
                    <div class="alert alert-success d-flex align-items-center" role="alert">
                        <i class="ri-check-line ri-lg me-2"></i>
                        <div>
                            <strong>Success!</strong> A total of ${totalRows} Task are ready to be imported.
                        </div>
                    </div>`;
          alertPlaceholder.innerHTML = successHtml;
          importButton.disabled = false; // Enable the import button if there are no errors
        }
      };

      reader.readAsArrayBuffer(file);
    } else {
      importButton.disabled = true; // Disable the import button if no file is selected
    }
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
    periodicallyUpdateAllDataTable();
    periodicallyUpdateStatusCount();
    getSelectedData();


    // Action
    deleteAction();
    editAction();
    runSelected();
    archivedSelected();
  }
  init();

});


