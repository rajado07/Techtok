import logging


def create_logger(log_file_name, logger_name):
    # Membuat logger
    logger = logging.getLogger(logger_name)

    # Check if the logger already has handlers
    if not logger.handlers:
        logger.setLevel(logging.INFO)

        # Membuat handler untuk menyimpan log ke file
        file_handler = logging.FileHandler(log_file_name)
        file_handler.setLevel(logging.INFO)

        # Membuat formatter untuk menentukan format pesan log
        formatter = logging.Formatter(
            '%(asctime)s - %(levelname)s - %(message)s')
        file_handler.setFormatter(formatter)

        # Menambahkan handler ke logger
        logger.addHandler(file_handler)

    return logger


# Contoh penggunaan
# logger.info('Ini adalah pesan log info')
# logger.error('Ini adalah pesan log error')
