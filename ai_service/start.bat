@echo off
echo Starting TuniVoyage AI Microservice...
echo Port: 8001
echo.
python -m uvicorn main:app --host 127.0.0.1 --port 8001 --reload
