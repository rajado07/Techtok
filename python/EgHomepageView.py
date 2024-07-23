from appium import webdriver
from appium.webdriver.common.mobileby import MobileBy
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.common.exceptions import NoSuchElementException
from selenium.webdriver.support.ui import WebDriverWait
from selenium.common.exceptions import TimeoutException
from appium.webdriver.common.touch_action import TouchAction
import datetime
from helper import logger
from model import TaskEngagement as eg
from model import Device as deviceModel
import random
import time
import subprocess
import traceback


logger = logger.create_logger('log/engagment_views.log', 'engagment_views')

globalLatestStatus = 3
views = 0

def runTask(device, data):
    global views
    global globalLatestStatus
    
    while globalLatestStatus < 5 :
        try:
            taskId = data['id']
            link = data['usernames'].split(',')
            groupId = data['device_group_id']
            views = data['views']
            deviceId = device['id']
            deviceUdid = device['serial_number']
            systemPort = device['system_port']
            serverPort = device['server_port']
            deviceName = device['no_hp']
            randomLink = random.choice(link)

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
                "newCommandTimeout" : 300 
                }

                deviceModel.updateDeviceStatusById(deviceId,3)

                driver = webdriver.Remote(f"http://localhost:{serverPort}/wd/hub", desired_caps)
                wait = WebDriverWait(driver, 15)

                # Buka link Google Drive via FastNotepad
                wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/fab'))).click()
                wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).click()
                wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).send_keys(randomLink)
                wait.until(EC.element_to_be_clickable((MobileBy.XPATH, '//android.widget.ImageButton[@content-desc="Navigate up"]'))).click()
                wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/text1'))).click()
                time.sleep(5)
                TouchAction(driver).tap(None, 89, 297, 1).perform()  # CLICK LINK URL
                time.sleep(10)

                # try:
                #     wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Verify to continue")')))
                #     time.sleep(3)
                #     TouchAction(driver).tap(None, 917, 824, 1).perform()
                # except TimeoutException:
                #     pass

                # try:
                #     driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("allow")').click()
                # except NoSuchElementException:
                #     pass

                # try:
                #     driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("Follow your friends")').click()
                #     TouchAction(driver).tap(None, 560, 300, 1).perform()
                # except NoSuchElementException:
                #     pass

                wait = WebDriverWait(driver, 30)

                xpath = "//*[contains(@class, 'androidx.recyclerview.widget.RecyclerView')]/android.widget.FrameLayout[1]/android.widget.ImageView" # CLICK VIDEO PALING PERTAMA
                elem = wait.until(EC.presence_of_element_located((MobileBy.XPATH, xpath)))
                time.sleep(5)
                elem.click()
                time.sleep(10)

                num_iterations = random.choice([10, 12, 14, 16, 18, 20])

                for _ in range(20):  # Scroll Ke Atas dan Kebawah
                    for _ in range(num_iterations):
                        wait.until(EC.presence_of_element_located((MobileBy.XPATH, '//android.widget.ImageView[@content-desc="Like"]')))
                        views += 1
                        eg.incrementTaskEgViewsCount(taskId)
                        # SLIDE KE ATAS
                        start_x = 400
                        start_y = 1300
                        end_x = 400
                        end_y = 400

                        driver.swipe(start_x, start_y, end_x, end_y, duration=400)

                        logger.info(f"Device: {deviceName}, Views : {views}, Current Time: {current_time} , Link: {randomLink}")

                        time.sleep(10)

                        checkStatus = eg.getTaskEgViewsById(taskId)
                        globalLatestStatus = int(checkStatus['status']) 
                        if globalLatestStatus >= 5:
                            break
                    
                    if globalLatestStatus >= 5:
                        break
                    
                    for _ in range(num_iterations):
                        wait.until(EC.presence_of_element_located((MobileBy.XPATH, '//android.widget.ImageView[@content-desc="Like"]')))
                        views += 1
                        eg.incrementTaskEgViewsCount(taskId)
                        # SLIDE KE BAWAH
                        start_x = 400
                        start_y = 400
                        end_x = 400
                        end_y = 1300

                        driver.swipe(start_x, start_y, end_x, end_y, duration=400)

                        logger.info(f"Device: {deviceName}, Views : {views}, Current Time: {current_time}")

                        time.sleep(10)
                        
                        checkStatus = eg.getTaskEgViewsById(taskId)
                        globalLatestStatus = int(checkStatus['status']) 
                        if globalLatestStatus >= 5:
                            break
                    

                subprocess.run(["adb", "-s", deviceUdid, "shell", "am", "force-stop", "com.ss.android.ugc.trill"])  # Terminate App Tiktok
                subprocess.run(["adb", "-s", deviceUdid, "shell", "am", "force-stop", "net.fast_notepad_notes_app.fastnotepad"]) #Terminate App FastNotepad
                driver.quit()

                checkStatus = eg.getTaskEgViewsById(taskId)
                globalLatestStatus = int(checkStatus['status']) 
                
                if globalLatestStatus == 5 or globalLatestStatus == 6:
                    deviceModel.updateDeviceStatusById(deviceId,6) 
                    checkAllDeviceIsStop = deviceModel.checkDeviceByGroupAndStatus(groupId,[4,5,6])
                    if checkAllDeviceIsStop:
                        eg.updateTaskEgViewsStatusById(taskId, 6)
                        logger.info(f"{taskId} - Task Dihentikan Akhir Script")
                else:
                    logger.info(f"task ID : {taskId}, Device : {deviceName} - Homepage Cycle Selesai, Melanjutkan..")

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
                
            checkStatus = eg.getTaskEgViewsById(taskId)
            globalLatestStatus = int(checkStatus['status']) 

            if globalLatestStatus == 5 or globalLatestStatus == 6:
                deviceModel.updateDeviceStatusById(deviceId,6) 
                checkAllDeviceIsStop = deviceModel.checkDeviceByGroupAndStatus(groupId,[4,5,6])
                if checkAllDeviceIsStop:
                    eg.updateTaskEgViewsStatusById(taskId, 6)
                    logger.info(f"{taskId} - Task Dihentikan Akhir Script")
            else:
                logger.info(f"task ID : {taskId}, Device : {deviceName} - Homepage Exception, Memulai Ulang..")
                continue