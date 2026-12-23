import tempfile
import unittest
from pathlib import Path

from outbox import Outbox
from prototype_height import PrototypeHeightGate


class OfflineStationTest(unittest.TestCase):
    def test_restart_keeps_first_stable_measurement_with_its_original_qr(self):
        with tempfile.TemporaryDirectory() as folder:
            path = Path(folder) / 'pending.sqlite'
            box = Outbox(path)
            for qr in ['BC-A', 'BC-B']:
                box.put('scan', '/check-in', {'qr_code': qr})
                for height in [8, 9]:
                    box.put('vitals', '/prototype-height', {'qr_code': qr, 'object_height_cm': height})
            box.db.close()
            box = Outbox(path)
            box.reject_scan('BC-A')
            self.assertEqual(box.first('vitals')[2], {'qr_code': 'BC-B', 'object_height_cm': 8})
            box.acknowledge(box.first('scan')[0])
            self.assertIsNone(box.first('scan'))
            self.assertIsNotNone(box.first('vitals'))
            box.db.close()

    def test_outbox_has_and_summary_track_multiple_offline_patients(self):
        with tempfile.TemporaryDirectory() as folder:
            path = Path(folder) / 'multi.sqlite'
            box = Outbox(path)
            box.put('scan', '/check-in', {'qr_code': 'BC-001'})
            box.put('scan', '/check-in', {'qr_code': 'BC-002'})
            box.put('vitals', '/vitals', {'qr_code': 'BC-001', 'height_cm': 165.0, 'weight_kg': 60.0})
            self.assertTrue(box.has('scan', 'BC-001'))
            self.assertTrue(box.has('scan', 'BC-002'))
            self.assertFalse(box.has('scan', 'BC-999'))
            self.assertEqual(box.summary(), {'pending_scans': 2, 'pending_vitals': 1, 'total': 3})
            box.db.close()

    def test_station_tracks_a_more_distant_empty_surface_during_check_in(self):
        gate = PrototypeHeightGate()
        gate.select('BC-A')
        for distance in [11] * 4 + [24] * 4 + [14] * 4:
            result = gate.feed({'distance_cm': distance, 'prototype_mode': True})
        self.assertEqual(result, {'object_height_cm': 10.0})
