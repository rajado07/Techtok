from model import TaskLivestreaming as livestream
from model import Device as deviceModel
from multiprocessing import Process, current_process
from helper import logger
import LiveCommentShopee as lcs
import LiveCommentTiktok as lct
import LiveCommentTiktokSingle as lcts
import LiveCommentTiktokSingleAdaptive as lctsa
import signal
import time
import random


logger = logger.create_logger('log/live.log', 'live_logger')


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

    def set_comment_used(self, taskId, catCommentId):
        data = {
            'task_id': taskId,
            'comment_id': catCommentId
        }
        return livestream.setCommentUsed(data)

    def get_random_comment(self, catCommentId, taskId):
        comments = livestream.getListCommentsById(
            taskId, catCommentId)
        if not comments:
            livestream.deleteCommentUsedByTaskId(taskId)
            comments = livestream.getListCommentsByCategoryId(catCommentId)

        randomComment = random.choice(comments)
        self.set_comment_used(taskId, randomComment['id'])

        return randomComment['comment']

    def process_multi_profile(self, device, task):
        while True:
            taskId = task['id']
            deviceNo = device['no_hp']
            taskData = livestream.getTaskLsCommentsById(taskId)
            logger.info(f"Menjalankan program {deviceNo}  (Item {taskId})...")
            if int(taskData['status']) == 4 or int(taskData['status']) == 5:
                checkAllDeviceIsStop = deviceModel.checkDeviceByGroupAndStatus(int(taskData['devices_group']),[3,4])
                if checkAllDeviceIsStop:
                    livestream.updateTaskLsCommentsStatusById(taskId, 5)
                    livestream.updateTaskLsCommentsLiveStatusById(taskId,0)
                    logger.info(f"{taskId} -Task Dihentikan Awal Main") 
                break
            try:
                profiles = device['total_profile']
                if profiles:
                    for profile in range(1, profiles + 1):
                        taskData = livestream.getTaskLsCommentsById(taskId)
                        channel = taskData['channel']
                        if int(taskData['status']) == 4 or int(taskData['status']) == 5:
                            logger.info(f"{taskId} -Task Dihentikan Ditengah For")
                            break
                        catCommentId = taskData['cat_cmnt_id']
                        taskData['random_comment'] = self.get_random_comment(
                            catCommentId, taskId)
                        taskData['profile'] = profile
                        if channel == "shopee":
                            lcs.runTask(device, taskData)
                        elif channel == "tiktok":
                            lct.runTask(device, taskData)
                        else:
                            logger.info(
                                f"{deviceNo} - Channel NULL")

                        if self.terminate_flag:
                            break
                time.sleep(2)
            except CustomCancelledError:
                logger.info(f"Task for device {device['id']} canceled.")
            except Exception as output_eror:
                livestream.updateTaskLsCommentsMessageById(taskId,output_eror)
                livestream.updateTaskLsCommentsLiveStatusById(taskId,3)
                taskData = livestream.getTaskLsCommentsById(taskId) 
                if int(taskData['status']) == 4 or int(taskData['status']) == 5:
                    checkAllDeviceIsStop = deviceModel.checkDeviceByGroupAndStatus(int(taskData['devices_group']),[3,4])
                    if checkAllDeviceIsStop:
                        livestream.updateTaskLsCommentsStatusById(taskId, 5)
                        livestream.updateTaskLsCommentsLiveStatusById(taskId,0)
                        logger.info(f"{taskId} -Task Dihentikan Exception Main") 
                        
    def process_single_profile(self, device, task):
        while True:
            taskId = task['id']
            deviceNo = device['no_hp']
            taskData = livestream.getTaskLsCommentsById(taskId)
            channel = taskData['channel']

            if int(taskData['status']) == 4 or int(taskData['status']) == 5:
                checkAllDeviceIsStop = deviceModel.checkDeviceByGroupAndStatus(int(taskData['devices_group']),[3,4])
                if checkAllDeviceIsStop:
                    livestream.updateTaskLsCommentsStatusById(taskId, 5)
                    livestream.updateTaskLsCommentsLiveStatusById(taskId,0)
                    logger.info(f"{taskId} -Task Dihentikan Awal Main") 
                break

            catCommentId = taskData['cat_cmnt_id']
            taskData['comments'] = livestream.getListCommentsByCategoryId(
                catCommentId)

            try:
                profiles = device['total_profile']
                if profiles:
                    for profile in range(1, profiles + 1):
                        taskData['profile'] = profile
                        if channel == "shopee":
                            logger.info(
                                f"Channel belum ada.")
                        elif channel == "tiktok":
                            lcts.runTask(device, taskData)
                            logger.info(
                                f"Jalan single profile  nih Task ID : {taskId}, channel : {channel}")
                        else:
                            logger.info(
                                f"{deviceNo} - Channel NULL")

                        if self.terminate_flag:
                            logger.info(f"{taskId} -Task Dihentikan Ditengah For")
                            break

            except CustomCancelledError:
                logger.info(f"Task for device {device['id']} canceled.")
            except Exception as output_eror:
                livestream.updateTaskLsCommentsMessageById(taskId,output_eror)
                livestream.updateTaskLsCommentsLiveStatusById(taskId,3)
                taskData = livestream.getTaskLsCommentsById(taskId) 
                if int(taskData['status']) == 4 or int(taskData['status']) == 5:
                    checkAllDeviceIsStop = deviceModel.checkDeviceByGroupAndStatus(int(taskData['devices_group']),[3,4])
                    if checkAllDeviceIsStop:
                        livestream.updateTaskLsCommentsStatusById(taskId, 5)
                        livestream.updateTaskLsCommentsLiveStatusById(taskId,0)
                        logger.info(f"{taskId} -Task Dihentikan Exception Main") 
    
    def process_single_profile_adaptive(self, device, task):
        while True:
            taskId = task['id']
            deviceNo = device['no_hp']
            taskData = livestream.getTaskLsCommentsById(taskId)
            channel = taskData['channel']

            if int(taskData['status']) == 4 or int(taskData['status']) == 5:
                checkAllDeviceIsStop = deviceModel.checkDeviceByGroupAndStatus(int(taskData['devices_group']),[3,4])
                if checkAllDeviceIsStop:
                    livestream.updateTaskLsCommentsStatusById(taskId, 5)
                    livestream.updateTaskLsCommentsLiveStatusById(taskId,0)
                    logger.info(f"{taskId} -Task Dihentikan Awal Main") 
                break

            catCommentId = taskData['cat_cmnt_id']
            taskData['comments'] = livestream.getListCommentsByCategoryId(catCommentId)

            try:
                if channel == "shopee":
                    logger.info(
                        f"Channel belum ada.")
                elif channel == "tiktok":
                    lctsa.runTask(device, taskData)
                    logger.info(
                        f"Jalan single profile  nih Task ID : {taskId}, channel : {channel}")
                else:
                    logger.info(
                        f"{deviceNo} - Channel NULL")

                if self.terminate_flag:
                    logger.info(f"{taskId} -Task Dihentikan Ditengah For")
                    break

            except CustomCancelledError:
                logger.info(f"Task for device {device['id']} canceled.")
            except Exception as output_eror:
                livestream.updateTaskLsCommentsMessageById(taskId,output_eror)
                livestream.updateTaskLsCommentsLiveStatusById(taskId,3)
                taskData = livestream.getTaskLsCommentsById(taskId) 
                if int(taskData['status']) == 4 or int(taskData['status']) == 5:
                    checkAllDeviceIsStop = deviceModel.checkDeviceByGroupAndStatus(int(taskData['devices_group']),[3,4])
                    if checkAllDeviceIsStop:
                        livestream.updateTaskLsCommentsStatusById(taskId, 5)
                        livestream.updateTaskLsCommentsLiveStatusById(taskId,0)
                        logger.info(f"{taskId} -Task Dihentikan Exception Main")

    def process_device(self, device, task):
        logger.info(task['profile_type'])
        deviceNo = device['no_hp']
        profile_type = task['profile_type']

        if profile_type == "multi":
            self.process_multi_profile(device, task)
        elif profile_type == "single":
            self.process_single_profile(device, task)
        elif profile_type == "single_adaptive":
            self.process_single_profile_adaptive(device, task)
        else:
            logger.info(
                f"{deviceNo} - Profile Type NULL")

    def process_task(self, task):

        logger.info("Processing Task Data...")
        deviceGroupid = task['devices_group']
        devices = deviceModel.getDeviceByGroupId(deviceGroupid)
        for device in devices:
            process = Process(target=self.process_device, args=(device, task))
            process.start()
            self.processes.append(process)

    def run(self):
        while not self.terminate_flag:
            logger.info("Checking new tasks...")
            task_data = livestream.getTaskLsCommentsByStatus(2)
            if task_data:
                for task in task_data:
                    self.process_task(task)
                    livestream.updateTaskLsCommentsStatusById(task['id'], 3)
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
