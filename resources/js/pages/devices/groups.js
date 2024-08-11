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
            url: 'group/read',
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
            { title: "Type", data: "type" },
            { title: "Name", data: "name" },
            { title: "Action", defaultContent: '' }
          ],
          columnDefs: [
            {
              targets: 0,
              searchable: false,
              orderable: false,
              width: "15px",
              className: 'dt-body-center',
              render: function(data, type, row) {
                return '<input name="checklist[]" type="checkbox" class="rowCheckbox" value="'+row.id+'"/>';
              }
            },
            {
              targets: 5,
              orderable: false,
              searchable: false,
              render: function(data, type, row) {
                return `
                  <div class="dropdown">
                      <a class="text-reset fs-16 px-1" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="ri-settings-4-line"></i>
                      </a>
                      <ul class="dropdown-menu dropdown-menu-animated">
                        <li><a class="dropdown-item action-reboot" data-id="${row.id}" href="#"><i class="ri-restart-line"></i> Reboot</a></li>
                        <li><a class="dropdown-item action-edit" data-id="${row.id}" data-bs-toggle="modal" data-bs-target="#editModal" href="#"><i class="ri-eye-line"></i> View Devices </a></li>
                        <li><a class="dropdown-item action-edit" data-id="${row.id}" data-bs-toggle="modal" data-bs-target="#editModal" href="#" onclick="getBrands('editModal');"><i class="ri-settings-3-line"></i> Edit</a></li>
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
    
    let selectedData = [];
    function getSelectedData() {
        $(document).on('change', '.rowCheckbox, #checkAll', function() {
            selectedData = [];
            if ($('#checkAll').is(':checked')) {
                $('.rowCheckbox').each(function() {
                    $(this).prop('checked', true);
                    selectedData.push($(this).val());
                });
            } else {
                $('.rowCheckbox:checked').each(function() {
                  selectedData.push($(this).val());
                });
            }
        });
     }
     
    // Click Action
    function deleteAction() {
        $(document).on('click', '.action-delete', function() {
            const id = $(this).data('id');
            deleteRow(id);
        });
    }

    function editAction() {
        $(document).on('click', '.action-edit', function() {
          const rowId = $(this).data('id');
          $('#editRowId').val(rowId);
          editRow(rowId);
          loadDevice(rowId);
      });
    }

    function rebootAction() {
      $(document).on('click', '.action-reboot', function () {
        const rowId = $(this).data('id');
        updateDeviceStatus('group', rowId, '4');
      });
    }
  
    // Action
  
    async function updateDeviceStatus(type, ids, status) {
      // Pastikan IDs adalah array, jika tidak ubah menjadi array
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
            type: type,
            ids: ids,
            status: status,
          }),
        });
  
        const data = await response.json();
        initialize.toast(data); // Panggil fungsi toast dengan data response
  
      } catch (error) {
        initialize.toast({
          message: 'Failed: ' + error.message,
          type: 'error'
        }); // Tampilkan error jika terjadi kesalahan
      }
    }
    
     // Action
    async function deleteRow(id) {
      try {
        const response = await fetch(`group/destroy/${id}`, {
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
      fetch(`group/edit/${id}`)
          .then(response => response.json())
          .then(data => {
              $('#editRowId').val(data.id || '');
              $('#editName').val(data.name || '');
              $('#editType').val(data.type || '').trigger('change');
              $('#selectBrand').val(data.brand_id || '').trigger('change');
          })
          .catch(error => console.error('Failed to fetch data:', error));
    }

    function loadDevice(groupId) {
      let selectedDeviceIds = [];
  
      fetch(`/devices/device/group/${groupId}`)
          .then(response => response.json())
          .then(groupData => {
              const select = document.getElementById('editDevice');
              while (select.firstChild) select.removeChild(select.firstChild);
  
              if (groupData.length) {
                  groupData.forEach(device => {
                      const option = document.createElement('option');
                      option.value = device.id;
                      option.textContent = device.no_hp;
                      option.selected = true;
                      select.appendChild(option);
                      selectedDeviceIds.push(device.id);
                  });
              }
              $('#editDevice').select2({
                  dropdownParent: $('#addModal .modal-body'),
                  closeOnSelect: false,
              }).trigger('change');
  
              const groupType = document.getElementById('editType').value;
              return fetch(`/devices/device/available/${groupType}`);
          })
          .then(response => response.json())
          .then(availableDevices => {
              availableDevices.forEach(device => {
                  if (!selectedDeviceIds.includes(device.id)) {
                      const option = document.createElement('option');
                      option.value = device.id;
                      option.textContent = device.no_hp;
                      document.getElementById('editDevice').appendChild(option);
                  }
              });
              $('#editDevice').select2({
                dropdownParent: $('#editModal .modal-body'),
                closeOnSelect: false,
              }).trigger('change');
          })
          .catch(error => console.error('Error:', error));
    }
  
    window.getBrands = function(modalId) {
      fetch('/brands/brand/read')
      .then(response => response.json())
      .then(data => {
          const modal = document.querySelector(`#${modalId} .modal-body`);
          const select = modal.querySelector('#selectBrand');
          select.innerHTML = ''; // Membersihkan opsi yang sudah ada
          data.forEach(brand => {
              const option = document.createElement('option');
              option.value = brand.id;
              option.textContent = brand.name;
              select.appendChild(option);
          });
          $(select).select2({
              dropdownParent: $(modal),
              closeOnSelect: false,
          });
      })
      .catch(error => console.error('Error:', error));
  }

    window.getDeviceAvailableToAssignByType = function(type = 'all') { 
      fetch(`/devices/device/available/${type}`) 
        .then(response => response.json())
        .then(data => {
            const select = document.getElementById('selectDevice');
            // Mengosongkan select sebelum menambahkan opsi baru
            while (select.firstChild) select.removeChild(select.firstChild);
    
            data.forEach(device => {
                const option = document.createElement('option');
                option.value = device.id;
                option.textContent = device.no_hp;
                select.appendChild(option);
            });
            $(select).select2({
                dropdownParent: $('#addModal .modal-body'),
                closeOnSelect: false,
            });
        })
        .catch(error => console.error('Error:', error));
    }

    window.submitAddForm = function() {
      const form = document.getElementById('add');
      const formData = new FormData(form);
      
      fetch('group/store', {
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

    window.submitEditForm = function() {
      const form = document.getElementById('edit');
      const formData = new FormData(form);

      fetch('group/update', {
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

    function init() {
        // Initialise External Helper
        initialize.dateTimePicker();
        initialize.toolTip();
        dataTableHelper.checkAll();
        dataTableHelper.shiftSelection();
        dataTableHelper.toggleSettings();

        // Data Table
        initializeOrUpdateDataTable();
        getSelectedData();

        // Action
        deleteAction();
        editAction();
        rebootAction();

    }
    init();

});


