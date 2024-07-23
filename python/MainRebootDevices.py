import subprocess
import time
from model import Device as deviceModel


def run_adb_command(serial_number, command):
    adb_command = ['adb', '-s', serial_number] + command.split()
    result = subprocess.run(adb_command, capture_output=True, text=True)

    if result.returncode == 0:
        return True, None
    else:
        error_message = result.stderr.strip()
        return False, error_message

def check_adb_device_connected(serial_number):
    try:
        # Menjalankan perintah 'adb devices' dan menangkap outputnya
        result = subprocess.run(['adb', 'devices'], stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True)
        output = result.stdout
        
        # Memproses output untuk mengecek apakah serial number ada dalam daftar perangkat yang terhubung
        connected_devices = output.splitlines()[1:]  # Mengabaikan baris pertama yang merupakan header
        
        for device_info in connected_devices:
            if device_info.strip():  # Mengabaikan baris kosong
                device_serial, status = device_info.split('\t')
                if device_serial == serial_number and status == 'device':
                    return True
        return False
    except subprocess.SubprocessError as e:
        print(f"Error executing adb command: {e}")
        return False

while True:

    # print("Checking New Reboot Task")

    checkDeviceWaitToReboot = deviceModel.checkDeviceByStatus(5)

    for device in checkDeviceWaitToReboot:
        id = device['id']
        no_hp = device['no_hp']
        serial = device['serial_number']
        status = device['status']
        
        print(f"Device Id : {id} , No. HP: {no_hp}, Serial Number: {serial}, Status: {status}")
        
        reboot_device , error_message  = run_adb_command(serial, 'reboot')

        if reboot_device:
            deviceModel.updateDeviceStatusById(id, 6)
            print(f"Device with ID {id} rebooted successfully")
        else:
            print(f"Failed to reboot device with ID {id}. {error_message}")
        
        time.sleep(5)


    time.sleep(5)
        

    checkDeviceRebooting = deviceModel.checkDeviceByStatus(6)

    for device in checkDeviceRebooting:
        id = device['id']
        serial = device['serial_number']

        device_connected = check_adb_device_connected(serial)

        if device_connected:
            print(f"Perangkat dengan serial number {serial} terhubung.")
            deviceModel.updateDeviceStatusById(id, 1)
        else:
            print(f"Belum dapat terhubung dengan perangkat {serial}.")

        time.sleep(5)
    

    time.sleep(5)
  

        








