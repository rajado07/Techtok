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
from model import TaskLivestreaming as livestream
from model import Device as deviceModel
from helper import logger

logger = logger.create_logger('log/live.log', 'live_logger')

def scroll_and_click_text(target_element_text,  driver, device_name):
    element_found = False
    while not element_found:
        try:
            time.sleep(2)
            target_element = driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("{}")'.format(target_element_text))
            target_element.click()
            element_found = True
        except Exception as e:
            print(f"{device_name} - Element not found, scrolling...")
            driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiScrollable(new UiSelector().scrollable(true)).scrollIntoView(new UiSelector().textContains("{}"));'.format(target_element_text))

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
        share = data['count_share']
        random_comment = data['random_comment']

        logger.info(f"No.HP : {device_name}, Link : {link}, Profile : {profile}, Speed : {speed}, Comment : {random_comment}")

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

            subprocess.run(["adb", "-s", device_udid, "shell","input", "keyevent", "3"])  # Home
            subprocess.run(["adb", "-s", device_udid, "shell", "am", "force-stop","com.ss.android.ugc.trill"])  # Memastikan Close App Tiktok
            # logger.info(f"{device_name} - Close App Tiktok")

            # PILIH PROFILE
            # logger.info(f"{device_name} - Memilih Profile {profile} ")
            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("XBackup")'))).click()
            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("Tambah Slot")'))).click()
            time.sleep(5)
            scroll_and_click_text(profile, driver, device_name)
            # logger.info(f"{device_name} - Berhasil Menggunakan Slot Profile {profile} ")
            time.sleep(5)

            subprocess.run(["adb", "-s", device_udid, "shell","input", "keyevent", "3"])  # Home

            # XONTLO
            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("XONTLO")'))).click()
            time.sleep(5)
            try:
                driver.find_element(MobileBy.XPATH, '//android.widget.Button[@text="OK"]').click()
            except NoSuchElementException:
                pass
            time.sleep(5)
            TouchAction(driver).tap(None, 955, 1964, 1).perform()  # RANDOM XONTLO
            time.sleep(5)
            TouchAction(driver).tap(None, 955, 1777, 1).perform()  # FAST REBOOT

            time.sleep(5)
            subprocess.run(["adb", "-s", device_udid, "shell","input", "keyevent", "3"])  # Home

            # BUKA LINK GOOGLE DRIVE VIA FASTNOTEPAD
            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("Fast Notepad")'))).click()
            wait.until(EC.presence_of_element_located((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/fab'))).click()
            wait.until(EC.presence_of_element_located((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).click()
            wait.until(EC.presence_of_element_located((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).send_keys(link)
            wait.until(EC.presence_of_element_located((MobileBy.XPATH, '//android.widget.ImageButton[@content-desc="Navigate up"]'))).click()
            wait.until(EC.presence_of_element_located((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/text1'))).click()

            time.sleep(3)
            TouchAction(driver).tap(None, 89, 297, 1).perform()  # CLICK LINK URL
            time.sleep(20)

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

            # # PURA PURA CHECKOUT
            # logger.info(f"{device_name} - Mencoba Pura Pura Checkout")
            # wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Shop")'))).click()
            # wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Buy")'))) # Memastikan Sudah di Halaman Shop Live
            # time.sleep(5)
            # wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Pinned")'))).click() # Click Produk Yang Sedang di Pin
            # wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Add to Cart")'))).click() # Click Add Produk Yang Sedang di Pin to Cart Agar Masuk is Buying
            # logger.info(f"{device_name} - Berhasil Checkout Ke Keranjang")
            # subprocess.run(["adb", "-s", device_udid, "shell", "input", "keyevent", "4"])  # Back
            # subprocess.run(["adb", "-s", device_udid, "shell", "input", "keyevent", "4"])  # Back
            # time.sleep(5)

            text_comment_ditemukan = True

            try:
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("Add")').click()
                livestream.updateTaskLsCommentsLiveStatusById(taskId,1)
            except NoSuchElementException:
                logger.info(f"{device_name} - Element Add comment tidak ditemukan, Kemungkinan Besar Sedang Tidak Live")
                text_comment_ditemukan = False
                livestream.updateTaskLsCommentsLiveStatusById(taskId,0)
                pass

            if text_comment_ditemukan:
                time.sleep(1)

                element = driver.find_element(MobileBy.CLASS_NAME, 'android.widget.EditText')
                element.set_text(random_comment)
                time.sleep(1)

                # Enter Komentar Yang Sudah di Masukkan
                subprocess.run(["adb", "-s", device_udid, "shell","input", "keyevent", "66"])
                logger.info(f"{device_name} - Berhasil memberikan Komentar : {random_comment} | {link}")

                time.sleep(1)

                # SHARES
                #for i in range(10, 20):
                #    TouchAction(driver).tap(None, 994, 2266,
                #                            1).perform()  # CLICK SHARES
                #    wait.until(EC.presence_of_element_located(
                #        (MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Copy link")'))).click()
                #    time.sleep(2)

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
        subprocess.run(["adb", "-s", device_udid, "shell", "am","force-stop", "com.ss.android.ugc.trill"])
        subprocess.run(["adb", "-s", device_udid, "shell", "am","force-stop", "net.fast_notepad_notes_app.fastnotepad"])
        subprocess.run(["adb", "-s", device_udid, "shell","am", "force-stop", "com.termux"])
        if driver is not None:
            driver.quit()
