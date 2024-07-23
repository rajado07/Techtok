from model import Device as devices
import subprocess
from helper import logger

logger = logger.create_logger('log/device.log', 'device_logger')


def start_appium_server(port):
    command = f'appium -p {port}'
    subprocess.Popen(command, shell=True)


deviceData = devices.getDevice()
for device in deviceData:
    logger.info(f"Device Data : {device}")
    start_appium_server(device['server_port'])
