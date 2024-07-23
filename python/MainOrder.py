import multiprocessing
import time
import OrderTiktok
import OrderShopee
from model import Device as devices
from model import TaskOrder as taskOrder
from helper import logger

logger = logger.create_logger('log/order.log', 'order_logger')


def switch_app(item):
    if item['app_type'] == 'tiktok':
        return OrderTiktok.runOrder(item)
    elif item['app_type'] == 'shopee':
        return OrderShopee.runOrder(item)
    elif item['app_type'] == 'tokopedia':
        return 'Aksi 3'
    else:
        return {"status": 5, "message": "App type NULL"}


def process_data(deviceData):
    orderDatas = taskOrder.getOrderByStatusAndDeviceId(2, deviceData['id'])
    logger.info(orderDatas)
    for item in orderDatas:
        try_count = 0
        success = False
        taskId = item['order_id']
        deviceNo = item['no_hp']
        deviceUdid = item['udid']

        taskOrder.updateOrderStatusById(
            taskId, 3)
        logger.info(
            f"Menjalankan program {deviceNo}  (Item {taskId})...")
        while try_count < 2 and not success:
            try:
                item['products'] = taskOrder.getProductByOrderId(
                    item['order_id'])

                response = switch_app(item)
                if (response['status'] == 11):
                    taskOrder.updateOrderDataById(
                        taskId, response)
                    success = True
                else:
                    taskOrder.updateOrderStatusById(
                        taskId, 3, f"Gagal 1x : {response['message']}")
                    logger.error(
                        f"Item {taskId} - Gagal. Akan diulangi...")
                    try_count += 1
            # except KeyboardInterrupt as e:
            #     taskOrder.updateOrderStatusById(
            #         taskId, 5, f"Di Cancel dari Keyboard...")
            #     logger.info(f"{taskId} - Di Cancel dari Keyboard...")
            #     taskOrder.quit_driver(deviceUdid)

            except Exception as e:
                taskOrder.updateOrderStatusById(
                    taskId, 2, f'Error occurred during data order: {str(e)}')
                logger.error(f'Error occurred during data order: {str(e)}')
                success = True

            if try_count == 2 and not success:
                taskOrder.updateOrderStatusById(
                    taskId, 5, f"Gagal 2x : {response['message']}")
                logger.error(
                    f"Item {taskId} - selesai dengan status Error setelah 2 kali percobaan")


while True:
    try:
        deviceData = devices.getDeviceByType('order')
        logger.info(f"Menjalankan Device sebanyak : {len(deviceData)}")
        with multiprocessing.Pool() as pool:
            pool.map(process_data, deviceData)

        time.sleep(1)

    except Exception as e:
        logger.error(f"An error occurred in the main loop: {e}")
