import time
import signal
import EgHomepageView as eghpv
import EgTargetedView as egvt
from multiprocessing import Process, current_process
from helper import logger
from model import TaskEngagement as eg
from model import Device as deviceModel


logger = logger.create_logger('log/engagment_views.log', 'engagment_views')

class CustomCancelledError(Exception):
    pass

class MainEgViews:
    def __init__(self):
        self.terminate_flag = False
        self.processes = []
        signal.signal(signal.SIGINT, self.keyboard_interrupt_handler)

    def keyboard_interrupt_handler(self, signum, frame):
        logger.info("\nKeyboardInterrupt (Ctrl+C) detected. Canceling tasks...")
        self.terminate_flag = True
        for process in self.processes:
            process.terminate()
                        
    def process_home_page(self, device, task):
        while True:
            taskId = task['id']
            taskData = eg.getTaskEgViewsById(taskId)

            if int(taskData['status']) == 5 or int(taskData['status']) == 6:
                checkAllDeviceIsStop = deviceModel.checkDeviceByGroupAndStatus(int(taskData['device_group_id']),[4,5,6])
                if checkAllDeviceIsStop:
                    eg.updateTaskEgViewsStatusById(taskId, 6)
                    logger.info(f"{taskId} -Task Dihentikan Awal Main") 
                break

            try:
                eghpv.runTask(device, taskData)
                logger.info(f"Menjalankan Homepage View: {taskId}")
               
            except Exception as output_eror:
                eg.updateTaskEgCommentsMessageById(taskId,output_eror)

                taskData = eg.getTaskEgViewsById(taskId) 
                if int(taskData['status']) == 5 or int(taskData['status']) == 6:
                    checkAllDeviceIsStop = deviceModel.checkDeviceByGroupAndStatus(int(taskData['device_group_id']),[4,5,6])
                    if checkAllDeviceIsStop:
                        eg.updateTaskEgViewsStatusById(taskId, 6)
                        logger.info(f"{taskId} - Task Dihentikan Exception Main")
                        time.sleep(10)
            time.sleep(5)

    def process_targeted(self, device, task):
        while True:
            taskId = task['id']
            taskData = eg.getTaskEgViewsById(taskId)

            if int(taskData['status']) == 5 or int(taskData['status']) == 6:
                checkAllDeviceIsStop = deviceModel.checkDeviceByGroupAndStatus(int(taskData['device_group_id']),[4,5,6])
                if checkAllDeviceIsStop:
                    eg.updateTaskEgViewsStatusById(taskId, 6)
                    logger.info(f"{taskId} -Task Dihentikan Awal Main") 
                break

            try:
                egvt.runTask(device, taskData)
                logger.info(f"Menjalankan Targeted View: {taskId}")
               
            except Exception as output_eror:
                eg.updateTaskEgCommentsMessageById(taskId,output_eror)
                taskData = eg.getTaskEgViewsById(taskId) 
                if int(taskData['status']) == 5 or int(taskData['status']) == 6:
                    checkAllDeviceIsStop = deviceModel.checkDeviceByGroupAndStatus(int(taskData['device_group_id']),[4,5,6])
                    if checkAllDeviceIsStop:
                        eg.updateTaskEgViewsStatusById(taskId, 6)
                        logger.info(f"{taskId} -Task Dihentikan Exception Main")
                        time.sleep(10)
            time.sleep(5)
            
    def process_device(self, device, task):
        logger.info(task['type'])
        deviceNo = device['no_hp']
        type = task['type']

        if type == "home":
            self.process_home_page(device, task)
        elif type == "targeted":
            self.process_targeted(device, task)
        else:
            logger.info(
                f"{deviceNo} - Type NULL")

    def process_task(self, task):
        logger.info("Processing Task Data...")
        deviceGroupid = task['device_group_id']
        devices = deviceModel.getDeviceByGroupId(deviceGroupid)
        for device in devices:
            process = Process(target=self.process_device, args=(device, task))
            process.start()
            self.processes.append(process)

    def run(self):
        while not self.terminate_flag:
            logger.info("Checking new tasks...")
            task_data = eg.getTaskEgViewsByStatus(2)
            if task_data:
                for task in task_data:
                    self.process_task(task)
                    eg.updateTaskEgViewsStatusById(task['id'], 3)
            time.sleep(5)

    def close_processes(self):
        for process in self.processes:
            process.join()


if __name__ == "__main__":
    manager = MainEgViews()
    try:
        manager.run()
    finally:
        manager.close_processes()

