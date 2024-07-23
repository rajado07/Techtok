from fastapi import FastAPI, Request
import subprocess
import json
import logging
import asyncio

app = FastAPI()

# Konfigurasi logging
logging.basicConfig(level=logging.INFO)

async def run_python_script(script_name, data):
    python_script = f"{script_name}.py"
    try:
        # Jalankan program Python
        result = await asyncio.create_subprocess_exec(
            "python3", python_script, json.dumps(data),
            stdout=subprocess.PIPE,
            stderr=subprocess.PIPE
        )
        stdout, stderr = await result.communicate()
        output = stdout.decode().strip()

        if stderr:
            logging.error(f"Error running script {python_script}: {stderr.decode().strip()}")
            return {"status": "error", "error": stderr.decode().strip()}

        try:
            response_data = json.loads(output)
            return response_data
        except json.JSONDecodeError:
            return {"status": "error", "message": "Invalid JSON output from script", "output": output}

    except Exception as e:
        logging.exception("Exception occurred while running script")
        return {"status": "exception", "message": str(e)}

@app.post("/run-task")
async def run_script(request: Request):
    data = await request.json()
    script_name = data.get("script_name")

    # Run the task asynchronously
    result = await run_python_script(script_name, data)
    return result
