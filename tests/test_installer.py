"""Pruebas del instalador: nunca toca htdocs ni una base real."""
import importlib.util
from pathlib import Path
import tempfile
import unittest

ROOT = Path(__file__).resolve().parents[1]
spec = importlib.util.spec_from_file_location('installer', ROOT / 'instalar.py')
installer = importlib.util.module_from_spec(spec)
spec.loader.exec_module(installer)


class InstallerTests(unittest.TestCase):
    def test_project_complete(self):
        with tempfile.TemporaryDirectory() as folder:
            installer.validate_site(ROOT, Path(folder) / 'NetLinks')

    def test_existing_config_preserved(self):
        with tempfile.TemporaryDirectory() as folder:
            target = Path(folder)
            env = target / '.env'
            env.write_text('DB_HOST=127.0.0.1\nDB_PORT=3307\nDB_USER=dev\nDB_PASSWORD=secret\nDB_NAME=my_netlinks\nCUSTOM=keep\n')
            original = env.read_bytes()
            values = installer.settings(target)
            installer.write_env(env, values)
            self.assertEqual(original, env.read_bytes())
            installer.write_env(env, dict(values, DB_PORT='3308'))
            self.assertIn('CUSTOM=keep', env.read_text())
            self.assertIn('DB_PASSWORD=secret', env.read_text())

    def test_reject_foreign_target(self):
        with tempfile.TemporaryDirectory() as folder:
            with self.assertRaises(installer.InstallError):
                installer.validate_site(ROOT, Path(folder))

    def test_reject_nested_target(self):
        with self.assertRaises(installer.InstallError):
            installer.validate_site(ROOT, ROOT / 'htdocs' / 'NetLinks')

    def test_reject_remote_db(self):
        with tempfile.TemporaryDirectory() as folder:
            (Path(folder) / '.env').write_text('DB_HOST=remote.example\n')
            with self.assertRaises(installer.InstallError):
                installer.settings(Path(folder))

    def test_copy_updates_code_not_credentials(self):
        with tempfile.TemporaryDirectory() as folder:
            target = Path(folder) / 'NetLinks'
            values = installer.settings(target)
            installer.copy_site(ROOT, target, values)
            (target / 'public/index.php').write_text('old code')
            (target / '.env').write_text('DB_NAME=retained\nDB_PASSWORD=changed\n')
            values = installer.settings(target)
            installer.copy_site(ROOT, target, values)
            self.assertEqual((ROOT / 'public/index.php').read_bytes(), (target / 'public/index.php').read_bytes())
            self.assertEqual(installer.read_env(target / '.env')['DB_PASSWORD'], 'changed')
            self.assertEqual(installer.read_env(target / '.env')['DB_NAME'], 'retained')

    def test_update_preserves_uploaded_photos(self):
        with tempfile.TemporaryDirectory() as folder:
            target = Path(folder) / 'NetLinks'
            values = installer.settings(target)
            installer.copy_site(ROOT, target, values)
            photo = target / 'storage/avatars' / ('a' * 48 + '.jpg')
            photo.write_bytes(b'uploaded user photo')
            banner = target / 'storage/service-banners' / ('b' * 48 + '.jpg')
            banner.write_bytes(b'uploaded service banner')
            installer.copy_site(ROOT, target, values)
            self.assertEqual(photo.read_bytes(), b'uploaded user photo')
            self.assertEqual(banner.read_bytes(), b'uploaded service banner')
            self.assertIn('Require all denied', (target / 'storage/.htaccess').read_text())


if __name__ == '__main__':
    unittest.main()
