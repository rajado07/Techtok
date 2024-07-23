import "datatables.net-bs5";
import DataTable from "datatables.net";
import initialize from "../helper/initialize";
import dataTableHelper from "../helper/dataTableHelper";

$.fn.dataTable = DataTable;

const csrfToken = $('meta[name="csrf-token"]').attr('content');

$(document).ready(() => {
  let dataTableInstance;
  let updateInterval;
  let logFileName = $('#logFileSelector').val() || 'run_cron.log';

  function destroyDataTable() {
    if (dataTableInstance) {
      dataTableInstance.destroy();
      $('#basic-datatable').empty();
      dataTableInstance = null;
    }
  }

  function initializeOrUpdateDataTable() {
    destroyDataTable();
    dataTableInstance = $('#basic-datatable').DataTable({
      ajax: {
        url: '/logs/list/' + logFileName,
        type: 'GET',
        dataSrc: '',
      },
      stateSave: true,
      pageLength: 25,
      deferLoading: true,
      lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
      columns: [
        { title: "Time Stamp", data: "date" },
        { title: "Type", data: "type" },
        { title: "Message", data: "message" },
      ],
      columnDefs: [
        {
          targets: 0,
          width: "50px",
          render: function (data, type, row) {
            return data;
          }
        },
        {
          targets: 1,
          width: "50px",
          render: function (data, type, row) {
            return dataTableHelper.translateStatusLog(data);
          }
        },
        {
          targets: 2,
          render: function (data, type, row) {
            return type === 'display' ? dataTableHelper.shortenText(data) : data;
          }
        },
      ],
      language: {
        loadingRecords: `<div class="spinner-border avatar-sm text-secondary m-2" role="status"></div>`,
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
  }

  function periodicallyUpdateDataTable() {
    clearInterval(updateInterval);
    updateInterval = setInterval(() => {
      const url = '/logs/list/' + logFileName;
      fetch(url)
        .then(response => response.json())
        .then(newData => {
          updateDataTable(newData);
        })
        .catch(error => {
          console.error('Error updating data table:', error);
        });
    }, 3000);
  }

  function updateDataTable(newData) {
    let isChanged = false;
    const newDataDates = newData.map(item => item.date);

    dataTableInstance.rows().every(function () {
      const oldRowDate = this.data().date;
      if (!newDataDates.includes(oldRowDate)) {
        $(this.node()).fadeOut(500, () => {
          this.remove();
          dataTableInstance.draw(false);
        });
        isChanged = true;
      }
    });

    newData.forEach(newRow => {
      const currentRow = dataTableInstance.row((idx, data) => data.date === newRow.date);
      if (currentRow.length) {
        if (JSON.stringify(currentRow.data()) !== JSON.stringify(newRow)) {
          currentRow.data(newRow).invalidate();
          const node = $(currentRow.node());
          node.fadeTo(100, 0.5).fadeTo(100, 1.0).fadeTo(100, 0.5).fadeTo(100, 1.0);
          isChanged = true;
        }
      } else {
        const node = $(dataTableInstance.row.add(newRow).draw(false).node());
        node.hide().fadeIn(1000);
        isChanged = true;
      }
    });

    if (isChanged) {
      dataTableInstance.draw(false);
    }
  }

  function listLogs() {
    fetch('/logs/list')
      .then(response => response.json())
      .then(data => {
        const select = document.getElementById('logFileSelector');
        select.innerHTML = '';
        if (data.length === 0) {
          const option = document.createElement('option');
          option.value = '';
          option.textContent = 'No logs found';
          select.appendChild(option);
        } else {
          data.forEach(log => {
            const option = document.createElement('option');
            option.value = log;
            option.textContent = log;
            select.appendChild(option);
          });
        }
        $(select).select2({
          closeOnSelect: true,
        });
      })
      .catch(error => console.error('Error:', error));
  }

  function setupLogFileSelector() {
    $('#logFileSelector').on('change', function () {
      logFileName = $(this).val();
      initializeOrUpdateDataTable();
      periodicallyUpdateDataTable();
    });
  }

  function init() {
    initializeOrUpdateDataTable();
    periodicallyUpdateDataTable();
    setupLogFileSelector();
    listLogs();
  }
  init();
});
