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

function translateUsbStatus(status) {
  const statusMap = {
    'connected': '<i class="ri-checkbox-circle-line text-success"></i> Connected',
    'not_connected': '<i class="ri-close-circle-line text-danger"></i> Disconnected',
    'unauthorized': '<i class="ri-error-warning-line text-warning"></i> Unauthorized',
    'offline': '<i class="ri-usb-line text-danger"></i> Offline',
  };
  return statusMap[status] || '<i class="ri-question-line text-dark"></i> Unknown';
}

function translateStatusLog(status) {
  const lowerCaseStatus = status.toLowerCase();

  if (lowerCaseStatus.includes('info')) {
    return `<span class="badge bg-info rounded-pill">${status}</span>`;
  } else if (lowerCaseStatus.includes('error')) {
    return `<span class="badge bg-danger rounded-pill">${status}</span>`;
  } else if (lowerCaseStatus.includes('warning')) {
    return `<span class="badge bg-warning rounded-pill">${status}</span>`;
  } else if (lowerCaseStatus.includes('success')) {
    return `<span class="badge bg-success rounded-pill">${status}</span>`;
  } else {
    return `<span class="badge bg-dark rounded-pill">${status}</span>`;
  }
}

function translateBrand(brand) {
  const brandMap = {
    1: '<span class="badge rounded-pill text-light" style="background-color: #20a3a9;">Realfood</span>',
    2: '<span class="badge rounded-pill text-dark" style="background-color: #f1e5b3;">Skindoze</span>',
    3: '<span class="badge rounded-pill text-light" style="background-color: #9e8ad6;">Elora</span>',
  };
  return brandMap[parseInt(brand, 10)] || '<span class="badge bg-dark rounded-pill">Unknown</span>';
}

function translateMarketPlace(marketPlace) {
  const marketPlaceMap = {
    1: '<i class="bi bi-stripe"></i><span> Shopee</span>',
    2: '<i class="ri-tiktok-line"></i><span> Tiktok</span>',
    3: '<i class="ri-shopping-cart-line"></i><span> Tokopedia</span>',
    4: '<i class="ri-shopping-bag-3-line"></i><span> Lazada</span>',
  };
  return marketPlaceMap[parseInt(marketPlace, 10)] || '<span class="badge bg-dark rounded-pill">Unknown</span>';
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
  if (!data) return data;

  const length = maxLength || 50;
  const escapedData = escapeHtml(data); // Escape karakter khusus

  if (escapedData.length > length) {
    return `<span data-tipsy="${escapedData}">${escapedData.substr(0, length)}...</span>`;
  } else {
    return escapedData;
  }
}

function escapeHtml(unsafe) {
  return unsafe
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");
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
  translateUsbStatus,
  translateStatusLog,
  translateBrand,
  translateMarketPlace,
  translateTimestampWithBadge,
  shortenText,
  formatSchedule,
  checkAll,
  shiftSelection,
  toggleSettings,
};
