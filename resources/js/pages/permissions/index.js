import "datatables.net-bs5";
import "jquery.repeater";
import DataTable from "datatables.net";
import initialize from "../helper/initialize";
import dataTableHelper from "../helper/dataTableHelper";

$.fn.dataTable = DataTable;

const csrfToken = $('meta[name="csrf-token"]').attr("content");

$(document).ready(() => {
  // Data Table
  let dataTableInstance;
  function initializeOrUpdateDataTable() {
    if (!dataTableInstance) {
      dataTableInstance = $("#basic-datatable").DataTable({
        ajax: {
          url: "/permissions/read",
          type: "GET",
          dataSrc: function (json) {
            console.log("Data fetched from server:", json); // Log the fetched data here
            return json;
          },
        },
        stateSave: true,
        pageLength: 25,
        deferLoading: true,
        lengthMenu: [
          [10, 25, 50, 100, -1],
          [10, 25, 50, 100, "All"],
        ],
        columns: [
          {
            title: '<input type="checkbox" id="checkAll"/>',
            defaultContent: '<input type="checkbox" class="rowCheckbox"/>',
          },
          {title: "Permission Name", data: "name"},
          {title: "Guard Name", data: "guard_name"},
          {title: "Created", data: "created_at"},
          {title: "Action", defaultContent: ""},
        ],
        columnDefs: [
          {
            targets: 0,
            searchable: false,
            orderable: false,
            width: "15px",
            className: "dt-body-center",
            render: function (data, type, row) {
              return (
                '<input name="checklist[]" type="checkbox" class="rowCheckbox" value="' +
                row.id +
                '"/>'
              );
            },
          },
          {
            targets: 4,
            orderable: false,
            searchable: false,
            render: function (data, type, row) {
              return `
                    <div class="dropdown">
                        <a class="text-reset fs-16 px-1" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="ri-settings-4-line"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-animated">
                            <li><a class="dropdown-item action-edit" data-id="${row.id}" data-bs-toggle="modal" data-bs-target="#editModal" href="#"><i class="ri-settings-3-line"></i> Edit</a></li>
                            <li><a class="dropdown-item action-delete" data-id="${row.id}" href="#"><i class="ri-delete-bin-2-line"></i> Delete</a></li>
                        </ul>
                    </div>
                `;
            },
          },
        ],
        language: {
          loadingRecords: ` <div class="spinner-border avatar-sm text-secondary m-2" role="status"></div>`,
          paginate: {
            previous: "<i class='ri-arrow-left-s-line'></i>",
            next: "<i class='ri-arrow-right-s-line'></i>",
          },
        },
        drawCallback: function () {
          $("#basic-datatable_paginate").addClass("pagination-rounded");
          initialize.toolTip();
        },
      });
    } else {
      dataTableInstance.ajax.reload();
    }
  }

  let selectedData = [];
  function getSelectedData() {
    $(document).on("change", ".rowCheckbox, #checkAll", function () {
      selectedData = [];
      if ($("#checkAll").is(":checked")) {
        $(".rowCheckbox").each(function () {
          $(this).prop("checked", true);
          selectedData.push($(this).val());
        });
      } else {
        $(".rowCheckbox:checked").each(function () {
          selectedData.push($(this).val());
        });
      }
    });
  }

  // Click Action
  function deleteAction() {
    $(document).on("click", ".action-delete", function () {
      const id = $(this).data("id");
      deleteRow(id);
    });
  }

  function editAction() {
    $(document).on("click", ".action-edit", function () {
      const rowId = $(this).data("id");
      $("#editRowId").val(rowId);
      editRow(rowId);
    });
  }

  // Action
  async function deleteRow(id) {
    try {
      const response = await fetch(`views/destroy/${id}`, {
        method: "DELETE",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": csrfToken,
        },
      });

      const data = await response.json();
      if (response.ok) {
        initialize.toast(data);
        dataTableInstance
          ?.row($(`a.action-delete[data-id="${id}"]`).closest("tr"))
          .remove()
          .draw();
      } else {
        initialize.toast(data);
      }
    } catch (error) {
      initialize.toast(error);
    }
  }

  function editRow(id) {
    fetch(`/permissions/edit/${id}`)
      .then((response) => response.json())
      .then((data) => {
        $("#editRowId").val(data.id || "");
        $("#editName").val(data.name || "");
      })
      .catch((error) => console.error("Failed to fetch data:", error));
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

  function addInputField(container, link = "") {
    var inputGroup = $("<div>").addClass("input-group mb-3").hide(); // Start hidden for animation
    var input = $("<input>")
      .attr({
        type: "text",
        name: "links[]",
        placeholder: "Enter Link",
      })
      .addClass("form-control")
      .val(link)
      .on("input", function () {
        updateButtons(container.attr("id")); // Update buttons on input change
      });

    var button = $("<button>")
      .attr("type", "button")
      .addClass("btn btn-outline-primary")
      .html('<i class="ri-add-line"></i>')
      .on("click", function () {
        addInputField(container);
        updateButtons(container.attr("id"));
      });

    inputGroup.append(input).append(button);
    container.append(inputGroup);
    inputGroup.slideDown(); // Animate slide down on add
  }

  function updateButtons(containerId) {
    var container = $(`#${containerId}`);
    var groups = container.find(".input-group");

    // Update all buttons based on the condition of their respective inputs
    groups.each(function (index) {
      var button = $(this).find("button");
      var input = $(this).find("input");
      button.off("click");

      // If only one input exists, check if it has content
      if (groups.length === 1) {
        if (input.val() !== "") {
          // Show add button if the input is not empty
          button
            .addClass("btn-outline-primary")
            .removeClass("btn-outline-danger")
            .html('<i class="ri-add-line"></i>')
            .on("click", function () {
              addInputField(container);
              updateButtons(container.attr("id"));
            })
            .show(); // Ensure the button is visible
        } else {
          // Hide the button if the input is empty
          button.hide();
        }
      } else {
        // Handle buttons for more than one input
        if (index === groups.length - 1 && input.val() !== "") {
          // Last input non-empty, show add button
          button
            .addClass("btn-outline-primary")
            .removeClass("btn-outline-danger")
            .html('<i class="ri-add-line"></i>')
            .on("click", function () {
              addInputField(container);
              updateButtons(container.attr("id"));
            })
            .show(); // Ensure the button is visible
        } else {
          // Other cases, show remove button
          button
            .addClass("btn-outline-danger")
            .removeClass("btn-outline-primary")
            .html('<i class="ri-close-line"></i>')
            .on("click", function () {
              $(this)
                .parent()
                .slideUp(400, function () {
                  $(this).remove();
                  updateButtons(container.attr("id"));
                });
            })
            .show(); // Ensure the button is visible
        }
      }
    });
  }

  window.submitAddForm = function () {
    const form = document.getElementById("add");
    const formData = new FormData(form);
    fetch("/permissions/store", {
      method: "POST",
      body: formData,
      headers: {
        "X-CSRF-Token": csrfToken,
      },
    })
      .then((response) => response.json())
      .then((data) => {
        $("#addNewFormSubmit")
          .html(
            '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true">'
          )
          .prop("disabled", true);
        // Reload dataTable dan tunggu hingga selesai
        dataTableInstance.ajax.reload(() => {
          $("#addNewFormSubmit").html("Save changes").prop("disabled", false);
          initialize.toast(data);
          $("#addModal").modal("hide");
          form.reset();
        });
      })
      .catch((error) => {
        console.error("Error:", error);
        initialize.toast(data);
      });
  };

  window.submitEditForm = function () {
    const form = document.getElementById("edit");
    const formData = new FormData(form);

    fetch("/permissions/update", {
      method: "POST",
      body: formData,
      headers: {
        "X-CSRF-Token": csrfToken,
      },
    })
      .then((response) => response.json())
      .then((data) => {
        $("#editFormSubmit")
          .html(
            '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true">'
          )
          .prop("disabled", true);
        // Reload dataTable dan tunggu hingga selesai
        dataTableInstance.ajax.reload(() => {
          $("#editFormSubmit").html("Save changes").prop("disabled", false);
          initialize.toast(data);
          $("#editModal").modal("hide");
          form.reset();
        });
      })
      .catch((error) => {
        console.error("Error:", error);
        initialize.toast(data);
      });
  };

  function init() {
    dataTableHelper.checkAll();
    dataTableHelper.shiftSelection();
    dataTableHelper.toggleSettings();

    initializeOrUpdateDataTable();
    getSelectedData();

    deleteAction();
    editAction();

    loadFormRepeater("addLinksContainer");
  }
  init();
});
