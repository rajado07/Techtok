from core import Query as query

TABLE_TASK = 'task'
TABLE_ACCOUNT = 'account'
TABLE_DEVICE = 'device'


def getTask():
    try:
        results = query.selectData(TABLE_TASK)
        return results
    except Exception as e:
        raise e


def getScheduleUploadByStatusAndDeviceId(status, deviceId=''):

    selectColumns = f"{TABLE_TASK}.id AS task_id, {TABLE_DEVICE}.serial_number AS udid, {TABLE_DEVICE}.system_port AS system_port, " \
        f"{TABLE_DEVICE}.server_port AS server_port, {TABLE_TASK}.link AS link, {TABLE_TASK}.description AS description, " \
        f"{TABLE_ACCOUNT}.username AS username, {TABLE_ACCOUNT}.is_affiliate AS is_affiliate, {TABLE_ACCOUNT}.profile AS profile, " \
        f"{TABLE_TASK}.name AS name, {TABLE_TASK}.status AS status, {TABLE_TASK}.sound AS sound, {TABLE_TASK}.volume AS volume, "\
        f"{TABLE_TASK}.products AS products, {TABLE_TASK}.schedule AS schedule"

    joinTables = {
        TABLE_ACCOUNT: f"{TABLE_ACCOUNT}.id = {TABLE_TASK}.account_id",
        TABLE_DEVICE: f"{TABLE_DEVICE}.id = {TABLE_ACCOUNT}.device_id"
    }

    conditions = f"{TABLE_TASK}.status = '{status}' AND {TABLE_TASK}.type = 'scheduleupload' AND {TABLE_ACCOUNT}.account_type = 'affiliate'"
    if deviceId:
        conditions = f"{TABLE_TASK}.status = '{status}' AND {TABLE_TASK}.type = 'scheduleupload' AND {TABLE_ACCOUNT}.account_type = 'affiliate' AND {TABLE_DEVICE}.id = '{deviceId}'"

    order_by = ''
    limit = ''

    return query.selectData(TABLE_TASK, selectColumns, 'JOIN', joinTables, conditions, order_by, limit)


def updateTaskScheduleStatus(id, status, message=""):

    data = {
        "status": status,
        "message": message
    }
    conditions = {
        'id': id
    }
    return query.updateData(TABLE_TASK, data, conditions)
