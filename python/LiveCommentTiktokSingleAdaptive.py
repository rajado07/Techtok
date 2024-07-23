import random
import subprocess
import time
import datetime
import re
import traceback
from appium import webdriver
from appium.webdriver.common.touch_action import TouchAction
from selenium.common.exceptions import NoSuchElementException
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from appium.webdriver.common.mobileby import MobileBy
from helper import logger
from model import TaskLivestreaming as livestream
from model import Device as deviceModel

logger = logger.create_logger('log/live.log', 'live_logger')

def runTask(device, data):
    try:
        device_id = device['id']
        device_udid = device['serial_number']
        device_name = device['no_hp']
        appium_port = device['server_port']
        system_port = device['system_port']
        groupId = data['devices_group']
        taskId = data['id']
        link = data['links']
        comments = data['comments']

        # logger.info(f"Single Profile Adaptive {comments}")

        logger.info(f"Single Profile Adaptive : {device_name}, Link : {link}, Comment Count : {len(comments)}")

        sesuai_jadwal = False
        start_hour = 4

        current_time = datetime.datetime.now().time()
        start_time = datetime.time(start_hour, 0)

        if current_time >= start_time:
            sesuai_jadwal = True
            logger.info(f"{device_name} - Masuk Jadwal Running")
        else:
            logger.info(f"{device_name} - Belum Jadwal Running")
            time.sleep(300)

        
        if sesuai_jadwal:
            deviceModel.updateDeviceStatusById(device_id,2) 
            desired_caps = {
                "platformName": "Android",
                "deviceName": device_name,
                "udid": device_udid,
                "appPackage": "net.fast_notepad_notes_app.fastnotepad",
                "appActivity": "net.fast_notepad_notes_app.fastnotepad.MainActivity",
                "systemPort": system_port,
                "newCommandTimeout": 300
            }

        
            driver = webdriver.Remote(f"http://localhost:{appium_port}/wd/hub", desired_caps)
            wait = WebDriverWait(driver, 30)
            wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/fab'))).click()
            wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).click()
            wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).send_keys(link)
            wait.until(EC.element_to_be_clickable((MobileBy.XPATH, '//android.widget.ImageButton[@content-desc="Navigate up"]'))).click()
            wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/text1'))).click()
            time.sleep(3)
            TouchAction(driver).tap(None, 380, 330,1).perform()  # CLICK LINK URL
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
            
            text_comment_ditemukan = True

            element = driver.find_element(MobileBy.XPATH, "//android.view.ViewGroup[contains(@content-desc, 'views')]")
            content_desc = element.get_attribute("content-desc")
            jumlahViews = re.search(r'\d+', content_desc).group()
            delay = 1
            perulangan = 1

            try:
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("Add")').click()
                livestream.updateTaskLsCommentsLiveStatusById(taskId,1)
            except NoSuchElementException:
                logger.info(f"{device_name} - Element Add comment tidak ditemukan, Kemungkinan Besar Sedang Tidak Live")
                text_comment_ditemukan = False
                livestream.updateTaskLsCommentsLiveStatusById(taskId,0)
                pass
            
            element = driver.find_element(MobileBy.XPATH, "//android.view.ViewGroup[contains(@content-desc, 'views')]")
            content_desc = element.get_attribute("content-desc")
            jumlahViews = re.search(r'\d+', content_desc).group()
            delay = 1
            perulangan = 1

            # Menghitung delay dan Perulangan berdasarkan jumlah views
            if int(jumlahViews) < 500:
                delay = 300 
                perulangan = 1
                logger.info(f"Jumlah Views: {jumlahViews} , Delay: {delay} , Perulangan : {perulangan}")
            elif jumlahViews < 1000:
                delay = 240  
                perulangan = 1
                logger.info(f"Jumlah Views: {jumlahViews} , Delay: {delay} , Perulangan : {perulangan}")
            elif jumlahViews < 1500:
                delay = 180  
                perulangan = 1
                logger.info(f"Jumlah Views: {jumlahViews} , Delay: {delay} , Perulangan : {perulangan}")
            elif jumlahViews < 2000:
                delay = 120  
                perulangan = 1
                logger.info(f"Jumlah Views: {jumlahViews} , Delay: {delay} , Perulangan : {perulangan}")
            elif jumlahViews < 2500:
                delay = 60   
                perulangan = 3
                logger.info(f"Jumlah Views: {jumlahViews} , Delay: {delay} , Perulangan : {perulangan}")
            elif jumlahViews < 3000:
                delay = 30  
                perulangan = 3
                logger.info(f"Jumlah Views: {jumlahViews} , Delay: {delay} , Perulangan : {perulangan}")
            elif jumlahViews < 5000:
                delay = 15  
                perulangan = 5
                logger.info(f"Jumlah Views: {jumlahViews} , Delay: {delay} , Perulangan : {perulangan}")
            elif jumlahViews < 10000:
                delay = 5  
                perulangan = 10
                logger.info(f"Jumlah Views: {jumlahViews} , Delay: {delay} , Perulangan : {perulangan}")
            else:
                delay = 1   
                perulangan = 10
                logger.info(f"Jumlah Views: {jumlahViews} , Delay: {delay} , Perulangan : {perulangan}")

            for _ in range(perulangan):
                random_comment = random.choice(comments)
                comment_set = random_comment['comment']

                if text_comment_ditemukan:
                    subprocess.run(["adb", "-s", device_udid, "shell","input", "tap", str(524), str(2277)])
                    time.sleep(1)

                    element = driver.find_element(MobileBy.CLASS_NAME, 'android.widget.EditText')
                    element.set_text(comment_set)

                    time.sleep(1)

                    subprocess.run(["adb", "-s", device_udid,"shell", "input", "keyevent", "66"])
                    logger.info(f"{device_name} - Berhasil memberikan Komentar : {comment_set}")

                    time.sleep(delay)
                    
                    latestTaskStatus = livestream.getTaskLsCommentsById(taskId)
                    if int(latestTaskStatus['status']) == 4 or int(latestTaskStatus['status']) == 5:
                        break

            subprocess.run(["adb", "-s", device_udid, "shell", "am","force-stop", "com.ss.android.ugc.trill"])
            subprocess.run(["adb", "-s", device_udid, "shell", "am","force-stop", "net.fast_notepad_notes_app.fastnotepad"])
            driver.quit()

        latestTaskStatus = livestream.getTaskLsCommentsById(taskId)
        if int(latestTaskStatus['status']) == 4 or int(latestTaskStatus['status']) == 5:
            deviceModel.updateDeviceStatusById(device_id,3) 
            checkAllDeviceIsStop = deviceModel.checkDeviceByGroupAndStatus(groupId,[3,4])
            if checkAllDeviceIsStop:
                livestream.updateTaskLsCommentsStatusById(taskId, 5)
                livestream.updateTaskLsCommentsLiveStatusById(taskId,0)
                logger.info(f"{taskId} -Task Dihentikan Akhir Script")

    except Exception as e:
        deviceModel.updateDeviceStatusById(device_id,4)
        livestream.updateTaskLsCommentsLiveStatusById(taskId,2)

        tb = traceback.extract_tb(e.__traceback__)
        error_info = tb[0]  
        error_file = error_info.filename
        error_line = error_info.lineno
        output_eror = (f"{device_name} - Terjadi kesalahan pada file '{error_file}', baris ke-{error_line}")
        logger.info(output_eror)

        latestTaskStatus = livestream.getTaskLsCommentsById(taskId)
        if int(latestTaskStatus['status']) == 4 or int(latestTaskStatus['status']) == 5:
            deviceModel.updateDeviceStatusById(device_id,3) 
            checkAllDeviceIsStop = deviceModel.checkDeviceByGroupAndStatus(groupId,[3,4])
            if checkAllDeviceIsStop:
                livestream.updateTaskLsCommentsStatusById(taskId, 5)
                livestream.updateTaskLsCommentsLiveStatusById(taskId,0)
                logger.info(f"{taskId} -Task Dihentikan Exception Script")

        logger.info(f"{device_name} - Terjadi Kesalahan : {e}")
        subprocess.run(["adb", "-s", device_udid, "shell", "am","force-stop", "com.ss.android.ugc.trill"])
        subprocess.run(["adb", "-s", device_udid, "shell", "am","force-stop", "net.fast_notepad_notes_app.fastnotepad"])
        if driver is not None:
            driver.quit()
        
        time.sleep(5)
