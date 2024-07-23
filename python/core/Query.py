from core import Config as db


def insertData(table, data):
    try:
        columns = []
        placeholders = []
        values = {}

        for column, value in data.items():
            columns.append(column)
            placeholders.append('{}'.format(value))
            values[':{}'.format(column)] = value

        columnList = ', '.join(columns)
        placeholderList = ', '.join(placeholders)

        sql = "INSERT INTO {} ({}) VALUES ({})".format(
            table, columnList, placeholderList)
        conn = db.connection()
        cursor = conn.cursor()
        cursor.execute(sql)

        newId = cursor.lastrowid

        conn.commit()

        return newId

    except Exception as e:
        print(f"Error executing query: {str(e)}")
        return None

    finally:
        cursor.close()
        conn.close()


def selectData(table, columns='*', joinType='', joins={}, conditions='', orderBy='', groupBy='', limit=''):
    sql = ''
    try:
        # Prepare the SELECT query
        sql = f"SELECT {columns} FROM `{table}`"

        # Add joins if provided
        if joins:
            for join_table, join_condition in joins.items():
                sql += f" {joinType} {join_table} ON {join_condition}"

        # Add conditions if provided
        if conditions:
            sql += f" WHERE {conditions}"

        # Add GROUP BY clause if provided
        if groupBy:
            sql += f" GROUP BY {groupBy}"

        # Add order by clause if provided
        if orderBy:
            sql += f" ORDER BY {orderBy}"

        # Add limit clause if provided
        if limit:
            sql += f" LIMIT {limit}"

        # print("Generated Query :", sql)
        # Prepare and execute the query
        conn = db.connection()
        cursor = conn.cursor()
        cursor.execute(sql)

        # Fetch the results
        results = cursor.fetchall()

        # Get column names
        columns = [column[0] for column in cursor.description]

        # Create a list of dictionaries with column names as keys
        data = [dict(zip(columns, row)) for row in results]

        return data
    except Exception as e:
        print(f"Error executing query: {str(e)}")
        return None
    finally:
        cursor.close()
        conn.close()


def selectSingleData(table, columns='*', joinType='', joins={}, conditions='', orderBy='', groupBy='', limit=''):
    sql = ''
    try:
        # Prepare the SELECT query
        sql = f"SELECT {columns} FROM {table}"

        if not isinstance(joins, dict):
            joins = {}

        # Add joins if provided
        if joins:
            for join_table, join_condition in joins.items():
                sql += f" {joinType} {join_table} ON {join_condition}"

        # Add conditions if provided
        if conditions:
            sql += f" WHERE {conditions}"

        # Add GROUP BY clause if provided
        if groupBy:
            sql += f" GROUP BY {groupBy}"

        # Add order by clause if provided
        if orderBy:
            sql += f" ORDER BY {orderBy}"

        # Add limit clause if provided
        if limit:
            sql += f" LIMIT {limit}"

        # Prepare and execute the query
        conn = db.connection()
        cursor = conn.cursor()
        cursor.execute(sql)

        # Fetch the results
        result = cursor.fetchone()

        # If result is not None, convert it into a dictionary
        if result is not None:
            # Get column names
            columns = [column[0] for column in cursor.description]

            # Create a dictionary with column names as keys
            data = dict(zip(columns, result))
        else:
            data = None

        return data
    except Exception as e:
        print(f"Error executing query: {str(e)}")
        return None
    finally:
        cursor.close()
        conn.close()


def updateData(table, data, conditions):
    conn = db.connection()
    cursor = conn.cursor()
    try:
        # Prepare the UPDATE query
        sql = f"UPDATE {table} SET "
        updateFields = []
        updateValues = []
        for field, value in data.items():
            updateFields.append(f"{field} = %s")
            updateValues.append(value)
        sql += ', '.join(updateFields)

        # Add conditions if provided
        if conditions:
            sql += ' WHERE '
            conditionsArr = []
            conditionsValues = []
            for field, value in conditions.items():
                conditionsArr.append(f"{field} = %s")
                conditionsValues.append(value)
            sql += ' AND '.join(conditionsArr)

        # Execute the query
        cursor.execute(sql, tuple(updateValues + conditionsValues))

        # Commit the changes
        conn.commit()

        # Return the number of affected rows
        return cursor.rowcount
    except Exception as e:
        print(str(e))
        return str(e)
    finally:
        cursor.close()
        conn.close()


def deleteData(table, conditions):
    conn = db.connection()  # Pastikan db.connection() mengembalikan koneksi MySQL yang valid
    cursor = conn.cursor()
    try:
        # Prepare the DELETE query
        sql = f"DELETE FROM {table}"

        # Add conditions if provided
        if conditions:
            sql += ' WHERE '
            conditionsArr = []
            conditionsValues = []
            for field, value in conditions.items():
                conditionsArr.append(f"{field} = %s")
                conditionsValues.append(value)
            sql += ' AND '.join(conditionsArr)

        # Execute the query
        cursor.execute(sql, tuple(conditionsValues))

        # Commit the changes
        conn.commit()

        # Return the number of affected rows
        return cursor.rowcount
    except Exception as e:
        print(str(e))
        return str(e)
    finally:
        cursor.close()
        conn.close()

def incrementData(table, data, conditions, increment_fields=None):
    conn = db.connection()
    cursor = conn.cursor()
    try:
        # Prepare the UPDATE query
        sql = f"UPDATE {table} SET "
        updateFields = []
        updateValues = []
        for field, value in data.items():
            if field in increment_fields:
                updateFields.append(f"{field} = {field} + %s")
            else:
                updateFields.append(f"{field} = %s")
            updateValues.append(value)
        sql += ', '.join(updateFields)

        # Add conditions if provided
        if conditions:
            sql += ' WHERE '
            conditionsArr = []
            conditionsValues = []
            for field, value in conditions.items():
                conditionsArr.append(f"{field} = %s")
                conditionsValues.append(value)
            sql += ' AND '.join(conditionsArr)

        # Execute the query
        cursor.execute(sql, tuple(updateValues + conditionsValues))

        # Commit the changes
        conn.commit()

        # Return the number of affected rows
        return cursor.rowcount
    except Exception as e:
        print(str(e))
        return str(e)
    finally:
        cursor.close()
        conn.close()
