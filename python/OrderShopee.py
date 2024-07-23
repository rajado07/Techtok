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
            target_element = driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("{}")'.format(target_element_text))
            target_element.click()
            element_found = True
        except Exception as e:
            logger.info(f"{task_id} - Element not found, scrolling...")
            driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiScrollable(new UiSelector().scrollable(true)).scrollIntoView(new UiSelector().textContains("{}"));'.format(target_element_text))
            
def scroll_to_text(driver, target_element_text, task_id):
    driver.implicitly_wait(10)
    element_found = False
    while not element_found:
        try:
            target_element = driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("{}")'.format(target_element_text))
            target_element.click()
            element_found = True
        except Exception as e:
            logger.info(f"{task_id} - Element not found, scrolling...")
            driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiScrollable(new UiSelector().scrollable(true)).scrollIntoView(new UiSelector().textContains("{}"));'.format(target_element_text))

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
        catatan = data['catatan']
        profile = data['profile']
        address = data['address_name']
        products = data['products']

        # logger.info(
        #     f"Data List : {device_name}")

        # status_thread = threading.Thread(
        #     target=check_status_periodically, args=(task_id))
        # status_thread.start()

        desired_caps = {
            'platformName': 'Android',
            'deviceName': device_name,
            'appPackage': 'net.fast_notepad_notes_app.fastnotepad',
            'appActivity': 'net.fast_notepad_notes_app.fastnotepad.MainActivity',
            'udid': device_udid,
            'automationName': 'UiAutomator2',
            'systemPort': system_port
        }

        logger.info(f"{desired_caps}")

        driver = webdriver.Remote(
            f'http://127.0.0.1:{server_port}/wd/hub', desired_caps)

        try:
            wait = WebDriverWait(driver, 30)
            driver.implicitly_wait(30)

            subprocess.run(["adb", "-s", device_udid, "shell", "input", "keyevent", "3"])  # Home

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


            subprocess.run(["adb", "-s", device_udid, "shell","input", "keyevent", "3"])  # Home
            subprocess.run(["adb", "-s", device_udid, "shell", "am", "force-stop","com.shopee.id"])  # Memastikan Close App Shopee
            logger.info(f"{task_id} - Close App Shopee, Menunggu 5 Detik....")
            time.sleep(5)

            index = 0
            for product in products:
                link = product['product_link']
                qty = product['product_qty']
                print(f"{task_id} - Memasukkan Produk Dengan Link :  {link} - {qty} ")

                subprocess.run(["adb", "-s", device_udid, "shell","input", "keyevent", "3"])  # Home
                subprocess.run(["adb", "-s", device_udid, "shell", "pm","clear", "net.fast_notepad_notes_app.fastnotepad"])
                subprocess.run(["adb", "-s", device_udid, "shell","am", "force-stop", "com.shopee.id"])
                print(f"{task_id} - Berhasil Membersihkan Data FastNotepad dan Close App Shopee ")

                wait.until(EC.presence_of_element_located((By.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Fast Notepad")'))).click()
                wait.until(EC.element_to_be_clickable((By.ID, 'net.fast_notepad_notes_app.fastnotepad:id/fab'))).click()
                wait.until(EC.element_to_be_clickable((By.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).click()
                wait.until(EC.element_to_be_clickable((By.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).send_keys(link)
                wait.until(EC.element_to_be_clickable((By.XPATH, '//android.widget.ImageButton[@content-desc="Navigate up"]'))).click()
                wait.until(EC.element_to_be_clickable((By.ID, 'net.fast_notepad_notes_app.fastnotepad:id/text1'))).click()
                time.sleep(5)
                TouchAction(driver).tap(None, 276, 293,1).perform()  # CLICK LINK URL
                time.sleep(10)

                try:
                    driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Muat Ulang")').click()
                except NoSuchElementException:
                    pass

                if index == 0:
                    wait.until(EC.presence_of_element_located((By.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Beli")')))  # Menunggu Halaman Load Aja
                    TouchAction(driver).tap(None, 890, 153,1).perform()  # Click Keranjang
                    time.sleep(7)

                    try:
                        driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Wah, keranjang belanjamu masih kosong")')
                        subprocess.run(["adb", "-s", device_udid, "shell", "input", "keyevent", "4"])  # Back
                        print(f"{task_id} - Tidak Ada Produk di Keranjang ")
                    except NoSuchElementException:
                        wait.until(EC.presence_of_element_located((By.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Ubah")'))).click()
                        wait.until(EC.presence_of_element_located((By.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Semua")'))).click()
                        wait.until(EC.presence_of_element_located((By.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Hapus")'))).click()
                        wait.until(EC.presence_of_element_located((By.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Ya")'))).click()  # Konfirmasi Delete Keranjang
                        wait.until(EC.presence_of_element_located((By.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Selesai")'))).click()  # Saver Perubahan Delete Keranjang
                        time.sleep(5)
                        subprocess.run(["adb", "-s", device_udid, "shell", "input", "keyevent", "4"])  # Back
                        print(f"{task_id} - Berhasil Membersihkan Keranjang ")
                        time.sleep(5)

                wait.until(EC.presence_of_element_located((By.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Beli")')))  # Menunggu Halaman Load Aja

                # Memasukkan Produk Ke Keranjang Sesuai Dengan Quantity Yang di Masukkan
                perulangan = int(qty)
                for _ in range(perulangan):
                    # Click Add Ke Keranjang
                    TouchAction(driver).tap(None, 412, 2283, 1).perform()
                    time.sleep(3)

                # Pilih Variant

                index += 1

            # Click Keranjang
            TouchAction(driver).tap(None, 890, 153, 1).perform()  # Click Keranjang
            wait.until(EC.presence_of_element_located((By.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Semua")'))).click()
            time.sleep(5) 

            # PENGECEKAN VOUCHER GATE 1
            try: 
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Voucher Gratis Ongkir")').click()
                time.sleep(5)
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Gratis Ongkir")').click()
                time.sleep(5)
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("OK")').click()
                time.sleep(5)
            except NoSuchElementException:
                pass

            TouchAction(driver).tap(None, 901, 2291, 1).perform()  # Click Tombol Checkout
            time.sleep(10)

            # Pilih Alamat
            # wait.until(EC.presence_of_element_located((By.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("Alamat Pengiriman")'))).click()  # Click Pilih Alamat
            # scroll_and_click_text(driver, address, task_id)
            # time.sleep(5)

            # Memberikan Catatan :
            scroll_and_click_text(driver, 'Silakan tinggalkan', task_id)
            element = wait.until(EC.presence_of_element_located((MobileBy.CLASS_NAME, 'android.widget.EditText')))
            element.send_keys(catatan)
            time.sleep(5)

             # PENGECEKAN VOUCHER GATE 2
            scroll_to_text(driver, 'Voucher Shopee', task_id)
            try:
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Voucher Gratis Ongkir")').click()
                time.sleep(5)
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Gratis Ongkir")').click()
                time.sleep(5)
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("OK")').click()
                time.sleep(5)
            except NoSuchElementException:
                pass

            # Melakukan Pembayaran
            scroll_and_click_text(driver, 'Metode Pembayaran', task_id)
            time.sleep(5)
            scroll_and_click_text(driver, 'Transfer Bank', task_id)
            time.sleep(5)
            scroll_and_click_text(driver, 'BCA', task_id)
            time.sleep(5)
            TouchAction(driver).tap(None, 560, 2264,1).perform()  # Click KONFIRMASI
            time.sleep(5)

            try:
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Lanjutkan")').click()
            except NoSuchElementException:
                pass

            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Buat Pesanan")'))).click()
    
            current_datetime = datetime.datetime.now()
            order_date = current_datetime.strftime("%Y-%m-%d %H:%M:%S")
            time.sleep(30)

            # Temukan semua elemen dengan class name 'android.widget.TextView'
            text_elements = wait.until(EC.visibility_of_all_elements_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().className("android.widget.TextView")')))

            # Inisialisasi variabel untuk menyimpan teks setelah "Total Pembayaran" dan "No. Rek/Virtual Account"
            text_after_total_pembayaran = ""
            text_after_no_rek = ""

            # Loop melalui semua elemen teks
            for index, element in enumerate(text_elements):
                text = element.text

                if "Total Pembayaran" in text and index < len(text_elements) - 1:
                    text_after_total_pembayaran = text_elements[index + 1].text
                elif "No. Rek/Virtual Account" in text and index < len(text_elements) - 1:
                    text_after_no_rek = text_elements[index + 1].text

            # Cetak teks yang telah diambil dari elemen setelah teks yang dicari
            print(f"{task_id} - Total Pembayaran:",text_after_total_pembayaran)
            print(f"{task_id} - No. Rek/Virtual Account:", text_after_no_rek)

            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("OK")'))).click()
            time.sleep(5)
            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Pesanan Saya")'))).click()
            time.sleep(5)
            # Click Pesanan Agar Masuk ke Rincian Pesanan
            TouchAction(driver).tap(None, 132, 610, 1).perform()
            time.sleep(5)
            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().text("Rincian Pesanan")')))  # Memastikan Halaman Sudah Load

            time.sleep(20)
            scroll_and_click_text(driver, 'No. Pesanan', task_id)
            text_elements = wait.until(EC.visibility_of_all_elements_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().className("android.widget.TextView")')))
            found_order_number = False

            # Cetak Order Number
            for element in text_elements:
                if found_order_number:
                    # Jika 'Order number' telah ditemukan, cetak teks berikutnya
                    order_number = element.text
                    print(f"{task_id} - Oder Number : {order_number}")
                    break

                if "No. Pesanan" in element.text:
                    # Jika menemukan 'Order number', atur flag menjadi True
                    found_order_number = True

            time.sleep(5)
            print(f"{task_id} - Sukses Order")
            print(f"{task_id} - Selesai Order, Keluar Dari Program")
            subprocess.run(["adb", "-s", device_udid, "shell", "am","force-stop", "com.shopee.id"])  # Terminate App Shopee
            driver.quit()
            return {"status": 11, "order_number": order_number, "payment_type": "BCA VA", "total_amount": text_after_total_pembayaran, "payment_number": text_after_no_rek, "order_date": order_date}

        except KeyboardInterrupt as e:
            tb = traceback.extract_tb(e.__traceback__)
            error_info = tb[0]  # Mengambil informasi dari frame pertama
            error_file = error_info.filename
            error_line = error_info.lineno
            errorMessage = f"Di Cancel dari Keyboard..."

            print(f"{task_id} - Di Cancel dari Keyboard...")
            # Hentikan aplikasi menggunakan ADB
            subprocess.run(["adb", "-s", device_udid, "shell",
                           "am", "force-stop", "com.shopee.id"])
            subprocess.run(["adb", "-s", device_udid, "shell", "am",
                           "force-stop", "net.fast_notepad_notes_app.fastnotepad"])
            driver.quit()
            return {"status": 5, "message": errorMessage}

        except NoSuchElementException as e:
            tb = traceback.extract_tb(e.__traceback__)
            error_info = tb[0]  # Mengambil informasi dari frame pertama
            error_file = error_info.filename
            error_line = error_info.lineno
            errorMessage = f"Terjadi kesalahan pada file '{error_file}', baris ke-{error_line}"

            print(f"{task_id} - Terjadi Kesalahan , Element Tidak Ditemukan")
            # Hentikan aplikasi menggunakan ADB
            subprocess.run(["adb", "-s", device_udid, "shell",
                           "am", "force-stop", "com.shopee.id"])
            subprocess.run(["adb", "-s", device_udid, "shell", "am",
                           "force-stop", "net.fast_notepad_notes_app.fastnotepad"])
            driver.quit()
            return {"status": 5, "message": errorMessage}

        except Exception as e:
            tb = traceback.extract_tb(e.__traceback__)
            error_info = tb[0]  # Mengambil informasi dari frame pertama
            error_file = error_info.filename
            error_line = error_info.lineno
            errorMessage = f"Terjadi kesalahan pada file '{error_file}', baris ke-{error_line}"

            print(f"{task_id} - Terjadi Kesalahan")
            # Hentikan aplikasi menggunakan ADB
            subprocess.run(["adb", "-s", device_udid, "shell",
                           "am", "force-stop", "com.shopee.id"])
            subprocess.run(["adb", "-s", device_udid, "shell", "am",
                           "force-stop", "net.fast_notepad_notes_app.fastnotepad"])
            driver.quit()
            return {"status": 5, "message": errorMessage}

    except Exception as e:
        # subprocess.run(["adb", "-s", device_udid, "shell","am", "force-stop", "com.shopee.id"])
        # subprocess.run(["adb", "-s", device_udid, "shell", "am","force-stop", "net.fast_notepad_notes_app.fastnotepad"])
        # driver.quit()
        return {"status": 5, "message": {str(e)}}
  