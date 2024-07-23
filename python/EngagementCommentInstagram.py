from appium import webdriver
from appium.webdriver.common.mobileby import MobileBy
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.common.exceptions import NoSuchElementException
from appium.webdriver.common.touch_action import TouchAction
from selenium.webdriver.common.by import By
from helper import logger
from model import Device as deviceModel
import time
import subprocess
import traceback

logger = logger.create_logger('log/eg_comment.log', 'eg_comment_logger')


def error_trashback(e, driver, device_name, profile):
    screenshot_name = f"//opt/lampp/htdocs/tekotok/python/live_stream_log/{device_name}_{profile}.png"
    if driver is not None:
        driver.save_screenshot(screenshot_name)
    tb = traceback.extract_tb(e.__traceback__)
    error_info = tb[0]
    error_file = error_info.filename
    error_line = error_info.lineno
    return (
        f"{device_name} - Terjadi kesalahan pada file '{error_file}', baris ke-{error_line} - Screenshot tersimpan di: {screenshot_name}")


def runTask(device, data):
    driver = None
    try:
        device_id = device['id']
        device_udid = device['serial_number']
        device_name = device['no_hp']
        server_port = device['server_port']
        system_port = device['system_port']
        link = data['link']
        profile = data['profile']
        comment = data['random_comment']
        type_comment = data['type']

        desired_caps = {
            "platformName": "Android",
            "deviceName": device_name,
            "udid": device_udid,
            "appPackage": "net.fast_notepad_notes_app.fastnotepad",
            "appActivity": "net.fast_notepad_notes_app.fastnotepad.MainActivity",
            "systemPort": system_port
        }

        logger.info(
            f"ID : {data['id']}, Device Group : {data['devices_group']}, Type : {type_comment}, Link : {link}, No.HP : {device_name}, Profile : {profile},  Comment : {comment}")
        deviceModel.updateDeviceStatusById(device_id, 2)
        driver = webdriver.Remote(
            f'http://127.0.0.1:{server_port}/wd/hub', desired_caps)
        wait = WebDriverWait(driver, 30)
        logger.info(f"{device_name} - Membuka Link Instagram...")
        wait.until(EC.element_to_be_clickable(
            (MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/fab'))).click()
        wait.until(EC.element_to_be_clickable(
            (MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).click()
        wait.until(EC.element_to_be_clickable(
            (MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).send_keys(link)
        wait.until(EC.element_to_be_clickable(
            (MobileBy.XPATH, '//android.widget.ImageButton[@content-desc="Navigate up"]'))).click()
        wait.until(EC.element_to_be_clickable(
            (MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/text1'))).click()

        time.sleep(3)
        TouchAction(driver).tap(None, 89, 297, 1).perform()  # CLICK LINK URL
        time.sleep(10)

        # logger.info(f"{device_name} - Pengecekan Pontesi Eror Saat Pertama Kali Buka App Istagram")
        # # MENCOBA MENGHILANGKAN KEMUNGKINAN POP UP YANG MUNCUL KETIKA PERTAMA KALI APPS DI BUKA
        # try:
        #     driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("allow")').click()
        # except NoSuchElementException:
        #     pass
        # try:
        #     driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("Not now")').click()
        # except NoSuchElementException:
        #     pass
        # try:
        #     driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("Follow your friends")').click()
        #     TouchAction(driver).tap(None, 560, 300, 1).perform()
        # except NoSuchElementException:
        #     pass

        subprocess.run(["adb", "-s", device_udid, "shell",
                       "input", "tap", str(989), str(1455)])   # Like Reels

        wait.until(EC.presence_of_element_located(
            (MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Add comment")'))).click()
        wait.until(EC.presence_of_element_located(
            (MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Add a")'))).click()
        time.sleep(5)
        subprocess.run(["adb", "-s", device_udid,
                       "shell", "input", "text", comment])
        time.sleep(5)
        subprocess.run(["adb", "-s", device_udid, "shell", "input",
                       "tap", str(994), str(1456)])   # Click Post Comment on Reels
        TouchAction(driver).tap(None, 1674, 2553, 1).perform()  # Click Post
        time.sleep(5)
        logger.info(f"{device_name} - Instagram Success")
        deviceModel.updateDeviceStatusById(device_id, 1)
        driver.quit()

    except Exception as e:
        deviceModel.updateDeviceStatusById(device_id, 4)
        output_error = error_trashback(e, driver, device_name, profile)
        logger.info(output_error)
        driver.quit()
