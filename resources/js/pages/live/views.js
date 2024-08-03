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
          url: '/live/views/read',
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
          { title: "Channel", data: "channel" },
          { title: "Group", data: "group" },
          { title: "Profile", data: "profile" },
          { title: "Type", data: "type" },
          { title: "links", data: "links" },
          { title: "Like", data: "like_count" },
          { title: "Speed", data: "like_speed" },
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
            targets: 6,
            render: function (data, type, row) {
              return type === 'display' ? dataTableHelper.shortenText(data) : data;
            }
          },
          {
            targets: 9,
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
            targets: 10,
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
                            <li><a class="dropdown-item action-edit" data-id="${row.id}" data-bs-toggle="modal" data-bs-target="#editModal" href="#" onclick="getGroupsByFilter('editModal','live'), getChannels('editModal')"><i class="ri-settings-3-line"></i> Edit</a></li>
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
      fetch('/live/views/read')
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
      updateStatus([rowId], 'stop', 4);
    });
  }

  function runSelected() {
    $(document).on('click', '#runSelected', function () {
      updateStatus(selectedData, 'start', 2);
    });
  }

  function stopSelected() {
    $(document).on('click', '#stopSelected', function () {
      updateStatus(selectedData, 'start', 4);
    });
  }

  function forceStopSelected() {
    $(document).on('click', '#forceStopSelected', function () {
      updateStatus(selectedData, 'start', 5);
    });
  }

  // Action
  async function deleteRow(id) {
    try {
      const response = await fetch(`views/destroy/${id}`, {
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
    fetch(`/live/views/edit/${id}`)
      .then(response => response.json())
      .then(data => {
        $('#editRowId').val(data.id || '').trigger('change');
        $('#editProfileType').val(data.profile || '').trigger('change');
        $('#editType').val(data.type || '').trigger('change');
        $('#editLikeCount').val(data.like_count || '').trigger('change');
        $('#editSpeedCount').val(data.like_speed || '').trigger('change');
        $('#selectChannel').val(data.channel_id || '').trigger('change');
        $('#selectGroup').val(data.device_group_id || '').trigger('change');

        var links = data.links ? data.links.split(',') : [];
        loadFormRepeater('editLinksContainer', links);

      })
      .catch(error => console.error('Failed to fetch data:', error));
  }

  function loadFormRepeater(containerId, links = []) {
    var container = $(`#${containerId}`);
    container.empty(); // Clear the container first

    if (links.length === 0) {
      addInputField(container); // Add a blank field if no data provided
    } else {
        links.forEach(function (link) {
        addInputField(container, link);
      });
    }

    updateButtons(containerId); // Update button appearances
  }

  function addInputField(container, link = '') {
    var inputGroup = $('<div>').addClass('input-group mb-3').hide(); // Start hidden for animation
    var input = $('<input>').attr({
      type: 'text',
      name: 'links[]',
      placeholder: 'Enter Link'
    }).addClass('form-control').val(link).on('input', function () {
      updateButtons(container.attr('id')); // Update buttons on input change
    });

    var button = $('<button>').attr('type', 'button').addClass('btn btn-outline-primary')
      .html('<i class="ri-add-line"></i>').on('click', function () {
        addInputField(container);
        updateButtons(container.attr('id'));
      });

    inputGroup.append(input).append(button);
    container.append(inputGroup);
    inputGroup.slideDown(); // Animate slide down on add
  }

  function updateButtons(containerId) {
    var container = $(`#${containerId}`);
    var groups = container.find('.input-group');

    // Update all buttons based on the condition of their respective inputs
    groups.each(function (index) {
      var button = $(this).find('button');
      var input = $(this).find('input');
      button.off('click');

      // If only one input exists, check if it has content
      if (groups.length === 1) {
        if (input.val() !== '') {
          // Show add button if the input is not empty
          button.addClass('btn-outline-primary').removeClass('btn-outline-danger')
            .html('<i class="ri-add-line"></i>').on('click', function () {
              addInputField(container);
              updateButtons(container.attr('id'));
            }).show();  // Ensure the button is visible
        } else {
          // Hide the button if the input is empty
          button.hide();
        }
      } else {
        // Handle buttons for more than one input
        if (index === groups.length - 1 && input.val() !== '') {
          // Last input non-empty, show add button
          button.addClass('btn-outline-primary').removeClass('btn-outline-danger')
            .html('<i class="ri-add-line"></i>').on('click', function () {
              addInputField(container);
              updateButtons(container.attr('id'));
            }).show();  // Ensure the button is visible
        } else {
          // Other cases, show remove button
          button.addClass('btn-outline-danger').removeClass('btn-outline-primary')
            .html('<i class="ri-close-line"></i>').on('click', function () {
              $(this).parent().slideUp(400, function () {
                $(this).remove();
                updateButtons(container.attr('id'));
              });
            }).show();  // Ensure the button is visible
        }
      }
    });
  }


  function updateStatus(ids, type, status) {
    fetch(`/live/views/update/status`, {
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

    fetch('/live/views/store', {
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

    fetch('/live/views/update', {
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

  window.getGroupsByFilter = function (modalId, type) {
    const url = `/devices/group/filter?type=${encodeURIComponent(type)}`;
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
        select.innerHTML = `<option disabled selected>Select Device Group</option>`;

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

    loadFormRepeater('addLinksContainer');
  }
  init();

});

