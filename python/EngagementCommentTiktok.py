from appium import webdriver
from appium.webdriver.common.mobileby import MobileBy
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.common.exceptions import NoSuchElementException
from appium.webdriver.common.touch_action import TouchAction
from selenium.webdriver.common.by import By
from helper import logger
from model import Device as deviceModel
from model import TaskEngagement as eg
import time
import subprocess
import traceback


# Define constant
FAST_NOTEPAD = "net.fast_notepad_notes_app.fastnotepad"
UGC_TRILL = "com.ss.android.ugc.trill"
COM_TERMUX = "com.termux"

logger = logger.create_logger('log/eg_comment.log', 'eg_comment_logger')


def check_task_stop(task_id):
    task_comment = eg.getTaskEgCommentById(task_id)
    if int(task_comment['status']) in [4, 5]:
        return True
    return False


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


def send_text_via_adb_shell(device_udid, text):
    subprocess.run(["adb", "-s", device_udid, "shell", "input", "text", text])


def scroll_and_click_text(target_element_text, driver, device_name):
    driver.implicitly_wait(10)
    element_found = False
    while not element_found:
        try:
            time.sleep(2)
            target_element = driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,
                                                 'new UiSelector().textContains("{}")'.format(target_element_text))
            target_element.click()
            element_found = True
        except Exception:
            logger.info(f"{device_name} - Element not found, scrolling...")
            driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,
                                'new UiScrollable(new UiSelector().scrollable(true)).scrollIntoView(new UiSelector().textContains("{}"));'.format(target_element_text))


def runTask(device, data):
    device_id = device['id']
    device_udid = device['serial_number']
    device_name = device['no_hp']
    appium_port = device['server_port']
    system_port = device['system_port']
    task_id = data['id']
    link = data['link']
    profile = data['profile']
    komentar = data['random_comment']
    type_comment = data['type']

    max_retries = 2

    logger.info(
        f"ID : {data['id']}, Device Group : {data['devices_group']}, Type : {type_comment}, Link : {link}, No.HP : {device_name}, Profile : {profile},  Comment : {komentar}")
    deviceModel.updateDeviceStatusById(device_id, 2)
    for _ in range(max_retries):

        if check_task_stop(task_id):
            break

        try:
            desired_caps = {
                "platformName": "Android",
                "deviceName": device_name,
                "udid": device_udid,
                "appPackage": FAST_NOTEPAD,
                "appActivity": "net.fast_notepad_notes_app.fastnotepad.MainActivity",
                "systemPort": system_port
            }

            driver = webdriver.Remote(
                f"http://localhost:{appium_port}/wd/hub", desired_caps)

            wait = WebDriverWait(driver, 30)

            subprocess.run(["adb", "-s", device_udid, "shell",
                            "input", "keyevent", "3"])  # Home
            time.sleep(2)
            # PILIH SLOT
            subprocess.run(["adb", "-s", device_udid, "shell", "am", "force-stop",
                            UGC_TRILL])  # Memastikan Close App Tiktok
            logger.info(f"{device_name} - Close App Tiktok...")
            logger.info(f"{device_name} - Memilih Slot Profile {profile} ")
            wait.until(EC.presence_of_element_located(
                (MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("XBackup")'))).click()
            wait.until(EC.presence_of_element_located(
                (MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Tambah Slot")'))).click()
            time.sleep(5)
            scroll_and_click_text(profile, driver, device_name)
            logger.info(
                f"{device_name} - Berhasil Menggunakan Slot Profile {profile} ")
            time.sleep(5)
            subprocess.run(["adb", "-s", device_udid, "shell",
                            "input", "keyevent", "3"])  # Home

            # XONTLO
            wait.until(EC.presence_of_element_located(
                (MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("XONTLO")'))).click()
            time.sleep(5)
            try:
                driver.find_element(
                    MobileBy.XPATH, '//android.widget.Button[@text="OK"]').click()
            except NoSuchElementException:
                pass
            time.sleep(5)
            TouchAction(driver).tap(None, 955, 1964,
                                    1).perform()  # RANDOM XONTLO
            time.sleep(5)
            TouchAction(driver).tap(None, 955, 1777,
                                    1).perform()  # FAST REBOOT
            time.sleep(5)
            subprocess.run(["adb", "-s", device_udid, "shell",
                            "input", "keyevent", "3"])  # Home

            # MEMASUKKAN KOMENTAR
            wait.until(EC.element_to_be_clickable(
                (MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Fast Notepad")'))).click()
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
            time.sleep(5)
            TouchAction(driver).tap(None, 276, 293,
                                    1).perform()  # CLICK LINK URL
            time.sleep(15)

            try:
                # MAKSUDNYA DON'T ALLOW
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,
                                    'new UiSelector().textContains("allow")').click()
                logger.info(
                    f"{device_name} - Ada tulisan Down't Allow, Berhasil di Close")
            except NoSuchElementException:
                pass
            try:
                # MAKSUDNYA DON'T ALLOW
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,
                                    'new UiSelector().textContains("Memulai")').click()
                time.sleep(5)
                subprocess.run(["adb", "-s", device_udid, "shell",
                                "input", "keyevent", "4"])  # BACK
                logger.info(
                    f"{device_name} - Ada tulisan Memulai, Berhasil di Close")
            except NoSuchElementException:
                pass
            try:
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,
                                    'new UiSelector().textContains("Dapatkan reward")').click()  # Pop Up Memulai
                time.sleep(5)
                subprocess.run(["adb", "-s", device_udid, "shell",
                                "input", "keyevent", "4"])  # BACK
                logger.info(
                    f"{device_name} - Ada tulisan Dapatkan reward, Berhasil di Close")
            except NoSuchElementException:
                pass

            wait.until(EC.presence_of_element_located(
                (MobileBy.XPATH, '//android.widget.ImageView[@content-desc="Like"]'))).click()  # Like Video
            logger.info(f"{device_name} - Berhasil Like Video...")
            time.sleep(5)

            TouchAction(driver).tap(None, 997, 1585,
                                    1).perform()  # Click Komentar
            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR,
                                                       'new UiSelector().textContains("Add comment")'))).click()  # Click Add Comment
            time.sleep(5)
            element = driver.find_element(
                MobileBy.CLASS_NAME, 'android.widget.EditText')
            element.set_text(komentar)
            # send_text_via_adb_shell(device_udid, f'"{komentar}"')  # Masukkan Komentar
            time.sleep(5)
            TouchAction(driver).tap(None, 988, 1382,
                                    1).perform()  # Post Komentar
            logger.info(
                f"{device_name} - Berhasil Post Komentar Menggunakan profile - {profile} , dengan isi : {komentar}")
            driver.quit()
            deviceModel.updateDeviceStatusById(device_id, 1)
            break

        except KeyboardInterrupt:
            # Hentikan aplikasi menggunakan ADB
            subprocess.run(["adb", "-s", device_udid, "shell", "am",
                            "force-stop", UGC_TRILL])
            subprocess.run(["adb", "-s", device_udid, "shell", "am",
                            "force-stop", FAST_NOTEPAD])
            subprocess.run(["adb", "-s", device_udid, "shell",
                            "am", "force-stop", COM_TERMUX])

            driver.quit()
            max_retries = 3
            logger.info(f"{device_name} - Di Cancel dari Keyboard...")
            break

        except NoSuchElementException:
            logger.info(
                f"{device_name} - Terjadi Kesalahan , Element Tidak Ditemukan")
            # Hentikan aplikasi menggunakan ADB
            subprocess.run(["adb", "-s", device_udid, "shell", "am",
                            "force-stop", UGC_TRILL])
            subprocess.run(["adb", "-s", device_udid, "shell", "am",
                            "force-stop", FAST_NOTEPAD])
            subprocess.run(["adb", "-s", device_udid, "shell",
                            "am", "force-stop", COM_TERMUX])
            driver.quit()

        except Exception as e:
            output_error = error_trashback(e, driver, device_name, profile)
            logger.info(output_error)

            # Hentikan aplikasi menggunakan ADB
            subprocess.run(["adb", "-s", device_udid, "shell", "am",
                            "force-stop", UGC_TRILL])
            subprocess.run(["adb", "-s", device_udid, "shell", "am",
                            "force-stop", FAST_NOTEPAD])
            subprocess.run(["adb", "-s", device_udid, "shell",
                            "am", "force-stop", COM_TERMUX])
            driver.quit()
