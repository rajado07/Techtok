from appium import webdriver
from appium.webdriver.common.mobileby import MobileBy
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.common.exceptions import NoSuchElementException
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from appium.webdriver.common.touch_action import TouchAction
from selenium.webdriver.common.by import By
from model import TaskOrder as taskOrder
from helper import logger
import time
import subprocess
import traceback
import datetime
import os
import threading

driver = None
logger = logger.create_logger('log/order.log', 'order_logger')

screenshot_dir = os.path.expanduser('python/order_log')
os.makedirs(screenshot_dir, exist_ok=True)


def get_order_status(task_id):
    taskOrder.getProductByOrderId(task_id)


def quit_driver():
    global driver
    if driver is not None:
        driver.quit()


def take_screenshot(task_id, driver):
    screenshot_file = f'{task_id}.png'
    driver.save_screenshot(os.path.join(screenshot_dir, screenshot_file))
    logger.info(f'Screenshot Tersimpan: {screenshot_file}')


def scroll_and_click_text(driver, target_element_text, task_id):
    driver.implicitly_wait(10)
    element_found = False
    while not element_found:
        try:
            target_element = driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,
                                                 'new UiSelector().textContains("{}")'.format(target_element_text))
            target_element.click()
            element_found = True
        except Exception as e:
            logger.info(f"{task_id} - Element not found, scrolling...")
            driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,
                                'new UiScrollable(new UiSelector().scrollable(true)).scrollIntoView(new UiSelector().textContains("{}"));'.format(target_element_text))


def check_status_periodically(task_id):
    while True:
        status = get_order_status(task_id)

        if status == "canceled" or status == "7":
            logger.info(
                f"{task_id} - Status pesanan adalah {status}. Proses dihentikan.")
            quit_driver()
            return {"status": 7, "message": f"Status pesanan adalah {status}. Proses dihentikan."}

        time.sleep(5)


def runOrder(data):
    try:
        task_id = data['order_id']
        device_udid = data['udid']
        device_name = data['no_hp']
        server_port = data['server_port']
        system_port = data['system_port']
        profile = data['profile']
        address = data['address_name']
        catatan = data['catatan']
        products = data['products']

        logger.info(
            f"Data List : {device_name}")

        status_thread = threading.Thread(
            target=check_status_periodically, args=(task_id))
        status_thread.start()

        desired_caps = {
            'platformName': 'Android',
            'deviceName': device_name,
            'appPackage': 'net.fast_notepad_notes_app.fastnotepad',
            'appActivity': 'net.fast_notepad_notes_app.fastnotepad.MainActivity',
            'udid': device_udid,
            'automationName': 'UiAutomator2',
            'systemPort': system_port
        }

        logger.info(
            f"{desired_caps}")

        driver = webdriver.Remote(
            f'http://127.0.0.1:{server_port}/wd/hub', desired_caps)

        try:
            wait = WebDriverWait(driver, 30)

            subprocess.run(["adb", "-s", device_udid, "shell",
                           "input", "keyevent", "3"])  # Home

            # # MENGAKTIFKAN AIRPLANE DAN MENGGANTI IP PUBLIC
            # subprocess.run(["adb", "-s", device_udid, "shell",
            #                "svc", "wifi", "disable"])  # Disable Wifi
            # logger.info(f"{task_id} - Disable Wifi ")
            # wait.until(EC.presence_of_element_located(
            #     (By.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Settings")'))).click()
            # wait.until(EC.presence_of_element_located(
            #     (By.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Network")'))).click()
            # wait.until(EC.presence_of_element_located(
            #     (By.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Airplane")'))).click()
            # time.sleep(5)
            # logger.info(f"{task_id} - Berhasil Mengaktifkan Airplane Mode")
            # wait.until(EC.element_to_be_clickable(
            #     (By.CLASS_NAME, 'android.widget.Switch'))).click()  # Click Non Aktif Airplane Mode
            # # TouchAction(driver).tap(None, 960, 1315, 1).perform()  # Click Non Aktif Airplane Mode
            # logger.info(
            #     f"{task_id} - Berhasil Me-Non Aktifkan Airplane Mode")
            # time.sleep(5)
            # subprocess.run(["adb", "-s", device_udid, "shell",
            #                "input", "keyevent", "3"])  # Home
            # time.sleep(5)
            # IP = driver.find_element(
            #     MobileBy.XPATH, "//com.android.launcher3.widget.LauncherAppWidgetHostView[@content-desc='IP Widget']/android.widget.LinearLayout/android.widget.TextView[3]")
            # # Print  IP Yang di Gunakan
            # logger.info(f"{task_id} - IP Yang di Gunakan : {IP.text}")

            # # PILIH PROFILE

            # subprocess.run(["adb", "-s", device_udid, "shell",
            #                "input", "keyevent", "3"])  # Home
            # subprocess.run(["adb", "-s", device_udid, "shell", "am", "force-stop",
            #                "com.ss.android.ugc.trill"])  # Memastikan Close App Tiktok
            # logger.info(f"{task_id} - Close App Tiktok, Menunggu 5 Detik....")
            # time.sleep(5)

            # logger.info(f"{task_id} - Mencoba Memilih Profile {profile}")
            # wait.until(EC.presence_of_element_located(
            #     (MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("XBackup")'))).click()
            # wait.until(EC.presence_of_element_located(
            #     (MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Tambah Slot")'))).click()
            # time.sleep(5)
            # scroll_and_click_text(driver, profile, task_id)
            # logger.info(f"{task_id} - Berhasil Menggunakan Profile {profile}")
            # time.sleep(5)

            # subprocess.run(["adb", "-s", device_udid, "shell",
            #                "input", "keyevent", "3"])  # Home

            index = 0
            for product in products:
                link = product['product_link']
                qty = product['product_qty']

                subprocess.run(["adb", "-s", device_udid, "shell",
                               "input", "keyevent", "3"])  # Home
                subprocess.run(["adb", "-s", device_udid, "shell", "pm",
                               "clear", "net.fast_notepad_notes_app.fastnotepad"])
                subprocess.run(["adb", "-s", device_udid, "shell",
                               "am", "force-stop", "com.ss.android.ugc.trill"])
                logger.info(
                    f"{task_id} - Berhasil Membersihkan Data FastNotepad dan Close App TikTok ")

                wait.until(EC.presence_of_element_located(
                    (By.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Fast Notepad")'))).click()
                wait.until(EC.element_to_be_clickable(
                    (By.ID, 'net.fast_notepad_notes_app.fastnotepad:id/fab'))).click()
                wait.until(EC.element_to_be_clickable(
                    (By.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).click()
                wait.until(EC.element_to_be_clickable(
                    (By.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).send_keys(link)
                wait.until(EC.element_to_be_clickable(
                    (By.XPATH, '//android.widget.ImageButton[@content-desc="Navigate up"]'))).click()
                wait.until(EC.element_to_be_clickable(
                    (By.ID, 'net.fast_notepad_notes_app.fastnotepad:id/text1'))).click()
                time.sleep(5)
                TouchAction(driver).tap(None, 276, 293,
                                        1).perform()  # CLICK LINK URL
                time.sleep(10)

                if index == 0:
                    wait.until(EC.presence_of_element_located(
                        (By.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Select options")')))  # Menunggu Halaman Load Aja
                    TouchAction(driver).tap(None, 901, 132,
                                            1).perform()  # Click Keranjang
                    time.sleep(7)

                    try:
                        driver.find_element(
                            MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Your cart is empty")')
                        subprocess.run(
                            ["adb", "-s", device_udid, "shell", "input", "keyevent", "4"])  # Back
                        logger.info(
                            f"{task_id} - Tidak Ada Produk di Keranjang ")
                    except NoSuchElementException:
                        wait.until(EC.presence_of_element_located(
                            (By.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Edit")'))).click()
                        wait.until(EC.presence_of_element_located(
                            (By.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Remove")'))).click()  # Remove
                        time.sleep(5)
                        TouchAction(driver).tap(None, 725, 1362,
                                                1).perform()  # Remove Konfirmasi
                        wait.until(EC.presence_of_element_located(
                            (By.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Done")'))).click()
                        subprocess.run(
                            ["adb", "-s", device_udid, "shell", "input", "keyevent", "4"])  # Back
                        logger.info(
                            f"{task_id} - Berhasil Membersihkan Keranjang ")

                wait.until(EC.presence_of_element_located(
                    (By.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Select options")'))).click()
                time.sleep(10)

                # Pilih Variant

                # Masukkan Quantity Produk
                edit_text = WebDriverWait(driver, 10).until(
                    EC.visibility_of_element_located((By.CLASS_NAME, 'android.widget.EditText')))
                edit_text.clear()  # Membersihkan Text Eksisting
                # edit_text.click()
                time.sleep(3)
                edit_text.send_keys(qty)  # Memasukkan Quantity Produk
                time.sleep(5)
                wait.until(EC.presence_of_element_located(
                    (By.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Add to")'))).click()
                time.sleep(5)

                index += 1

            # Click Keranjang
            TouchAction(driver).tap(None, 901, 132,
                                    1).perform()  # Click Keranjang
            wait.until(EC.presence_of_element_located(
                (By.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Check out")'))).click()

            time.sleep(5)

            # # Pilih Alamat
            # TouchAction(driver).tap(None, 501, 390,
            #                         1).perform()  # Click Pilih Alamat
            # scroll_and_click_text(driver, address, task_id)

            # Memasukkan  Notes
            scroll_and_click_text(driver , 'Message' , task_id) # Click Message
            time.sleep(5)
            element = wait.until(EC.presence_of_element_located((MobileBy.CLASS_NAME, 'android.widget.EditText')))
            element.send_keys(catatan)
            time.sleep(5)
            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Save")'))).click()

            time.sleep(5)
            # Melakukan Pembayaran
            # View All Opsi Pembayaran
            scroll_and_click_text(driver, 'View all options', task_id)
            time.sleep(3)
            scroll_and_click_text(driver, 'Bank transfer', task_id)
            # wait.until(EC.presence_of_element_located(
            #     (MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Bank transfer")'))).click()
            wait.until(EC.presence_of_element_located(
                (MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("BCA")'))).click()
            wait.until(EC.presence_of_element_located(
                (MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Continue")'))).click()
            wait.until(EC.presence_of_element_located(
                (By.XPATH, "//android.widget.Button[@text='Place order']"))).click()

            # Handel Pop Up Eror

            try:
                driver.implicitly_wait(30)
                # MAKSUDNYA DON'T ALLOW
                driver.find_element(
                    MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Place this order")').click()
            except NoSuchElementException:
                pass

            current_datetime = datetime.datetime.now()
            order_date = current_datetime.strftime("%Y-%m-%d %H:%M:%S")

            time.sleep(20)

            text_elements = wait.until(EC.visibility_of_all_elements_located(
                (MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().className("android.widget.TextView")')))
            # Cetak Total & No. Virtual Account
            if len(text_elements) >= 6:
                element = text_elements[2]
                total = element.text
                # Menggunakan indeks 5 untuk elemen ke-6, karena indeks dimulai dari 0
                element = text_elements[5]
                no_va = element.text

                logger.info(f"{task_id} - Nomor Virtual Account : {no_va}")
                logger.info(f"{task_id} - {total}")

            wait.until(EC.presence_of_element_located(
                (By.XPATH, "//android.widget.Button[@text='View order']"))).click()
            time.sleep(20)

            # JIKA MULTI PRODUK HARUS Click Gambar
            if len(products) > 1:
                try:
                    reserved_element = driver.find_element(
                        MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Reserved for")')
                    if reserved_element:
                        scroll_and_click_text(driver, "Order number", task_id)
                except NoSuchElementException:
                    # Jika tidak ditemukan teks "Reserved for", lakukan tugas tertentu
                    # Click Produk paling Atas Unpaid
                    TouchAction(driver).tap(None, 162, 887, 1).perform()

            time.sleep(5)

            text_elements = driver.find_elements(
                MobileBy.CLASS_NAME, 'android.widget.TextView')
            found_order_number = False

            # Cetak Order Number
            for element in text_elements:
                if found_order_number:
                    # Jika 'Order number' telah ditemukan, cetak teks berikutnya
                    order_number = element.text
                    logger.info(
                        f"{task_id} - Oder Number : {order_number}")
                    break

                if "Order number" in element.text:
                    # Jika menemukan 'Order number', atur flag menjadi True
                    found_order_number = True

            time.sleep(5)
            logger.info(f"{task_id} - Sukses Order")
            logger.info(f"{task_id} - Selesai Order, Keluar Dari Program")
            subprocess.run(["adb", "-s", device_udid, "shell", "am", "force-stop",
                           "com.ss.android.ugc.trill"])  # Terminate App TikTok
            # subprocess.run(["adb", "-s", device_udid, "shell",
            #                "svc", "wifi", "enable"])  # Disable Wifi
            # logger.info(f"{task_id} - Enable Wifi ")
            quit_driver()
            return {"status": 11, "order_number": order_number, "payment_type": "BCA VA", "total_amount": total, "payment_number": no_va, "order_date": order_date}

        except KeyboardInterrupt as e:
            tb = traceback.extract_tb(e.__traceback__)
            error_info = tb[0]  # Mengambil informasi dari frame pertama
            error_file = error_info.filename
            error_line = error_info.lineno
            errorMessage = f"Terjadi kesalahan pada file '{error_file}', baris ke-{error_line}"

            logger.info(f"{task_id} - Di Cancel dari Keyboard...")
            # Hentikan aplikasi menggunakan ADB
            subprocess.run(["adb", "-s", device_udid, "shell",
                           "am", "force-stop", "com.ss.android.ugc.trill"])
            subprocess.run(["adb", "-s", device_udid, "shell", "am",
                           "force-stop", "net.fast_notepad_notes_app.fastnotepad"])
            quit_driver()
            return {"status": 5, "message": errorMessage}

        except NoSuchElementException as e:
            tb = traceback.extract_tb(e.__traceback__)
            error_info = tb[0]  # Mengambil informasi dari frame pertama
            error_file = error_info.filename
            error_line = error_info.lineno
            errorMessage = f"Terjadi kesalahan pada file '{error_file}', baris ke-{error_line}"

            logger.info(
                f"{task_id} - Terjadi Kesalahan , Element Tidak Ditemukan")
            # Hentikan aplikasi menggunakan ADB
            subprocess.run(["adb", "-s", device_udid, "shell",
                           "am", "force-stop", "com.ss.android.ugc.trill"])
            subprocess.run(["adb", "-s", device_udid, "shell", "am",
                           "force-stop", "net.fast_notepad_notes_app.fastnotepad"])
            quit_driver()
            return {"status": 5, "message": errorMessage}

        except Exception as e:
            tb = traceback.extract_tb(e.__traceback__)
            error_info = tb[0]  # Mengambil informasi dari frame pertama
            error_file = error_info.filename
            error_line = error_info.lineno
            errorMessage = f"Terjadi kesalahan pada file '{error_file}', baris ke-{error_line}"

            logger.info(f"{task_id} - Terjadi Kesalahan")
            take_screenshot(task_id, driver)
            # Hentikan aplikasi menggunakan ADB
            subprocess.run(["adb", "-s", device_udid, "shell",
                           "am", "force-stop", "com.ss.android.ugc.trill"])
            subprocess.run(["adb", "-s", device_udid, "shell", "am",
                           "force-stop", "net.fast_notepad_notes_app.fastnotepad"])
            quit_driver()
            return {"status": 5, "message": errorMessage}

    except Exception as e:
        return {"status": 5, "message": {str(e)}}
