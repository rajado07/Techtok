import subprocess
import time
import traceback
import random
import datetime
from appium import webdriver
from appium.webdriver.common.touch_action import TouchAction
from selenium.common.exceptions import NoSuchElementException
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from appium.webdriver.common.mobileby import MobileBy
from selenium.common.exceptions import TimeoutException
from model import TaskLivestreaming as lsLikes
from model import Device as deviceModel
from helper import logger

logger = logger.create_logger('log/live_like.log', 'live_like_logger')

globalLatestStatus = 3
like = 0

def runTask(device, data):
    global like
    global globalLatestStatus
    
    while globalLatestStatus < 4 :
        try:
            deviceId = device['id']
            deviceUdid = device['serial_number']
            systemPort = device['system_port']
            serverPort = device['server_port']
            deviceName = device['no_hp']

            taskId = data['id']
            links = data['links'].split(',')
            groupId = data['devices_group']
            like_count = data['like_count']
            like_speed = data['like_speed']
            
            sesuai_jadwal = False
            start_hour = 4
            current_time = datetime.datetime.now().time()
            start_time = datetime.time(start_hour, 0)

            if current_time >= start_time:
                sesuai_jadwal = True
                logger.info(f"Task Id: {taskId} , Masuk Jadwal Running")
            else:
                logger.info(f"Task Id: {taskId} , Belum Jadwal Running")
                time.sleep(300)
    
            if sesuai_jadwal:
                for link in links:
                    desired_caps = {
                    "platformName": "Android",
                    "deviceName": deviceName,
                    "udid": deviceUdid,
                    "appPackage": "net.fast_notepad_notes_app.fastnotepad",
                    "appActivity": "net.fast_notepad_notes_app.fastnotepad.MainActivity",
                    "systemPort": systemPort,
                    "newCommandTimeout" : 3600
                    }

                    deviceModel.updateDeviceStatusById(deviceId,2)

                    driver = webdriver.Remote(f"http://localhost:{serverPort}/wd/hub", desired_caps)
                    wait = WebDriverWait(driver, 30)

                    logger.info(f"{deviceName} - Like Shopee Tertarget : {link}")
                    subprocess.run(["adb", "-s", deviceUdid, "shell", "input", "keyevent", "3"])  # Home

                    # BUKA LINK GOOGLE DRIVE VIA FASTNOTEPAD
                    logger.info(f"{deviceName} - Membuka Link Live...")
                    wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Fast Notepad")'))).click()
                    wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/fab'))).click()
                    wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).click()
                    wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).send_keys(link)
                    wait.until(EC.element_to_be_clickable((MobileBy.XPATH, '//android.widget.ImageButton[@content-desc="Navigate up"]'))).click()
                    wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/text1'))).click()

                    time.sleep(3)
                    TouchAction(driver).tap(None, 89, 297, 1).perform()  # CLICK LINK URL
                    time.sleep(10)

                    logger.info(f"{deviceName} - Pengecekan Apakah Sedang Live Atau Tidak....")
                    # MENCOBA MENGHILANGKAN KEMUNGKINAN POP UP YANG MUNCUL KETIKA PERTAMA KALI APPS DI BUKA

                    wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Posting")'))) 

                    live = False
                    try:
                        wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("LIVE")'))).click()
                        logger.info(f"{deviceName} - Live Sedang Berlangsung")
                        live = True
                    except TimeoutException:
                        logger.info(f"{deviceName} - Sedang Tidak Live")
                        pass
                        
                    time.sleep(10)
                    
                    if live:
                        for i in range(500):
                            try:
                                for b in range(10):
                                    TouchAction(driver).tap(None, 987, 2268, 1).perform()  # Tap Like 
                                    like += 1 
                                    logger.info(f"{deviceName} - {link} - Sukses Memberikan Like {like}")
                                    time.sleep(1.5)
                            except NoSuchElementException:
                                live = False
                                pass

                            checkStatus = lsLikes.getTaskLsLikesById(taskId)
                            globalLatestStatus = int(checkStatus['status']) 
                            if globalLatestStatus >= 4:
                                break

                        # if globalLatestStatus >= 4:
                        #     break
                            
                    driver.quit()

                    if globalLatestStatus >= 4:
                        break
                            
            checkStatus = lsLikes.getTaskLsLikesById(taskId)
            globalLatestStatus = int(checkStatus['status']) 
            
            if globalLatestStatus == 4 or globalLatestStatus == 5:
                deviceModel.updateDeviceStatusById(deviceId,3) 
                checkAllDeviceIsStop = deviceModel.checkDeviceByGroupAndStatus(groupId,[3,4])
                if checkAllDeviceIsStop:
                    lsLikes.updateTaskLsLikesStatusById(taskId, 5)
                    logger.info(f"{taskId} - Task Dihentikan Akhir Script")
            else:
                logger.info(f"task ID : {taskId}, Device : {deviceName} - Cycle Like Live Sukses, Melanjutkan..")

        except Exception as e :
            deviceModel.updateDeviceStatusById(deviceId,4)

            tb = traceback.extract_tb(e.__traceback__)
            error_info = tb[0]  # Mengambil informasi dari frame pertama
            error_file = error_info.filename
            error_line = error_info.lineno
            logger.info(f"{deviceName} - Terjadi kesalahan pada file '{error_file}', baris ke-{error_line}")

            if driver is not None:
                subprocess.run(["adb", "-s", deviceUdid, "shell", "am", "force-stop", "net.fast_notepad_notes_app.fastnotepad"]) #Terminate App FastNotepad
                subprocess.run(["adb", "-s", deviceUdid, "shell", "am", "force-stop", "com.shopee.id"])  # Memastikan Close App Shopee
                subprocess.run(["adb", "-s", deviceUdid, "shell", "input", "keyevent", "3"])  # Home
                driver.quit()
                
            checkStatus = lsLikes.getTaskLsLikesById(taskId)
            globalLatestStatus = int(checkStatus['status']) 

            if globalLatestStatus == 4 or globalLatestStatus == 5:
                deviceModel.updateDeviceStatusById(deviceId,3) 
                checkAllDeviceIsStop = deviceModel.checkDeviceByGroupAndStatus(groupId,[3,4])
                if checkAllDeviceIsStop:
                    lsLikes.updateTaskLsLikesStatusById(taskId, 5)
                    logger.info(f"{taskId} - Task Dihentikan di Exception Script")
            else:
                logger.info(f"task ID : {taskId}, Device : {deviceName} - Live View Shopee Exception, Memulai Ulang..")
                continue
