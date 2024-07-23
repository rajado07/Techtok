import pymysql

def connection():
    conn = pymysql.connect(
        host="localhost",
        user="root",
        password="root",
        database="techtok"
    )
    return conn
