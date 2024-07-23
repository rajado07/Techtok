from core import Query as query

TABLE_DEVICE = 'devices'


def getDevice():
    selectColumns = '*'
    joinTables = []
    conditions = ''
    orderBy = ''
    limit = ''

    return query.selectData(TABLE_DEVICE, selectColumns, '', joinTables, conditions, orderBy, limit)


def getDeviceByType(type):
    selectColumns = '*'
    joinTables = []
    conditions = 'type = "{}"'.format(type)
    orderBy = ''
    limit = ''

    return query.selectData(TABLE_DEVICE, selectColumns, '', joinTables, conditions, orderBy, limit)


def getDeviceById(id):
    selectColumns = '*'
    joinTables = []
    conditions = f'id = "{id}"'
    orderBy = ''
    limit = ''

    return query.selectSingleData(TABLE_DEVICE, selectColumns, '', joinTables, conditions, orderBy, limit)


def getDeviceByGroupId(id):
    selectColumns = '*'
    joinTables = []
    conditions = f'device_group_id = "{id}"'
    orderBy = ''
    limit = ''

    return query.selectData(TABLE_DEVICE, selectColumns, '', joinTables, conditions, orderBy, limit)


def checkDeviceByGroupAndStatus(id,status_to_check):

    if not isinstance(status_to_check, list):
        status_to_check = [status_to_check]
    
    selectColumns = 'status'
    joinTables = []
    conditions = f'device_group_id = "{id}"'
    orderBy = ''
    limit = ''

    devices = query.selectData(TABLE_DEVICE, selectColumns, '', joinTables, conditions, orderBy, limit)

    for device in devices:
        if device['status'] not in status_to_check:
            return False  
    return True  # Jika semua perangkat memiliki status yang ingin di cek maka status true

def checkDeviceByStatus(status_to_check):
    selectColumns = '*'
    joinTables = []
    conditions = f'status = "{status_to_check}"'
    orderBy = ''
    limit = ''

    return query.selectData(TABLE_DEVICE, selectColumns, '', joinTables, conditions, orderBy, limit)


def updateDeviceStatusById(id, status):

    data = {
        "status": status
        
    }
    conditions = {
        'id': id
    }

    return query.updateData(TABLE_DEVICE, data, conditions)