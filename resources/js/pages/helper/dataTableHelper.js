function translateStatus(status) {
  const statusMap = {
    1: '<span class="badge bg-secondary text-light rounded-pill">Ready</span>',
    2: '<span class="badge bg-info rounded-pill">Wait For Running</span>',
    3: '<span class="badge bg-success rounded-pill">Running</span>',
    4: '<span class="badge bg-info rounded-pill">Wait For Stopped</span>',
    5: '<span class="badge bg-danger rounded-pill">Stopped</span>',
    6: '<span class="badge bg-dark rounded-pill">Completed</span>',
    
  };
  return statusMap[parseInt(status, 10)] || '<span class="badge bg-dark rounded-pill">Unknown</span>';
}

function translateStatusDevice(status) {
  const statusMap = {
    1: '<span class="badge bg-secondary text-light rounded-pill">Ready</span>',
    2: '<span class="badge bg-success rounded-pill">Running</span>',
    3: '<span class="badge bg-warning rounded-pill">Exeption</span>',
    4: '<span class="badge bg-info rounded-pill">Wait For Reboot</span>',
    5: '<span class="badge bg-info rounded-pill">Rebooting</span>',
    6: '<span class="badge bg-warning rounded-pill">Under Maintenance</span>',
  };
  return statusMap[parseInt(status, 10)] || '<span class="badge bg-dark rounded-pill">Unknown</span>';
}

function translateStatusAppiumServer(status) {
  const statusMap = {
    1: '<span class="badge bg-secondary text-light rounded-pill">Inactive</span>',
    2: '<span class="badge bg-success rounded-pill">Active</span>',
    3: '<span class="badge bg-warning rounded-pill">Port Conflict</span>',
  };
  return statusMap[parseInt(status, 10)] || '<span class="badge bg-dark rounded-pill">Unknown</span>';
}

function translateStatusLog(status) {
  const statusMap = {
    INFO: '<span class="badge bg-info rounded-pill">INFO</span>',
    DANGER: '<span class="badge bg-danger rounded-pill">DANGER</span>',
  };
  return statusMap[status] || '<span class="badge bg-dark rounded-pill">Unknown</span>';
}

function translateTimestampWithBadge(timestamp) {
  const currentTime = new Date();
  const timestampTime = new Date(timestamp);
  const diff = Math.abs(currentTime - timestampTime); // Selisih waktu dalam milidetik

  // Hitung hari, jam, dan menit
  const days = Math.floor(diff / (1000 * 60 * 60 * 24));
  const hours = Math.floor((diff / (1000 * 60 * 60)) % 24);
  const minutes = Math.floor((diff / (1000 * 60)) % 60);

  // Buat string hasil
  let result = '';
  if (days > 0) {
    result += `${days} day${days > 1 ? 's' : ''}, `;
  }
  if (hours > 0 || days > 0) {
    result += `${hours} hour${hours > 1 ? 's' : ''}, `;
  }
  result += `${minutes} minute${minutes > 1 ? 's' : ''} ago`;

  // Buat badge
  const badge = `<span class="badge bg-info rounded-pill">${result}</span>`;

  return badge;
}

function shortenText(data, maxLength = 50) {
  if (data && data.length > maxLength) {
    // Mengembalikan string HTML dengan data-tipsy attribute
    return `<span data-tipsy="${data}">${data.substr(0, maxLength)}...</span>`;
  } else {
    return data;
  }
}

function formatSchedule(schedule, locale = 'en-US') {
  try {
    const date = new Date(schedule);
    if (isNaN(date.getTime())) throw new Error('Invalid date');
    return `${new Intl.DateTimeFormat(locale, { hour: '2-digit', minute: '2-digit', hour12: false }).format(date)} ${new Intl.DateTimeFormat(locale, { year: 'numeric', month: 'long', day: 'numeric' }).format(date)}`;
  } catch (error) {
    console.error(error);
    return "Invalid date";
  }
}

function checkAll() {
  $(document).on('change', '#checkAll', function () {
    $('.rowCheckbox').prop('checked', $(this).prop('checked')).change();
  });
}

function shiftSelection() {
  let lastChecked = null;

  $(document).on('click', '.rowCheckbox', function (e) {
    if (!lastChecked) {
      lastChecked = this;
      return;
    }

    if (e.shiftKey) {
      const start = $('.rowCheckbox').index(this);
      const end = $('.rowCheckbox').index(lastChecked);

      $('.rowCheckbox').slice(Math.min(start, end), Math.max(start, end) + 1)
        .prop('checked', lastChecked.checked);
    }

    lastChecked = this;
  });
}

function toggleSettings() {
  $('#basic-datatable').on('change', '.rowCheckbox, #checkAll', function () {
    var anyRowChecked = $('#basic-datatable .rowCheckbox:checked').length > 0;

    if (anyRowChecked) {
      $('#settings').fadeIn(500);
    } else {
      $('#settings').fadeOut(500);
    }

    if ($(this).is('#checkAll')) {
      $('.rowCheckbox').prop('checked', this.checked);
    }
  });
}

export default {
  translateStatus,
  translateStatusDevice,
  translateStatusAppiumServer,
  translateStatusLog,
  translateTimestampWithBadge,
  shortenText,
  formatSchedule,
  checkAll,
  shiftSelection,
  toggleSettings,
};
