from core import Query as query

TABLE_DEVICE = 'device'
TABLE_ACCOUNT = 'account'
TABLE_CAT_CMTS = 'cat_comments'
TABLE_LIST_CMTS = 'list_comments'
TABLE_EG_COMMENT = 'eg_comments'
TABLE_EG_VIEWS_HOME = 'engagement_views'
TABLE_EG_VIEWS_TARGETED = 'eg_views_targeted'


# COMMENT LIST SECTION
def getListCommentsById(id):
    selectColumns = f"*"
    joinTables = {}
    conditions = f"id = {id}"
    order_by = ''
    limit = ''

    return query.selectSingleData(TABLE_LIST_CMTS, selectColumns, '', joinTables, conditions, order_by, limit)


def getListCommentsByCategoryId(id):
    selectColumns = f"*"
    joinTables = {}
    conditions = f"cat_cmnt_id = {id}"
    order_by = ''
    limit = ''

    return query.selectData(TABLE_LIST_CMTS, selectColumns, '', joinTables, conditions, order_by, limit)


def getListCommentsNotUsedByCategoryId(id):
    selectColumns = f"*"
    joinTables = {}
    conditions = f"cat_cmnt_id = {id} AND is_used IS FALSE "
    order_by = ''
    limit = ''

    return query.selectData(TABLE_LIST_CMTS, selectColumns, '', joinTables, conditions, order_by, limit)


# ENGAGEMENT COMMENT
def getTaskEgComment():
    try:
        selectColumns = f'*'
        joinTables = {}
        conditions = ''
        orderBy = ' id DESC '
        groupBy = f''
        limit = ''

        return query.selectData(TABLE_EG_COMMENT, selectColumns, '', joinTables, conditions, orderBy, groupBy, limit)
    except Exception as e:
        raise e


def getTaskEgCommentById(id):
    selectColumns = f"*"
    joinTables = {}
    conditions = f" id = {id} "
    orderBy = ''
    limit = ''

    return query.selectSingleData(TABLE_EG_COMMENT, selectColumns, '', joinTables, conditions, orderBy, limit)


def getTaskEgCommentByStatus(status):
    selectColumns = f"*"
    joinTables = {}
    conditions = f" status = {status} "
    orderBy = ' id ASC '
    limit = ''

    return query.selectData(TABLE_EG_COMMENT, selectColumns, '', joinTables, conditions, orderBy, limit)


def getTaskEgCommentNotUseByStatus(status):
    selectColumns = f"*"
    joinTables = {}
    conditions = f" status = {status} AND is_used = 0"
    orderBy = ''
    limit = ''

    return query.selectData(TABLE_EG_COMMENT, selectColumns, '', joinTables, conditions, orderBy, limit)


def updateTaskEgCommentStatusById(id, status, message=""):

    data = {
        "status": status,
        "message": message
    }
    conditions = {
        'id': id
    }
    return query.updateData(TABLE_EG_COMMENT, data, conditions)


def updateEgCommentStatus(id, status, message=""):

    data = {
        "status": status,
        "message": message
    }
    conditions = {
        'id': id
    }
    return query.updateData(TABLE_EG_COMMENT, data, conditions)


def updateEgCommentById(id, data):
    conditions = {
        'id': id
    }
    return query.updateData(TABLE_EG_COMMENT, data, conditions)


# ENGAGEMENT VIEWS HOME SECTION
def getTaskEgViews():
    try:
        selectColumns = f'*'
        joinTables = {}
        conditions = ''
        orderBy = ''
        groupBy = f''
        limit = ''

        return query.selectData(TABLE_EG_VIEWS_HOME, selectColumns, 'JOIN', joinTables, conditions, orderBy, groupBy, limit)
    except Exception as e:
        raise e


def getTaskEgViewsById(id):
    selectColumns = f"*"
    joinTables = {}
    conditions = f"id = {id}"
    order_by = ''
    limit = ''

    return query.selectSingleData(TABLE_EG_VIEWS_HOME, selectColumns, '', joinTables, conditions, order_by, limit)


def getTaskEgViewsByStatus(status):
    selectColumns = f"*"
    joinTables = {}
    conditions = f" status = {status} "
    order_by = ''
    limit = ''

    return query.selectData(TABLE_EG_VIEWS_HOME, selectColumns, '', joinTables, conditions, order_by, limit)


def updateTaskEgViewsStatusById(id, status, message=""):

    data = {
        "status": status,
        "message": message
    }
    conditions = {
        'id': id
    }
    return query.updateData(TABLE_EG_VIEWS_HOME, data, conditions)


def updateEgViewsStatus(id, status, message=""):

    data = {
        "status": status,
        "message": message
    }
    conditions = {
        'id': id
    }
    return query.updateData(TABLE_EG_VIEWS_HOME, data, conditions)

def updateTaskEgCommentsMessageById(id, message):

    data = {
        "message": message,
        
    }
    conditions = {
        'id': id
    }

    return query.updateData(TABLE_EG_VIEWS_HOME, data, conditions)

def incrementTaskEgViewsCount(id):

    data = {
        'views': 1 # Nilai yang ingin ditambahkan
    }
    conditions = {
        'id': id # Kondisi untuk menentukan baris mana yang akan diupdate
    }

    increment_fields = ['views']  # Tentukan kolom yang ingin diincrement
    
    return query.incrementData(TABLE_EG_VIEWS_HOME, data, conditions , increment_fields)
