from appium import webdriver
from appium.options.android import UiAutomator2Options
from appium.webdriver.common.appiumby import AppiumBy
from appium.webdriver.common.mobileby import MobileBy
from appium.webdriver.common.touch_action import TouchAction
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.common.exceptions import NoSuchElementException
from selenium.webdriver.common.by import By
from selenium.common.exceptions import TimeoutException
import time
import subprocess
import os
import datetime
import random
import logging
import traceback


# Membuat logger
logger = logging.getLogger(__name__)
logger.setLevel(logging.INFO)
file_handler = logging.FileHandler('log/upload.log')
file_handler.setLevel(logging.INFO)
formatter = logging.Formatter('%(asctime)s - %(levelname)s - %(message)s')
file_handler.setFormatter(formatter)
logger.addHandler(file_handler)


# Inisialisasi direktori untuk menyimpan log screenshot
screenshot_dir = os.path.expanduser('python/upload_video_log')
os.makedirs(screenshot_dir, exist_ok=True)

# Inisialisasi waktu untuk ditambahkan ke nama file screenshot
timestamp = datetime.datetime.now().strftime('%Y-%m-%d_%H-%M')


def send_text_via_adb_shell(text, deviceUdid):
    subprocess.run(["adb", "-s", deviceUdid, "shell", "input", "text", text])


# BUAT FUNGSI UNTUK MELAKUKAN SCREENSHOT DAN MENYIMPANNYA KE FOLDER YANG SESUAI
def take_screenshot(taskId, driver):
    screenshot_file = f'{taskId}.png'
    driver.save_screenshot(os.path.join(screenshot_dir, screenshot_file))
    logger.info(f'Screenshot Tersimpan: {screenshot_file}')


# VERIFIKASI FILE BERHASIL TER DOWNLOAD
def is_text_present_contains(text, driver):
    xpath = f'//android.widget.TextView[contains(@class, "android.widget.TextView") and contains(@text, "{text}")]'
    elements = driver.find_elements(MobileBy.XPATH, xpath)
    return len(elements) > 0


# MEMASTIKAN ADA MENU PROFILE
def is_element_present(driver):
    elements = driver.find_elements(MobileBy.XPATH, "//android.widget.TextView[@text='Profile']")
    return len(elements) > 0


# MENCARI AKUN TIKTOK YANG AKAN DIGUNAKAN, AKAN SWITCH JIKA BELUM SESUAI, AKAN STAY DI AKUN TERSEBUT JIKA SUDAH SESUAI
def is_text_present(text, driver):  # Mencari Akun
    elements = driver.find_elements(MobileBy.ANDROID_UIAUTOMATOR, f'new UiSelector().text("{text}")')
    return len(elements) > 0


def adb_tap(deviceUdid, x, y):
    subprocess.run(["adb", "-s", deviceUdid, "shell", "input", "tap", str(x), str(y)])


def uploadData(data):

    try:
        taskId = data['task_id']
        deviceUdid = data['udid']
        systemPort = data['system_port']
        serverPort = data['server_port']
        linkDrive = data['link']
        username = data['username']
        profile = data['profile']
        description = data['description']
        products = data['products']
        sound = data['sound']
        volume = data['volume']

        desired_caps = {
            'platformName': 'Android',
            'deviceName': 'M23',
            'appPackage': 'net.fast_notepad_notes_app.fastnotepad',
            'appActivity': 'net.fast_notepad_notes_app.fastnotepad.MainActivity',
            'udid': deviceUdid,
            'automationName': 'UiAutomator2',
            'systemPort': systemPort
        }

        driver = webdriver.Remote(
            f'http://127.0.0.1:{serverPort}/wd/hub', desired_caps)

        try:

            logger.info(f"{taskId} - Upload Pada Profile : {profile} , Dengan Username {username} ")

            wait = WebDriverWait(driver, 30)

            def scroll_and_click_text(target_element_text):
                element_found = False
                while not element_found:
                    try:
                        time.sleep(2)
                        target_element = driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("{}")'.format(target_element_text))
                        target_element.click()
                        element_found = True
                    except Exception as e:
                        logger.info(f"{taskId} - Element not found, scrolling...")
                        driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiScrollable(new UiSelector().scrollable(true)).scrollIntoView(new UiSelector().textContains("{}"));'.format(target_element_text))

            # PILIH PROFILE

            subprocess.run(["adb", "-s", deviceUdid, "shell","input", "keyevent", "3"])  # Home
            subprocess.run(["adb", "-s", deviceUdid, "shell", "am", "force-stop","com.ss.android.ugc.trill"])  # Memastikan Close App Tiktok
            logger.info(f"{taskId} - Close App Tiktok, Menunggu 5 Detik....")
            time.sleep(5)

            logger.info(f"{taskId} - Mencoba Memilih Profile {profile}")
            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("XBackup")'))).click()
            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Tambah Slot")'))).click()
            time.sleep(5)
            scroll_and_click_text(profile)
            logger.info(f"{taskId} - Berhasil Menggunakan Profile {profile} , Dengan Username {username} ")
            time.sleep(5)

            subprocess.run(["adb", "-s", deviceUdid, "shell","input", "keyevent", "3"])  # Home

            # BUKA LINK GOOGLE DRIVE VIA FASTNOTEPAD
            logger.info(f"{taskId} - Melakukan Download Video...")
            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Fast Notepad")'))).click()
            wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/fab'))).click()
            wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).click()
            wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).send_keys(linkDrive)
            wait.until(EC.element_to_be_clickable((MobileBy.XPATH, '//android.widget.ImageButton[@content-desc="Navigate up"]'))).click()
            wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/text1'))).click()

            time.sleep(3)
            TouchAction(driver).tap(None, 276, 293,1).perform()  # CLICK LINK URL
            time.sleep(10)

            drive = "drive.google.com"
            dropbox = "dropbox.com"

            if drive in linkDrive:
                logger.info(f"{taskId} - Type Link Google Drive")
                # DOWNLOAD VIDEO DARI LINK GOOGLE DRIVE / VIA FIREFOX
                wait.until(EC.presence_of_element_located((MobileBy.XPATH, "//android.widget.Button[@content-desc='More options']"))).click()
                wait.until(EC.element_to_be_clickable((MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().text("Download")'))).click()
                time.sleep(3)
                subprocess.run(["adb", "-s", deviceUdid, "shell", "input", "keyevent", "3"])  # Home
                time.sleep(2)
                # SLIDE KE BAWAH UNTUK KE NOTIF
                start_x = 600
                start_y = 70
                end_x = 600
                end_y = 700
                driver.swipe(start_x, start_y, end_x, end_y, duration=400)

                search_text = "Downloaded"
                start_time = time.time()
                timeout = 180  # Batas waktu dalam detik (3 menit)

                while True:
                    if is_text_present_contains(search_text, driver):
                        logger.info(f"{taskId} - Berhasil Download Video")
                        break
                    else:
                        elapsed_time = time.time() - start_time
                        if elapsed_time > timeout:
                            logger.info(f"{taskId}  - Gagal Download Video: Waktu habis")
                            subprocess.run(["adb", "-s", deviceUdid, "shell", "am", "force-stop", "com.google.android.apps.docs"])  # Terminate App Google Drive
                            driver.quit()
                            break

                        logger.info(f"{taskId} - Menunggu Download Video...")
                        time.sleep(3)  # Jeda 3 detik sebelum memeriksa kembali

            elif dropbox in linkDrive:
                logger.info(f"{taskId} - Type Link Dropbox")
                time.sleep(5)
                try:
                    driver.find_element(MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("Got it")').click()
                except NoSuchElementException:
                    pass
                wait.until(EC.element_to_be_clickable((MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().text("Export")'))).click()
                wait.until(EC.element_to_be_clickable((MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().text("Save to device")'))).click()

                search_text = "Downloads" # Jika Sudah di Halaman Ini, Artinya Download Nya Sudah Selesai
                start_time = time.time()
                timeout = 180  # Batas waktu dalam detik (3 menit)

                while True:
                    if is_text_present_contains(search_text, driver):
                        logger.info(f"{taskId} - Berhasil Download Video")
                        break
                    else:
                        elapsed_time = time.time() - start_time
                        if elapsed_time > timeout:
                            logger.info(f"{taskId}  - Gagal Download Video: Waktu habis")
                            subprocess.run(["adb", "-s", deviceUdid, "shell", "am", "force-stop", "com.dropbox.android"])  # Terminate App Dropbox
                            driver.quit()
                            break

                        logger.info(f"{taskId} - Menunggu Download Video...")
                        time.sleep(3)  # Jeda 3 detik sebelum memeriksa kembali

                wait.until(EC.element_to_be_clickable((MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().text("SAVE")'))).click()

            else:
                logger.info(f"{taskId} Link Salah : {drive}' Ataupun '{dropbox}' tidak ditemukan dalam Link.")

            time.sleep(10)
            subprocess.run(["adb", "-s", deviceUdid, "shell", "input", "keyevent", "3"])  # Home
            subprocess.run(["adb", "-s", deviceUdid, "shell", "am", "force-stop", "com.google.android.apps.docs"])  # Terminate App Google Drive
            # subprocess.run(["adb", "-s", deviceUdid, "shell", "am", "force-stop", "com.dropbox.android"])  # Terminate App Dropbox
            print(f"{deviceUdid} - Close Aplikasi Google Drive / Dropbox")

            time.sleep(3)
            # Pilih Link Sound Tiktok
            subprocess.run(["adb", "-s", deviceUdid, "shell", "pm", "clear","net.fast_notepad_notes_app.fastnotepad"])  # Membersihkan Aplikasi Notepad
            time.sleep(3)

            link_sound = [
                'https://vt.tiktok.com/ZSNUG35xA/',  # SATU VIRUS MENGGUNCANG DUNIA
                'https://vt.tiktok.com/ZSNUGtwEH/',  # DJ MALAM PAGI
                'https://vt.tiktok.com/ZSNyeMrFN/',  # MIMI CINCA PIPI# JANGAN DI BIKIN RUNYAM NANTI NYA KE BABLASAN BERARTI MAIN NYA KURANG JAUH BANG
                'https://vt.tiktok.com/ZSNPMxbaj/', 
                'https://vt.tiktok.com/ZSNyeHUUr/',  # RILL CUYY 
            ]

            # Cek apakah variabel 'sound' kosong atau berisi 'nan' , jika kosong maka mengambil dari list array link_sound
            if sound is None or sound == "":
                sound = random.choice(link_sound)
            logger.info(f"{taskId} - Sound yang digunakan : {sound}")
            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Fast Notepad")'))).click()
            wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/fab'))).click()
            wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).click()
            wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/editText'))).send_keys(sound)
            wait.until(EC.element_to_be_clickable((MobileBy.XPATH, '//android.widget.ImageButton[@content-desc="Navigate up"]'))).click()
            wait.until(EC.element_to_be_clickable((MobileBy.ID, 'net.fast_notepad_notes_app.fastnotepad:id/text1'))).click()
            time.sleep(3)
            TouchAction(driver).tap(None, 276, 291).perform()  # CLICK LINK URL
            time.sleep(10)

            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Use this sound")'))).click()
            time.sleep(10)
            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR,'new UiSelector().textContains("Upload")')))  # Memastikan Sudah berada di Halaman Upload
            time.sleep(5)
            subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(876), str(1856)])  # Pilih Upload
            time.sleep(5)

            logger.info(f"{taskId} - Melakukan Upload Video")

            # HANDLER EROR SAAT BUKA MENU UPLOAD
            try:
                driver.find_element(MobileBy.XPATH, "//android.widget.TextView[@text='Introducing 10 minutes video']")
                button = driver.find_element(MobileBy.XPATH, "//android.widget.Button[@text='OK']")
                button.click()
            except NoSuchElementException:
                pass

            time.sleep(5)

            subprocess.run(["adb", "-s", deviceUdid, "shell", "input","tap", str(170), str(550)])  # Pilih Video Paling Pertama
            logger.info(f"{taskId} - Pilih Video Ter-Atas")
            time.sleep(5)

            # Edit Audio
            edit_volume_normal = False
            edit_volume_commercial = False
            edit_volume_commercial_sounds_dibawah = False #Menu Edit Sound Yang Tulisan Nya Beda Sendiri

            # Antisipasi Next Double 
            try:
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Select")')
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Next")').click()
            except NoSuchElementException:
                pass
                
            time.sleep(5)

            # Antisipasi Menu Sound edit_volume_commercial_sounds
            try:
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Sounds")')
                edit_volume_commercial_sounds_dibawah = True
            except NoSuchElementException:
                pass

            if volume is not None:
                subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(326), str(207)])  # Ke Menu Sound
                time.sleep(5)

                # MENCOBA MENENTUKAN INI MENU NORMAL ATAU COMMERCIAL
                try:
                    driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Volume")') # Indikator Berada di Halaman Edit Volume Normal
                    edit_volume_normal = True
                except NoSuchElementException:
                    edit_volume_commercial = True
                
                if edit_volume_commercial_sounds_dibawah:
                    edit_volume_normal = False
                    edit_volume_commercial = False
                
            time.sleep(5)

            if edit_volume_normal:
                logger.info(f"{taskId} - Edit Volume Dengan Menu Normal")
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Volume")').click()
                time.sleep(5)
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Original sound")') # Memastikan berada di Halaman Edit Volume
                subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(542), str(1726)])  # Memastikan Original Sound Volume 100
                time.sleep(3)

                # Adjust Volume Added Sound
                if volume <= 0:
                    subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(50), str(1992)]) 
                    logger.info(f"{taskId} - Berhasil Pilih Volume 0")
                elif volume <= 25:
                    subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(132), str(1992)])
                    logger.info(f"{taskId} - Berhasil Click Volume 25") 
                elif volume <= 50:
                    subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(292), str(1992)]) 
                    logger.info(f"{taskId} - Berhasil Click Volume 50")
                elif volume <= 75:
                    subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(417), str(1992)])
                    logger.info(f"{taskId} - Berhasil Click Volume 75") 
                else:
                    subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(544), str(1992)])  # Sisanya Volume Added Sound 100%
                    time.sleep(3)
                    subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(52), str(1715)])  # ORIGINAL SOUND JADI 0%
                    logger.info(f"{taskId} - Berhasil Click Volume 100%, dan Mengecilkan Video Original jadi 0%")
                
                time.sleep(3)
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Done")').click() # Selesai Edit Volume

            if edit_volume_commercial:
                logger.info(f"{taskId} - Edit Volume Dengan Menu Commercial")
                subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(78), str(143)]) # Close Commercial Sound Menu
                time.sleep(5)
                subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(978), str(1287)]) # More
                time.sleep(3)
                
                # SWIPE UNTUK KE MENU SOUND 
                start_x = 976
                start_y = 1616
                end_x = 985
                end_y = 609
                driver.swipe(start_x, start_y, end_x, end_y, duration=400)

                time.sleep(3)

                subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(972), str(1797)]) # Click Volume

                time.sleep(5)
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Original sound")') # Memastikan berada di Halaman Edit Volume
                subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(542), str(1726)])  # Memastikan Original Sound Volume 100
                time.sleep(3)

                # Adjust Volume Added Sound
                if volume <= 0:
                    subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(50), str(1992)]) 
                    logger.info(f"{taskId} - Berhasil Pilih Volume 0")
                elif volume <= 25:
                    subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(132), str(1992)])
                    logger.info(f"{taskId} - Berhasil Click Volume 25") 
                elif volume <= 50:
                    subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(292), str(1992)]) 
                    logger.info(f"{taskId} - Berhasil Click Volume 50")
                elif volume <= 75:
                    subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(417), str(1992)])
                    logger.info(f"{taskId} - Berhasil Click Volume 75") 
                else:
                    subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(544), str(1992)])  # Sisanya Volume Added Sound 100%
                    time.sleep(3)
                    subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(52), str(1715)])  # ORIGINAL SOUND JADI 0%
                    logger.info(f"{taskId} - Berhasil Click Volume 100%, dan Mengecilkan Video Original jadi 0%")
                
                time.sleep(3)
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Done")').click() # Selesai Edit Volume

            if edit_volume_commercial_sounds_dibawah:
                logger.info(f"{taskId} - Edit Volume Dengan Menu Commercial - Sound di Bawah")
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Volume")').click()
                time.sleep(5)

                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Original sound")') # Memastikan berada di Halaman Edit Volume
                subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(542), str(1726)])  # Memastikan Original Sound Volume 100
                time.sleep(3)

                # Adjust Volume Added Sound
                if volume <= 0:
                    subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(50), str(1992)]) 
                    logger.info(f"{taskId} - Berhasil Pilih Volume 0")
                elif volume <= 25:
                    subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(132), str(1992)])
                    logger.info(f"{taskId} - Berhasil Click Volume 25") 
                elif volume <= 50:
                    subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(292), str(1992)]) 
                    logger.info(f"{taskId} - Berhasil Click Volume 50")
                elif volume <= 75:
                    subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(417), str(1992)])
                    logger.info(f"{taskId} - Berhasil Click Volume 75") 
                else:
                    subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(544), str(1992)])  # Sisanya Volume Added Sound 100%
                    time.sleep(3)
                    subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(52), str(1715)])  # ORIGINAL SOUND JADI 0%
                    logger.info(f"{taskId} - Berhasil Click Volume 100%, dan Mengecilkan Video Original jadi 0%")

                time.sleep(3)
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Done")').click() # Selesai Edit Volume

            time.sleep(5)
            driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Next")').click()

            time.sleep(10)

            try:
                # MAKSUDNYA DON'T ALLOW, Turn On Precise Location
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("Turn on precise location")')
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("allow")').click()
            except NoSuchElementException:
                pass

            try:
                # OK Precise Location
                button_ok = driver.find_element(MobileBy.XPATH, '//android.widget.Button[@text="OK"]')
                button_ok.click()
            except NoSuchElementException:
                pass

            logger.info(f"{taskId} - Memasukkan Deskripsi")
            edit_text = wait.until(EC.presence_of_element_located((By.CLASS_NAME, 'android.widget.EditText')))  # Click Deskripsi
            edit_text.click()

            # Masukkan Text Kedalam Deksripsi
            edit_text.send_keys(f'{description} ')
            time.sleep(5)

            # Click Tengah Layar Untuk kembali ke Menu Awal
            subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(520), str(883)])
            time.sleep(5)

            daftar_produk = []
            if products and products.lower() != 'nan':
                daftar_produk = products.split(',')

            if not daftar_produk or daftar_produk == ['nan']:
                logger.info(f"{taskId} - Daftar produk kosong atau 'nan'. Proses dilewati.")
                print()
            else:
                logger.info(f"{taskId} - Memasukkan Produk")
                jumlah_pengulangan = len(daftar_produk)
                for i in range(jumlah_pengulangan):

                    if not daftar_produk[i].strip():
                        continue  # Lewati pengulangan jika produk tidak ada

                    cari_produk = '"' + daftar_produk[i].strip() + '"'

                    add_link = wait.until(EC.presence_of_element_located((MobileBy.XPATH, "//android.widget.TextView[@text='Add link']")))
                    x_coordinate = add_link.location['x']
                    y_coordinate = add_link.location['y']
                    action = TouchAction(driver)
                    action.tap(x=x_coordinate, y=y_coordinate).perform()

                    time.sleep(5)

                    add_product = wait.until(EC.presence_of_element_located((MobileBy.XPATH, "//android.widget.TextView[@text='Product']")))
                    x_coordinate = add_product.location['x']
                    y_coordinate = add_product.location['y']
                    action = TouchAction(driver)
                    action.tap(x=x_coordinate, y=y_coordinate).perform()

                    time.sleep(5)

                    wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Add product links")'))) # Memastikan berada di Halaman Add product
                    # Click Search Box
                    subprocess.run(["adb", "-s", deviceUdid, "shell", "input", "tap", str(230), str(289)])
                    time.sleep(5)

                    wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Add product links")'))) # Memastikan berada di Halaman Add product
                    send_text_via_adb_shell(cari_produk, deviceUdid)  # Cari Product

                    # Enter Nama Produk yang Sudah di Masukkan
                    subprocess.run(["adb", "-s", deviceUdid,"shell", "input", "keyevent", "66"])
                    time.sleep(5)

                    # Click Add Product Paling Atas
                    subprocess.run(["adb", "-s", deviceUdid, "shell", "input", "tap", str(917), str(700)])
                    time.sleep(5)

                    # Enter Nama Produk yang Sudah di Masukkan
                    subprocess.run(["adb", "-s", deviceUdid,"shell", "input", "keyevent", "66"])
                    time.sleep(5)

                    try:
                        wait.until(EC.element_to_be_clickable((MobileBy.XPATH, '//com.lynx.tasm.behavior.ui.text.FlattenUIText[@content-desc="Add"]'))).click()
                        time.sleep(5)
                    except TimeoutException:
                        # Dont Show This Again
                        subprocess.run(["adb", "-s", deviceUdid, "shell", "input", "tap", str(546), str(1542)])
                        try:
                            wait.until(EC.element_to_be_clickable((MobileBy.XPATH, '//com.lynx.tasm.behavior.ui.text.FlattenUIText[@content-desc="Add"]'))).click()
                        except TimeoutException:
                            time.sleep(5)
                            pass

                    logger.info(f"{taskId} - Sukses Memasukkan Produk")

            time.sleep(5)

            try:
                driver.find_element(MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().textContains("I accept the")')
                subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(71), str(2035)])  # I accept
            except NoSuchElementException:
                pass

            time.sleep(5)
            wait.until(EC.presence_of_element_located((MobileBy.ANDROID_UIAUTOMATOR, 'new UiSelector().text("Post")')))
            subprocess.run(["adb", "-s", deviceUdid, "shell","input", "tap", str(802), str(2194)])  # Click Post

            # KONFIRMASI BERHASIL UPLOAD
            time.sleep(5)
            subprocess.run(["adb", "-s", deviceUdid, "shell","input", "keyevent", "3"])  # Home
            time.sleep(3)
            # Swipe ke bawah
            start_x = 600
            start_y = 70
            end_x = 600
            end_y = 700
            driver.swipe(start_x, start_y, end_x, end_y, duration=400)

            # Menunggu Video Upload
            search_text = "Upload complete"
            start_time = time.time()
            timeout = 150  # Batas waktu dalam detik (2 menit)

            while True:
                if is_text_present_contains(search_text, driver):
                    logger.info(f"{taskId} - Sukses Posting Video")
                    break
                else:
                    elapsed_time = time.time() - start_time

                    if elapsed_time > timeout:
                        logger.info(f"{taskId} - Gagal Upload Video: Waktu habis")
                        # Terminate App TikTok
                        subprocess.run(["adb", "-s", deviceUdid, "shell", "am", "force-stop", "com.ss.android.ugc.trill"])
                        driver.quit()
                        return {'status': 'error', 'task_id': taskId, 'message': "Gagal Upload Video: Waktu habis"}

                    logger.info(f"{taskId} - Menunggu Upload Video...")
                    time.sleep(3)  # Jeda 3 detik sebelum memeriksa kembali

            time.sleep(5)
            subprocess.run(["adb", "-s", deviceUdid, "shell","input", "keyevent", "3"])  # Kembali Ke Home

            driver.quit()
            return {'status': 'success', 'task_id': taskId, 'message': 'Success Upload'}

        except Exception as e:
            tb = traceback.extract_tb(e.__traceback__)
            error_info = tb[0]  # Mengambil informasi dari frame pertama
            error_file = error_info.filename
            error_line = error_info.lineno
            logger.info(f"{taskId} - Terjadi kesalahan pada file '{error_file}', baris ke-{error_line} ")
            take_screenshot(taskId, driver)
            subprocess.run(["adb", "-s", deviceUdid, "shell", "am", "force-stop","com.google.android.apps.docs"])  # Terminate App Drive
            subprocess.run(["adb", "-s", deviceUdid, "shell", "am", "force-stop", "com.dropbox.android"])  # Terminate App Dropbox
            subprocess.run(["adb", "-s", deviceUdid, "shell", "am", "force-stop","com.ss.android.ugc.trill"])  # Terminate App TikTok
            subprocess.run(["adb", "-s", deviceUdid, "shell", "am","force-stop", "com.termux"])  # Terminate App XBackup
            subprocess.run(["adb", "-s", deviceUdid, "shell","input", "keyevent", "3"])  # Home
            driver.quit()
            return {'status': 'error', 'task_id': taskId, 'message': f"Terjadi kesalahan pada file '{error_file}', baris ke-{error_line}"}

    except Exception as e:
        return {'status': 'error', 'task_id': taskId, 'message': str(e)}
