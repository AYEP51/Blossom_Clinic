"""USB camera QR check-in. Configure environment variables before running."""
import os
import time
import cv2
import requests

url = os.environ['CLINIC_CHECKIN_URL']
token = os.environ['CLINIC_SCANNER_TOKEN']
camera = cv2.VideoCapture(int(os.environ.get('CLINIC_CAMERA_INDEX', '0')))
if not camera.isOpened():
    raise RuntimeError('Camera unavailable. Check camera index and device permissions.')
detector = cv2.QRCodeDetector()
last = {}
status = 'Show your Blossom booking QR'
try:
    while True:
        ok, frame = camera.read()
        if not ok:
            break
        value, _, _ = detector.detectAndDecode(frame)
        if value.startswith('BC-') and len(value) <= 42 and time.monotonic() - last.get(value, 0) > 15:
            last[value] = time.monotonic()
            try:
                response = requests.post(url, json={'qr_code': value}, headers={'X-Clinic-Scanner-Key': token, 'Accept': 'application/json'}, timeout=10)
                data = response.json()
                status = 'Queue: ' + data.get('queue_number', '') if response.ok else data.get('message', 'Check-in unsuccessful')
            except (requests.RequestException, ValueError):
                status = 'Connection unavailable. Please ask reception.'
        cv2.putText(frame, status[:90], (15, 35), cv2.FONT_HERSHEY_SIMPLEX, .6, (40, 210, 150), 2)
        cv2.imshow('Blossom Clinic check-in - Q to exit', frame)
        if cv2.waitKey(1) & 0xFF == ord('q'):
            break
finally:
    camera.release()
    cv2.destroyAllWindows()
