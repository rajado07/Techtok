import 'flatpickr/dist/flatpickr.js';
import toastr from 'toastr';
import tippy from 'tippy.js';
import 'tippy.js/dist/tippy.css'; // optional for styling
import jsPDF from 'jspdf';
import 'jspdf-autotable';

export default (function ($) {
  "use strict";
  
  function dateTimePicker() {
    $('.datetime-datepicker').flatpickr({
      enableTime: true,
      dateFormat: "Y-m-d H:i:S", // Format tanggal dan waktu
      time_24hr: true // Format 24 jam
    });
  }

  function toolTip() {
    tippy('[data-tipsy]', {
      content(reference) {
        return reference.getAttribute('data-tipsy');
      },
      theme: 'light',
      animation: 'scale',
      allowHTML: true,
      interactive: true, // Membuat tooltip bisa diklik
      delay: [750, 0],
      onShow(instance) {
        const tooltipElement = instance.popper;
        tooltipElement.addEventListener('click', function() {
          const textToCopy = instance.props.content;
          copyToClipboard(textToCopy);
          toast({
            type: 'success',
            message: 'Copied To Clipboard'
          });
        });
      }
    });
  }
  
  function copyToClipboard(text) {
    const textArea = document.createElement("textarea");
    textArea.style.position = "fixed";
    textArea.style.opacity = "0";
    textArea.value = text;
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    try {
      document.execCommand('copy');
    } catch (err) {
      console.error('Unable to copy', err);
    }
    document.body.removeChild(textArea);
  }
  

  function toast(response) {
    toastr.options = {
      "closeButton": true,
      "debug": false,
      "newestOnTop": false,
      "progressBar": true,
      "positionClass": "toast-bottom-center",
      "preventDuplicates": false,
      "onclick": null,
      "showDuration": "300",
      "hideDuration": "1000",
      "timeOut": "5000",
      "extendedTimeOut": "1000",
      "showEasing": "swing",
      "hideEasing": "linear",
      "showMethod": "fadeIn",
      "hideMethod": "fadeOut"
    }

    const messageType = response.type || 'warning';

    switch (messageType) {
      case 'success':
        toastr.success(response.message);
        break;
      case 'error':
        toastr.error(response.message);
        break;
      case 'warning':
        toastr.warning(response.message);
        break;
      case 'info':
        toastr.info(response.message);
        break;
      default:
        toastr.warning(response.message); 
        break;
    }
  }

  function animateCounter($element, endValue, duration = 1000) {
    if (!$element.length) return; 

    let startValue = parseInt($element.text().replace(/,/g, '') || '0', 10); // Mulai dari nilai saat ini
    const startTimestamp = performance.now();
    
    const step = (currentTimestamp) => {
        const progress = Math.min((currentTimestamp - startTimestamp) / duration, 1);
        const currentValue = Math.floor(progress * (endValue - startValue) + startValue);
        $element.text(currentValue.toLocaleString('en'));
        if (progress < 1) {
            window.requestAnimationFrame(step);
        }
    };
    window.requestAnimationFrame(step);
  }

  function dropzone(selector) {
    Dropzone.autoDiscover = false;

    return new Dropzone(selector, {
      url: "/your-upload-endpoint", // Ganti dengan endpoint Anda
      maxFilesize: 2, // Maksimal ukuran file dalam MB
      acceptedFiles: ".xlsx,.xls,.csv", // Format file yang diizinkan
      addRemoveLinks: true,
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
      },
      init: function () {
        this.on("success", function (file, response) {
          console.log("File uploaded successfully:", response);
          // Lakukan sesuatu setelah berhasil mengunggah
        });

        this.on("error", function (file, errorMessage) {
          console.log("File upload error:", errorMessage);
          // Tangani error pengunggahan
        });
      }
    });
  }

  const initialise = {
    dateTimePicker,
    toolTip,
    toast, 
    animateCounter,
    dropzone,

  };

  $.initialise = initialise;
  
  return initialise;

})(jQuery);
