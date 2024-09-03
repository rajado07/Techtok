import "datatables.net-bs5";
import DataTable from "datatables.net";
import initialize from "../helper/initialize";
import dataTableHelper from "../helper/dataTableHelper";
import Dropzone from "dropzone";
Dropzone.autoDiscover = false;

$.fn.dataTable = DataTable;

const csrfToken = $('meta[name="csrf-token"]').attr('content');

$(document).ready(() => {
  // Data Table
  let dataTableInstance;
  function initializeOrUpdateDataTable() {
    if (!dataTableInstance) {
      dataTableInstance = $('#basic-datatable').DataTable({
        ajax: {
          url: '/comments/comment-categories/read',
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
          { title: "Name", data: "name" },
          { title: "Type", data: "type" },
          { title: "Channel", data: "channel" },
          { title: "Brand", data: "brand" },
          { title: "Total Comment", data: "total_comments" },
          // { title: "Description", data: "description" },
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
          // {
          //   targets: 7,
          //   render: function (data, type, row) {
          //     return type === 'display' ? dataTableHelper.shortenText(data) : data;
          //   }
          // },
          {
            targets: 7,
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
      fetch('/comments/comment-categories/read')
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
      
      // Store the row ID in the hidden input field
      $('#editRowId').val(rowId);
  
      // Call all necessary functions and wait for them to complete
      Promise.all([
        window.getBrands('editModal'),
        window.getChannels('editModal'),
      ]).then(() => {
        // console.log('All data loaded, now calling editRow');
        editRow(rowId);
  
        // After all data is loaded and editRow is done, show the modal
        $('#editModal').modal('show');
      }).catch((error) => {
        console.error('Failed to load data:', error);
        // Optionally handle the error (e.g., show a notification)
      });
    });
  }
  // Action
  async function deleteRow(id) {
    try {
      const response = await fetch(`/comments/comment-categories/destroy/${id}`, {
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
    fetch(`/comments/comment-categories/edit/${id}`)
      .then(response => response.json())
      .then(data => {
        // Set values and trigger changes for Select2 elements
        $('#selectChannel').val(data.channel_id || '').trigger('change');
        $('#selectBrand').val(data.brand_id || '').trigger('change');
        $('#editType').val(data.type || '').trigger('change');
        $('#editName').val(data.name || '');
        $('#editDescription').val(data.description || '');
      })
      .catch(error => console.error('Failed to fetch data:', error));
  }

  window.submitAddForm = function () {
    const form = document.getElementById('add');
    const formData = new FormData(form);

    fetch('/comments/comment-categories/store', {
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

    fetch('/comments/comment-categories/update', {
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
        select.innerHTML = `<option disabled selected>Select Channel</option>`;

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

  window.getCategories = function (modalId) {
    fetch('/comments/comment-categories/read')
      .then(response => response.json())
      .then(data => {
        const modal = document.querySelector(`#${modalId} .modal-body`);
        const select = modal.querySelector('#selectCategories');
        select.innerHTML = `<option disabled selected>Select Category</option>`;
        data.forEach(category => {
          const option = document.createElement('option');
          option.value = category.id;
          option.textContent = category.name;
          select.appendChild(option);
        });
        $(select).select2({
          dropdownParent: $(modal),
          closeOnSelect: true,
        });
      })
      .catch(error => console.error('Error:', error));
  }

  function initializeDropzone() {
    const previewTemplate = `
        <div class="dz-preview dz-file-preview">
            <div class="dz-image">
                <i class="ri-file-excel-line" style="font-size: 48px; color: #28a745;"></i>
            </div>
            <div class="dz-details">
                <div class="dz-filename"><span data-dz-name></span></div>
                <div class="dz-size" data-dz-size></div>
            </div>
            <div class="dz-remove">
                <a href="javascript:undefined;" data-dz-remove><i class="ri-delete-bin-line"></i> Remove file</a>
            </div>
        </div>`;

    const myDropzone = new Dropzone("#my-dropzone", {
      url: "/import/data", // Ganti dengan URL endpoint Laravel Anda
      maxFilesize: 10, // Ukuran maksimal file dalam MB (sesuaikan dengan kebutuhan)
      acceptedFiles: ".xls,.xlsx,.csv", // Menerima file Excel dan CSV
      headers: {
        'X-CSRF-Token': csrfToken
      },
      previewTemplate: previewTemplate, // Menggunakan template preview kustom
      autoProcessQueue: false, // Nonaktifkan unggahan otomatis
      init: function () {
        this.on("sending", function (file, xhr, formData) {
          // Ambil nilai dari selectCategories yang berada dalam modal importModal
          const importModal = $('#importModal'); // Seleksi modal importModal
          const commentCategoryId = importModal.find('#selectCategories').val(); // Cari selectCategories di dalam modal importModal
          formData.append("comment_category_id", commentCategoryId); // Menambahkan parameter 'comment_category_id'
          formData.append("type", "comment"); // Menambahkan parameter 'type' dengan nilai 'comment'
        });
        this.on("success", function (file, response) {
          // Tampilkan pesan sukses menggunakan toaster
          initialize.toast(response);

          // Tutup modal setelah file berhasil diunggah
          const importModal = $('#importModal');
          const modalInstance = bootstrap.Modal.getInstance(importModal[0]); // Menggunakan Bootstrap 5 modal instance
          modalInstance.hide(); // Menutup modal

          // Reset form dan Dropzone setelah modal ditutup
          this.removeAllFiles(true); // Hapus semua file dari Dropzone
          importModal.find('form')[0].reset(); // Reset form
        });
        this.on("error", function (file, errorMessage) {
          console.error("Error uploading file: ", errorMessage);
          initialize.toast(errorMessage);
        });
      }
    });

    // Menangani klik tombol submit untuk memulai proses unggahan file
    $('#submit-button').on('click', function () {
      myDropzone.processQueue(); // Mulai proses unggahan file yang telah ditambahkan
    });
  }

  function init() {
    // Initialise External Helper
    dataTableHelper.checkAll();
    dataTableHelper.shiftSelection();
    dataTableHelper.toggleSettings();

    // Data Table
    initializeOrUpdateDataTable();
    periodicallyUpdateAllDataTable()
    getSelectedData();;

    // Action
    deleteAction();
    editAction();

    initializeDropzone();
  }
  init();

});


