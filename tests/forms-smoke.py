"""Exercise all three forms over loopback HTTP with the local SMTP fixture."""
from http.cookiejar import CookieJar
from pathlib import Path
from urllib.error import HTTPError
from urllib.parse import urlencode
from urllib.request import HTTPCookieProcessor, build_opener
import json
import os
import re
import socket
import subprocess
import tempfile
import time

ROOT = Path(__file__).resolve().parents[1]
ENV = {k: v for k, v in os.environ.items() if not k.startswith("ICSS_")}
ENV["ICSS_ENV_FILE"] = str(ROOT / "tests/fixtures/smtp.env")
ENV["ICSS_SMTP_HOST"] = "127.0.0.1"
ENV["ICSS_SMTP_PORT"] = "25252"
CONTACT = dict(form_type="contact", full_name="Test Visitor", email="test@example.net",
               phone="08000000000", message="Test enquiry")


def submit(client, fields, expected_status):
    try:
        response = client.open(url, urlencode(fields).encode(), timeout=10)
    except HTTPError as error:
        response = error
    with response:
        body = response.read()
        assert response.code == expected_status, (response.code, body)
        assert json.loads(body)["success"] == (expected_status == 200)


def deliver(client, fields, recipients):
    mock = subprocess.Popen(["php", "tests/mock-smtp-server.php"], cwd=ROOT,
                            env=dict(ENV, ICSS_EXPECT_RCPT=recipients), stdout=subprocess.PIPE)
    try:
        assert mock.stdout.readline().strip() == b"Ready"
        submit(client, fields, 200)
        assert mock.wait(timeout=5) == 0
    finally:
        mock.kill()
        mock.wait()


def question(client, fields):
    with client.open(url + "?challenge=" + fields["form_type"], timeout=5) as response:
        data = json.load(response)
    left, right = map(int, re.findall(r"\d+", data["question"]))
    return dict(fields, challenge_id=data["id"], answer=left + right)


def check_forms():
    registration = dict(CONTACT, form_type="registration", membership_interest="Graduate Member",
                        preferred_programme="Diploma")
    for fields in [CONTACT, registration]:
        client = build_opener(HTTPCookieProcessor(CookieJar()))
        submit(client, fields, 422)
        first, second = question(client, fields), question(client, fields)
        submit(client, dict(first, answer=99), 422)
        submit(client, first, 422)  # A question cannot be reused after a wrong answer.
        submit(build_opener(), second, 422)  # Questions are bound to the session.
        other = registration if fields is CONTACT else CONTACT
        submit(client, dict(second, **other), 422)  # A question belongs to just one form.
        deliver(client, second, "enquiries@example.org,icssresponse@gmail.com")
        submit(client, second, 429)

    client = build_opener(HTTPCookieProcessor(CookieJar()))
    for grade in ["Corporate Fellow", "Doctoral Fellow"]:
        submit(client, dict(question(client, registration), membership_interest=grade), 422)
    event = dict(CONTACT, form_type="event_registration", participant_category="Student",
                 organisation="Example Institute", attendance_mode="Virtual", message="")
    deliver(build_opener(), event, "registration@icss.ng")


if __name__ == "__main__":
    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        host, port = sock.getsockname()
        address = f"{host}:{port}"
    url = "http://" + address + "/send-mail.php"
    with tempfile.TemporaryDirectory() as sessions:
        server = subprocess.Popen(["php", "-d", f'session.save_path="{Path(sessions).as_posix()}"', "-S", address],
                                  cwd=ROOT, env=ENV)
        try:
            for attempt in range(50):
                try:
                    with socket.create_connection((host, port), timeout=0.2):
                        break
                except OSError:
                    time.sleep(0.1)
            else:
                raise RuntimeError("PHP test server did not start")
            check_forms()
            print("Both enquiry challenges, membership validation and all SMTP routes passed.")
        finally:
            server.terminate()
            server.wait()
