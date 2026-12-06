import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch
from station_config import setting, validate_api_url

class StationConfigurationTest(unittest.TestCase):
    def test_station_file_overrides_development_file_without_database_settings(self):
        with tempfile.TemporaryDirectory() as directory, patch.dict('os.environ', {}, clear=True):
            root = Path(directory)
            (root / '.env').write_text('CLINIC_API_BASE=http://127.0.0.1:8001/api/clinic')
            (root / '.env.iot').write_text('CLINIC_API_BASE="https://clinic.example/api/clinic"')
            self.assertEqual(setting('CLINIC_API_BASE', root=root), 'https://clinic.example/api/clinic')
            (root / '.env').unlink()
            self.assertEqual(setting('CLINIC_API_BASE', root=root), 'https://clinic.example/api/clinic')

    def test_only_https_remote_or_loopback_http_is_allowed(self):
        self.assertEqual(validate_api_url('https://clinic.example/api/clinic/'), 'https://clinic.example/api/clinic')
        self.assertEqual(validate_api_url('http://127.0.0.1:8001/api/clinic'), 'http://127.0.0.1:8001/api/clinic')
        for url in ['http://clinic.example/api', 'http://127.0.0.1.evil.example/api', 'https://user:secret@clinic.example/api', 'file:///tmp/api']:
            with self.assertRaises(ValueError):
                validate_api_url(url)

if __name__ == '__main__':
    unittest.main()
