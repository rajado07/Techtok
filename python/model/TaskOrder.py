from core import Query as query

TABLE_ORDER = 'orders'
TABLE_PRODUCT = 'order_products'
TABLE_ACCOUNT = 'account'
TABLE_ADDRESS = 'address'
TABLE_DEVICE = 'device'
TABLE_ROOM = 'room'


def getTask():
    try:
        results = query.selectData(TABLE_ORDER)
        return results
    except Exception as e:
        raise e


def getOrderByStatusAndDeviceId(status, deviceId=''):

    selectColumns = f"{TABLE_ORDER}.id AS order_id, {TABLE_DEVICE}.serial_number AS udid, {TABLE_DEVICE}.system_port AS system_port, " \
        f"{TABLE_DEVICE}.server_port AS server_port, {TABLE_DEVICE}.no_hp AS no_hp, " \
        f"{TABLE_ACCOUNT}.username AS username,  {TABLE_ACCOUNT}.account_type AS account_type, {TABLE_ACCOUNT}.profile AS profile," \
        f"{TABLE_ORDER}.name AS order_name, {TABLE_ORDER}.status AS status, {TABLE_ORDER}.schedule AS schedule, " \
        f"{TABLE_ORDER}.schedule AS schedule, {TABLE_ORDER}.catatan AS catatan,  " \
        f"{TABLE_ROOM}.app_type AS app_type, " \
        f"{TABLE_ADDRESS}.name AS address_name"

    joinTables = {
        TABLE_ACCOUNT: f"{TABLE_ACCOUNT}.id = {TABLE_ORDER}.account_id",
        TABLE_DEVICE: f"{TABLE_DEVICE}.id = {TABLE_ACCOUNT}.device_id",
        TABLE_ADDRESS: f"{TABLE_ADDRESS}.id = {TABLE_ORDER}.address_id",
        TABLE_ROOM: f"{TABLE_ORDER}.room_id = {TABLE_ROOM}.id",
    }

    conditions = f"{TABLE_ORDER}.status = '{status}'"
    if deviceId:
        conditions = f"{TABLE_ORDER}.status = '{status}' AND {TABLE_DEVICE}.id = '{deviceId}'"

    order_by = ''
    limit = ''

    return query.selectData(TABLE_ORDER, selectColumns, 'JOIN', joinTables, conditions, order_by, limit)


def getTaskById(id):
    selectColumns = f"*"
    joinTables = {}
    conditions = f"id = {id}"
    order_by = ''
    limit = ''

    return query.selectSingleData(TABLE_ORDER, selectColumns, '', joinTables, conditions, order_by, limit)


def getProductByOrderId(Id):
    selectColumns = f"*"
    joinTables = {}
    conditions = f"order_id = {Id}"
    order_by = ''
    limit = ''

    return query.selectData(TABLE_PRODUCT, selectColumns, '', joinTables, conditions, order_by, limit)


def updateOrderStatusById(id, status, message=""):

    data = {
        "status": status,
        "message": message
    }
    conditions = {
        'id': id
    }
    return query.updateData(TABLE_ORDER, data, conditions)


def updateOrderDataById(id, data):
    conditions = {
        'id': id
    }
    return query.updateData(TABLE_ORDER, data, conditions)
