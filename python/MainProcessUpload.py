import sys
import json
import multiprocessing
import time
import logging
import UploadVideosProduct as upload

# Membuat logger
logger = logging.getLogger(__name__)
logger.setLevel(logging.INFO)

# Membuat handler untuk file log
file_handler = logging.FileHandler('log/upload.log')
file_handler.setLevel(logging.INFO)

# Membuat formatter untuk penulisan format log
formatter = logging.Formatter('%(asctime)s - %(levelname)s - %(message)s')
file_handler.setFormatter(formatter)

# Menambahkan handler ke logger
logger.addHandler(file_handler)

# Membuat Manager untuk berbagi objek antar proses
manager = multiprocessing.Manager()

# Membuat daftar untuk menyimpan respon
response_list = manager.list()


def process_data(task):
    try_count = 0
    success = False
    logger.info(
        f"\nMenjalankan program {task['username']} (Item {task['task_id']})...")
    while try_count < 2 and not success:
        try:
            response = upload.uploadData(task)
            if (response['status'] == 'success'):
                response_list.append(response)
                success = True
            else:
                logger.info(f"Item {task['task_id']}Gagal. Akan diulangi...")
                try_count += 1
        except Exception as e:
            response = {'status': 'error', 'task_id': task['task_id'],
                        'message': f'Error occurred during data upload: {str(e)}'}
            response_list.append(response)
            success = True

        if try_count == 2 and not success:
            response_list.append(response)
            logger.info("selesai dengan status Error setelah 2 kali percobaan")

    logger.info(response)


# Menerima argumen sebagai string JSON
dataJson = sys.argv[1]

# Mengonversi string JSON menjadi objek Python
task = json.loads(dataJson)

# Buat pool multiprocessing
pool = multiprocessing.Pool()

# Jalankan multiprocessing untuk setiap perangkat
pool.map(process_data, task)

pool.close()
pool.join()

# Ambil respon yang sudah menjadi satu objek
responses = list(response_list)
print(json.dumps(responses))
