from model import RunCron as runCron
from helper import logger
import multiprocessing
import subprocess
import time
import os
import signal

logger = logger.create_logger('log/run_cron.log', 'run_cron')


def startCron(data):
    cron_id = data['id']
    command = data['command']
    exec_process = subprocess.Popen(
        f"{command} > log/output.log 2>&1 & echo $!", shell=True, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    exit_code = exec_process.wait()
    pid = exec_process.pid + 1
    if (pid):
        runCron.updateCronStatusById(cron_id, 3, pid)

    if exit_code == 0:
        print(
            f'Cron dengan cron_id {cron_id} selesai dengan sukses. PID: {pid}')
    else:
        print(
            f'Cron dengan cron_id {cron_id} selesai dengan kode keluaran: {exit_code}. PID: {pid}')
    print(f'PID dari proses PHP: {pid}')


def stopCron(data):
    cron_id = data['id']
    pid = data['pid']
    try:
        os.kill(int(pid), signal.SIGTERM)
        runCron.updateCronStatusById(cron_id, 6, "")
        print(f'Proses dengan PID {pid} telah dihentikan.')
    except ProcessLookupError:
        runCron.updateCronStatusById(cron_id, 6, "")
        print(
            f'Tidak dapat menemukan proses dengan PID {pid}. Mungkin proses sudah berakhir.')
    except Exception as e:
        print(f'Error: {e}')

    print(f'PID dari proses PHP: {pid}')


def process_data(data):
    if (data['status'] == 2):
        startCron(data)
    elif (data['status'] == 5):
        stopCron(data)
    print(f'PID dari proses PHP')


while True:
    try:
        cronData = runCron.getCron()
        logger.info(f"Menjalankan Cron sebanyak : {len(cronData)}")
        print(f"Menjalankan Cron sebanyak : {len(cronData)}")
        with multiprocessing.Pool() as pool:
            pool.map(process_data, cronData)

        time.sleep(10)

    except Exception as e:
        logger.error(f"An error occurred in the main loop: {e}")
        print(f"An error occurred in the main loop: {e}")
