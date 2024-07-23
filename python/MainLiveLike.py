from model import TaskLivestreaming as lsLikes
from model import Device as deviceModel
from multiprocessing import Process, current_process
from helper import logger
import LiveLikeShopee as lls
import LiveLikeTiktok as llt
import signal
import time

logger = logger.create_logger('log/live_like.log', 'live_like_logger')


class CustomCancelledError(Exception):
    pass


class MainLiveComment:
    def __init__(self):
        self.terminate_flag = False
        self.processes = []
        signal.signal(signal.SIGINT, self.keyboard_interrupt_handler)

    def keyboard_interrupt_handler(self, signum, frame):
        logger.info("\nKeyboardInterrupt (Ctrl+C) detected. Canceling tasks...")
        self.terminate_flag = True
        for process in self.processes:
            process.terminate()

    def process_single_profile(self, device, task):
        while True:
            taskId = task['id']
            deviceNo = device['no_hp']
            deviceId = device['id']
            taskData = lsLikes.getTaskLsLikesById(task['id'])
            if int(taskData['status']) == 4 or int(taskData['status']) == 5:
                checkAllDeviceIsStop = deviceModel.checkDeviceByGroupAndStatus(int(taskData['devices_group']),[3,4])
                if checkAllDeviceIsStop:
                    lsLikes.updateTaskLsCommentsStatusById(taskId, 5)
                    logger.info(f"{taskId} -Task Dihentikan Awal Main") 
                break
            logger.info(f"Menjalankan program {deviceNo}  (Item {taskId})...")
            try:
                channel = task['channel']

                if channel == "shopee":
                    lls.runTask(device, task)
                elif channel == "tiktok":
                    llt.runTask(device, task)
                else:
                    logger.info(f"{deviceNo} - Channel NULL")
                if self.terminate_flag:
                    break
                time.sleep(2)
            except CustomCancelledError:
                logger.info(f"Task for device {device['id']} canceled.")
            except Exception as output_eror:
                lsLikes.updateTaskLsLikesMessageById(taskId,output_eror)
                taskData = lsLikes.getTaskLsLikesById(taskId) 

                if int(taskData['status']) == 4 or int(taskData['status']) == 5:
                    deviceModel.updateDeviceStatusById(deviceId,3)
                    checkAllDeviceIsStop = deviceModel.checkDeviceByGroupAndStatus(int(taskData['devices_group']),[3,4])
                    if checkAllDeviceIsStop:
                        lsLikes.updateTaskLsLikesStatusById(taskId, 5)
                        logger.info(f"{taskId} -Task Dihentikan Exception Main")
                time.sleep(5)

    def process_task(self, task):

        logger.info("Processing Task Data...")
        deviceGroupid = task['devices_group']
        devices = deviceModel.getDeviceByGroupId(deviceGroupid)
        for device in devices:
            process = Process(target=self.process_single_profile, args=(device, task))
            process.start()
            self.processes.append(process)

    def run(self):
        while not self.terminate_flag:
            logger.info("Checking new tasks...")
            task_data = lsLikes.getListLikesByStatus(2)
            if task_data:
                for task in task_data:
                    self.process_task(task)
                    lsLikes.updateTaskLsLikesStatusById(task['id'], 3)
            time.sleep(5)

    def close_processes(self):
        for process in self.processes:
            process.join()


if __name__ == "__main__":
    manager = MainLiveComment()
    try:
        manager.run()
    finally:
        manager.close_processes()
