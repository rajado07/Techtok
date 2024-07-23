from model import Device as devices
import subprocess
from helper import logger

logger = logger.create_logger('log/kill_port.log', 'kill_port_logger')

deviceData = devices.getDevice()
for device in deviceData:
    serverPort = device['server_port']
    try:
        # Jalankan perintah npx kill-port untuk menghentikan port
        subprocess.run(['npx', 'kill-port', str(serverPort)])
        logger.info(f"Port {serverPort} telah dihentikan.")
    except Exception as e:
        logger.info(f"Gagal menghentikan port {serverPort}: {e}")
