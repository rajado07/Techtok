import sys
import json
import multiprocessing
import time
import logging
import UploadVideosProduct as upload
from model import TaskUpload as task
from model import Device as device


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


def process_data(deviceData):
    taskData = task.getScheduleUploadByStatusAndDeviceId(
        'waiting', deviceData['id'])
    for item in taskData:

        try_count = 0
        success = False
        taskId = item['task_id']
        username = item['username']

        task.updateTaskScheduleStatus(taskId, "processing")
        logger.info(
            f"Menjalankan program {username} (Item {taskId})...")
        while try_count < 2 and not success:
            try:
                response = upload.uploadData(item)
                if (response['status'] == 'success'):
                    task.updateTaskScheduleStatus(
                        taskId, "completed", response['message'])
                    response_list.append(response)
                    success = True
                else:
                    task.updateTaskScheduleStatus(
                        taskId, "processing", f"Gagal 1x : {response['message']}")
                    logger.info(
                        f"Item {taskId} - Gagal. Akan diulangi...")
                    try_count += 1
            except Exception as e:
                task.updateTaskScheduleStatus(
                    taskId, "error", f'Error occurred during data upload: {str(e)}')
                response = {'status': 'error', 'task_id': taskId,
                            'message': f'Error occurred during data upload: {str(e)}'}
                response_list.append(response)
                success = True

            if try_count == 2 and not success:
                task.updateTaskScheduleStatus(
                    taskId, "error", f"Gagal 2x : {response['message']}")
                response_list.append(response)
                logger.info(
                    f"Item {taskId} - selesai dengan status Error setelah 2 kali percobaan")

        # logger.info(response)


# Mengonversi string JSON menjadi objek Python
deviceData = device.getDeviceByType('upload')

# Buat pool multiprocessing
pool = multiprocessing.Pool()

# Jalankan multiprocessing untuk setiap perangkat
pool.map(process_data, deviceData)

pool.close()
pool.join()

# # Ambil respon yang sudah menjadi satu objek
# responses = list(response_list)
# print(json.dumps(responses))
