from core import Query as query

TABLE_DEVICE = 'device'
TABLE_ACCOUNT = 'account'
TABLE_LS_CMTS = 'ls_comments'
TABLE_LS_LIKES = 'ls_likes'
TABLE_LIST_CMTS = 'list_comments'
TABLE_LIST_CMTS_USED = 'list_comments_used'
TABLE_CAT_CMTS = 'cat_comments'


######## DIBAWAH INI FUNGSI UNTUK LIST COMMENT USED ########
def getListCommentsByCategoryId(cat_id):
    selectColumns = f"*"
    joinTables = {}
    conditions = f"cat_cmnt_id = {cat_id} "
    order_by = ''
    limit = ''

    return query.selectData(TABLE_LIST_CMTS, selectColumns, '', joinTables, conditions, order_by, limit)


def getListCommentsById(task_id, cat_id):
    selectColumns = f"{TABLE_LIST_CMTS}.id AS id, {TABLE_LIST_CMTS}.cat_cmnt_id AS cat_cmnt_id, {TABLE_LIST_CMTS}.comment AS comment"
    subQueryCommentUsed = f" (SELECT DISTINCT comment_id FROM {TABLE_LIST_CMTS_USED} lcu WHERE task_id = {task_id}) AS used"
    joinTables = {
        subQueryCommentUsed: f"{TABLE_LIST_CMTS}.id = used.comment_id"
    }
    conditions = f"{TABLE_LIST_CMTS}.cat_cmnt_id = {cat_id} AND used.comment_id IS NULL "
    order_by = ''
    group_by = ''
    limit = ''

    return query.selectData(TABLE_LIST_CMTS, selectColumns, 'LEFT JOIN', joinTables, conditions, order_by, group_by, limit)


######## DIBAWAH INI FUNGSI UNTUK LIST COMMENT USED ########
def setCommentUsed(data):
    return query.insertData(TABLE_LIST_CMTS_USED, data)


def deleteCommentUsedByTaskId(id):
    conditions = {
        'task_id': id
    }

    return query.deleteData(TABLE_LIST_CMTS_USED, conditions)


######## DIBAWAH INI FUNGSI UNTUK COMMENT ########
def getTaskLsComments():
    try:
        results = query.selectData(TABLE_LS_CMTS)
        return results
    except Exception as e:
        raise e


def getTaskLsCommentsById(id):
    selectColumns = f"*"
    joinTables = {}
    conditions = f"id = {id}"
    order_by = ''
    limit = ''

    return query.selectSingleData(TABLE_LS_CMTS, selectColumns, '', joinTables, conditions, order_by, limit)


def getTaskLsCommentsByStatus(status):
    selectColumns = f"*"
    joinTables = {}
    conditions = f" status = {status} "
    order_by = ''
    limit = ''

    return query.selectData(TABLE_LS_CMTS, selectColumns, '', joinTables, conditions, order_by, limit)

def getTaskLsCommentsByLiveStatus(status):
    selectColumns = f"*"
    joinTables = {}
    conditions = f" live_status = {status} "
    order_by = ''
    limit = ''

    return query.selectData(TABLE_LS_CMTS, selectColumns, '', joinTables, conditions, order_by, limit)


def updateTaskLsCommentsLiveStatusById(id, live_status):

    data = {
        "live_status": live_status
        
    }
    conditions = {
        'id': id
    }
    
    return query.updateData(TABLE_LS_CMTS, data, conditions)


def updateTaskLsCommentsStatusById(id, status, message=""):

    data = {
        "status": status,
        "message": message
    }
    conditions = {
        'id': id
    }
    return query.updateData(TABLE_LS_CMTS, data, conditions)

def updateTaskLsCommentsLiveStatusById(id, live_status):

    data = {
        "live_status": live_status
        
    }
    conditions = {
        'id': id
    }
    
    return query.updateData(TABLE_LS_CMTS, data, conditions)

def updateTaskLsCommentsMessageById(id, message):

    data = {
        "message": message,
        
    }
    conditions = {
        'id': id
    }

    return query.updateData(TABLE_LS_CMTS, data, conditions)


def updateTaskLsCommentsDataById(id, data):
    conditions = {
        'id': id
    }
    return query.updateData(TABLE_LS_CMTS, data, conditions)




######## DIBAWAH INI FUNGSI UNTUK LIKES ########

def getTaskLsLikes():
    try:
        results = query.selectData(TABLE_LS_LIKES)
        return results
    except Exception as e:
        raise e


def getTaskLsLikesById(id):
    selectColumns = f"*"
    joinTables = {}
    conditions = f"id = {id}"
    order_by = ''
    limit = ''

    return query.selectSingleData(TABLE_LS_LIKES, selectColumns, '', joinTables, conditions, order_by, limit)


def getListLikesByStatus(status):
    selectColumns = f"*"
    joinTables = {}
    conditions = f"status = {status}"
    order_by = ''
    limit = ''

    return query.selectData(TABLE_LS_LIKES, selectColumns, '', joinTables, conditions, order_by, limit)


def updateTaskLsLikesStatusById(id, status, message=""):

    data = {
        "status": status,
        "message": message
    }
    conditions = {
        'id': id
    }
    return query.updateData(TABLE_LS_LIKES, data, conditions)


def updateTaskLsLikesDataById(id, data):
    conditions = {
        'id': id
    }
    return query.updateData(TABLE_LS_LIKES, data, conditions)

def updateTaskLsLikesMessageById(id, message):

    data = {
        "message": message,
        
    }
    conditions = {
        'id': id
    }

    return query.updateData(TABLE_LS_LIKES, data, conditions)

