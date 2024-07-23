from core import Query as query

TABLE_CRON = 'actions'


def getCron():
    selectColumns = '*'
    joinTables = []
    conditions = 'status=2 OR status=5 '
    orderBy = ''
    limit = ''

    return query.selectData(TABLE_CRON, selectColumns, '', joinTables, conditions, orderBy, limit)


def updateCronStatusById(id, status, pid=""):

    data = {
        "status": status,
        "pid": pid,
    }
    conditions = {
        'id': id
    }
    return query.updateData(TABLE_CRON, data, conditions)
