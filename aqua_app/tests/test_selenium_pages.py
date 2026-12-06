import os
import shutil
import subprocess
import unittest
import uuid
from urllib.parse import urljoin, urlparse

from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait


BASE_URL = os.getenv("SELENIUM_BASE_URL", "http://localhost/aqua_app/").rstrip("/") + "/"
ADMIN_PASSWORD = os.getenv("AQUALARION_ADMIN_PASSWORD", "admin123")
STUDENT_SR_CODE = os.getenv("AQUALARION_STUDENT_SR_CODE", "23-79538")
APP_ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))

ADMIN_PAGES = (
    "admin/dashboard.php",
    "admin/alerts.php",
    "admin/battery-solar.php",
    "admin/maintenance.php",
    "admin/profile.php",
    "admin/students.php",
    "admin/water-quality.php",
)

STUDENT_PAGES = (
    "students/dashboard.php",
    "students/my-usage.php",
    "students/notifications.php",
    "students/profile.php",
    "students/water-info.php",
)


class AquaLarionBrowserTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        options = webdriver.ChromeOptions()
        if os.getenv("SELENIUM_HEADLESS", "1") != "0":
            options.add_argument("--headless=new")
        options.add_argument("--window-size=1440,1000")
        cls.driver = webdriver.Chrome(options=options)
        cls.wait = WebDriverWait(cls.driver, 10)
        cls.driver.get(BASE_URL)

    @classmethod
    def tearDownClass(cls):
        cls.driver.quit()

    def setUp(self):
        self.driver.delete_all_cookies()

    def open_page(self, path):
        self.driver.get(urljoin(BASE_URL, path))

    def assert_on_page(self, path):
        actual_path = urlparse(self.driver.current_url).path.rstrip("/")
        expected_path = urlparse(urljoin(BASE_URL, path)).path.rstrip("/")
        self.assertEqual(actual_path, expected_path)

    def login_as_admin(self):
        self.open_page("admin_login.php")
        self.driver.find_element(By.ID, "adminPassword").send_keys(ADMIN_PASSWORD)
        self.driver.find_element(By.ID, "btnSubmit").click()
        self.wait.until(lambda driver: "admin/dashboard.php" in driver.current_url)

    def login_as_student(self):
        if not STUDENT_SR_CODE:
            self.skipTest("Set AQUALARION_STUDENT_SR_CODE to run student notification tests.")
        self.open_page("login.php")
        self.driver.find_element(By.ID, "srCode").send_keys(STUDENT_SR_CODE)
        self.driver.find_element(By.ID, "confirmDetails").click()
        self.driver.find_element(By.ID, "btnSubmit").click()
        self.wait.until(lambda driver: "/students/" in driver.current_url)

    def run_php_database_script(self, script, values):
        php_cli = os.getenv("PHP_EXECUTABLE") or shutil.which("php")
        if not php_cli and os.path.isfile(r"C:\xampp\php\php.exe"):
            php_cli = r"C:\xampp\php\php.exe"
        if not php_cli:
            self.skipTest("PHP CLI is required to create and clean up notification test records.")

        env = os.environ.copy()
        env.update(values)
        result = subprocess.run(
            [php_cli, "-r", script],
            cwd=APP_ROOT,
            env=env,
            capture_output=True,
            text=True,
            check=False,
        )
        if result.returncode != 0:
            self.fail(f"PHP test fixture command failed: {result.stderr or result.stdout}")
        return result.stdout.strip()

    def create_test_alert(self, marker):
        output = self.run_php_database_script(
            "require 'connection.php'; "
            "$stmt = $pdo->prepare(\"INSERT INTO alerts (title, details, severity, is_read) "
            "VALUES (?, ?, 'warning', 0)\"); "
            "$stmt->execute([getenv('SELENIUM_TEST_MARKER'), 'Selenium test alert']); "
            "echo $pdo->lastInsertId();",
            {"SELENIUM_TEST_MARKER": marker},
        )
        return int(output)

    def create_test_student_notification(self, marker):
        output = self.run_php_database_script(
            "require 'connection.php'; "
            "$code = getenv('SELENIUM_TEST_SR_CODE'); "
            "$find = $pdo->prepare('SELECT id FROM students WHERE sr_code = ? OR portal_code = ? LIMIT 1'); "
            "$find->execute([$code, $code]); "
            "$studentId = $find->fetchColumn(); "
            "if (!$studentId) { throw new RuntimeException('Student test account was not found.'); } "
            "$stmt = $pdo->prepare(\"INSERT INTO notifications "
            "(student_id, title, message, severity, is_read) VALUES (?, ?, ?, 'info', 0)\"); "
            "$stmt->execute([$studentId, getenv('SELENIUM_TEST_MARKER'), 'Selenium test notification']); "
            "echo $pdo->lastInsertId();",
            {
                "SELENIUM_TEST_MARKER": marker,
                "SELENIUM_TEST_SR_CODE": STUDENT_SR_CODE,
            },
        )
        return int(output)

    def delete_test_record(self, table, record_id):
        if table not in {"alerts", "notifications"}:
            self.fail("Unexpected table requested for test fixture cleanup.")
        self.run_php_database_script(
            f"require 'connection.php'; "
            f"$stmt = $pdo->prepare('DELETE FROM {table} WHERE id = ?'); "
            "$stmt->execute([(int)getenv('SELENIUM_TEST_RECORD_ID')]);",
            {"SELENIUM_TEST_RECORD_ID": str(record_id)},
        )

    def test_admin_can_mark_alert_as_read(self):
        alert_id = self.create_test_alert("Selenium admin alert " + uuid.uuid4().hex)
        try:
            self.login_as_admin()
            self.driver.find_element(By.ID, "notifBell").click()
            mark_read = self.wait.until(
                lambda driver: driver.find_element(
                    By.CSS_SELECTOR, f"#alert-{alert_id} .mark-read-btn"
                )
            )
            mark_read.click()
            self.wait.until(
                lambda driver: driver.find_elements(By.ID, f"alert-{alert_id}")
                and not driver.find_elements(
                    By.CSS_SELECTOR, f"#alert-{alert_id} .mark-read-btn"
                )
            )
            self.assertIn(
                "opacity: 0.5",
                self.driver.find_element(By.ID, f"alert-{alert_id}").get_attribute("style"),
            )
        finally:
            self.delete_test_record("alerts", alert_id)

    def test_student_can_mark_notification_as_read(self):
        self.login_as_student()
        notification_id = self.create_test_student_notification(
            "Selenium student read " + uuid.uuid4().hex
        )
        try:
            self.open_page("students/dashboard.php")
            self.driver.find_element(By.ID, "notifBell").click()
            mark_read = self.wait.until(
                lambda driver: driver.find_element(
                    By.CSS_SELECTOR, f"#notif-{notification_id} .mark-read-btn"
                )
            )
            mark_read.click()
            self.wait.until(
                lambda driver: driver.find_elements(By.ID, f"notif-{notification_id}")
                and not driver.find_elements(
                    By.CSS_SELECTOR, f"#notif-{notification_id} .mark-read-btn"
                )
            )
            self.assertIn(
                "opacity: 0.5",
                self.driver.find_element(By.ID, f"notif-{notification_id}").get_attribute("style"),
            )
        finally:
            self.delete_test_record("notifications", notification_id)

    def test_student_can_delete_notification(self):
        self.login_as_student()
        notification_id = self.create_test_student_notification(
            "Selenium student delete " + uuid.uuid4().hex
        )
        try:
            self.open_page("students/notifications.php")
            self.driver.find_element(
                By.CSS_SELECTOR, f'.delete-btn[data-delete-id="{notification_id}"]'
            ).click()
            confirm = self.wait.until(
                lambda driver: driver.find_element(
                    By.XPATH, "//button[normalize-space()='Yes, Delete']"
                )
            )
            confirm.click()
            self.wait.until(
                lambda driver: not driver.find_elements(
                    By.CSS_SELECTOR, f'.delete-btn[data-delete-id="{notification_id}"]'
                )
            )
            self.assertTrue(self.driver.find_element(By.CSS_SELECTOR, ".alert-success").is_displayed())
        finally:
            self.delete_test_record("notifications", notification_id)

    def test_student_login_page_title_and_sr_code_field(self):
        self.open_page("login.php")
        self.assertIn("Student Sign In", self.driver.title)
        self.assertTrue(self.driver.find_element(By.ID, "srCode").is_displayed())

    def test_student_login_form_posts_to_authenticate(self):
        self.open_page("login.php")
        form = self.driver.find_element(By.ID, "loginForm")
        self.assertEqual(form.get_attribute("method").lower(), "post")
        self.assertTrue(form.get_attribute("action").endswith("authenticate.php"))

    def test_student_login_form_has_student_role(self):
        self.open_page("login.php")
        role = self.driver.find_element(By.CSS_SELECTOR, '#loginForm input[name="role"]')
        self.assertEqual(role.get_attribute("value"), "student")

    def test_student_sr_code_has_expected_placeholder(self):
        self.open_page("login.php")
        self.assertEqual(
            self.driver.find_element(By.ID, "srCode").get_attribute("placeholder"),
            "e.g., 23-98891",
        )

    def test_student_confirmation_starts_unchecked(self):
        self.open_page("login.php")
        self.assertFalse(self.driver.find_element(By.ID, "confirmDetails").is_selected())

    def test_student_page_links_to_admin_sign_in(self):
        self.open_page("login.php")
        link = self.driver.find_element(By.CSS_SELECTOR, "a.admin-link")
        self.assertTrue(link.get_attribute("href").endswith("admin_login.php"))

    def test_student_sr_code_is_formatted(self):
        self.open_page("login.php")
        self.driver.find_element(By.ID, "srCode").send_keys("2398891")
        self.assertEqual(self.driver.find_element(By.ID, "srCode").get_attribute("value"), "23-98891")

    def test_student_login_requires_confirmation(self):
        self.open_page("login.php")
        submit = self.driver.find_element(By.ID, "btnSubmit")
        self.assertTrue(submit.get_property("disabled"))
        self.driver.find_element(By.ID, "srCode").send_keys(STUDENT_SR_CODE)
        self.driver.find_element(By.ID, "confirmDetails").click()
        self.assertFalse(submit.get_property("disabled"))

    def test_admin_login_page_title_and_password_field(self):
        self.open_page("admin_login.php")
        self.assertIn("Admin Sign In", self.driver.title)
        password = self.driver.find_element(By.ID, "adminPassword")
        self.assertEqual(password.get_attribute("type"), "password")

    def test_admin_login_form_posts_to_authenticate(self):
        self.open_page("admin_login.php")
        form = self.driver.find_element(By.ID, "loginForm")
        self.assertEqual(form.get_attribute("method").lower(), "post")
        self.assertTrue(form.get_attribute("action").endswith("authenticate.php"))

    def test_admin_login_form_has_admin_role(self):
        self.open_page("admin_login.php")
        role = self.driver.find_element(By.CSS_SELECTOR, '#loginForm input[name="role"]')
        self.assertEqual(role.get_attribute("value"), "admin")

    def test_admin_password_has_expected_placeholder(self):
        self.open_page("admin_login.php")
        self.assertEqual(
            self.driver.find_element(By.ID, "adminPassword").get_attribute("placeholder"),
            "Enter admin password",
        )

    def test_admin_page_links_to_student_sign_in(self):
        self.open_page("admin_login.php")
        link = self.driver.find_element(By.CSS_SELECTOR, "a.admin-link")
        self.assertTrue(link.get_attribute("href").endswith("login.php"))

    def test_admin_password_toggle_has_accessible_label(self):
        self.open_page("admin_login.php")
        toggle = self.driver.find_element(By.CSS_SELECTOR, ".toggle-password")
        self.assertEqual(toggle.get_attribute("aria-label"), "Toggle password visibility")

    def test_admin_password_visibility_toggle(self):
        self.open_page("admin_login.php")
        password = self.driver.find_element(By.ID, "adminPassword")
        self.driver.find_element(By.CSS_SELECTOR, ".toggle-password").click()
        self.assertEqual(password.get_attribute("type"), "text")
        self.driver.find_element(By.CSS_SELECTOR, ".toggle-password").click()
        self.assertEqual(password.get_attribute("type"), "password")

    def test_admin_login_rejects_invalid_password(self):
        self.open_page("admin_login.php")
        self.driver.find_element(By.ID, "adminPassword").send_keys("invalid-password")
        self.driver.find_element(By.ID, "btnSubmit").click()
        self.wait.until(
            lambda driver: driver.find_element(By.CSS_SELECTOR, ".swal2-html-container").text
            == "Incorrect password."
        )
        self.assert_on_page("admin_login.php")

    def test_admin_profile_shows_account_and_password_form(self):
        self.login_as_admin()
        self.open_page("admin/profile.php")
        self.assert_on_page("admin/profile.php")
        self.assertTrue(self.driver.find_element(By.ID, "profileForm").is_displayed())
        self.assertTrue(self.driver.find_element(By.ID, "current_password").is_displayed())
        self.assertTrue(self.driver.find_element(By.ID, "new_password").is_displayed())
        self.assertTrue(self.driver.find_element(By.ID, "confirm_password").is_displayed())

    def test_admin_profile_rejects_incorrect_current_password(self):
        self.login_as_admin()
        self.open_page("admin/profile.php")
        self.driver.find_element(By.ID, "current_password").send_keys("incorrect-current-password")
        self.driver.find_element(By.ID, "new_password").send_keys("NewPassword123!")
        self.driver.find_element(By.ID, "confirm_password").send_keys("NewPassword123!")
        self.driver.find_element(By.CSS_SELECTOR, '#profileForm button[type="submit"]').click()
        self.wait.until(lambda driver: "Current password is incorrect." in driver.page_source)
        self.assert_on_page("admin/profile.php")

    def test_admin_profile_password_strength_indicator(self):
        self.login_as_admin()
        self.open_page("admin/profile.php")
        self.driver.find_element(By.ID, "new_password").send_keys("NewPassword123!")
        strength = self.driver.find_element(By.ID, "strengthWrapper")
        self.wait.until(lambda driver: "strength-strong" in strength.get_attribute("class"))
        self.assertIn("Strong password!", self.driver.find_element(By.ID, "strengthText").text)

    def test_admin_login_and_protected_pages(self):
        self.open_page("admin_login.php")
        self.driver.find_element(By.ID, "adminPassword").send_keys(ADMIN_PASSWORD)
        self.driver.find_element(By.ID, "btnSubmit").click()
        self.wait.until(lambda driver: "admin/dashboard.php" in driver.current_url)
        self.assert_on_page("admin/dashboard.php")

        for path in ADMIN_PAGES:
            with self.subTest(path=path):
                self.open_page(path)
                self.assert_on_page(path)

    def test_admin_logout_and_route_guard(self):
        self.open_page("admin_login.php")
        self.driver.find_element(By.ID, "adminPassword").send_keys(ADMIN_PASSWORD)
        self.driver.find_element(By.ID, "btnSubmit").click()
        self.wait.until(lambda driver: "admin/dashboard.php" in driver.current_url)

        self.open_page("logout.php")
        self.assert_on_page("admin_login.php")
        self.open_page("admin/dashboard.php")
        self.assert_on_page("login.php")

    def test_student_login_protected_pages_and_logout(self):
        if not STUDENT_SR_CODE:
            self.skipTest("Set AQUALARION_STUDENT_SR_CODE to run the student login flow.")

        self.open_page("login.php")
        self.driver.find_element(By.ID, "srCode").send_keys(STUDENT_SR_CODE)
        self.driver.find_element(By.ID, "confirmDetails").click()
        self.driver.find_element(By.ID, "btnSubmit").click()
        self.wait.until(lambda driver: "/students/" in driver.current_url)

        for path in STUDENT_PAGES:
            with self.subTest(path=path):
                self.open_page(path)
                self.assert_on_page(path)

        self.open_page("logout.php")
        self.assert_on_page("login.php")
        self.open_page("students/dashboard.php")
        self.assert_on_page("login.php")


def _unauthenticated_route_test(path):
    def test(self):
        self.open_page(path)
        self.assert_on_page("login.php")

    test.__name__ = "test_unauthenticated_route_" + path.replace("/", "_").replace(".php", "").replace("-", "_")
    return test


for _path in ADMIN_PAGES + STUDENT_PAGES:
    setattr(
        AquaLarionBrowserTests,
        "test_unauthenticated_route_" + _path.replace("/", "_").replace(".php", "").replace("-", "_"),
        _unauthenticated_route_test(_path),
    )


def _test_module(test):
    name = test._testMethodName
    if name.startswith("test_unauthenticated_route_admin_"):
        return "Admin Route Guards"
    if name.startswith("test_unauthenticated_route_students_"):
        return "Student Route Guards"
    if name.startswith("test_admin_can_mark_"):
        return "Admin Notifications"
    if name.startswith("test_admin_profile_"):
        return "Admin Profile"
    if name in {"test_admin_login_and_protected_pages", "test_admin_logout_and_route_guard"}:
        return "Admin Access"
    if name.startswith("test_admin_"):
        return "Admin Login"
    if name == "test_student_login_protected_pages_and_logout":
        return "Student Access"
    if name.startswith("test_student_can_"):
        return "Student Notifications"
    return "Student Login"


def _flatten_tests(suite):
    for item in suite:
        if isinstance(item, unittest.TestSuite):
            yield from _flatten_tests(item)
        else:
            yield item


def load_tests(loader, standard_tests, pattern):
    tests = sorted(_flatten_tests(standard_tests), key=lambda test: (_test_module(test), test.id()))
    return unittest.TestSuite(tests)


class ColorTextTestResult(unittest.TextTestResult):
    def __init__(self, *args, **kwargs):
        super().__init__(*args, **kwargs)
        self._current_module = None

    def startTest(self, test):
        module = _test_module(test)
        if module != self._current_module:
            if self._current_module is not None:
                self.stream.writeln()
            self.stream.writeln(f"=== {module} ===")
            self.stream.flush()
            self._current_module = module
        super().startTest(test)

    def addSuccess(self, test):
        unittest.TestResult.addSuccess(self, test)
        if self.showAll:
            status = "PASSED"
            if self.stream.isatty() and "NO_COLOR" not in os.environ:
                status = f"\033[32m{status}\033[0m"
            self._write_status(test, status)
        elif self.dots:
            self.stream.write(".")
            self.stream.flush()
        self._lastTestWasEitherFailureOrError = False


class ColorTextTestRunner(unittest.TextTestRunner):
    resultclass = ColorTextTestResult


if __name__ == "__main__":
    unittest.main(verbosity=2, testRunner=ColorTextTestRunner)