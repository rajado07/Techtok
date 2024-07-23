import time
from helper import logger

# Buat logger
logger = logger.create_logger('log/tes_cron.log', 'tes_cron')

def log_test():
    try:
        for i in range(1, 20):
            logger.info(f"Test {i}")  
            time.sleep(5)  
        logger.info(f"Selesai")  
    except Exception as e:
        logger.error(f"An error occurred: {e}")  

if __name__ == "__main__":
    log_test()
