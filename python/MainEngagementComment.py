from multiprocessing import Process, Queue, Lock
from queue import Empty
from helper import logger
from model import TaskEngagement as eg
from model import Device as deviceModel
import EngagementCommentTiktok as egct
import EngagementCommentInstagram as egci
import time
import signal
import random

logger = logger.create_logger('log/eg_comment.log', 'eg_comment_logger')


class CustomCancelledError(Exception):
    pass


class MainLiveComment:
    def __init__(self):
        self.terminate_flag = False
        self.processes = []
        self.device_group_queues = {}
        self.group_locks = {}
        self.device_group_tasks_in_progress = {}
        signal.signal(signal.SIGINT, self.keyboard_interrupt_handler)

    def keyboard_interrupt_handler(self, signum, frame):
        logger.info("\nKeyboardInterrupt (Ctrl+C) detected. Shutting down...")
        self.terminate_flag = True

    @staticmethod
    def split_array(data, num_parts):
        length = len(data)
        part_size = length // num_parts
        remainder = length % num_parts
        result = [data[i * part_size + min(i, remainder):(
            i + 1) * part_size + min(i + 1, remainder)] for i in range(num_parts)]
        return result

    def process_device(self, device, task, comments):
        device_no = device['no_hp']
        logger.info(f"Menjalankan program {device_no} (Item {task['id']})...")
        try:
            if not device.get('total_profile'):
                return
            self.process_comments(device, task, comments)
        except CustomCancelledError:
            logger.info(f"Task for device {device['id']} canceled.")
        except Exception as e:
            logger.info(f"Exception: {e}")

    def process_comments(self, device, task, comments):
        random_profiles = random.sample(
            range(1, device['total_profile'] + 1), device['total_profile'])
        max_iterations = min(len(comments), len(random_profiles))

        for i in range(max_iterations):
            if self.should_terminate_task(task):
                break
            self.process_single_comment(
                device, task, comments[i], random_profiles[i])
            if self.terminate_flag:
                break
            time.sleep(10)

        device_group_id = task['devices_group']
        self.device_group_tasks_in_progress[device_group_id] -= 1
        if self.device_group_tasks_in_progress[device_group_id] == 0:
            self.update_task_status(task)

    def should_terminate_task(self, task):
        task_data = eg.getTaskEgCommentById(task['id'])
        if int(task_data['status']) in [4, 5]:
            eg.updateTaskEgCommentStatusById(task['id'], 5)
            return True
        return False

    def update_task_status(self, task):
        task_data = eg.getTaskEgCommentById(task['id'])
        if int(task_data['status']) in [4, 5]:
            eg.updateTaskEgCommentStatusById(task['id'], 5)
        else:
            eg.updateTaskEgCommentStatusById(task['id'], 6)
        logger.info(f"Task {task['id']} status updated to completed.")

    def process_single_comment(self, device, task, comment, profile):
        task_data = eg.getTaskEgCommentById(task['id'])
        channel = task_data['channel']
        task['random_comment'] = comment['comment']
        task['profile'] = profile

        if channel == "instagram":
            egci.runTask(device, task)
        elif channel == "tiktok":
            egct.runTask(device, task)
        else:
            logger.info(f"{device['no_hp']} - Channel NULL")

    def check_device_status(self, task):
        check_all_device_is_stop = deviceModel.checkDeviceByGroupAndStatus(
            int(task['devices_group']), [3, 4])
        if check_all_device_is_stop:
            eg.updateTaskEgCommentStatusById(task['id'], 5)
            return True
        return False

    def process_task(self, device_group_id, lock):
        while not self.terminate_flag:
            try:
                task_queue = self.device_group_queues[device_group_id]
                task = task_queue.get(timeout=1)
                if task is None:
                    break

                with lock:
                    eg.updateTaskEgCommentStatusById(task['id'], 3)
                    device_group_id = task['devices_group']
                    cat_comment_id = task['cat_cmnt_id']
                    devices = deviceModel.getDeviceByGroupId(device_group_id)
                    comments = eg.getListCommentsNotUsedByCategoryId(
                        cat_comment_id)
                    limit_comment = int(task['limit_cmt'])

                    if len(comments) > limit_comment:
                        comments = random.sample(comments, limit_comment)

                    device_total = len(devices)
                    logger.info(
                        f"Device Total : {device_total}, Comment Total : {len(comments)}")
                    divided_comments = self.split_array(comments, device_total)
                    self.device_group_tasks_in_progress[device_group_id] = 0
                    for device, device_comments in zip(devices, divided_comments):
                        self.device_group_tasks_in_progress[device_group_id] += 1
                        process_dev = Process(target=self.process_device,
                                              args=(device, task, device_comments))
                        process_dev.start()
                        self.processes.append(process_dev)

            except Empty:
                continue
            except Exception as e:
                logger.error(f"Error processing task: {e}")
            finally:
                for process_dev in self.processes:
                    process_dev.join()

    def distribute_tasks(self):
        tasks = eg.getTaskEgCommentByStatus(2)
        for task in tasks:
            device_group_id = task['devices_group']
            if self.check_device_status(task):
                logger.info(f"{task['id']} -Task Dihentikan Awal Main")
                break

            if device_group_id not in self.device_group_queues:
                self.device_group_queues[device_group_id] = Queue()
                if device_group_id not in self.group_locks:
                    self.group_locks[device_group_id] = Lock()

                lock = self.group_locks[device_group_id]
                process_group = Process(
                    target=self.process_task, args=(device_group_id, lock))
                process_group.start()
                logger.info(
                    f"Started process for device group {device_group_id}")

            self.device_group_queues[device_group_id].put(task)
            time.sleep(5)

    def run(self):
        while not self.terminate_flag:
            self.distribute_tasks()
            time.sleep(5)


if __name__ == "__main__":
    live_comment_manager = MainLiveComment()
    try:
        live_comment_manager.run()
    finally:
        live_comment_manager.terminate_flag = True
        for queue in live_comment_manager.device_group_queues.values():
            queue.put(None)
