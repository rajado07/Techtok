
import subprocess
import time
import traceback
import datetime
from appium import webdriver
from appium.webdriver.common.touch_action import TouchAction
from selenium.common.exceptions import NoSuchElementException
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from appium.webdriver.common.mobileby import MobileBy
from selenium.common.exceptions import TimeoutException
from helper import logger
from model import TaskLivestreaming as livestream
from model import Device as deviceModel



logger = logger.create_logger('log/live.log', 'live_logger')

def scroll_and_click_text(target_element_text, driver, device_name):
    element_found = False
    while not element_found:
        try:
            time.sleep(2)
            target_element = driver.find_element(
                MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("{}")'.format(target_element_text))
            target_element.click()
            element_found = True
        except Exception as e:
            logger.info(f"{device_name} - Element not found, scrolling...")
            driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,
                                'new UiScrollable(new UiSelector().scrollable(true)).scrollIntoView(new UiSelector().textContains("{}"));'.format(target_element_text))

def runTask(device, data):
    try:
        device_id = device['id']
        device_udid = device['serial_number']
        device_name = device['no_hp']
        appium_port = device['server_port']
        system_port = device['system_port']
        groupId = data['devices_group']
        taskId = data['id']
        profile = data['profile']
        link = data['links']
        speed = data['speed']
        random_comment = data['random_comment']

        logger.info(f"Link : {link}, No.HP : {device_name}, Profile : {profile}, Speed : {speed}, Comment : {random_comment}")

        sesuai_jadwal = False
        start_hour = 4

        current_time = datetime.datetime.now().time()
        start_time = datetime.time(start_hour, 0)

        if current_time >= start_time:
            sesuai_jadwal = True
            logger.info(f"{device_name} - Masuk Jadwal Running")
        else:
            logger.info(f"{device_name} - Belum Jadwal Running")
            logger.info(f"{device_name} - Cek Ulang Dalam 5 Menit")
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
            driver = webdriver.Remote(f'http://127.0.0.1:{appium_port}/wd/hub', desired_caps)
            wait = WebDriverWait(driver, 30)
            logger.info(f"{device_name} - Task Berjalan...")

            subprocess.run(["adb", "-s", device_udid, "shell","input", "keyevent", "3"])  # Home
            # subprocess.run(["adb", "-s", device_udid, "shell", "am","force-stop", "com.shopee.id"])  # Memastikan Close App Shopee
            # logger.info(f"{device_name} - Close App Shopee")

            # PILIH PROFILE
            logger.info(f"{device_name} - Memilih Profile {profile} ")
            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("XBackup")'))).click()
            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Tambah Slot")'))).click()
            time.sleep(5)
            scroll_and_click_text(profile, driver, device_name)
            logger.info(f"{device_name} - Berhasil Menggunakan Slot Profile {profile} ")
            time.sleep(5)

            subprocess.run(["adb", "-s", device_udid, "shell","input", "keyevent", "3"])  # Home

            # BUKA LINK GOOGLE DRIVE VIA FASTNOTEPAD
            logger.info(f"{device_name} - Membuka Link Live...")
            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Fast Notepad")'))).click()
            wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/fab'))).click()
            wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).click()
            wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).send_keys(link)
            wait.until(EC.element_to_be_clickable((MobileBy.XPATH, '//android.widget.ImageButton[@content-desc="Navigate up"]'))).click()
            wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/text1'))).click()

            time.sleep(3)
            TouchAction(driver).tap(None, 89, 297, 1).perform()  # CLICK LINK URL
            time.sleep(10)

            logger.info(f"{device_name} - Pengecekan Apakah Sedang Live Atau Tidak....")
            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Posting")')))

            live = False
            try:
                wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("LIVE")'))).click()
                logger.info(f"{device_name} - Live Sedang Berlangsung")
                livestream.updateTaskLsCommentsLiveStatusById(taskId,1)
                live = True

            except TimeoutException:
                logger.info(f"{device_name} - Sedang Tidak Live")
                # subprocess.run(["adb", "-s", device_udid, "shell", "am","force-stop", "com.shopee.id"])  # Terminate App Shopee
                subprocess.run(["adb", "-s", device_udid, "shell", "am","force-stop", "net.fast_notepad_notes_app.fastnotepad"])
                subprocess.run(["adb", "-s", device_udid, "shell","am", "force-stop", "com.termux"])
                livestream.updateTaskLsCommentsLiveStatusById(taskId,0)
                
            time.sleep(10)

            # Memberikan Komentar
            if live:
                wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Beri Komentar")'))).click()
                time.sleep(5)
                element = wait.until(EC.presence_of_element_located((MobileBy.CLASS_NAME, 'android.widget.EditText')))
                # Kirim teks ke elemen EditText
                element.send_keys(random_comment)
                time.sleep(5)
                TouchAction(driver).tap(None, 1013, 1496,1).perform()  # Post Komentar
                logger.info(f"{device_name} - Berhasil Memberikan Komentar : {random_comment}")
                time.sleep(5)

            # #Share
            # for i in range(3):
            #     TouchAction(driver).tap(None, 839, 2264, 1).perform()  # Share
            #     wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Salin Tautan")'))).click()
            #     time.sleep(3)

            # Like
            for i in range(10):
                TouchAction(driver).tap(None, 987, 2268, 1).perform()  # Like

            time.sleep(int(speed))

            logger.info(f"{device_name} - Cycle Live Sukses")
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

        latestTaskStatus = livestream.getTaskLsCommentsById(taskId)
        if int(latestTaskStatus['status']) == 4 or int(latestTaskStatus['status']) == 5:
            deviceModel.updateDeviceStatusById(device_id,3) 
            checkAllDeviceIsStop = deviceModel.checkDeviceByGroupAndStatus(groupId,[3,4])
            if checkAllDeviceIsStop:
                livestream.updateTaskLsCommentsStatusById(taskId, 5)
                livestream.updateTaskLsCommentsLiveStatusById(taskId,0)
                logger.info(f"{taskId} -Task Dihentikan Exception Script")
                    
        screenshot_name = f"//opt/lampp/htdocs/tekotok/python/live_stream_log/{device_name}_{profile}.png"
        if driver is not None:
            driver.save_screenshot(screenshot_name)
        tb = traceback.extract_tb(e.__traceback__)
        error_info = tb[0]  
        error_file = error_info.filename
        error_line = error_info.lineno
        output_eror = (f"{device_name} - Terjadi kesalahan pada file '{error_file}', baris ke-{error_line} - Screenshot tersimpan di: {screenshot_name}")
        livestream.updateTaskLsCommentsMessageById(taskId,output_eror)
        logger.info(output_eror)
        subprocess.run(["adb", "-s", device_udid, "shell", "am","force-stop", "com.shopee.id"])  # Terminate App Shopee
        subprocess.run(["adb", "-s", device_udid, "shell", "am","force-stop", "net.fast_notepad_notes_app.fastnotepad"])
        subprocess.run(["adb", "-s", device_udid, "shell","am", "force-stop", "com.termux"])
        if driver is not None:
            driver.quit()