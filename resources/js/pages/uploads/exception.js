import "datatables.net-bs5";
import DataTable from "datatables.net";
import initialize from "../helper/initialize";
import dataTableHelper from "../helper/dataTableHelper";

$.fn.dataTable = DataTable;

const csrfToken = $('meta[name="csrf-token"]').attr('content');

$(document).ready(() => {

  let dataTableInstance;
  function initializeOrUpdateDataTable() {
    if (!dataTableInstance) {
      dataTableInstance = $('#basic-datatable').DataTable({
        ajax: {
          url: '/uploads/exception/read',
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
      fetch('/uploads/exception/read')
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

  // Action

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

  window.runAll = function () {
    fetch('/uploads/exception/runall', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrfToken,
      },
    })
      .then(response => response.json())
      .then(data => {
        dataTableInstance.ajax.reload(() => {
          initialize.toast(data);
        });
      })
      .catch((error) => {
        initialize.toast(error);
      });
  }

  window.showExceptionModal = function (rowId) {
    const url = `/upload/exception-details`;

    // Prepare the request data
    const formData = new FormData();
    formData.append('id', rowId);

    // Show loading spinner and hide content sections
    document.getElementById('loadingSpinner').style.display = 'block';
    document.getElementById('imageSection').style.display = 'none';
    document.getElementById('messageSection').style.display = 'none';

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

        // Hide loading spinner and show content sections
        document.getElementById('loadingSpinner').style.display = 'none';
        document.getElementById('imageSection').style.display = 'block';
        document.getElementById('messageSection').style.display = 'block';

        // Show the modal
        var exceptionModal = new bootstrap.Modal(document.getElementById('exceptionModal'));
        exceptionModal.show();
      })
      .catch(error => {
        console.error('Error fetching exception details:', error);
        // Optionally, display an error message in the modal or a toast notification
        document.getElementById('exceptionDetails').textContent = 'Failed to load exception details. Please try again.';
        // Hide the spinner and display the error message
        document.getElementById('loadingSpinner').style.display = 'none';
        document.getElementById('messageSection').style.display = 'block';
      });
  };

  function init() {
    initialize.toolTip();
    dataTableHelper.checkAll();
    dataTableHelper.shiftSelection();
    dataTableHelper.toggleSettings();

    initializeOrUpdateDataTable();
    periodicallyUpdateAllDataTable()
    getSelectedData();

    editAction();
    runSelected();
    archivedSelected();

  }
  init();
});
