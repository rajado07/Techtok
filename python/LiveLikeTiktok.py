import subprocess
import time
import datetime
import traceback
import random
from appium import webdriver
from appium.webdriver.common.touch_action import TouchAction
from selenium.common.exceptions import NoSuchElementException
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from appium.webdriver.common.mobileby import MobileBy
from model import TaskLivestreaming as lsLikes
from model import Device as deviceModel
from helper import logger

logger = logger.create_logger('log/live_like.log', 'live_like_logger')

globalLatestStatus = 3
like = 0

def tap_tap_likes(deviceUdid, like_count, start=1, x_range=(500, 700), y_range=(500, 800), delay_range=(0.1, 0.3)):
    logger.info(f"{deviceUdid} - Melakukan Tap Tap Likes Sebanyak :{like_count}")
    for i in range(start, like_count):
        x = random.randint(*x_range)
        y = random.randint(*y_range)
        subprocess.run(["adb", "-s", deviceUdid, "shell", "input", "tap", str(x), str(y)])
        delay = random.uniform(*delay_range)
        time.sleep(delay)

def perform_shares(driver,deviceName,wait, start=1, end=3, share_button_coords=(994, 2266), delay=2):
    logger.info(f"{deviceName} - Melakukan Share")
    for i in range(start, end):
        TouchAction(driver).tap(None, *share_button_coords, 1).perform()
        wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Copy link")'))).click()
        time.sleep(delay)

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
            link = data['links']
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

                logger.info(f"{deviceName} - Link Live : {link}")

                subprocess.run(["adb", "-s", deviceUdid, "shell","input", "keyevent", "3"])  # Home
                subprocess.run(["adb", "-s", deviceUdid, "shell", "am", "force-stop","com.ss.android.ugc.trill"])  # Memastikan Close App Tiktok
                logger.info(f"{deviceName} - Close App Tiktok")

                # BUKA LINK GOOGLE DRIVE VIA FASTNOTEPAD
                wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Fast Notepad")'))).click()
                wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/fab'))).click()
                wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).click()
                wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).send_keys(link)
                wait.until(EC.element_to_be_clickable((MobileBy.XPATH, '//android.widget.ImageButton[@content-desc="Navigate up"]'))).click()
                wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/text1'))).click()

                time.sleep(3)
                TouchAction(driver).tap(None, 89, 297,1).perform()  # CLICK LINK URL
                time.sleep(10)

                try:
                    driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("allow")').click()
                except NoSuchElementException:
                    pass
                try:
                    driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("Not now")').click()
                except NoSuchElementException:
                    pass
                try:
                    driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("Follow your friends")').click()
                    TouchAction(driver).tap(None, 560, 300, 1).perform()
                except NoSuchElementException:
                    pass

                try:
                    driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("Verify to continue")')
                    time.sleep(3)
                    TouchAction(driver).tap(None, 917, 824, 1).perform()
                    time.sleep(5)

                    try:
                        driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("Verify to continue")')
                        time.sleep(3)
                        TouchAction(driver).tap(None, 917, 824, 1).perform()
                    except NoSuchElementException:
                        pass

                except NoSuchElementException:
                    pass

                # wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Shop")'))) # MEMASTIKAN BERADA D HALAMAN LIVE

                start_like = time.time()
                target_time = start_like + (like_speed * 60)  # 30 menit * 60 detik

                while time.time() < target_time:

                    try:
                        driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("Verify to continue")')
                        time.sleep(3)
                        TouchAction(driver).tap(None, 917, 824, 1).perform()
                        time.sleep(5)

                        try:
                            driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("Verify to continue")')
                            time.sleep(3)
                            TouchAction(driver).tap(None, 917, 824, 1).perform()
                        except NoSuchElementException:
                            pass

                    except NoSuchElementException:
                        pass

                    tap_tap_likes(deviceUdid, like_count)

                    checkStatus = lsLikes.getTaskLsLikesById(taskId)
                    globalLatestStatus = int(checkStatus['status']) 
                    if globalLatestStatus >= 4:
                        break

                    time.sleep(5)

                subprocess.run(["adb", "-s", deviceUdid, "shell", "am","force-stop", "com.ss.android.ugc.trill"])
                subprocess.run(["adb", "-s", deviceUdid, "shell", "am","force-stop", "net.fast_notepad_notes_app.fastnotepad"])
                driver.quit()
                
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
                subprocess.run(["adb", "-s", deviceUdid, "shell", "am", "force-stop", "com.ss.android.ugc.trill"])  # Terminate App Tiktok
                subprocess.run(["adb", "-s", deviceUdid, "shell", "am", "force-stop", "net.fast_notepad_notes_app.fastnotepad"]) #Terminate App FastNotepad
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
                logger.info(f"task ID : {taskId}, Device : {deviceName} - Live View Tiktok Exception, Memulai Ulang..")
                continue

